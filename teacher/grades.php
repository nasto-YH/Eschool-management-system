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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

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
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            border-bottom: none;
            border-radius: 4px 4px 0 0 !important;
            padding: 15px 18px;
        }
        
        /* Enhanced Button Styles */
        .btn {
            border-radius: 4px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 20px;
        }
        
        .btn-outline-primary {
            border-color: #495057;
            color: #495057;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #343a40 0%, #495057 100%);
            border-color: transparent;
            transform: translateY(-1px);
        }
        
        .btn-outline-success {
            border-color: #28a745;
            color: #28a745;
        }
        
        .btn-outline-success:hover {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-color: transparent;
            transform: translateY(-1px);
        }
        
        .btn-outline-warning {
            border-color: #ffc107;
            color: #ffc107;
        }
        
        .btn-outline-warning:hover {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border-color: transparent;
            transform: translateY(-1px);
        }
        
        .btn-outline-info {
            border-color: #17a2b8;
            color: #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border-color: transparent;
            transform: translateY(-1px);
        }
        
        /* Cool Compact Table Styles */
        .table {
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(44,62,80,0.07);
            margin-bottom: 0;
        }
        
        .table thead th {

            border: none;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
            vertical-align: middle;
        }
        
        .table tbody tr {
            transition: background 0.15s ease;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .table tbody td {
            padding: 0.4rem 0.75rem;
            font-size: 0.9rem;
            vertical-align: middle;
            border-top: 1px solid #f1f3f4;
        }
        
        .badge-id {
            background: #6c757d;
            color: #fff;
            font-size: 0.75em;
            border-radius: 12px;
            padding: 0.2em 0.7em;
            font-weight: 600;
            display: inline-block;
        }
        
        .name-icon {
            color: #1976d2;
            margin-right: 0.3em;
            font-size: 0.9em;
        }
        
        .grade-input, .remarks-input {
            font-size: 0.9em;
            padding: 0.3em 0.5em;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            transition: border-color 0.15s ease;
        }
        
        .grade-input {
            width: 70px;
            text-align: center;
            font-weight: 600;
        }
        
        .remarks-input {
            width: 100%;
            min-width: 120px;
        }
        
        .grade-input:focus, .remarks-input:focus {
            border-color: #1976d2;
            box-shadow: 0 0 0 0.2rem rgba(25, 118, 210, 0.25);
            outline: none;
        }
        
        .save-btn {
            padding: 0.5em 1.2em;
            font-size: 0.9em;
            border-radius: 4px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5em;
            transition: all 0.2s ease;
        }
        
        .save-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        /* Enhanced Progress Bar */
        .progress {
            height: 8px;
            border-radius: 8px;
            background: rgba(52, 58, 64, 0.1);
            overflow: hidden;
        }
        
        .progress-bar {
            border-radius: 8px;
            background: linear-gradient(90deg, #495057 0%, #6c757d 100%);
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
            border-radius: 8px;
            border: none;
            backdrop-filter: blur(10px);
        }
        
        .alert-info {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(111, 66, 193, 0.1));
            color: #17a2b8;
        }

        /* Modern Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            border-radius: 8px;
            padding: 25px;
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .dashboard-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: white;
        }
        
        .dashboard-subtitle {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
        }
        
        .current-time {
            font-size: 1.2rem;
            font-weight: 600;
            color: #3498db;
            margin-bottom: 4px;
        }
        
        .current-date {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Modern Statistics Cards */
        .stats-card {
            background: white;
    border-radius: 6px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
    height: 140px;
    display: flex
;
    align-items: center;
        }
        
        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }
        
        .primary-gradient {
            --gradient-start: #343a40;
            --gradient-end: #495057;
        }
        
        .success-gradient {
            --gradient-start: #28a745;
            --gradient-end: #20c997;
        }
        
        .warning-gradient {
            --gradient-start: #ffc107;
            --gradient-end: #fd7e14;
        }
        
        .info-gradient {
            --gradient-start: #17a2b8;
            --gradient-end: #6f42c1;
        }
        
        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            margin-right: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            flex-shrink: 0;
        }
        
        .stats-content {
            flex: 1;
        }
        
        .stats-number {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            line-height: 1;
            margin-bottom: 6px;
        }
        
        .stats-label {
            font-size: 13px;
            color: #718096;
            font-weight: 600;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Enhanced Badge Styles */
        .badge {
            border-radius: 15px;
            padding: 6px 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            font-size: 10px;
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
                <div class="header-info d-flex align-items-center">
                    <a href="parent_chat.php" class="text-white text-decoration-none me-3 position-relative">
                        <div class="notification-icon">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_messages > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 0.2em 0.5em;">
                                    <?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-link text-white text-decoration-none dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="min-width: 240px; border: none; border-radius: 10px; overflow: hidden;" aria-labelledby="userDropdown">
                            <li>
                                <div class="px-4 py-3 border-bottom">
                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($teacher['email']); ?></small>
                                </div>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="profile.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-user fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">My Profile</span>
                                        <small class="text-muted">View your personal info</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="parent_chat.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-comments fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Parent Chat</span>
                                        <small class="text-muted">Message with parents</small>
                                    </div>
                                    <?php if ($unread_messages > 0): ?>
                                        <span class="ms-auto badge bg-danger rounded-pill"><?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="../logout.php">
                                    <div class="icon-circle bg-light text-danger me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-sign-out-alt fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Logout</span>
                                        <small class="text-muted">Sign out of your account</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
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
                        <a class="nav-link active" href="grades.php">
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
                    

                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">


            <!-- Statistics Cards Row -->
            <div class="row mb-4 mt-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stats-card primary-gradient">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($students); ?></div>
                            <div class="stats-label">Students</div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stats-card success-gradient">
                        <div class="stats-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($class_options); ?></div>
                            <div class="stats-label">Classes</div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stats-card warning-gradient">
                        <div class="stats-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($subject_options); ?></div>
                            <div class="stats-label">Subjects</div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="stats-card info-gradient">
                        <div class="stats-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($exam_types); ?></div>
                            <div class="stats-label">Exam Types</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Filter Section -->
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-filter me-2"></i>
                    My Exams
                </h6>
            </div>
            <div class="card-body">
                <form method="get" class="row g-2">
            <div class="col-md-3">
                        <label for="class_id" class="form-label fw-bold small">
                            <i class="fas fa-chalkboard me-1"></i>Class
                        </label>
                        <select name="class_id" id="class_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                    <option value="">Select Class</option>
                    <?php foreach ($class_options as $cid => $cname): ?>
                        <option value="<?php echo $cid; ?>" <?php if ($class_id == $cid) echo 'selected'; ?>><?php echo htmlspecialchars($cname); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                        <label for="subject_id" class="form-label fw-bold small">
                            <i class="fas fa-book me-1"></i>Subject
                        </label>
                        <select name="subject_id" id="subject_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                    <option value="">Select Subject</option>
                    <?php if ($class_id && isset($subject_options[$class_id])): ?>
                        <?php foreach ($subject_options[$class_id] as $sid => $sname): ?>
                            <option value="<?php echo $sid; ?>" <?php if ($subject_id == $sid) echo 'selected'; ?>><?php echo htmlspecialchars($sname); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                        <label for="exam_type_id" class="form-label fw-bold small">
                            <i class="fas fa-file-alt me-1"></i>Exam Type
                        </label>
                        <select name="exam_type_id" id="exam_type_id" class="form-select form-select-sm" required onchange="this.form.submit()">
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
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-clipboard-list me-2"></i>
                        My Exams
                    </h6>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-secondary me-2">
                            <i class="fas fa-filter me-1"></i>
                            <?php echo count($teacher_exams); ?> exams
                        </span>
                        <button class="btn btn-sm btn-outline-secondary" onclick="toggleView()">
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
                    <div id="cardView" class="row g-2">
                        <?php foreach ($teacher_exams as $index => $exam): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm <?php if ($selected_exam_id == $exam['id']) echo 'border-primary border-2'; ?>">
                                    <div class="card-header bg-light border-0 py-2">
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
                                    <div class="card-body py-3">
                                        <h6 class="card-title text-primary fw-bold mb-2">
                                            <i class="fas fa-file-alt me-2"></i>
                                            <?php echo htmlspecialchars($exam['title']); ?>
                                        </h6>
                                        
                                        <div class="mb-2">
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
                                <thead>
                    <tr>
                                        <th class="text-center" style="width: 50px;">#</th>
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
                                        <th class="text-center" style="width: 50px;">
                                            <i class="fas fa-hashtag"></i>
                                        </th>
                                        <th>
                                            <i class="fas fa-id-card me-1"></i>Student ID
                                        </th>
                                        <th>
                                            <i class="fas fa-user me-1"></i>Name
                                        </th>
                                        <th style="width: 120px;">
                                            <i class="fas fa-star me-1"></i>Grade
                                        </th>
                                        <th>
                                            <i class="fas fa-comment me-1"></i>Remarks
                                        </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                    <tr>
                                        <td class="text-center fw-bold text-muted">
                                            <?php echo $i + 1; ?>
                                        </td>
                                        <td>
                                            <span class="badge-id">
                                                <i class="fas fa-id-card me-1"></i>
                                                <?php echo htmlspecialchars($student['student_id']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary">
                                                <i class="fas fa-user name-icon"></i>
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   name="grades[<?php echo $sid; ?>]" 
                                                   class="grade-input" 
                                                   min="0" 
                                                   max="20" 
                                                   step="0.25"
                                                   value="<?php echo isset($grades[$sid]) ? (float)$grades[$sid]['marks_obtained'] : ''; ?>" 
                                                   required>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="remarks[<?php echo $sid; ?>]" 
                                                   class="remarks-input" 
                                                   value="<?php echo isset($grades[$sid]) ? htmlspecialchars($grades[$sid]['remarks']) : ''; ?>"
                                                   placeholder="Add remarks...">
                                        </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted small">
                                <i class="fas fa-info-circle me-1"></i>
                                Grades range: 0-20 (decimals allowed, e.g., 15.5)
                            </div>
                            <button type="submit" class="btn btn-success save-btn">
                                <i class="fas fa-save"></i>
                                Save Grades
                            </button>
                        </div>
    </form>
                </div>
            </div>
<?php endif; ?>
    </div>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Initialize Bootstrap components -->
    <script>
        // Update clock function
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: false, 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }

        // Update clock every second
        setInterval(updateClock, 1000);

        // Initialize all Bootstrap dropdowns
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Initialize popovers
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });
    </script>
</body>
</html> 