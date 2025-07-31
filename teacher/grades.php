<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check (from profile.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();
$teacher_id = $teacher ? $teacher['id'] : null;

$page_title = 'Grades';
$active_page = 'grades';

// --- PAGE-SPECIFIC LOGIC ---
// Fetch classes and subjects assigned to this teacher
$teacher_classes = $pdo->prepare("
    SELECT c.id as class_id, c.name as class_name, s.id as subject_id, s.name as subject_name
    FROM teacher_classes tc
    JOIN classes c ON tc.class_id = c.id
    JOIN subjects s ON tc.subject_id = s.id
    WHERE tc.teacher_id = ?
    ORDER BY c.name, s.name
");
$teacher_classes->execute([$teacher['id']]);
$teacher_classes = $teacher_classes->fetchAll();

// Group by class for dropdown
$class_options = [];
$subject_options = [];
foreach ($teacher_classes as $row) {
    $class_options[$row['class_id']] = $row['class_name'];
    $subject_options[$row['class_id']][$row['subject_id']] = $row['subject_name'];
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch only exam types that the teacher has scheduled exams for (with current filters)
$exam_types = [];
if ($class_id && $subject_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ? AND es.class_id = ? AND es.subject_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id'], $class_id, $subject_id]);
    $exam_types = $stmt->fetchAll();
} else {
    // Optionally, show all types the teacher has for any class/subject if not filtered
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id']]);
    $exam_types = $stmt->fetchAll();
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch students if all selected
$students = [];
$grades = [];
if ($class_id && $subject_id && $exam_type_id) {
    $students_stmt = $pdo->prepare("
        SELECT s.id, s.student_id, u.first_name, u.last_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $students_stmt->execute([$class_id]);
    $students = $students_stmt->fetchAll();
    // Fetch existing grades for this exam
    $grades_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        WHERE es.class_id = ? AND es.subject_id = ? AND es.exam_type_id = ?
    ");
    $grades_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $grades_rows = $grades_stmt->fetchAll();
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}

// Handle grade submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grades']) && $class_id && $subject_id && $exam_type_id) {
    // Find or create exam_schedule
    $exam_schedule_stmt = $pdo->prepare("SELECT id FROM exam_schedules WHERE class_id = ? AND subject_id = ? AND exam_type_id = ?");
    $exam_schedule_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $exam_schedule = $exam_schedule_stmt->fetch();
    // Get academic_subsession_id (first available for session 1)
    $subsession_stmt = $pdo->prepare("SELECT id FROM academic_subsessions WHERE session_id = 1 LIMIT 1");
    $subsession_stmt->execute();
    $subsession = $subsession_stmt->fetch();
    $academic_subsession_id = $subsession ? $subsession['id'] : 1;
    if (!$exam_schedule) {
        $insert_exam_stmt = $pdo->prepare("INSERT INTO exam_schedules (title, subject_id, class_id, exam_type_id, academic_session_id, academic_subsession_id, exam_date, start_time, end_time, total_marks, passing_marks) VALUES (?, ?, ?, ?, 1, ?, CURDATE(), '00:00:00', '00:00:00', 100, 50)");
        $insert_exam_stmt->execute([
            $exam_types[array_search($exam_type_id, array_column($exam_types, 'id'))]['name'],
            $subject_id, $class_id, $exam_type_id, $academic_subsession_id
        ]);
        $exam_schedule_id = $pdo->lastInsertId();
    } else {
        $exam_schedule_id = $exam_schedule['id'];
    }
    foreach ($_POST['grades'] as $student_id => $mark) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $insert_grade_stmt = $pdo->prepare("
            INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, remarks, created_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ");
        $insert_grade_stmt->execute([$student_id, $exam_schedule_id, $mark, $remarks, $teacher_id]);
    }
    $success = 'Grades saved successfully!';
    // Refresh grades
    $grades_refresh_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        WHERE sg.exam_schedule_id = ?
    ");
    $grades_refresh_stmt->execute([$exam_schedule_id]);
    $grades_rows = $grades_refresh_stmt->fetchAll();
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
            color: white;
        }
        
        .header-info {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
        }
        
        .current-date {
            font-weight: 500;
        }

        /* Teacher Header */
        .teacher-header {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 15px 16px;
            margin: 20px 16px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .teacher-header .btn-outline-light {
            border-color: rgba(255,255,255,0.3);
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            padding: 6px 12px;
            transition: all 0.3s ease;
        }
        
        .teacher-header .btn-outline-light:hover {
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
            color: white;
            transform: scale(1.05);
        }
        
        .teacher-info h6 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .teacher-info small {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Teacher Header */
        .teacher-header {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 15px 16px;
            margin: 20px 16px;
            border: 1px solid rgba(255,255,255,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .teacher-info {
            display: flex;
            flex-direction: column;
        }
        
        .teacher-info .teacher-name {
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin-bottom: 2px;
        }
        
        .teacher-info .teacher-role {
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }
        
        .teacher-actions .btn {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .teacher-actions .btn:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-1px);
        }

        /* Classic Sidebar Design */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            position: relative;
            border-right: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar .position-sticky {
            position: relative;
            z-index: 1;
        }

        /* Classic Navigation Links */
        .sidebar .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 14px 20px;
            border-radius: 6px;
            margin: 4px 16px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid transparent;
            background: rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.12);
            border-color: rgba(255,255,255,0.2);
            color: white;
            transform: translateX(4px);
        }
        
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.15);
            border-left: 3px solid white;
            color: white;
            font-weight: 600;
        }
        
        .sidebar .nav-link i {
            width: 24px;
            margin-right: 12px;
            font-size: 16px;
            transition: transform 0.3s ease;
        }
        
        .sidebar .nav-link:hover i {
            transform: scale(1.1);
        }
        
        .sidebar .nav-link span {
            font-size: 14px;
            font-weight: 500;
        }

        /* Small Header */
        .small-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    padding: 15px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    color: white;
        }
        
        .header-content {
            color: white;
        }
        
        .header-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
            color: white;
        }
        
        .header-subtitle {
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
            margin-bottom: 0;
        }
/* Classic Section Headers */
        .sidebar-heading {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            margin: 25px 16px 8px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.08);
            border-radius: 4px;
            border-left: 3px solid rgba(255,255,255,0.5);
        }

        /* Main Content */
        .main-content {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            position: relative;
        }

        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        .bg-gradient-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        }
        .btn {
            border-radius: 0.375rem;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-1px);
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75em;
        }
        .progress {
            border-radius: 10px;
            background-color: #e9ecef;
        }
        .progress-bar {
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        .alert {
            border: none;
            border-radius: 0.5rem;
        }
        .btn-group .btn {
            border-radius: 0.375rem;
            margin: 0 2px;
        }
        .btn-group .btn:first-child {
            border-top-left-radius: 0.375rem;
            border-bottom-left-radius: 0.375rem;
        }
        .btn-group .btn:last-child {
            border-top-right-radius: 0.375rem;
            border-bottom-right-radius: 0.375rem;
        }
        .modal-xl {
            max-width: 1140px;
        }
        .student-card {
            transition: all 0.3s ease;
            border-radius: 0.5rem;
        }
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .stats-card p {
            margin-bottom: 0;
            opacity: 0.9;
        }
        
        /* Enhanced Card Styles */
        .card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
            border-radius: 0.5rem 0.5rem 0 0 !important;
        }
        
        /* Enhanced Button Styles */
        .btn {
            border-radius: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 20px;
        }
        
        .btn-outline-primary {
            border-color: #667eea;
            color: #667eea;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-success {
            border-color: #28a745;
            color: #28a745;
        }
        
        .btn-outline-success:hover {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-warning {
            border-color: #ffc107;
            color: #ffc107;
        }
        
        .btn-outline-warning:hover {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-info {
            border-color: #17a2b8;
            color: #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        /* Enhanced Table Styles */
        .table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 12px;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: scale(1.01);
        }
        
        /* Enhanced Progress Bar */
        .progress {
            height: 12px;
            border-radius: 20px;
            background: rgba(102, 126, 234, 0.1);
            overflow: hidden;
        }
        
        .progress-bar {
            border-radius: 20px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Enhanced Alert Styles */
        .alert {
            border-radius: 15px;
            border: none;
            backdrop-filter: blur(10px);
        }
        
        .alert-info {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(111, 66, 193, 0.1));
            color: #17a2b8;
        }
        
        /* Enhanced Badge Styles */
        .badge {
            border-radius: 20px;
            padding: 8px 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        /* Floating Action Button */
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .fab:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
        }
        
        /* Responsive Enhancements */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                width: 280px;
                z-index: 1050;
                transition: left 0.3s ease;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Small Header -->
        <header class="small-header">
            <div class="header-content">
                <h4 class="header-title">Teacher Portal</h4>
                <div class="header-info">
                    <span class="current-date"><?php echo date("l, F j, Y"); ?></span>
                </div>
            </div>
        </header>
        
        <!-- Classic Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <!-- Navigation Menu -->
                <ul class="nav flex-column">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Academic Management -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Academic
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            <span>Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    
                    <!-- Assessment -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-chart-bar me-2"></i>
                            Assessment
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Grades</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            <span>Exams</span>
                        </a>
                    </li>
                    
                    <!-- Resources -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-folder-open me-2"></i>
                            Resources
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            <span>Course Materials</span>
                        </a>
                    </li>
                    
                    <!-- Communication -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-comments me-2"></i>
                            Communication
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            <span>Parent Chat</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Support Tickets</span>
                        </a>
                    </li>
                    
                    <!-- Account -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-user-circle me-2"></i>
                            Account
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user-cog"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="text-muted"><?php echo date('l, F j, Y'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- PAGE CONTENT STARTS HERE -->
        <!-- Enhanced Filter Section -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-gradient-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-filter me-2"></i>
                    Filter Options
                </h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
            <div class="col-md-4">
                        <label for="class_id" class="form-label fw-bold">
                            <i class="fas fa-chalkboard me-1"></i>Class
                        </label>
                        <select name="class_id" id="class_id" class="form-select form-select-lg" required onchange="this.form.submit()">
                    <option value="">Select Class</option>
                    <?php foreach ($class_options as $cid => $cname): ?>
                        <option value="<?php echo $cid; ?>" <?php if ($class_id == $cid) echo 'selected'; ?>><?php echo htmlspecialchars($cname); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                        <label for="subject_id" class="form-label fw-bold">
                            <i class="fas fa-book me-1"></i>Subject
                        </label>
                        <select name="subject_id" id="subject_id" class="form-select form-select-lg" required onchange="this.form.submit()">
                    <option value="">Select Subject</option>
                    <?php if ($class_id && isset($subject_options[$class_id])): ?>
                        <?php foreach ($subject_options[$class_id] as $sid => $sname): ?>
                            <option value="<?php echo $sid; ?>" <?php if ($subject_id == $sid) echo 'selected'; ?>><?php echo htmlspecialchars($sname); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-4">
                        <label for="exam_type_id" class="form-label fw-bold">
                            <i class="fas fa-file-alt me-1"></i>Exam Type
                        </label>
                        <select name="exam_type_id" id="exam_type_id" class="form-select form-select-lg" required onchange="this.form.submit()">
                    <option value="">Select Exam Type</option>
                    <?php foreach ($exam_types as $et): ?>
                        <option value="<?php echo $et['id']; ?>" <?php if ($exam_type_id == $et['id']) echo 'selected'; ?>><?php echo htmlspecialchars($et['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
            </div>
        </div>

        <?php
// جلب كل الامتحانات الخاصة بالمعلم مع الفلترة (حسب اختيار الصف/المادة/النوع)
$exam_query = "SELECT es.*, c.name as class_name, s.name as subject_name, et.name as exam_type_name
    FROM exam_schedules es
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.teacher_id = ?";
$params = [$teacher['id']];
if ($class_id) { $exam_query .= " AND es.class_id = ?"; $params[] = $class_id; }
if ($subject_id) { $exam_query .= " AND es.subject_id = ?"; $params[] = $subject_id; }
if ($exam_type_id) { $exam_query .= " AND es.exam_type_id = ?"; $params[] = $exam_type_id; }
$exam_query .= " ORDER BY es.exam_date DESC, es.start_time DESC";
$exam_stmt = $pdo->prepare($exam_query);
$exam_stmt->execute($params);
$teacher_exams = $exam_stmt->fetchAll();
$selected_exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
?>

        <!-- Modern Card-Based Exams Layout -->
        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-clipboard-list me-2"></i>
                        My Exams
                    </h5>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-white text-dark me-2">
                            <i class="fas fa-filter me-1"></i>
                            <?php echo count($teacher_exams); ?> exams
                        </span>
                        <button class="btn btn-sm btn-outline-light" onclick="toggleView()">
                            <i class="fas fa-th-large" id="viewIcon"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
        <?php if (empty($teacher_exams)): ?>
                    <div class="text-center py-5">
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                             style="width: 80px; height: 80px;">
                            <i class="fas fa-clipboard-times fa-2x text-muted"></i>
                        </div>
                        <h5 class="text-muted mb-2">No Exams Found</h5>
                        <p class="text-muted mb-0">No exams match your current filters.</p>
                    </div>
        <?php else: ?>
                    <!-- Card View (Default) -->
                    <div id="cardView" class="row g-3">
                        <?php foreach ($teacher_exams as $index => $exam): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm hover-lift <?php if ($selected_exam_id == $exam['id']) echo 'border-primary border-3'; ?>">
                                    <div class="card-header bg-light border-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-primary">#<?php echo $index + 1; ?></span>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#"><i class="fas fa-eye me-2"></i>View</a></li>
                                                    <li><a class="dropdown-item" href="#"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h6 class="card-title text-primary fw-bold mb-3">
                                            <i class="fas fa-file-alt me-2"></i>
                                            <?php echo htmlspecialchars($exam['title']); ?>
                                        </h6>
                                        
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="bg-success bg-opacity-10 rounded-circle p-2 me-2">
                                                    <i class="fas fa-chalkboard text-success"></i>
                                                </div>
                                                <span class="fw-bold"><?php echo htmlspecialchars($exam['class_name']); ?></span>
                                            </div>
                                            
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="bg-info bg-opacity-10 rounded-circle p-2 me-2">
                                                    <i class="fas fa-book text-info"></i>
                                                </div>
                                                <span class="fw-bold"><?php echo htmlspecialchars($exam['subject_name']); ?></span>
                                            </div>
                                            
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="bg-warning bg-opacity-10 rounded-circle p-2 me-2">
                                                    <i class="fas fa-file-alt text-warning"></i>
                                                </div>
                                                <span class="fw-bold"><?php echo htmlspecialchars($exam['exam_type_name']); ?></span>
                                            </div>
                                            
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-2">
                                                    <i class="fas fa-calendar text-primary"></i>
                                                </div>
                                                <span class="fw-bold"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent border-0">
                                        <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>" 
                                           class="btn w-100 <?php if ($selected_exam_id == $exam['id']) echo 'btn-success disabled'; else echo 'btn-outline-primary'; ?>">
                                            <i class="fas fa-pen me-2"></i> 
                                            <?php if ($selected_exam_id == $exam['id']) echo 'Selected'; else echo 'Enter Grades'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Table View (Hidden by default) -->
                    <div id="tableView" class="d-none">
        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <tr>
                                        <th class="text-center" style="width: 60px;">#</th>
                        <th>Title</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Date</th>
                                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                                    <?php foreach ($teacher_exams as $index => $exam): ?>
                                        <tr class="<?php if ($selected_exam_id == $exam['id']) echo 'table-primary'; ?>">
                                            <td class="text-center fw-bold"><?php echo $index + 1; ?></td>
                                            <td class="fw-bold text-primary"><?php echo htmlspecialchars($exam['title']); ?></td>
                                            <td><span class="badge bg-success"><?php echo htmlspecialchars($exam['class_name']); ?></span></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($exam['subject_name']); ?></span></td>
                                            <td><span class="badge bg-warning text-dark"><?php echo htmlspecialchars($exam['exam_type_name']); ?></span></td>
                                            <td class="fw-bold"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></td>
                                            <td class="text-center">
                                                <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>" 
                                                   class="btn btn-sm <?php if ($selected_exam_id == $exam['id']) echo 'btn-success disabled'; else echo 'btn-outline-success'; ?>">
                                                    <i class="fas fa-pen me-1"></i> 
                                                    <?php if ($selected_exam_id == $exam['id']) echo 'Selected'; else echo 'Enter Grades'; ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
                        </div>
        </div>
        <?php endif; ?>
    </div>
</div>
        
        <script>
        function toggleView() {
            const cardView = document.getElementById('cardView');
            const tableView = document.getElementById('tableView');
            const viewIcon = document.getElementById('viewIcon');
            
            if (cardView.classList.contains('d-none')) {
                cardView.classList.remove('d-none');
                tableView.classList.add('d-none');
                viewIcon.className = 'fas fa-th-large';
            } else {
                cardView.classList.add('d-none');
                tableView.classList.remove('d-none');
                viewIcon.className = 'fas fa-list';
            }
        }
        </script>

<?php if ($selected_exam_id): ?>
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Enhanced Grades Entry Form -->
            <div class="card shadow-sm">
                <div class="card-header bg-gradient-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>
                            Enter Grades for Selected Exam
                        </h5>
                        <span class="badge bg-light text-dark">
                            <?php echo count($students); ?> students
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <form method="post">
                        <div class="table-responsive">
                            <table class="table table-hover">
            <thead>
                <tr>
                                        <th class="text-center" style="width: 60px;">
                                            <i class="fas fa-hashtag"></i>
                                        </th>
                                        <th>
                                            <i class="fas fa-id-card me-1"></i>Student ID
                                        </th>
                                        <th>
                                            <i class="fas fa-user me-1"></i>Name
                                        </th>
                                        <th style="width: 150px;">
                                            <i class="fas fa-star me-1"></i>Grade
                                        </th>
                                        <th>
                                            <i class="fas fa-comment me-1"></i>Remarks
                                        </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                    <tr class="hover-lift">
                                        <td class="text-center fw-bold text-muted">
                                            <?php echo $i + 1; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-id-card me-1"></i>
                                                <?php echo htmlspecialchars($student['student_id']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   name="grades[<?php echo $sid; ?>]" 
                                                   class="form-control form-control-lg text-center fw-bold" 
                                                   min="0" 
                                                   max="100" 
                                                   value="<?php echo isset($grades[$sid]) ? (float)$grades[$sid]['marks_obtained'] : ''; ?>" 
                                                   required
                                                   style="font-size: 1.1rem;">
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="remarks[<?php echo $sid; ?>]" 
                                                   class="form-control" 
                                                   value="<?php echo isset($grades[$sid]) ? htmlspecialchars($grades[$sid]['remarks']) : ''; ?>"
                                                   placeholder="Add remarks...">
                                        </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Grades range: 0-100
                            </div>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-save me-2"></i>
                                Save Grades
                            </button>
                        </div>
    </form>
                </div>
            </div>
<?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 