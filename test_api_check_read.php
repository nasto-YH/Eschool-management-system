<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Check Read Status API</h2>";

if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Get sent messages for testing
$stmt = $pdo->prepare("
    SELECT cm.id, cm.message, cm.is_read
    FROM chat_messages cm
    JOIN chat_room_participants crp ON cm.room_id = crp.room_id
    WHERE crp.user_id = ? AND cm.sender_id = ?
    ORDER BY cm.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id, $user_id]);
$messages = $stmt->fetchAll();

if (!$messages) {
    echo "<p>❌ No sent messages found</p>";
    exit();
}

echo "<p>✅ Found " . count($messages) . " sent messages</p>";

// Get message IDs
$message_ids = array_column($messages, 'id');
$message_ids_str = implode(',', $message_ids);

echo "<p>Message IDs: " . $message_ids_str . "</p>";

// Test check read status API
$_POST['action'] = 'check_read_status';
$_POST['message_ids'] = $message_ids_str;

echo "<h3>Testing Check Read Status API</h3>";

// Capture output
ob_start();
include 'teacher/api/chat_actions.php';
$output = ob_get_clean();

echo "<p>API Response:</p>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Show current read status
echo "<h3>Current Read Status</h3>";
foreach ($messages as $message) {
    $read_status = $message['is_read'] ? '✅ Read' : '❌ Unread';
    echo "<p>Message " . $message['id'] . ": " . substr($message['message'], 0, 30) . "... ($read_status)</p>";
}

echo "<h3>Test Complete</h3>";
?> 