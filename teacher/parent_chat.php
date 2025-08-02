<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user has teacher role
$user_id = $_SESSION['user_id'];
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
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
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

$page_title = 'Chat with Students';

// Get chat_user parameter for auto-selection
$selected_chat_user = isset($_GET['chat_user']) ? (int)$_GET['chat_user'] : null;
$selected_chat_name = isset($_GET['chat_name']) ? $_GET['chat_name'] : '';

// Set teacher variables for JavaScript
$teacher_id = $teacher['id'];
$teacher_user_id = $teacher['user_id'];
$teacher_name = $teacher['first_name'] . ' ' . $teacher['last_name'];

// Get students that the teacher teaches
$stmt = $pdo->prepare("
    SELECT DISTINCT s.id, s.student_id, s.user_id, u.first_name, u.last_name, u.email, u.phone,
           c.name as class_name, u.profile_picture,
           (SELECT COUNT(*) FROM chat_messages cm 
            JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
            WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = s.user_id) as unread_count
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    JOIN teacher_classes tc ON tc.class_id = s.class_id
    WHERE tc.teacher_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$user_id, $user_id, $teacher['id']]);
$students = $stmt->fetchAll();

// Get recent chat rooms for this teacher
$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name, cr.created_at,
           (SELECT COUNT(*) FROM chat_messages WHERE room_id = cr.id AND is_read = 0 AND sender_id != ?) as unread_count,
           (SELECT message FROM chat_messages WHERE room_id = cr.id ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM chat_messages WHERE room_id = cr.id ORDER BY created_at DESC LIMIT 1) as last_message_time
    FROM chat_rooms cr
    JOIN chat_room_participants crp ON cr.id = crp.room_id
    WHERE crp.user_id = ? AND cr.room_type = 'student_teacher'
    ORDER BY last_message_time DESC
");
$stmt->execute([$user_id, $user_id]);
$recent_chats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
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
        
        /* Modern Content Cards */
        .content-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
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
        
        /* Chat Specific Styles */
        .chat-container {
            height: calc(100vh - 200px);
            overflow-y: auto;
        }
        .student-card {
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            border-radius: 6px;
            margin: 0.25rem 0;
        }
        .student-card:hover {
            background-color: #f8f9fa;

            transform: translateX(-2px);
        }
        .student-card.active {
            background-color: #e8f5e8;
            border-left-color: #28a745;
        }
        .unread-badge {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .chat-preview {
            color: #6c757d;
            font-size: 0.875rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .search-box {
            position: relative;
        }
        .search-box input {
            padding-left: 40px;
        }
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        /* --- Chat Design from parent_chat_window.php --- */
        #chatMessages {
            background: #f8f9fa;
            padding: 1rem;
            min-height: 350px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            overflow-y: auto;
        }
        .message {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        .message.sent {
            flex-direction: row-reverse;
        }
        .message .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            margin: 0 0.5rem;
            flex-shrink: 0;
            background: #e0e6ed;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .message .message-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .message-content {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 1rem;
            position: relative;
            font-size: 1rem;
            word-break: break-word;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }
        .message.sent .message-content {
            background: #28a745;
            color: #fff;
            border-bottom-right-radius: 0.25rem;
        }
        .message.received .message-content {
            background: #fff;
            color: #333;
            border: 1px solid #dee2e6;
            border-bottom-left-radius: 0.25rem;
        }
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.25rem;
            text-align: right;
        }
        .message.sent .message-time { text-align: right; }
        .message.received .message-time { text-align: left; }
        .file-message {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            background-color: rgba(255,255,255,0.1);
            border-radius: 0.5rem;
            margin-top: 0.5rem;
        }
        .file-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
            color: #28a745;
        }
        .file-info { flex: 1; }
        .file-name { font-weight: bold; margin-bottom: 0.25rem; }
        .file-size { font-size: 0.875rem; opacity: 0.7; }
        .emoji-picker {
            position: absolute;
            bottom: 100%;
            right: 0;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 0.5rem;
            box-shadow: 0 0.25rem 0.5rem rgba(0,0,0,0.1);
            z-index: 1000;
            display: none;
        }
        .emoji-item {
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 0.25rem;
        }
        .emoji-item:hover { background-color: #f8f9fa; }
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
                        <a class="nav-link active" href="parent_chat.php">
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

                <div class="row mt-4">
                    <!-- Students List -->
                    <div class="col-md-4 ">
                        <div class="content-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-users me-2"></i>
                                    My Students
                                </h5>
                                <span class="badge bg-primary"><?php echo count($students); ?></span>
                            </div>
                            <div class="card-body p-0">
                                <!-- Search Box -->
                                <div class="p-3 border-bottom">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" class="form-control" id="studentSearch" placeholder="Search students...">
                                    </div>
                                </div>
                                
                                <!-- Students List -->
                                <div class="chat-container" id="studentsList">
                                    <?php if (empty($students)): ?>
                                        <div class="text-center p-4">
                                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No students found</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($students as $student): ?>
                                            <div class="student-card p-3 border-bottom" data-student-id="<?php echo $student['id']; ?>" data-user-id="<?php echo $student['user_id'] ?? ''; ?>">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <?php if ($student['profile_picture']): ?>
                                                            <img src="<?php echo htmlspecialchars($student['profile_picture']); ?>" class="rounded-circle" width="40" height="40" alt="Profile">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                                                <small class="text-muted"><?php echo htmlspecialchars($student['class_name']); ?></small>
                                                            </div>
                                                            <?php if ($student['unread_count'] > 0): ?>
                                                                <span class="unread-badge"><?php echo $student['unread_count']; ?></span>
                                                            <?php endif; ?>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Window -->
                    <div class="col-md-8">
                        <div class="content-card">
                            <div class="card-header">
                                <div id="chatHeader" class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h5 class="mb-0">
                                            <i class="fas fa-comments me-2"></i>
                                            Select a student to start chatting
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div id="chatWindow" class="text-center p-5">
                                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Welcome to Chat</h5>
                                    <p class="text-muted">Select a student from the list to start a conversation</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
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

        $(document).ready(function() {
            // Auto-select user if chat_user parameter is present
            <?php if ($selected_chat_user): ?>
            console.log('Auto-selecting user:', <?php echo $selected_chat_user; ?>);
            console.log('Selected chat name:', '<?php echo $selected_chat_name; ?>');
            
            // Debug: Log all available students
            console.log('Available students:');
            $('.student-card').each(function() {
                var userId = $(this).data('user-id');
                var studentId = $(this).data('student-id');
                var studentName = $(this).find('h6').text().trim();
                console.log('- user_id:', userId, 'student_id:', studentId, 'name:', studentName);
            });
            
            // Function to auto-select student
            function autoSelectStudent() {
                var found = false;
                $('.student-card').each(function() {
                    var userId = $(this).data('user-id');
                    var studentName = $(this).find('h6').text().trim();
                    console.log('Checking student card - user_id:', userId, 'name:', studentName);
                    
                    if (userId == <?php echo $selected_chat_user; ?>) {
                        console.log('Found matching student card by user_id, clicking...');
                        $(this).click();
                        found = true;
                        return false; // Break the loop
                    }
                });
                
                // Fallback: try to find by name if user_id doesn't match
                if (!found && '<?php echo $selected_chat_name; ?>') {
                    $('.student-card').each(function() {
                        var studentName = $(this).find('h6').text().trim();
                        if (studentName.toLowerCase() === '<?php echo strtolower($selected_chat_name); ?>'.toLowerCase()) {
                            console.log('Found matching student card by name, clicking...');
                            $(this).click();
                            found = true;
                            return false; // Break the loop
                        }
                    });
                }
                
                if (!found) {
                    console.log('No matching student card found for user_id:', <?php echo $selected_chat_user; ?>);
                    // Show error message to user
                    $('#chatWindow').html(`
                        <div class="text-center p-5 text-danger">
                            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                            <h5>Student Not Found</h5>
                            <p>The selected student (<?php echo htmlspecialchars($selected_chat_name); ?>) is not available in your class list.</p>
                            <p>Please select a student from the list to start chatting.</p>
                        </div>
                    `);
                    
                    // Alternative: Try to create a direct chat link
                    console.log('Attempting to create direct chat...');
                    $.ajax({
                        url: 'api/chat_actions.php',
                        type: 'POST',
                        data: {
                            action: 'get_or_create_room',
                            student_id: null,
                            user_id: <?php echo $selected_chat_user; ?>
                        },
                        success: function(response) {
                            if (response.success && response.room_id) {
                                console.log('Direct chat created successfully');
                                loadChatMessages(response.room_id, <?php echo $selected_chat_user; ?>, '<?php echo $selected_chat_name; ?>');
                                $('#chatHeader').html(`
                                    <div class="flex-grow-1">
                                        <h5 class="mb-0">
                                            <i class="fas fa-user me-2"></i>
                                            <?php echo htmlspecialchars($selected_chat_name); ?>
                                        </h5>
                                    </div>
                                `);
                            } else {
                                console.log('Failed to create direct chat:', response.error);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.log('Error creating direct chat:', error);
                        }
                    });
                }
            }
            
            // Try immediately
            autoSelectStudent();
            
            // Also try after a short delay in case cards are still loading
            setTimeout(autoSelectStudent, 500);
            setTimeout(autoSelectStudent, 1000);
            <?php endif; ?>
            
            // Refresh unread counts every 10 seconds
            setInterval(function() {
                refreshUnreadCounts();
            }, 10000);
            
            // Student search functionality
            $('#studentSearch').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('.student-card').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Student card click handler
            $('.student-card').on('click', function() {
                $('.student-card').removeClass('active');
                $(this).addClass('active');
                var studentId = $(this).data('student-id');
                var userId = $(this).data('user-id');
                var studentName = $(this).find('h6').text();
                if (!studentId || !userId) {
                    showError('Missing student information. Please try again.');
                    return;
                }
                // Update chat header
                $('#chatHeader').html(`
                    <div class="flex-grow-1">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>
                            ${studentName}
                        </h5>
                    </div>
                `);
                // Show loading spinner in chat window
                $('#chatWindow').html('<div class="text-center p-5"><div class="spinner-border text-primary" role="status"></div><div>Loading chat...</div></div>');
                // Fetch or create chat room, then load messages
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: {
                        action: 'get_or_create_room',
                        student_id: studentId,
                        user_id: userId
                    },
                    success: function(response) {
                        if (response.success && response.room_id) {
                            loadChatMessages(response.room_id, userId, studentName);
                        } else {
                            showError(response.error || 'Failed to load chat room.');
                            $('#chatWindow').html('<div class="text-center p-5 text-danger">Failed to load chat room.</div>');
                        }
                    },
                    error: function(xhr, status, error) {
                        showError('Failed to load chat room: ' + error);
                        $('#chatWindow').html('<div class="text-center p-5 text-danger">Failed to load chat room.</div>');
                    }
                });
            });

            // Function to load chat messages and render chat UI
            function loadChatMessages(roomId, studentUserId, studentName) {
                // Render chat UI (input, messages area)
                var chatHtml = `
                    <div class="chat-messages" id="chatMessages" style="min-height:350px;overflow-y:auto;"></div>
                    <div class="chat-input p-3 border-top">
                        <form id="messageForm" enctype="multipart/form-data" class="d-flex align-items-end">
                            <input type="hidden" name="action" value="send_message">
                            <input type="hidden" name="room_id" value="${roomId}">
                            <input type="hidden" name="message_type" id="messageType" value="text">
                            <div class="flex-grow-1 me-2 position-relative">
                                <textarea class="form-control" id="messageInput" name="message" rows="1" placeholder="Type your message..." style="resize: none;"></textarea>
                                <div class="emoji-picker" id="emojiPicker">
                                    <div class="d-flex flex-wrap">
                                        <span class="emoji-item" onclick="insertEmoji('😊')">😊</span>
                                        <span class="emoji-item" onclick="insertEmoji('😂')">😂</span>
                                        <span class="emoji-item" onclick="insertEmoji('❤️')">❤️</span>
                                        <span class="emoji-item" onclick="insertEmoji('👍')">👍</span>
                                        <span class="emoji-item" onclick="insertEmoji('👎')">👎</span>
                                        <span class="emoji-item" onclick="insertEmoji('🎉')">🎉</span>
                                        <span class="emoji-item" onclick="insertEmoji('🔥')">🔥</span>
                                        <span class="emoji-item" onclick="insertEmoji('💯')">💯</span>
                                        <span class="emoji-item" onclick="insertEmoji('😎')">😎</span>
                                        <span class="emoji-item" onclick="insertEmoji('🤔')">🤔</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex">
                                <button type="button" class="btn btn-outline-secondary btn-sm mb-1 mr-1" id="emojiBtn"><i class="fas fa-smile"></i></button>
                                <button type="button" class="btn btn-outline-secondary btn-sm mb-1 mr-1" id="attachFileBtn"><i class="fas fa-paperclip"></i></button>
                                <button type="submit" class="btn btn-primary btn-sm mr-1"><i class="fas fa-paper-plane"></i></button>
                            </div>
                            <input type="file" id="fileInput" name="file" style="display:none;" accept="image/*,.pdf,.txt">
                        </form>
                    </div>
                `;
                $('#chatWindow').html(chatHtml);
                fetchMessages(roomId);
                if (window.chatRefreshInterval) clearInterval(window.chatRefreshInterval);
                window.chatRefreshInterval = setInterval(function() { fetchMessages(roomId); }, 3000);
                $('#messageForm').off('submit').on('submit', function(e) {
                    e.preventDefault();
                    sendMessage(roomId);
                });
                $('#attachFileBtn').off('click').on('click', function(e) {
                    e.preventDefault();
                    $('#fileInput').click();
                });
                $('#fileInput').off('change').on('change', function() {
                    if (this.files.length > 0) {
                        $('#messageType').val('file');
                        $('#messageInput').val('Sending file: ' + this.files[0].name);
                    }
                });
                $('#messageInput').on('input', function() {
                    $('#messageType').val('text');
                });
                // Emoji picker
                $('#emojiBtn').off('click').on('click', function(e) {
                    e.preventDefault();
                    $('#emojiPicker').toggle();
                });
                $(document).on('click', function(e) {
                    if (!$(e.target).closest('.emoji-picker, #emojiBtn').length) {
                        $('#emojiPicker').hide();
                    }
                });
                $('#messageInput').on('keydown', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendMessage(roomId);
                    }
                });
            }

            // Fetch messages for a room
            function fetchMessages(roomId) {
                var lastMessageId = $('#chatMessages .message').last().data('message-id') || 0;
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: {
                        action: 'get_messages',
                        room_id: roomId,
                        last_message_id: lastMessageId
                    },
                    success: function(response) {
                        if (response.success && response.messages) {
                            response.messages.forEach(function(message) {
                                addMessageToChat(message);
                            });
                            scrollToBottom();
                        }
                    }
                });
            }

            // Send message
            function sendMessage(roomId) {
                var message = $('#messageInput').val().trim();
                var messageType = $('#messageType').val();
                var fileInput = $('#fileInput')[0];
                if (!message && messageType === 'text') return;
                var formData = new FormData($('#messageForm')[0]);
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success && response.message) {
                            addMessageToChat(response.message);
                            $('#messageInput').val('');
                            $('#messageType').val('text');
                            $('#fileInput').val('');
                            scrollToBottom();
                        } else {
                            showError(response.error || 'Failed to send message');
                        }
                    }
                });
            }

            // Replace addMessageToChat and chat input rendering to match parent_chat_window.php
            function addMessageToChat(message) {
                if ($(`#chatMessages [data-message-id='${message.id}']`).length > 0) return;
                var isSent = message.sender_id == <?php echo $teacher['user_id']; ?>;
                var messageClass = isSent ? 'sent' : 'received';
                var avatarHtml = '';
                if (!isSent && message.profile_picture) {
                    avatarHtml = `<div class="message-avatar"><img src="${message.profile_picture}" alt="Profile"></div>`;
                } else if (!isSent) {
                    avatarHtml = `<div class="message-avatar bg-secondary"><i class="fas fa-user text-white"></i></div>`;
                } else {
                    avatarHtml = `<div class="message-avatar bg-primary"><i class="fas fa-user text-white"></i></div>`;
                }
                var contentHtml = '';
                if (message.message_type === 'text') {
                    contentHtml = `<div class="message-text">${message.message.replace(/\n/g, '<br>')}</div>`;
                } else if (message.message_type === 'file') {
                    contentHtml = `<div class="file-message"><span class="file-icon"><i class="fas fa-file"></i></span><span class="file-info"><span class="file-name"><a href="${message.file_url}" target="_blank">${message.file_url.split('/').pop()}</a></span></span></div>`;
                    if (message.message) contentHtml += `<div class="message-text mt-2">${message.message.replace(/\n/g, '<br>')}</div>`;
                }
                var timeHtml = `<div class="message-time">${message.created_at}</div>`;
                var html = `<div class="message ${messageClass}" data-message-id="${message.id}">${avatarHtml}<div class="message-content">${contentHtml}${timeHtml}</div></div>`;
                $('#chatMessages').append(html);
            }

            // Scroll chat to bottom
            function scrollToBottom() {
                var chatMessages = document.getElementById('chatMessages');
                if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
            }

            // Remove old popup logic
            window.openChatWindow = function(){};

        });

        function refreshUnreadCounts() {
            $.ajax({
                url: 'api/chat_actions.php',
                type: 'POST',
                data: { 
                    action: 'get_unread_counts'
                },
                success: function(response) {
                    if (response.success && response.unread_counts) {
                        response.unread_counts.forEach(function(item) {
                            const studentCard = $(`.student-card[data-user-id="${item.user_id}"]`);
                            const badge = studentCard.find('.unread-badge');
                            
                            if (item.unread_count > 0) {
                                if (badge.length === 0) {
                                    studentCard.find('.d-flex.justify-content-between').append(
                                        `<span class="unread-badge">${item.unread_count}</span>`
                                    );
                                } else {
                                    badge.text(item.unread_count);
                                }
                            } else {
                                badge.remove();
                            }
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to refresh unread counts:', status, error);
                }
            });
        }

        // Show success message
        function showSuccess(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message,
                timer: 3000,
                showConfirmButton: false
            });
        }

        // Show error message
        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message
            });
        }
        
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
