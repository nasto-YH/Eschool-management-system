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
$page_title = 'Attendance';
$active_page = 'attendance';

// Get current weekday and time
$weekday = strtolower(date('l'));
$now = date('H:i:s');
$today = date('Y-m-d');

// Get teacher's schedule for today
$stmt = $pdo->prepare("
    SELECT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, 
           ts.start_time, ts.end_time, sl.name as room_name, sl.building, sl.floor,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND cs.schedule_date = ?
    ORDER BY ts.start_time
");
$stmt->execute([$teacher_id, $today]);
$todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Find the current lesson for this teacher
$stmt = $pdo->prepare(
    "SELECT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, 
           ts.start_time, ts.end_time, sl.name as room_name, sl.building, sl.floor,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND ts.start_time <= ? AND ts.end_time >= ?
    LIMIT 1"
);
$stmt->execute([$teacher_id, $weekday, $now, $now]);
$current_lesson = $stmt->fetch(PDO::FETCH_ASSOC);

// Get attendance statistics for the teacher - Fixed to handle all status types
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
    FROM student_attendance 
    WHERE teacher_id = ? AND date = ?
");
$stmt->execute([$teacher_id, $today]);
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get weekly attendance summary
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
    FROM student_attendance 
    WHERE teacher_id = ? AND date BETWEEN ? AND ?
");
$stmt->execute([$teacher_id, $week_start, $week_end]);
$week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_lesson) {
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

            :root {
                --primary-gradient: linear-gradient(135deg, #343a40 0%, #495057 100%);
                --success-gradient: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                --warning-gradient: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
                --danger-gradient: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);
                --info-gradient: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
                --secondary-gradient: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            }

            body {
                background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                min-height: 100vh;
            }

            /* Main Content */
            .main-content {
                background: transparent;
                min-height: 100vh;
                position: relative;
                padding: 20px;
            }
            
            /* Enhanced Card Styles */
            .card {
                border: none;
                border-radius: 6px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                backdrop-filter: blur(10px);
                background: rgba(255, 255, 255, 0.95);
                transition: all 0.3s ease;
                overflow: hidden;
            }
            
            .card:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            }
            
            .card-header {
                background: var(--primary-gradient);
                color: white;
                border-bottom: none;
                border-radius: 6px 6px 0 0 !important;
                padding: 18px 20px;
                font-weight: 600;
                font-size: 16px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            /* Statistics Cards */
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
            
            .stats-card.present {
                --gradient-start: #28a745;
                --gradient-end: #20c997;
            }
            
            .stats-card.absent {
                --gradient-start: #dc3545;
                --gradient-end: #e83e8c;
            }
            
            .stats-card.late {
                --gradient-start: #ffc107;
                --gradient-end: #fd7e14;
            }
            
            .stats-card.excused {
                --gradient-start: #17a2b8;
                --gradient-end: #6f42c1;
            }
            
            .stats-card .stats-content {
                flex: 1;
            }
            
            .stats-card .stats-icon {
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
            
            .stats-card .stats-number {
                font-size: 28px;
                font-weight: 700;
                color: #2d3748;
                line-height: 1;
                margin-bottom: 6px;
            }
            
            .stats-card .stats-label {
                font-size: 13px;
                color: #718096;
                font-weight: 600;
                margin-bottom: 6px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            /* Enhanced Table Styles */
            .table {
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                margin: 0;
            }
            
            .table thead th {
                background: var(--primary-gradient);
                color: white;
                border: none;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 1px;
                font-size: 12px;
                padding: 15px 12px;
            }
            
            .table tbody tr {
                transition: all 0.3s ease;
                border-bottom: 1px solid rgba(0,0,0,0.05);
            }
            
            .table tbody tr:hover {
                background: rgba(52, 58, 64, 0.08);
                transform: scale(1.005);
            }
            
            .table tbody td {
                padding: 12px;
                vertical-align: middle;
                border: none;
            }
            
            /* Enhanced Button Styles */
            .btn {
                border-radius: 8px;
                font-weight: 600;
                letter-spacing: 0.5px;
                text-transform: uppercase;
                font-size: 12px;
                padding: 10px 20px;
                transition: all 0.3s ease;
                border: none;
                position: relative;
                overflow: hidden;
            }
            
            .btn::before {
                content: '';
                position: absolute;
                top: 0;
                left: -100%;
                width: 100%;
                height: 100%;
                background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
                transition: left 0.5s;
            }
            
            .btn:hover::before {
                left: 100%;
            }
            
            .btn-outline-primary {
                background: var(--primary-gradient);
                color: white;
                border: 2px solid transparent;
            }
            
            .btn-outline-primary:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 15px rgba(52, 58, 64, 0.4);
            }
            
            .btn-outline-success {
                background: var(--success-gradient);
                color: white;
                border: 2px solid transparent;
            }
            
            .btn-outline-success:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 15px rgba(40, 167, 69, 0.4);
            }
            
            .btn-outline-warning {
                background: var(--warning-gradient);
                color: white;
                border: 2px solid transparent;
            }
            
            .btn-outline-warning:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 15px rgba(255, 193, 7, 0.4);
            }
            
            .btn-outline-info {
                background: var(--info-gradient);
                color: white;
                border: 2px solid transparent;
            }
            
            .btn-outline-info:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 15px rgba(23, 162, 184, 0.4);
            }
            
            /* Enhanced Badge Styles */
            .badge {
                border-radius: 15px;
                padding: 6px 12px;
                font-weight: 600;
                letter-spacing: 0.5px;
                font-size: 10px;
                text-transform: uppercase;
            }
            
            .badge.bg-primary {
                background: var(--primary-gradient) !important;
            }
            
            .badge.bg-success {
                background: var(--success-gradient) !important;
            }
            
            .badge.bg-warning {
                background: var(--warning-gradient) !important;
            }
            
            .badge.bg-secondary {
                background: var(--secondary-gradient) !important;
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
            
            /* Responsive Design */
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
                    padding: 15px;
                }
                
                .page-title {
                    font-size: 2rem;
                }
                
                .stats-card .stats-number {
                    font-size: 2rem;
                }
            }
            
            /* Animation Classes */
            .fade-in {
                animation: fadeIn 0.6s ease-in;
            }
            
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .slide-in {
                animation: slideIn 0.8s ease-out;
            }
            
            @keyframes slideIn {
                from { transform: translateX(-50px); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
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
                        <a class="nav-link active" href="attendance.php">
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
                    

                </ul>
            </div>
        </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">


                <!-- Statistics Cards Row -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card present">
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['present_count'] ?? 0; ?></div>
                                <div class="stats-label">Present Today</div>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card absent">
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['absent_count'] ?? 0; ?></div>
                                <div class="stats-label">Absent Today</div>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card late">
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['late_count'] ?? 0; ?></div>
                                <div class="stats-label">Late Today</div>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card excused">
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['excused_count'] ?? 0; ?></div>
                                <div class="stats-label">Excused Today</div>
                            </div>
                            <div class="stats-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule Overview -->
                <div class="row mb-4 slide-in">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-day me-2"></i>
                                    Today's Schedule
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($todays_schedule)): ?>
                                    <div class="text-center py-5">
                                        <div class="mb-4">
                                            <i class="fas fa-calendar-times fa-4x text-muted"></i>
                                        </div>
                                        <h4 class="text-muted mb-3">No Classes Today</h4>
                                        <p class="text-muted">You have no classes scheduled for today. Enjoy your day!</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Time</th>
                                                    <th>Class</th>
                                                    <th>Subject</th>
                                                    <th>Room</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($todays_schedule as $lesson): ?>
                                                    <?php 
                                                        $lesson_time = date('H:i', strtotime($lesson['start_time'])) . ' - ' . date('H:i', strtotime($lesson['end_time']));
                                                        $is_current = ($lesson['start_time'] <= $now && $lesson['end_time'] >= $now);
                                                        $is_past = ($lesson['end_time'] < $now);
                                                        $is_future = ($lesson['start_time'] > $now);
                                                    ?>
                                                    <tr class="<?php echo $is_current ? 'table-primary' : ''; ?>">
                                                        <td>
                                                            <strong><?php echo $lesson_time; ?></strong>
                                                            <?php if ($is_current): ?>
                                                                <br><small class="text-primary fw-bold">Current</small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <i class="fas fa-chalkboard text-primary me-2"></i>
                                                            <?php echo htmlspecialchars($lesson['class_name']); ?>
                                                        </td>
                                                        <td>
                                                            <i class="fas fa-book text-success me-2"></i>
                                                            <?php echo htmlspecialchars($lesson['subject_name']); ?>
                                                        </td>
                                                        <td>
                                                            <i class="fas fa-map-marker-alt text-info me-2"></i>
                                                            <?php echo htmlspecialchars($lesson['room_name']); ?>
                                                            <br><small class="text-muted">
                                                                <?php echo htmlspecialchars($lesson['building']); ?> - Floor <?php echo htmlspecialchars($lesson['floor']); ?>
                                                            </small>
                                                        </td>
                                                        <td>
                                                            <?php if ($is_current): ?>
                                                                <span class="badge bg-primary">
                                                                    <i class="fas fa-play me-1"></i>In Progress
                                                                </span>
                                                            <?php elseif ($is_past): ?>
                                                                <span class="badge bg-secondary">
                                                                    <i class="fas fa-check me-1"></i>Completed
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success">
                                                                    <i class="fas fa-clock me-1"></i>Upcoming
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($is_current || $is_past): ?>
                                                                <a href="attendance.php?class_id=<?php echo $lesson['class_id']; ?>&subject_id=<?php echo $lesson['subject_id']; ?>" 
                                                                   class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-clipboard-check"></i> Take Attendance
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="text-muted">Not started yet</span>
                                                            <?php endif; ?>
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

                <!-- Attendance Statistics -->
                <div class="row fade-in">
                    <div class="col-12 mb-4">
                        <h4 class="mb-3">
                            <i class="fas fa-chart-bar me-2"></i>
                            Attendance Statistics
                        </h4>
                    </div>
                    
                    <!-- Today's Statistics -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-calendar-day me-2"></i>
                                    Today's Summary
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <div class="stats-card present">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $today_stats['present_count'] ?? 0; ?></div>
                                                <div class="stats-label">Present</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card absent">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $today_stats['absent_count'] ?? 0; ?></div>
                                                <div class="stats-label">Absent</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-times-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card late">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $today_stats['late_count'] ?? 0; ?></div>
                                                <div class="stats-label">Late</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card excused">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $today_stats['excused_count'] ?? 0; ?></div>
                                                <div class="stats-label">Excused</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-file-alt"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Weekly Statistics -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-calendar-week me-2"></i>
                                    This Week's Summary
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <div class="stats-card present">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $week_stats['present_count'] ?? 0; ?></div>
                                                <div class="stats-label">Present</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card absent">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $week_stats['absent_count'] ?? 0; ?></div>
                                                <div class="stats-label">Absent</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-times-circle"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card late">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $week_stats['late_count'] ?? 0; ?></div>
                                                <div class="stats-label">Late</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stats-card excused">
                                            <div class="stats-content">
                                                <div class="stats-number"><?php echo $week_stats['excused_count'] ?? 0; ?></div>
                                                <div class="stats-label">Excused</div>
                                            </div>
                                            <div class="stats-icon">
                                                <i class="fas fa-file-alt"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    exit;
}

$class_id = $current_lesson['class_id'];
$subject_id = $current_lesson['subject_id'];
$class = ['name' => $current_lesson['class_name']];
$subjects = [['id' => $subject_id, 'name' => $current_lesson['subject_name']]];
$selected_subject = $subject_id;

// Get students in class
$stmt = $pdo->prepare(
    "SELECT s.id, s.student_id, u.first_name, u.last_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name"
);
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle attendance submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    foreach ($_POST['attendance'] as $student_id => $status) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $pdo->query("
            INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ", [$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $remarks, $_SESSION['user_id']]);
    }
    $success = 'Attendance saved successfully!';
}

// Get today's attendance if exists
$today = date('Y-m-d');
$existing = [];
$rows = $pdo->fetchAll("SELECT student_id, status, remarks FROM student_attendance WHERE class_id = ? AND teacher_id = ? AND subject_id = ? AND date = ?", [$class_id, $teacher_id, $subject_id, $today]);
foreach ($rows as $row) {
    $existing[$row['student_id']] = $row;
}

$page_title = 'Attendance';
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
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            padding: 20px 0;
            box-shadow: 5px 0 15px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.125rem 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .sidebar .nav-link:hover,

        .sidebar .nav-link {
            border-radius: 8px;
            margin: 2px 8px;
            padding: 12px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link {
            border-radius: 8px;
            margin: 2px 8px;
            padding: 12px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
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
        .attendance-row {
            transition: all 0.3s ease;
        }
        .attendance-row:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        .attendance-select {
            transition: all 0.3s ease;
        }
        .attendance-select:focus {
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        .avatar-sm {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        .card-footer {
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        .position-fixed {
            position: fixed !important;
        }
        .alert-dismissible .btn-close {
            padding: 0.75rem 1rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white mb-0">
                        <i class="fas fa-chalkboard-teacher me-2"></i>
                        Scratch E-School
                    </h4>
                    <small class="text-white-50">Teacher Panel</small>
                    <p class="text-white-50 mt-2">Welcome, <?php echo htmlspecialchars($teacher['first_name']); ?></p>
                </div>
                <ul class="nav flex-column">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Academic Management -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Academic</span>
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
                        <a class="nav-link active" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    
                    <!-- Assessment -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Assessment</span>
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
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Resources</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            <span>Course Materials</span>
                        </a>
                    </li>
                    
                    <!-- Communication -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Communication</span>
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
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Account</span>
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
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Current Lesson Info -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <i class="fas fa-chalkboard me-2"></i>
                                Current Lesson
                            </h5>
                        </div>
                        <div class="text-end">
                            <div class="h6 mb-0"><?php echo date('H:i', strtotime($current_lesson['start_time'])); ?> - <?php echo date('H:i', strtotime($current_lesson['end_time'])); ?></div>
                            <small class="opacity-75"><?php echo count($students); ?> students</small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-chalkboard text-primary me-2"></i>
                                <div>
                                    <strong>Class:</strong><br>
                                    <span class="text-primary"><?php echo htmlspecialchars($class['name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-book text-success me-2"></i>
                                <div>
                                    <strong>Subject:</strong><br>
                                    <span class="text-success"><?php echo htmlspecialchars($current_lesson['subject_name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-map-marker-alt text-info me-2"></i>
                                <div>
                                    <strong>Room:</strong><br>
                                    <span class="text-info"><?php echo htmlspecialchars($current_lesson['room_name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-clock text-warning me-2"></i>
                                <div>
                                    <strong>Time Remaining:</strong><br>
                                    <span class="text-warning" id="timeRemaining">Calculating...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">
                                <i class="fas fa-bolt me-2"></i>
                                Quick Actions
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-success" onclick="markAllPresent()">
                                    <i class="fas fa-check-circle me-1"></i> Mark All Present
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="markAllAbsent()">
                                    <i class="fas fa-times-circle me-1"></i> Mark All Absent
                                </button>
                                <button type="button" class="btn btn-outline-warning" onclick="markAllLate()">
                                    <i class="fas fa-clock me-1"></i> Mark All Late
                                </button>
                                <button type="button" class="btn btn-outline-info" onclick="clearAll()">
                                    <i class="fas fa-undo me-1"></i> Clear All
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Form -->
            <form method="post" class="card shadow-sm">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i class="fas fa-clipboard-check me-2"></i>
                            Student Attendance
                        </h6>
                        <div class="text-muted">
                            <small>Last updated: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span></small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th style="width: 120px;">Student ID</th>
                            <th>Name</th>
                                    <th style="width: 150px;">Status</th>
                                    <th style="width: 200px;">Remarks</th>
                                    <th style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                <tr class="attendance-row" data-student-id="<?php echo $sid; ?>">
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?php echo $i + 1; ?></span>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($student['student_id']); ?></code>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-2">
                                                <i class="fas fa-user-circle fa-2x text-muted"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <select name="attendance[<?php echo $sid; ?>]" class="form-select form-select-sm attendance-select" required onchange="updateRowStatus(this)">
                                    <?php $cur = $existing[$sid]['status'] ?? ''; ?>
                                            <option value="" <?php if ($cur==='') echo 'selected'; ?>>- Select -</option>
                                            <option value="present" <?php if ($cur==='present') echo 'selected'; ?>>
                                                ✅ Present
                                            </option>
                                            <option value="absent" <?php if ($cur==='absent') echo 'selected'; ?>>
                                                ❌ Absent
                                            </option>
                                            <option value="late" <?php if ($cur==='late') echo 'selected'; ?>>
                                                ⏰ Late
                                            </option>
                                            <option value="excused" <?php if ($cur==='excused') echo 'selected'; ?>>
                                                📝 Excused
                                            </option>
                                </select>
                            </td>
                            <td>
                                        <input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control form-control-sm" 
                                               placeholder="Add remarks..." 
                                               value="<?php echo htmlspecialchars($existing[$sid]['remarks'] ?? ''); ?>">
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-outline-success btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'present')" title="Mark Present">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'absent')" title="Mark Absent">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-warning btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'late')" title="Mark Late">
                                                <i class="fas fa-clock"></i>
                                            </button>
                                        </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted">Total Students: <strong><?php echo count($students); ?></strong></span>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-secondary me-2" onclick="previewAttendance()">
                                <i class="fas fa-eye me-1"></i> Preview
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Attendance
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Initialize Bootstrap components -->
    <script>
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
    
    <script>
        // Time remaining calculator
        function updateTimeRemaining() {
            const endTime = new Date('<?php echo date('Y-m-d'); ?> <?php echo $current_lesson['end_time']; ?>');
            const now = new Date();
            const diff = endTime - now;
            
            if (diff > 0) {
                const hours = Math.floor(diff / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                
                document.getElementById('timeRemaining').innerHTML = 
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            } else {
                document.getElementById('timeRemaining').innerHTML = 'Time Expired';
            }
        }
        
        // Update time every second
        setInterval(updateTimeRemaining, 1000);
        updateTimeRemaining();
        
        // Update last update time
        function updateLastUpdate() {
            const now = new Date();
            document.getElementById('lastUpdate').textContent = now.toLocaleTimeString();
        }
        setInterval(updateLastUpdate, 1000);
        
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

        // Quick action functions
        function markAllPresent() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'present';
                updateRowStatus(select);
            });
        }
        
        function markAllAbsent() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'absent';
                updateRowStatus(select);
            });
        }
        
        function markAllLate() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'late';
                updateRowStatus(select);
            });
        }
        
        function clearAll() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = '';
                updateRowStatus(select);
            });
        }
        
        // Mark individual student
        function markStudent(studentId, status) {
            const select = document.querySelector(`select[name="attendance[${studentId}]"]`);
            select.value = status;
            updateRowStatus(select);
        }
        
        // Update row status styling
        function updateRowStatus(select) {
            const row = select.closest('.attendance-row');
            row.className = 'attendance-row';
            
            switch(select.value) {
                case 'present':
                    row.classList.add('table-success');
                    break;
                case 'absent':
                    row.classList.add('table-danger');
                    break;
                case 'late':
                    row.classList.add('table-warning');
                    break;
                case 'excused':
                    row.classList.add('table-info');
                    break;
            }
        }
        
        // Preview attendance
        function previewAttendance() {
            let present = 0, absent = 0, late = 0, excused = 0, unmarked = 0;
            
            document.querySelectorAll('.attendance-select').forEach(select => {
                switch(select.value) {
                    case 'present': present++; break;
                    case 'absent': absent++; break;
                    case 'late': late++; break;
                    case 'excused': excused++; break;
                    default: unmarked++; break;
                }
            });
            
            const total = present + absent + late + excused + unmarked;
            const message = `Attendance Preview:\n` +
                          `✅ Present: ${present}\n` +
                          `❌ Absent: ${absent}\n` +
                          `⏰ Late: ${late}\n` +
                          `📝 Excused: ${excused}\n` +
                          `❓ Unmarked: ${unmarked}\n` +
                          `📊 Total: ${total}`;
            
            alert(message);
        }
        
        // Auto-save functionality (optional)
        let autoSaveTimer;
        function setupAutoSave() {
            document.querySelectorAll('.attendance-select, input[name^="remarks"]').forEach(element => {
                element.addEventListener('change', () => {
                    clearTimeout(autoSaveTimer);
                    autoSaveTimer = setTimeout(() => {
                        // Show auto-save indicator
                        const indicator = document.createElement('div');
                        indicator.className = 'alert alert-info alert-dismissible fade show position-fixed';
                        indicator.style.cssText = 'top: 20px; right: 20px; z-index: 9999;';
                        indicator.innerHTML = `
                            <i class="fas fa-save me-2"></i>Auto-saving...
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        `;
                        document.body.appendChild(indicator);
                        
                        setTimeout(() => {
                            indicator.remove();
                        }, 2000);
                    }, 2000);
                });
            });
        }
        
        // Initialize auto-save
        setupAutoSave();
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 's':
                        e.preventDefault();
                        document.querySelector('form[method="post"]').submit();
                        break;
                    case 'p':
                        e.preventDefault();
                        previewAttendance();
                        break;
                }
            }
        });
        
        // Initialize row statuses
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                updateRowStatus(select);
            });
        });
    </script>
</body>
</html> 