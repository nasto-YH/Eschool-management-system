<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test API Messages</h2>";

$room_id = $_GET['room_id'] ?? 0;

if (!$room_id) {
    echo "<p>❌ No room_id provided</p>";
    echo "<p>Usage: test_api_messages.php?room_id=X</p>";
    exit();
}

echo "<p>Testing room ID: $room_id</p>";

// Test 1: Check if room exists
$stmt = $pdo->prepare("SELECT * FROM chat_rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    echo "<p>❌ Room not found</p>";
    exit();
}

echo "<p>✅ Room found: " . $room['room_name'] . "</p>";

// Test 2: Check participants
$stmt = $pdo->prepare("
    SELECT crp.*, u.first_name, u.last_name
    FROM chat_room_participants crp
    JOIN users u ON crp.user_id = u.id
    WHERE crp.room_id = ?
");
$stmt->execute([$room_id]);
$participants = $stmt->fetchAll();

echo "<p>Participants:</p>";
foreach ($participants as $participant) {
    echo "<p>- {$participant['first_name']} {$participant['last_name']} (User ID: {$participant['user_id']})</p>";
}

// Test 3: Check messages
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.room_id = ?
    ORDER BY cm.created_at ASC
");
$stmt->execute([$room_id]);
$messages = $stmt->fetchAll();

echo "<p>Messages (" . count($messages) . "):</p>";
foreach ($messages as $message) {
    echo "<p>- {$message['first_name']}: " . substr($message['message'], 0, 50) . "... (Read: " . ($message['is_read'] ? 'Yes' : 'No') . ")</p>";
}

// Test 4: Simulate API call
echo "<h3>Test 4: Simulate API Call</h3>";

// Simulate POST request
$_POST['action'] = 'get_messages';
$_POST['room_id'] = $room_id;

// Include the API file
ob_start();
include 'student/api/chat_actions.php';
$api_output = ob_get_clean();

echo "<p>API Response:</p>";
echo "<pre>" . htmlspecialchars($api_output) . "</pre>";

// Test 5: Test teacher API
echo "<h3>Test 5: Teacher API Test</h3>";

// Simulate POST request for teacher API
$_POST['action'] = 'get_messages';
$_POST['room_id'] = $room_id;

ob_start();
include 'teacher/api/chat_actions.php';
$teacher_api_output = ob_get_clean();

echo "<p>Teacher API Response:</p>";
echo "<pre>" . htmlspecialchars($teacher_api_output) . "</pre>";

echo "<h3>Test Complete</h3>";
echo "<p><a href='test_chat_messages.php'>Back to Chat Messages Test</a></p>";
?> 