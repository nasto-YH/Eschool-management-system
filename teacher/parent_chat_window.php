<?php
session_start();
require_once '../config/database.php';
$conn = getConnection();

// Check if teacher is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// Get teacher id
$stmt = $conn->prepare('SELECT id FROM teachers WHERE user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$teacher) {
    die('Teacher not found.');
}
$teacher_id = $teacher['id'];

// Get parent_id from query
$parent_id = isset($_GET['parent_id']) ? intval($_GET['parent_id']) : 0;
if (!$parent_id) {
    die('Invalid parent ID.');
}

// Check that this parent is related to at least one student in teacher's classes
$check = $conn->prepare('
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
$room = $conn->prepare('SELECT id FROM chat_rooms WHERE room_type = "parent_teacher" AND id IN (
    SELECT room_id FROM chat_room_participants WHERE user_id = ?
) AND id IN (
    SELECT room_id FROM chat_room_participants WHERE user_id = ?
) LIMIT 1');
$room->execute([$user_id, $parent_id]);
$room_id = $room->fetchColumn();
if (!$room_id) {
    // Create new chat room
    $conn->prepare('INSERT INTO chat_rooms (room_name, room_type) VALUES (?, "parent_teacher")')
        ->execute(["Parent-Teacher Chat"]);
    $room_id = $conn->lastInsertId();
    // Add both participants
    $conn->prepare('INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?), (?, ?)')
        ->execute([$room_id, $user_id, $room_id, $parent_id]);
}

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if ($message) {
        $conn->prepare('INSERT INTO chat_messages (room_id, sender_id, message, message_type) VALUES (?, ?, ?, "text")')
            ->execute([$room_id, $user_id, $message]);
        header('Location: parent_chat_window.php?parent_id=' . $parent_id);
        exit();
    }
}

// Fetch parent info
$parent = $conn->prepare('SELECT first_name, last_name FROM users WHERE id = ?');
$parent->execute([$parent_id]);
$parent = $parent->fetch(PDO::FETCH_ASSOC);

// Fetch chat messages
$messages = $conn->prepare('SELECT m.*, u.first_name, u.last_name FROM chat_messages m JOIN users u ON m.sender_id = u.id WHERE m.room_id = ? ORDER BY m.created_at ASC');
$messages->execute([$room_id]);
$messages = $messages->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($parent['first_name'] . ' ' . $parent['last_name']); ?> - Parent Chat</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { min-height: 100vh; background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 240px; background: #343a40; color: #fff; padding-top: 60px; z-index: 1000; }
        .sidebar .nav-link { color: #fff; font-size: 1.1rem; padding: 15px 25px; border-radius: 0 30px 30px 0; margin-bottom: 5px; transition: background 0.2s; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #495057; color: #ffc107; }
        .sidebar .sidebar-header { position: absolute; top: 0; left: 0; width: 100%; height: 60px; background: #23272b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; font-weight: bold; border-bottom: 1px solid #444; }
        .main-content { margin-left: 240px; padding: 40px 30px; }
        @media (max-width: 991.98px) { .sidebar { width: 100%; height: auto; position: relative; padding-top: 0; } .main-content { margin-left: 0; padding: 20px 10px; } }
        .chat-box { background: #fff; border-radius: 8px; padding: 16px; min-height: 350px; max-height: 500px; overflow-y: auto; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
        .chat-message { margin-bottom: 18px; }
        .chat-message .sender { font-weight: bold; }
        .chat-message .date { color: #888; font-size: 0.95em; }
        .chat-message.teacher { text-align: right; }
        .chat-message.teacher .sender { color: #0d6efd; }
        .chat-message.parent .sender { color: #198754; }
    </style>
</head>
<body>
<div class="sidebar d-flex flex-column">
    <div class="sidebar-header">
        <i class="fas fa-chalkboard-teacher me-2"></i> Teacher Panel
    </div>
    <nav class="nav flex-column mt-4">
        <a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
        <a class="nav-link" href="classes.php"><i class="fas fa-users me-2"></i> Classes</a>
        <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
        <a class="nav-link" href="grades.php"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
        <a class="nav-link" href="tickets.php"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
        <a class="nav-link active" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
        <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
        <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
        <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>
<div class="main-content">
    <a href="parent_chat.php" class="btn btn-link mb-3"><i class="fa fa-arrow-left"></i> Back to Parent List</a>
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
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 