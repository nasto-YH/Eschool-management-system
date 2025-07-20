<?php
session_start();
require_once '../config/database.php';
$conn = getConnection();

// Redirect if not logged in or not a teacher
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// Get teacher id from user id
$stmt = $conn->prepare('SELECT id FROM teachers WHERE user_id = ?');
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
    $stmt = $conn->prepare('SELECT COUNT(*) as cnt FROM class_schedules cs JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ?');
    $stmt->execute([$teacher_id, $weekday]);
    $upcoming_lessons = $stmt->fetchColumn();

    // Get today's schedule details
    $stmt = $conn->prepare('SELECT cs.*, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN subjects s ON cs.subject_id = s.id JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? ORDER BY ts.start_time');
    $stmt->execute([$teacher_id, $weekday]);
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Scratch E-School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 240px; background: #343a40; color: #fff; padding-top: 60px; z-index: 1000; }
        .sidebar .nav-link { color: #fff; font-size: 1.1rem; padding: 15px 25px; border-radius: 0 30px 30px 0; margin-bottom: 5px; transition: background 0.2s; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #495057; color: #ffc107; }
        .sidebar .sidebar-header { position: absolute; top: 0; left: 0; width: 100%; height: 60px; background: #23272b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; font-weight: bold; border-bottom: 1px solid #444; }
        .main-content { margin-left: 240px; padding: 40px 30px; }
        @media (max-width: 991.98px) { .sidebar { width: 100%; height: auto; position: relative; padding-top: 0; } .main-content { margin-left: 0; padding: 20px 10px; } }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="sidebar-header">
            <i class="fas fa-chalkboard-teacher me-2"></i> Teacher Panel
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="#"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a class="nav-link" href="classes.php"><i class="fas fa-users me-2"></i> Classes</a>
            <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
            <a class="nav-link" href="grades.php"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
            <a class="nav-link" href="tickets.php"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
            <a class="nav-link" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
            <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
            <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
            <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </nav>
    </div>
    <div class="main-content">
        <h1 class="mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Teacher'); ?>!</h1>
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
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Teacher'); ?></p>
                        <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?></p>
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
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 