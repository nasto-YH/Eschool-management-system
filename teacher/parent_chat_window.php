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
$page_title = 'Parent Chat';
$active_page = 'chat';

// Get parent_id from query
$parent_id = isset($_GET['parent_id']) ? intval($_GET['parent_id']) : 0;
if (!$parent_id) {
    die('Invalid parent ID.');
}

// Check that this parent is related to at least one student in teacher's classes
$check = $pdo->prepare('
    SELECT COUNT(*) FROM teacher_classes tc
    JOIN students s ON tc.class_id = s.class_id
    JOIN parent_student_relationships psr ON psr.student_id = s.id
    WHERE tc.teacher_id = ? AND psr.parent_user_id = ?
');
$check->execute([$teacher_id, $parent_id]);
if ($check->fetchColumn() == 0) {
    die('Access denied.');
}

// Find or create chat_room for this teacher-parent pair
$room = $pdo->prepare('SELECT id FROM chat_rooms WHERE room_type = "parent_teacher" AND id IN (
    SELECT room_id FROM chat_room_participants WHERE user_id = ?
) AND id IN (
    SELECT room_id FROM chat_room_participants WHERE user_id = ?
) LIMIT 1');
$room->execute([$user_id, $parent_id]);
$room_id = $room->fetchColumn();
if (!$room_id) {
    // Create new chat room
    $pdo->prepare('INSERT INTO chat_rooms (room_name, room_type) VALUES (?, "parent_teacher")')
        ->execute(["Parent-Teacher Chat"]);
    $room_id = $pdo->lastInsertId();
    // Add both participants
    $pdo->prepare('INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?), (?, ?)')
        ->execute([$room_id, $user_id, $room_id, $parent_id]);
}

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if ($message) {
        $pdo->prepare('INSERT INTO chat_messages (room_id, sender_id, message, message_type) VALUES (?, ?, ?, "text")')
            ->execute([$room_id, $user_id, $message]);
        header('Location: parent_chat_window.php?parent_id=' . $parent_id);
        exit();
    }
}

// Fetch parent info
$parent = $pdo->prepare('SELECT first_name, last_name FROM users WHERE id = ?');
$parent->execute([$parent_id]);
$parent = $parent->fetch(PDO::FETCH_ASSOC);

// Fetch chat messages
$messages = $pdo->prepare('SELECT m.*, u.first_name, u.last_name FROM chat_messages m JOIN users u ON m.sender_id = u.id WHERE m.room_id = ? ORDER BY m.created_at ASC');
$messages->execute([$room_id]);
$messages = $messages->fetchAll(PDO::FETCH_ASSOC);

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
                        <a class="nav-link<?php if($active_page=='dashboard') echo ' active'; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='classes') echo ' active'; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='schedule') echo ' active'; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='attendance') echo ' active'; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='grades') echo ' active'; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='exams') echo ' active'; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='courses') echo ' active'; ?>" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='chat') echo ' active'; ?>" href="parent_chat.php">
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
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-user-friends"></i> Chat with <?php echo htmlspecialchars($parent['first_name'] . ' ' . $parent['last_name']); ?>
                </div>
                <div class="card-body">
                    <div class="chat-box mb-3">
                        <?php if ($messages): foreach ($messages as $msg): ?>
                            <div class="chat-message <?php echo $msg['sender_id'] == $user_id ? 'teacher' : 'parent'; ?>">
                                <div class="sender"><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?></div>
                                <div class="date"><?php echo htmlspecialchars($msg['created_at']); ?></div>
                                <div class="mt-2"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                            </div>
                        <?php endforeach; else: ?>
                            <div class="text-muted">No messages yet. Say hello!</div>
                        <?php endif; ?>
                    </div>
                    <form method="post" class="d-flex align-items-end gap-2">
                        <textarea class="form-control" name="message" rows="2" placeholder="Type your message..." required></textarea>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Send</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>