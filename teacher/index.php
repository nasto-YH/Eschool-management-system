<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

$class_count = 0;
$student_count = 0;
$upcoming_lessons = 0;
$unread_messages = 0;
$todays_schedule = [];
$recent_messages = [];

if ($teacher_id) {
    // Count classes assigned to this teacher
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT class_id) as cnt FROM teacher_classes WHERE teacher_id = ?');
    $stmt->execute([$teacher_id]);
    $class_count = $stmt->fetchColumn();

    // Count unique students in teacher's classes
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT s.id) as cnt FROM teacher_classes tc JOIN students s ON tc.class_id = s.class_id WHERE tc.teacher_id = ? AND s.is_active = 1');
    $stmt->execute([$teacher_id]);
    $student_count = $stmt->fetchColumn();

    // Count today's lessons (class_schedules)
    $weekday = strtolower(date('l'));
    $today = date('Y-m-d');
    $stmt = $conn->prepare('SELECT COUNT(*) as cnt FROM class_schedules cs JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ?');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $upcoming_lessons = $stmt->fetchColumn();

    // Get today's schedule details
    $stmt = $conn->prepare('SELECT cs.*, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN subjects s ON cs.subject_id = s.id JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ? ORDER BY ts.start_time');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count unread messages (as chat participant)
    $stmt = $conn->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();

    // Get recent messages (last 3)
    $stmt = $conn->prepare('SELECT cm.*, u.first_name, u.last_name FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id JOIN users u ON cm.sender_id = u.id WHERE crp.user_id = ? AND cm.sender_id != ? ORDER BY cm.created_at DESC LIMIT 3');
    $stmt->execute([$user_id, $user_id]);
    $recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$page_title = 'Dashboard';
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
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.125rem 0.5rem;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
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
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        .btn {
            border-radius: 0.375rem;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75em;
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
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="chat.php">
                            <i class="fas fa-comments"></i>
                            Chat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            Parent Chat
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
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
            <div class="row mb-4">
                <!-- Quick Stats -->
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x mb-2 text-primary"></i>
                            <h6 class="card-title">My Classes</h6>
                            <h3 class="fw-bold"><?php echo $class_count; ?></h3>
                            <small class="text-muted">Active</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-user-graduate fa-2x mb-2 text-success"></i>
                            <h6 class="card-title">Total Students</h6>
                            <h3 class="fw-bold"><?php echo $student_count; ?></h3>
                            <small class="text-muted">Enrolled</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-calendar-alt fa-2x mb-2 text-warning"></i>
                            <h6 class="card-title">Upcoming Lessons</h6>
                            <h3 class="fw-bold"><?php echo $upcoming_lessons; ?></h3>
                            <small class="text-muted">Today</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-envelope fa-2x mb-2 text-info"></i>
                            <h6 class="card-title">New Messages</h6>
                            <h3 class="fw-bold"><?php echo $unread_messages; ?></h3>
                            <small class="text-muted">Unread</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <!-- Today's Schedule -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-calendar-day me-2"></i> Today's Schedule
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php if ($todays_schedule): ?>
                                    <?php foreach ($todays_schedule as $lesson): ?>
                                        <li class="list-group-item">
                                            <?php echo htmlspecialchars($lesson['start_time'] . ' - ' . $lesson['end_time'] . ': ' . $lesson['subject_name'] . ' (' . $lesson['class_name'] . ')'); ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="list-group-item text-muted">No lessons scheduled for today.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <!-- Recent Messages -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-info text-white">
                            <i class="fas fa-comments me-2"></i> Recent Messages
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php if ($recent_messages): ?>
                                    <?php foreach ($recent_messages as $msg): ?>
                                        <li class="list-group-item"><strong><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?>:</strong> <?php echo htmlspecialchars($msg['message']); ?></li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="list-group-item text-muted">No recent messages.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <!-- Profile Summary -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-secondary text-white">
                            <i class="fas fa-user me-2"></i> Profile Summary
                        </div>
                        <div class="card-body">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                            <p><strong>Username:</strong> <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($teacher['email']); ?></p>
                            <p><strong>Role:</strong> Teacher</p>
                            <!-- <a href="#" class="btn btn-sm btn-outline-secondary">Edit Profile</a> -->
                        </div>
                    </div>
                </div>
                <!-- Dashboard Overview -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-info-circle me-2"></i> Dashboard Overview
                        </div>
                        <div class="card-body">
                            <p>Welcome to your teacher dashboard. Here you can manage your classes, attendance, grades, tickets, and chat with parents.</p>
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