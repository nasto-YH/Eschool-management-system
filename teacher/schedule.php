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

$page_title = 'My Schedule';
$active_page = 'schedule';

// --- PAGE-SPECIFIC LOGIC ---
// Get teacher's schedule for the current week
// Calculate week start (Monday) and end (Sunday) for current week
$today_date = new DateTime();
$week_start = clone $today_date;
$week_start->modify('monday this week');
$week_end = clone $week_start;
$week_end->modify('sunday this week');

$stmt = $pdo->prepare("
    SELECT DISTINCT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
      AND cs.schedule_date >= ? AND cs.schedule_date <= ?
    ORDER BY cs.schedule_date, ts.start_time
");
$stmt->execute([$teacher['id'], $week_start->format('Y-m-d'), $week_end->format('Y-m-d')]);
$schedule_data = $stmt->fetchAll();

// Organize schedule by day
$schedule_by_day = [];
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
$day_names = [
    'monday' => 'Monday',
    'tuesday' => 'Tuesday', 
    'wednesday' => 'Wednesday',
    'thursday' => 'Thursday',
    'friday' => 'Friday',
    'saturday' => 'Saturday',
    'sunday' => 'Sunday'
];

foreach ($days as $day) {
    $schedule_by_day[$day] = array_filter($schedule_data, function($item) use ($day) {
        return $item['day_of_week'] === $day;
    });
}

// Get today's schedule
$today = strtolower(date('l'));
$today_schedule = $schedule_by_day[$today] ?? [];

// Get upcoming classes (next 7 days)
// Upcoming Classes: next 7 days (excluding today)
$next_7_start = (clone $today_date)->modify('+1 day')->format('Y-m-d');
$next_7_end = (clone $today_date)->modify('+7 days')->format('Y-m-d');

$stmt = $pdo->prepare("
    SELECT DISTINCT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
      AND cs.schedule_date >= ? AND cs.schedule_date <= ?
    ORDER BY cs.schedule_date, ts.start_time
    LIMIT 10
");
$stmt->execute([$teacher['id'], $next_7_start, $next_7_end]);
$upcoming_classes = $stmt->fetchAll();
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
        
        /* Schedule-specific styles */
        .bg-gradient-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
        }
        .hover-lift {
            transition: all 0.3s ease;
        }
        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
        }
        .table td {
            vertical-align: middle;
        }
        .schedule-cell {
            min-height: 80px;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .schedule-cell:hover {
            background-color: #f8f9fa;
            transform: scale(1.02);
        }
        .schedule-cell.has-class {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
        }
        .schedule-cell.has-class:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
            transform: scale(1.05);
        }
        .bg-gradient-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
        }
        .schedule-item {
            transition: all 0.3s ease;
            border-radius: 8px;
            border: 2px solid #28a745 !important;
        }
        .schedule-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(40, 167, 69, 0.3);
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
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
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="schedule.php">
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
            <!-- Today's Schedule -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-gradient-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-day me-2"></i>
                            Today's Schedule
                        </h5>
                        <div class="text-end">
                            <div class="h6 mb-0"><?php echo date('l, F j, Y'); ?></div>
                            <small class="opacity-75"><?php echo count($today_schedule); ?> classes today</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($today_schedule)): ?>
                        <div class="text-center py-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 80px; height: 80px;">
                                <i class="fas fa-calendar-times fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted mb-2">No Classes Today</h5>
                            <p class="text-muted mb-0">Enjoy your day off! 🎉</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($today_schedule as $class): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card h-100 border-0 shadow-sm hover-lift">
                                        <div class="card-header bg-success text-white py-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0 fw-bold">
                                                    <i class="fas fa-chalkboard me-2"></i>
                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                </h6>
                                                <span class="badge bg-light text-success fw-bold">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                                    <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="card-body p-3">
                                            <div class="mb-3">
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-book text-primary me-2"></i>
                                                    <strong class="text-primary"><?php echo htmlspecialchars($class['subject_name']); ?></strong>
                                                </div>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-map-marker-alt text-info me-2"></i>
                                                    <span><?php echo htmlspecialchars($class['salle_name']); ?> 
                                                    (<?php echo htmlspecialchars($class['building']); ?> - Floor <?php echo htmlspecialchars($class['floor']); ?>)</span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-users text-warning me-2"></i>
                                                    <span>Capacity: <?php echo $class['capacity']; ?> | 
                                                    Type: <?php echo ucfirst(str_replace('_', ' ', $class['room_type'])); ?></span>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-hashtag text-secondary me-2"></i>
                                                    <span class="text-muted"><?php echo htmlspecialchars($class['subject_code']); ?></span>
                                                </div>
                                            </div>
                                            <div class="d-grid gap-2">
                                                <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-success btn-sm">
                                                    <i class="fas fa-clipboard-check me-1"></i> Take Attendance
                                                </a>
                                                <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye me-1"></i> View Class Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Weekly Schedule -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-gradient-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-week me-2"></i>Weekly Schedule
                        </h5>
                        <div class="text-end">
                            <div class="h6 mb-0">Week of <?php echo $week_start->format('M j'); ?> - <?php echo $week_end->format('M j, Y'); ?></div>
                            <small class="opacity-75"><?php echo count($schedule_data); ?> total classes this week</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($schedule_data)): ?>
                        <div class="text-center py-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 80px; height: 80px;">
                                <i class="fas fa-calendar-alt fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted mb-2">No Schedule Found</h5>
                            <p class="text-muted mb-0">Your teaching schedule hasn't been set up yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="text-center" style="width: 120px;">
                                            <i class="fas fa-clock me-1"></i>Time
                                        </th>
                                        <?php foreach ($days as $day): ?>
                                            <th class="text-center <?php echo $day === $today ? 'bg-primary' : ''; ?>">
                                                <div class="fw-bold"><?php echo $day_names[$day]; ?></div>
                                                <?php if ($day === $today): ?>
                                                    <small class="badge bg-warning text-dark">Today</small>
                                                <?php endif; ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get unique time slots
                                    $time_slots = [];
                                    foreach ($schedule_data as $item) {
                                        $time_key = $item['start_time'] . '-' . $item['end_time'];
                                        if (!in_array($time_key, $time_slots)) {
                                            $time_slots[] = $time_key;
                                        }
                                    }
                                    sort($time_slots);
                                    ?>
                                    
                                    <?php foreach ($time_slots as $time_slot): ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <?php 
                                                $times = explode('-', $time_slot);
                                                echo date('H:i', strtotime($times[0])) . ' - ' . date('H:i', strtotime($times[1]));
                                                ?>
                                            </td>
                                            <?php foreach ($days as $day): ?>
                                                <td class="text-center">
                                                    <?php
                                                    $day_classes = array_filter($schedule_data, function($item) use ($day, $time_slot) {
                                                        return $item['day_of_week'] === $day && 
                                                               $item['start_time'] . '-' . $item['end_time'] === $time_slot;
                                                    });
                                                    ?>
                                                    <?php if (!empty($day_classes)): ?>
                                                        <?php foreach ($day_classes as $class): ?>
                                                            <div class="schedule-item mb-2 p-2 border rounded" 
                                                                 style="background-color: #e8f5e8; border-color: #28a745 !important;">
                                                                <small class="fw-bold d-block">
                                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                                </small>
                                                                <small class="text-muted d-block">
    <?php echo htmlspecialchars($class['subject_name']); ?>
</small>
<small class="text-muted d-block">
    <?php echo date('d-m-Y', strtotime($class['schedule_date'])); ?>
</small>
                                                                <small class="text-muted d-block">
                                                                    <?php echo htmlspecialchars($class['salle_name']); ?> 
                                                                    (<?php echo htmlspecialchars($class['building']); ?> - Floor <?php echo htmlspecialchars($class['floor']); ?>)
                                                                </small>
                                                                <small class="text-muted d-block">
                                                                    Capacity: <?php echo $class['capacity']; ?> | <?php echo ucfirst(str_replace('_', ' ', $class['room_type'])); ?>
                                                                </small>
                                                                <div class="mt-1">
                                                                    <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                                       class="btn btn-sm btn-outline-primary btn-sm">
                                                                        <i class="fas fa-eye"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Classes -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-gradient-warning text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Upcoming Classes
                        </h5>
                        <div class="text-end">
                            <div class="h6 mb-0">Next 7 Days</div>
                            <small class="opacity-75"><?php echo count($upcoming_classes); ?> upcoming classes</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($upcoming_classes)): ?>
                        <div class="text-center py-4">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 60px; height: 60px;">
                                <i class="fas fa-calendar-check fa-lg text-muted"></i>
                            </div>
                            <h6 class="text-muted mb-2">No Upcoming Classes</h6>
                            <p class="text-muted mb-0">You have no classes scheduled for the next 7 days.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th><i class="fas fa-calendar me-1"></i>Date & Time</th>
                                        <th><i class="fas fa-chalkboard me-1"></i>Class</th>
                                        <th><i class="fas fa-book me-1"></i>Subject</th>
                                        <th><i class="fas fa-map-marker-alt me-1"></i>Room</th>
                                        <th class="text-center"><i class="fas fa-cogs me-1"></i>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_classes as $class): ?>
                                        <tr class="hover-lift">
                                            <td>
                                                <div class="fw-bold">
                                                    <i class="fas fa-calendar-day text-primary me-1"></i>
                                                    <?php echo date('d-m-Y', strtotime($class['schedule_date'])); ?>
                                                </div>
                                                <div class="text-muted">
                                                    <i class="fas fa-clock text-info me-1"></i>
                                                    <?php echo date('H:i', strtotime($class['start_time'])) . ' - ' . date('H:i', strtotime($class['end_time'])); ?>
                                                </div>
                                                <?php if ($class['day_of_week'] === $today): ?>
                                                    <span class="badge bg-warning text-dark mt-1">
                                                        <i class="fas fa-star me-1"></i>Today
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-success">
                                                    <i class="fas fa-chalkboard me-1"></i>
                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold">
                                                    <?php echo htmlspecialchars($class['subject_name']); ?>
                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-hashtag me-1"></i>
                                                    <?php echo htmlspecialchars($class['subject_code']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map-marker-alt text-info me-2"></i>
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($class['salle_name']); ?></div>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($class['building']); ?> - Floor <?php echo htmlspecialchars($class['floor']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="View Class Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                       class="btn btn-sm btn-outline-success" title="Take Attendance">
                                                        <i class="fas fa-clipboard-check"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>



<?php require_once 'includes/footer.php'; ?> 