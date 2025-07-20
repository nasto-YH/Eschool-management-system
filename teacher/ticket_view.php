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

// Get ticket ID
$ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$ticket_id) {
    die('Invalid ticket ID.');
}

// Fetch ticket (ensure it belongs to this teacher)
$stmt = $conn->prepare('SELECT t.*, c.name AS category_name FROM tickets t JOIN ticket_categories c ON t.category_id = c.id WHERE t.id = ? AND t.created_by = ?');
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ticket) {
    die('Ticket not found or access denied.');
}

// Handle new reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $message = trim($_POST['message']);
    if ($message) {
        $stmt = $conn->prepare('INSERT INTO ticket_responses (ticket_id, response, created_by) VALUES (?, ?, ?)');
        $stmt->execute([$ticket_id, $message, $user_id]);
        // Update ticket updated_at
        $conn->prepare('UPDATE tickets SET updated_at = NOW() WHERE id = ?')->execute([$ticket_id]);
        header('Location: ticket_view.php?id=' . $ticket_id . '&success=1');
        exit();
    } else {
        $error = 'Please enter a message.';
    }
}

// Fetch all responses for this ticket
$responses = $conn->prepare('SELECT r.*, u.first_name, u.last_name FROM ticket_responses r JOIN users u ON r.created_by = u.id WHERE r.ticket_id = ? ORDER BY r.created_at ASC');
$responses->execute([$ticket_id]);
$responses = $responses->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?> - Teacher</title>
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
        .ticket-meta span { margin-right: 20px; }
        .response-box { background: #fff; border-radius: 8px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
        .response-author { font-weight: bold; }
        .response-date { color: #888; font-size: 0.95em; }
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
        <a class="nav-link active" href="#"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
        <a class="nav-link" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
        <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
        <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
        <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>
<div class="main-content">
    <a href="tickets.php" class="btn btn-link mb-3"><i class="fa fa-arrow-left"></i> Back to Tickets</a>
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <i class="fa fa-ticket-alt"></i> Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?> - <?php echo htmlspecialchars($ticket['title']); ?>
        </div>
        <div class="card-body">
            <div class="ticket-meta mb-2">
                <span><strong>Category:</strong> <?php echo htmlspecialchars($ticket['category_name']); ?></span>
                <span><strong>Priority:</strong> <span class="badge bg-<?php
                    switch($ticket['priority']) {
                        case 'urgent': echo 'danger'; break;
                        case 'high': echo 'warning'; break;
                        case 'medium': echo 'info'; break;
                        default: echo 'secondary';
                    }
                ?>"><?php echo ucfirst($ticket['priority']); ?></span></span>
                <span><strong>Status:</strong> <span class="badge bg-<?php
                    switch($ticket['status']) {
                        case 'open': echo 'primary'; break;
                        case 'in_progress': echo 'warning'; break;
                        case 'resolved': echo 'success'; break;
                        case 'closed': echo 'secondary'; break;
                        default: echo 'light';
                    }
                ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span></span>
            </div>
            <div class="mb-2"><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($ticket['description'])); ?></div>
            <div class="mb-2 text-muted"><strong>Created:</strong> <?php echo htmlspecialchars($ticket['created_at']); ?> | <strong>Last Update:</strong> <?php echo htmlspecialchars($ticket['updated_at']); ?></div>
        </div>
    </div>
    <h5>Conversation</h5>
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Reply sent!</div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <div class="mb-4">
        <?php if ($responses): foreach ($responses as $resp): ?>
            <div class="response-box">
                <div class="response-author"><?php echo htmlspecialchars($resp['first_name'] . ' ' . $resp['last_name']); ?></div>
                <div class="response-date"><?php echo htmlspecialchars($resp['created_at']); ?></div>
                <div class="mt-2"><?php echo nl2br(htmlspecialchars($resp['response'])); ?></div>
            </div>
        <?php endforeach; else: ?>
            <div class="text-muted">No replies yet.</div>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label for="message" class="form-label">Your Reply</label>
                    <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                </div>
                <button type="submit" name="reply" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Send Reply</button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 