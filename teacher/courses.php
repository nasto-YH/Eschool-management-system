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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'Course Materials';
$active_page = 'courses';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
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
        
        /* Modern Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .dashboard-header h2 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .dashboard-header .clock {
            font-size: 1.2rem;
            font-weight: 600;
            color: rgba(255,255,255,0.9);
        }
        
        .dashboard-header .date {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.8);
        }
        .text-muted{
            font-size: 12px;
        }
        
        /* Modern Content Cards */
        .content-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }
        
        .content-card .card-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            padding: 1rem 1.5rem;
            border: none;
            font-weight: 600;
        }
        
        .content-card .card-body {
            padding: 1.5rem;
        }
        
        /* Professional Button Styles */
        .btn {
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            border: none;
        }
        
        .btn-outline-primary {
            border-color: #007bff;
            color: #007bff;
        }
        
        .btn-outline-primary:hover {
            background: #007bff;
            border-color: #007bff;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
        }
        
        .btn-outline-success {
            border-color: #28a745;
            color: #28a745;
        }
        
        .btn-outline-success:hover {
            background: #28a745;
            border-color: #28a745;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border: none;
        }
        
        .btn-outline-warning {
            border-color: #ffc107;
            color: #ffc107;
        }
        
        .btn-outline-warning:hover {
            background: #ffc107;
            border-color: #ffc107;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border: none;
        }
        
        .btn-outline-info {
            border-color: #17a2b8;
            color: #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: #17a2b8;
            border-color: #17a2b8;
        }
        
        /* Cool Compact Table Styles */
        .table {
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(44,62,80,0.07);
            margin-bottom: 0;
        }
        
        .table thead th {
            background: linear-gradient(90deg, #6c757d 0%, #495057 100%);
            color: white;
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
        
        /* Professional Badge Styles */
        .badge {
            border-radius: 4px;
            padding: 0.3em 0.6em;
            font-weight: 600;
            font-size: 0.8em;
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
        
        /* Course Materials Specific Styles */
        .card-title {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .btn-group .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        /* File type badge colors */
        .text-purple {
            color: #6f42c1 !important;
        }
        .text-orange {
            color: #fd7e14 !important;
        }
        
        /* File type badge styling */
        #fileTypeBadge {
            min-width: 140px;
            text-align: center;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        
        /* Make sure the file input and badge align properly */
        .input-group > .form-control:not(:last-child),
        .input-group > .form-select:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        
        .input-group > .input-group-text:last-child {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .spinner-container {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .file-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
            color: #6c757d;
        }
        
        .modal-content {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            padding: 0.5rem 0.75rem;
            border: 1px solid #dee2e6;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            outline: none;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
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
                        <a class="nav-link active" href="courses.php">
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

            
            <!-- PAGE CONTENT STARTS HERE -->
            <div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="fas fa-book me-2"></i>Course Materials Management</h3>
                <div>
                    <button class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                        <i class="fas fa-folder me-1"></i> Manage Chapters
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
                        <i class="fas fa-plus me-1"></i> Add New Material
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="content-card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Filter Options
                    </h5>
                </div>
                <div class="card-body">
                    <form id="filterForm" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label for="contentType" class="form-label small mb-1">Content Type</label>
                            <select class="form-select form-select-sm" id="contentType" name="content_type">
                                <option value="">All Types</option>
                                <option value="lesson">Lesson</option>
                                <option value="exercises">Exercises</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="subjectFilter" class="form-label small mb-1">Subject</label>
                            <select class="form-select form-select-sm" id="subjectFilter" name="subject_id">
                                <option value="">All Subjects</option>
                                <?php
                                $subjects = $pdo->query("
                                    SELECT DISTINCT s.id, s.name 
                                    FROM subjects s
                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                    WHERE ts.teacher_id = {$teacher['id']}
                                    ORDER BY s.name
                                ")->fetchAll();
                                
                                foreach ($subjects as $subject) {
                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="subsessionFilter" class="form-label small mb-1">Session</label>
                            <select class="form-select form-select-sm" id="subsessionFilter" name="subsession_id">
                                <option value="">All Sessions</option>
                                <?php
                                $subsessions = $pdo->query("SELECT * FROM academic_subsessions ORDER BY name")->fetchAll();
                                foreach ($subsessions as $sub) {
                                    echo "<option value='{$sub['id']}'>{$sub['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-filter me-1"></i> Apply
                            </button>
                            <button type="reset" class="btn btn-outline-secondary btn-sm ms-1" id="resetFilters">
                                <i class="fas fa-undo me-1"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Materials List -->
    <div class="row">
        <div class="col-12">
            <div id="contentList">
                <!-- Materials will be loaded here by JavaScript -->
            </div>
        </div>
    </div>
</div>

        </main>
    </div>
</div>

<!-- Add Material Modal -->
<div class="modal fade" id="addMaterialModal" tabindex="-1" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMaterialModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Add New Course Material
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addMaterialForm" enctype="multipart/form-data">
                <input type="hidden" id="material_id" name="id" value="">
                <div class="modal-body">
                    <div class="row g-3">
                        <!-- Row 1: Title -->
                        <div class="col-12">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <!-- Row 2: Subject and Session -->
                        <div class="col-md-6">
                            <label for="subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                            <select class="form-select select2" id="subject_id" name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php
                                $subjects = $pdo->query("
                                    SELECT DISTINCT s.id, s.name 
                                    FROM subjects s
                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                    WHERE ts.teacher_id = {$teacher['id']}
                                    ORDER BY s.name
                                ")->fetchAll();
                                
                                foreach ($subjects as $subject) {
                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="academic_subsession_id" class="form-label">Session <span class="text-danger">*</span></label>
                            <select class="form-select select2" id="academic_subsession_id" name="academic_subsession_id" required>
                                <option value="">Select Session</option>
                                <?php
                                $subsessions = $pdo->query("SELECT * FROM academic_subsessions ORDER BY name")->fetchAll();
                                foreach ($subsessions as $sub) {
                                    echo "<option value='{$sub['id']}'>{$sub['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <!-- Row 3: Chapter -->
                        <div class="col-md-12">
                            <label for="chapter_id" class="form-label">Chapter (Optional)</label>
                            <div class="input-group">
                                <select class="form-select" id="chapter_id" name="chapter_id" disabled>
                                    <option value="">First select a subject</option>
                                </select>
                                <button class="btn btn-outline-secondary" type="button" id="refreshChaptersBtn" title="Refresh chapters list">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                                    <i class="fas fa-edit"></i> Manage
                                </button>
                            </div>
                            <div class="form-text">Select a subject first to choose a chapter</div>
                        </div>
                        
                        <!-- Row 4: Class Selection -->
                        <div class="col-md-12">
                            <label for="class_id" class="form-label">Class (Optional)</label>
                            <select class="form-select select2" id="class_id" name="class_id">
                                <option value="">All Classes</option>
                                <?php
                                $classes = $pdo->query("
                                    SELECT c.id, c.name 
                                    FROM classes c
                                    JOIN teacher_classes tc ON c.id = tc.class_id
                                    WHERE tc.teacher_id = {$teacher['id']}
                                    ORDER BY c.name
                                ")->fetchAll();
                                
                                foreach ($classes as $class) {
                                    echo "<option value='{$class['id']}'>{$class['name']}</option>";
                                }
                                ?>
                            </select>
                            <div class="form-text">Select a specific class or leave as 'All Classes' for all classes</div>
                        </div>
                        
                        <!-- Row 5: Content Type -->
                        <div class="col-md-6">
                            <label for="content_type" class="form-label">Content Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="content_type" name="content_type" required>
                                <option value="lesson">Lesson Material</option>
                                <option value="exercises">Exercises/Assignment</option>
                            </select>
                        </div>
                        
                        <!-- Row 5: File Upload -->
                        <div class="col-12">
                            <label for="material_file" class="form-label">File <span class="text-danger">*</span> <small class="text-muted">(Max 50MB)</small></label>
                            <div class="input-group">
                                <input class="form-control" type="file" id="material_file" name="material_file" required>
                                <button class="btn btn-outline-secondary" type="button" id="clearFileBtn" style="display: none;">
                                    <i class="fas fa-times"></i>
                                </button>
                                <span class="input-group-text" id="fileTypeBadge" style="min-width: 160px;">
                                    <i class="fas fa-file"></i> No file selected
                                </span>
                            </div>
                            <div class="form-text">
                                Supported formats: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, GIF, MP3, MP4, ZIP, RAR, TXT
                            </div>
                        </div>
                        
                        <!-- Row 6: Description -->
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter a brief description of this material"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Material Modal -->
<div class="modal fade" id="viewMaterialModal" tabindex="-1" aria-labelledby="viewMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewMaterialModalLabel">
                    <i class="fas fa-file-alt me-2"></i>Material Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="materialDetails">
                <!-- Content will be loaded dynamically -->
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading material details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
                <a href="#" class="btn btn-primary" id="downloadMaterialBtn" target="_blank">
                    <i class="fas fa-download me-1"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Manage Chapters Modal -->
<div class="modal fade" id="manageChaptersModal" tabindex="-1" aria-labelledby="manageChaptersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manageChaptersModalLabel">
                    <i class="fas fa-folder me-2"></i>Manage Chapters
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Add New Chapter</h6>
                            </div>
                            <div class="card-body">
                                <form id="addChapterForm">
                                    <div class="row">
                                        <div class="col-md-5">
                                            <label for="chapter_subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                                            <select class="form-select" id="chapter_subject_id" name="subject_id" required>
                                                <option value="">Select Subject</option>
                                                <?php
                                                $subjects = $pdo->query("
                                                    SELECT DISTINCT s.id, s.name 
                                                    FROM subjects s
                                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                                    WHERE ts.teacher_id = {$teacher['id']}
                                                    ORDER BY s.name
                                                ")->fetchAll();
                                                
                                                foreach ($subjects as $subject) {
                                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="chapter_title" class="form-label">Chapter Title <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="chapter_title" name="title" required>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-plus me-1"></i> Add
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Your Chapters</h6>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="showAllChapters">
                                    <label class="form-check-label" for="showAllChapters">Show All</label>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="chaptersList" class="list-group">
                                    <!-- Chapters will be loaded here -->
                                    <div class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2">Loading chapters...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Chapter Modal -->
<div class="modal fade" id="editChapterModal" tabindex="-1" aria-labelledby="editChapterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editChapterModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Chapter
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editChapterForm">
                <input type="hidden" id="edit_chapter_id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_chapter_title" class="form-label">Chapter Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_chapter_title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_chapter_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_chapter_description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_chapter_order" class="form-label">Order</label>
                        <input type="number" class="form-control" id="edit_chapter_order" name="order" min="0" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this material? This action cannot be undone.</p>
                <p class="mb-0 fw-bold">Title: <span id="materialToDeleteTitle"></span></p>
                <input type="hidden" id="materialToDeleteId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-alt me-1"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Container -->
<div id="alertsContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1100;">
    <!-- Alerts will be inserted here -->
</div>

<!-- JavaScript Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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

<!-- Custom Scripts -->
<script src="js/courses_fixed.js"></script>
<script src="js/chapters.js"></script>

<script>
// Initialize Select2 for enhanced dropdowns
// File type icons mapping with more specific icons
const fileTypeIcons = {
    // Documents
    'pdf': 'file-pdf text-danger',
    'doc': 'file-word text-primary',
    'docx': 'file-word text-primary',
    'txt': 'file-alt text-secondary',
    'rtf': 'file-alt text-secondary',
    // Spreadsheets
    'xls': 'file-excel text-success',
    'xlsx': 'file-excel text-success',
    'csv': 'file-csv text-info',
    // Presentations
    'ppt': 'file-powerpoint text-orange',
    'pptx': 'file-powerpoint text-orange',
    // Images
    'jpg': 'file-image text-info',
    'jpeg': 'file-image text-info',
    'png': 'file-image text-info',
    'gif': 'file-image text-info',
    'svg': 'file-image text-info',
    'webp': 'file-image text-info',
    // Audio
    'mp3': 'file-audio text-purple',
    'wav': 'file-audio text-purple',
    'ogg': 'file-audio text-purple',
    'm4a': 'file-audio text-purple',
    // Video
    'mp4': 'file-video text-danger',
    'mov': 'file-video text-danger',
    'avi': 'file-video text-danger',
    'mkv': 'file-video text-danger',
    'webm': 'file-video text-danger',
    // Archives
    'zip': 'file-archive text-warning',
    'rar': 'file-archive text-warning',
    '7z': 'file-archive text-warning',
    'tar': 'file-archive text-warning',
    'gz': 'file-archive text-warning',
    // Code
    'html': 'file-code text-orange',
    'css': 'file-code text-primary',
    'js': 'file-code text-warning',
    'php': 'file-code text-primary',
    'json': 'file-code text-secondary',
    // Default
    'default': 'file text-secondary'
};

// File type display names with more specific names
const fileTypeNames = {
    // Documents
    'pdf': 'PDF Document',
    'doc': 'Word Document',
    'docx': 'Word Document',
    'txt': 'Text File',
    'rtf': 'Rich Text',
    // Spreadsheets
    'xls': 'Excel Spreadsheet',
    'xlsx': 'Excel Spreadsheet',
    'csv': 'CSV File',
    // Presentations
    'ppt': 'PowerPoint',
    'pptx': 'PowerPoint',
    // Images
    'jpg': 'JPEG Image',
    'jpeg': 'JPEG Image',
    'png': 'PNG Image',
    'gif': 'GIF Image',
    'svg': 'SVG Image',
    'webp': 'WebP Image',
    // Audio
    'mp3': 'MP3 Audio',
    'wav': 'WAV Audio',
    'ogg': 'OGG Audio',
    'm4a': 'M4A Audio',
    // Video
    'mp4': 'MP4 Video',
    'mov': 'QuickTime Video',
    'avi': 'AVI Video',
    'mkv': 'MKV Video',
    'webm': 'WebM Video',
    // Archives
    'zip': 'ZIP Archive',
    'rar': 'RAR Archive',
    '7z': '7-Zip Archive',
    'tar': 'TAR Archive',
    'gz': 'GZIP Archive',
    // Code
    'html': 'HTML File',
    'css': 'CSS File',
    'js': 'JavaScript File',
    'php': 'PHP File',
    'json': 'JSON File',
    // Default
    'default': 'File'
};

// Function to get file extension from filename
function getFileExtension(filename) {
    return filename.split('.').pop().toLowerCase();
}

// Function to update file type badge
function updateFileTypeBadge(filename) {
    const badge = $('#fileTypeBadge');
    
    if (!filename) {
        badge.html('<i class="fas fa-file me-1"></i> No file selected');
        return;
    }
    
    const ext = getFileExtension(filename);
    const iconClass = fileTypeIcons[ext] || fileTypeIcons['default'];
    const typeName = fileTypeNames[ext] || (ext ? ext.toUpperCase() + ' File' : 'File');
    
    // Update badge with file type icon and name
    badge.html(`<i class="fas ${iconClass}"></i> ${typeName}`);
    
    // Log for debugging
    console.log('File selected:', {
        filename: filename,
        extension: ext,
        iconClass: iconClass,
        typeName: typeName
    });
}

// Initialize when document is ready
$(document).ready(function() {
    // Initialize file type badge when the modal is shown
    $('#addMaterialModal').on('show.bs.modal', function() {
        const fileInput = document.getElementById('material_file');
        updateFileTypeBadge(fileInput.files[0] ? fileInput.files[0].name : '');
        toggleClearButton();
    });
    
    // Handle file input change to update file type badge
    $(document).on('change', '#material_file', function(e) {
        const file = this.files[0];
        updateFileTypeBadge(file ? file.name : '');
        toggleClearButton();
    });
    
    // Handle clear file button click
    $('#clearFileBtn').on('click', function() {
        const fileInput = $('#material_file');
        fileInput.val('');
        updateFileTypeBadge('');
        toggleClearButton();
    });
    
    // Function to toggle clear button visibility
    function toggleClearButton() {
        const fileInput = document.getElementById('material_file');
        const clearBtn = $('#clearFileBtn');
        if (fileInput.files.length > 0) {
            clearBtn.show();
        } else {
            clearBtn.hide();
        }
    }
    
    // Initialize select2 for all select2 elements
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
    } else {
        console.warn('Select2 library not loaded, using default dropdowns');
    }
    
    // When subject changes, load its chapters
    $('#subject_id').on('change', function() {
        const subjectId = $(this).val();
        loadChaptersForSubject(subjectId);
    });
    
    // Handle refresh chapters button
    $('#refreshChaptersBtn').on('click', function() {
        const subjectId = $('#subject_id').val();
        if (subjectId) {
            loadChaptersForSubject(subjectId);
        } else {
            $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
        }
    });
    
    // Initialize chapters when the modal is shown
    $('#addMaterialModal').on('shown.bs.modal', function() {
        const subjectId = $('#subject_id').val();
        if (subjectId) {
            loadChaptersForSubject(subjectId);
        } else {
            $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
        }
    });
});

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

// Real-time clock functionality
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', { 
        hour12: false,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    
    const clockElement = document.getElementById('clock');
    if (clockElement) {
        clockElement.textContent = timeString;
    }
}

// Update clock every second
setInterval(updateClock, 1000);
updateClock(); // Initial call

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