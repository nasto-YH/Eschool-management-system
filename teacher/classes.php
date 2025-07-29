<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Get teacher info
$stmt = $pdo->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

$classes = [];
$class_stats = [];
$total_students = 0;
$total_subjects = 0;

if ($teacher_id) {
    // Fetch classes assigned to this teacher with enhanced data
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, c.description, c.capacity, c.created_at,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.is_active = 1) as student_count,
               GROUP_CONCAT(DISTINCT sub.name SEPARATOR ', ') as subjects,
               GROUP_CONCAT(DISTINCT sub.id SEPARATOR ',') as subject_ids,
               COUNT(DISTINCT sub.id) as subject_count
        FROM teacher_classes tc
        JOIN classes c ON tc.class_id = c.id
        JOIN subjects sub ON tc.subject_id = sub.id
        WHERE tc.teacher_id = ?
        GROUP BY c.id
        ORDER BY c.name
    ");
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate overall statistics
    foreach ($classes as $class) {
        $total_students += $class['student_count'];
        $total_subjects += $class['subject_count'];
    }
    
    // Get today's schedule for these classes
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT cs.class_id, COUNT(*) as today_lessons
        FROM class_schedules cs
        WHERE cs.teacher_id = ? AND cs.schedule_date = ?
        GROUP BY cs.class_id
    ");
    $stmt->execute([$teacher_id, $today]);
    $today_schedule = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get attendance statistics for today
    $stmt = $pdo->prepare("
        SELECT sa.class_id, 
               COUNT(*) as total_attendance,
               SUM(CASE WHEN sa.status = 'present' THEN 1 ELSE 0 END) as present_count,
               SUM(CASE WHEN sa.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
               SUM(CASE WHEN sa.status = 'late' THEN 1 ELSE 0 END) as late_count
        FROM student_attendance sa
        WHERE sa.teacher_id = ? AND sa.date = ?
        GROUP BY sa.class_id
    ");
    $stmt->execute([$teacher_id, $today]);
    $attendance_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get recent activity (last 7 days)
    $week_ago = date('Y-m-d', strtotime('-7 days'));
    $stmt = $pdo->prepare("
        SELECT sa.class_id, COUNT(*) as recent_activity
        FROM student_attendance sa
        WHERE sa.teacher_id = ? AND sa.date >= ?
        GROUP BY sa.class_id
    ");
    $stmt->execute([$teacher_id, $week_ago]);
    $recent_activity = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$page_title = 'My Classes';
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
        /* Modern Sidebar Design */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        
        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }
        
        .sidebar .position-sticky {
            position: relative;
            z-index: 1;
        }
        
        /* Teacher Profile Section */
        .teacher-profile {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            margin: 20px 15px;
            border: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        
        .teacher-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, #ff6b6b, #feca57);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .teacher-name {
            font-size: 18px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }
        
        .teacher-role {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Navigation Links */
        .sidebar .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 15px 20px;
            border-radius: 12px;
            margin: 5px 15px;
            font-weight: 500;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border: 1px solid transparent;
        }
        
        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s;
        }
        
        .sidebar .nav-link:hover::before {
            left: 100%;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: rgba(255,255,255,0.3);
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, rgba(255,255,255,0.25), rgba(255,255,255,0.15));
            border-left: 4px solid #fff;
            font-weight: 600;
            transform: translateX(8px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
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
        
        /* Section Headers */
        .sidebar-heading {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            margin: 25px 15px 10px;
            padding: 8px 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            border-left: 3px solid rgba(255,255,255,0.5);
        }
        
        /* Main Content */
        .main-content {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            position: relative;
        }
        
        .main-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="%23e0e6ed" opacity="0.3"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            pointer-events: none;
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
        <!-- Modern Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <!-- Teacher Profile Section -->
                <div class="teacher-profile">
                    <div class="teacher-avatar">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="teacher-name"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></div>
                    <div class="teacher-role">Teacher</div>
                </div>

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
                        <a class="nav-link active" href="classes.php">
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
            
            <!-- Overview Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm border-0">
                        <div class="card-body">
                            <i class="fas fa-chalkboard fa-2x mb-2 text-primary"></i>
                            <h6 class="card-title">Total Classes</h6>
                            <h3 class="fw-bold text-primary"><?php echo count($classes); ?></h3>
                            <small class="text-muted">Assigned to you</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm border-0">
                        <div class="card-body">
                            <i class="fas fa-user-graduate fa-2x mb-2 text-success"></i>
                            <h6 class="card-title">Total Students</h6>
                            <h3 class="fw-bold text-success"><?php echo $total_students; ?></h3>
                            <small class="text-muted">Across all classes</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm border-0">
                        <div class="card-body">
                            <i class="fas fa-book fa-2x mb-2 text-warning"></i>
                            <h6 class="card-title">Total Subjects</h6>
                            <h3 class="fw-bold text-warning"><?php echo $total_subjects; ?></h3>
                            <small class="text-muted">You're teaching</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm border-0">
                        <div class="card-body">
                            <i class="fas fa-calendar-day fa-2x mb-2 text-info"></i>
                            <h6 class="card-title">Today's Lessons</h6>
                            <h3 class="fw-bold text-info"><?php echo array_sum($today_schedule); ?></h3>
                            <small class="text-muted">Scheduled for today</small>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($classes): ?>
                <div class="row">
                    <?php foreach ($classes as $class): ?>
                        <?php 
                            $class_id = $class['id'];
                            $today_lessons = $today_schedule[$class_id] ?? 0;
                            $attendance_data = $attendance_stats[$class_id] ?? null;
                            $recent_activity_count = $recent_activity[$class_id] ?? 0;
                            $occupancy_rate = $class['capacity'] > 0 ? round(($class['student_count'] / $class['capacity']) * 100) : 0;
                        ?>
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow-sm h-100 border-0">
                                <div class="card-header bg-gradient-primary text-white">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-0">
                                                <i class="fas fa-chalkboard me-2"></i>
                                                <?php echo htmlspecialchars($class['name']); ?>
                                            </h5>
                                            <small class="opacity-75">Created: <?php echo date('M j, Y', strtotime($class['created_at'])); ?></small>
                                        </div>
                                        <div class="text-end">
                                            <div class="h6 mb-0"><?php echo $class['student_count']; ?>/<?php echo $class['capacity']; ?></div>
                                            <small class="opacity-75">Students</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Class Description -->
                                    <div class="mb-3">
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-info-circle me-1"></i>
                                            <?php echo htmlspecialchars($class['description']); ?>
                                        </p>
                                    </div>

                                    <!-- Class Statistics -->
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-users text-primary me-2"></i>
                                                <div>
                                                    <div class="fw-bold"><?php echo $class['student_count']; ?> Students</div>
                                                    <small class="text-muted">Capacity: <?php echo $class['capacity']; ?></small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-book text-success me-2"></i>
                                                <div>
                                                    <div class="fw-bold"><?php echo $class['subject_count']; ?> Subjects</div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($class['subjects']); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Progress Bar for Occupancy -->
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="text-muted">Class Occupancy</small>
                                            <small class="text-muted"><?php echo $occupancy_rate; ?>%</small>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-<?php echo $occupancy_rate > 80 ? 'success' : ($occupancy_rate > 50 ? 'warning' : 'info'); ?>" 
                                                 role="progressbar" style="width: <?php echo $occupancy_rate; ?>%"></div>
                                        </div>
                                    </div>

                                    <!-- Today's Activity -->
                                    <?php if ($today_lessons > 0): ?>
                                        <div class="alert alert-info py-2 mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar-day me-2"></i>
                                                <div>
                                                    <strong><?php echo $today_lessons; ?> lesson(s) today</strong>
                                                    <?php if ($attendance_data): ?>
                                                        <br><small class="text-muted">
                                                            Attendance: <?php echo $attendance_data['present_count']; ?> present, 
                                                            <?php echo $attendance_data['absent_count']; ?> absent
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Recent Activity -->
                                    <?php if ($recent_activity_count > 0): ?>
                                        <div class="mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-chart-line me-1"></i>
                                                <?php echo $recent_activity_count; ?> attendance records in the last 7 days
                                            </small>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Subject Links -->
                                    <div class="mb-3">
                                        <h6 class="text-muted mb-2">
                                            <i class="fas fa-link me-1"></i>Quick Links
                                        </h6>
                                        <div class="d-flex flex-wrap gap-1">
                                    <?php
                                            $subject_ids = explode(',', $class['subject_ids']);
                                            $subject_names = explode(', ', $class['subjects']);
                                            for ($i = 0; $i < count($subject_ids); $i++):
                                            ?>
                                                <a href="attendance_history.php?class_id=<?php echo $class['id']; ?>&subject_id=<?php echo $subject_ids[$i]; ?>" 
                                                   class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-history me-1"></i>
                                                    <?php echo htmlspecialchars($subject_names[$i]); ?>
                                        </a>
                                            <?php endfor; ?>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                                                            <div class="d-grid gap-2">
                                        <div class="btn-group" role="group">
                                            <a href="view_class_students.php?class_id=<?php echo $class['id']; ?>&class_name=<?php echo urlencode($class['name']); ?>" 
                                               class="btn btn-outline-primary">
                                                <i class="fas fa-users me-1"></i> Students
                                            </a>
                                            <a href="grades.php?class_id=<?php echo $class['id']; ?>" 
                                               class="btn btn-outline-warning">
                                                <i class="fas fa-graduation-cap me-1"></i> Grades
                                        </a>
                                            <a href="parent_chat.php?class_id=<?php echo $class['id']; ?>" 
                                               class="btn btn-outline-info">
                                                <i class="fas fa-comments me-1"></i> Chat
                                        </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                
            <?php else: ?>
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center py-5">
                                <div class="mb-4">
                                    <i class="fas fa-chalkboard fa-4x text-muted"></i>
                                </div>
                                <h4 class="text-muted mb-3">No Classes Assigned</h4>
                                <p class="text-muted mb-4">
                                    You don't have any classes assigned to you yet. Please contact the administrator to get your class assignments.
                                </p>
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="index.php" class="btn btn-primary">
                                        <i class="fas fa-home me-1"></i> Go to Dashboard
                                    </a>
                                    <a href="tickets.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-ticket-alt me-1"></i> Request Assignment
                                    </a>
                                </div>
                      </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions Panel -->
            <?php if ($classes): ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">
                                    <i class="fas fa-bolt me-2"></i>Quick Actions
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <a href="attendance.php" class="btn btn-outline-success w-100">
                                            <i class="fas fa-clipboard-check me-2"></i>Take Attendance
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="grades.php" class="btn btn-outline-warning w-100">
                                            <i class="fas fa-graduation-cap me-2"></i>Manage Grades
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="parent_chat.php" class="btn btn-outline-info w-100">
                                            <i class="fas fa-comments me-2"></i>Parent Chat
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <a href="courses.php" class="btn btn-outline-primary w-100">
                                            <i class="fas fa-book me-2"></i>Course Materials
                                        </a>
                                    </div>
                                </div>
                      </div>
                    </div>
                  </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Floating Action Button -->
<div class="fab" onclick="scrollToTop()" title="Scroll to Top">
    <i class="fas fa-arrow-up"></i>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                const searchInput = document.getElementById('studentSearch');
                if (searchInput) {
                    searchInput.focus();
                }
            }
            
            // Escape to close modal
            if (e.key === 'Escape') {
                const modal = document.getElementById('studentsModal');
                if (modal && modal.classList.contains('show')) {
                    const closeBtn = modal.querySelector('.btn-close');
                    if (closeBtn) {
                        closeBtn.click();
                    }
                }
            }
        });

        // Add smooth scrolling for better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scroll to top when clicking on class cards
            document.querySelectorAll('.card').forEach(card => {
                card.addEventListener('click', function(e) {
                    if (!e.target.closest('a') && !e.target.closest('button')) {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            });

            // Add loading animation for buttons
            document.querySelectorAll('.btn').forEach(btn => {
        btn.addEventListener('click', function() {
                    if (!this.classList.contains('disabled')) {
                        this.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            this.style.transform = '';
                        }, 150);
                    }
                });
        });
    });

        // Auto-refresh functionality (optional)
        let autoRefreshTimer;
        function setupAutoRefresh() {
            // Refresh page every 5 minutes if user is active
            autoRefreshTimer = setInterval(() => {
                if (!document.hidden) {
                    location.reload();
                }
            }, 5 * 60 * 1000);
        }

        // Start auto-refresh when page loads
        setupAutoRefresh();
        
        // Scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
        
        // Show/hide floating action button based on scroll
        window.addEventListener('scroll', function() {
            const fab = document.querySelector('.fab');
            if (window.scrollY > 300) {
                fab.style.display = 'flex';
            } else {
                fab.style.display = 'none';
            }
        });
        
        // Initialize floating action button
        document.addEventListener('DOMContentLoaded', function() {
            const fab = document.querySelector('.fab');
            fab.style.display = 'none';
        });
        
        // Add smooth animations for cards
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all cards
        document.querySelectorAll('.card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });
        
        // Add particle effect to sidebar
        function createParticle() {
            const particle = document.createElement('div');
            particle.style.position = 'absolute';
            particle.style.width = '2px';
            particle.style.height = '2px';
            particle.style.background = 'rgba(255,255,255,0.5)';
            particle.style.borderRadius = '50%';
            particle.style.pointerEvents = 'none';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.top = '100%';
            particle.style.animation = 'float 3s linear infinite';
            
            document.querySelector('.sidebar').appendChild(particle);
            
            setTimeout(() => {
                particle.remove();
            }, 3000);
        }
        
        // Create particles periodically
        setInterval(createParticle, 2000);
        
        // Add CSS animation for particles
        const style = document.createElement('style');
        style.textContent = `
            @keyframes float {
                0% {
                    transform: translateY(0) rotate(0deg);
                    opacity: 1;
                }
                100% {
                    transform: translateY(-100vh) rotate(360deg);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html> 