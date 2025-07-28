<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Mark Read API</h2>";

if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Get a chat room for testing
$stmt = $pdo->prepare("
    SELECT cr.id, cr.name
    FROM chat_rooms cr
    JOIN chat_room_participants crp ON cr.id = crp.room_id
    WHERE crp.user_id = ?
    LIMIT 1
");
$stmt->execute([$user_id]);
$room = $stmt->fetch();

if (!$room) {
    echo "<p>❌ No chat rooms found</p>";
    exit();
}

echo "<p>✅ Testing with Room ID: " . $room['id'] . "</p>";

// Test mark read API
$_POST['action'] = 'mark_read';
$_POST['room_id'] = $room['id'];

echo "<h3>Testing Mark Read API</h3>";

// Capture output
ob_start();
include 'teacher/api/chat_actions.php';
$output = ob_get_clean();

echo "<p>API Response:</p>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Check if messages were marked as read
$stmt = $pdo->prepare("
    SELECT COUNT(*) as unread_count
    FROM chat_messages cm
    JOIN chat_room_participants crp ON cm.room_id = crp.room_id
    WHERE crp.user_id = ? AND cm.sender_id != ? AND cm.is_read = 0
");
$stmt->execute([$user_id, $user_id]);
$result = $stmt->fetch();

echo "<p>Unread messages after mark read: " . $result['unread_count'] . "</p>";

echo "<h3>Test Complete</h3>";
?> 