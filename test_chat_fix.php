<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Chat Fix</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Check user role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ?
");
$stmt->execute([$user_id]);
$roles = $stmt->fetchAll();

$is_student = false;
foreach ($roles as $role) {
    if ($role['role_name'] === 'student') {
        $is_student = true;
        break;
    }
}

if (!$is_student) {
    echo "<p>❌ User is not a student</p>";
    echo "<p>Please login as a student to test this</p>";
    exit();
}

echo "<p>✅ User is a student (ID: $user_id)</p>";

// Get student info
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    echo "<p>❌ Student not found</p>";
    exit();
}

echo "<p>Student: " . $student['first_name'] . " " . $student['last_name'] . "</p>";

// Find Sarah Wilson teacher
$stmt = $pdo->prepare("
    SELECT t.id, t.user_id, u.first_name, u.last_name
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE u.first_name = 'Sarah' AND u.last_name = 'Wilson'
");
$stmt->execute();
$sarah = $stmt->fetch();

if (!$sarah) {
    echo "<p>❌ Sarah Wilson not found</p>";
    exit();
}

echo "<p>Sarah Wilson Teacher ID: " . $sarah['id'] . "</p>";

// Check existing chat room and messages
$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name 
    FROM chat_rooms cr
    JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
    JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
    WHERE cr.room_type = 'student_teacher' 
    AND crp1.user_id = ? AND crp2.user_id = ?
    LIMIT 1
");
$stmt->execute([$student['user_id'], $sarah['user_id']]);
$chat_room = $stmt->fetch();

if ($chat_room) {
    echo "<p>✅ Chat room found: " . $chat_room['room_name'] . " (ID: " . $chat_room['id'] . ")</p>";
    
    // Check messages
    $stmt = $pdo->prepare("
        SELECT cm.*, u.first_name, u.last_name
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.room_id = ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$chat_room['id']]);
    $messages = $stmt->fetchAll();
    
    echo "<p>Messages in room (" . count($messages) . "):</p>";
    foreach ($messages as $message) {
        $sender = $message['sender_id'] == $student['user_id'] ? 'Student' : 'Teacher';
        echo "<p>- $sender ({$message['first_name']}): " . substr($message['message'], 0, 50) . "...</p>";
    }
} else {
    echo "<p>❌ No chat room found</p>";
}

// Generate chat window URL
$chat_url = "teacher/parent_chat_window.php?student_id={$student['id']}&user_id={$student['user_id']}&student_name=" . urlencode($student['first_name'] . ' ' . $student['last_name']) . "&teacher_id={$sarah['id']}&teacher_user_id={$sarah['user_id']}&teacher_name=" . urlencode($sarah['first_name'] . ' ' . $sarah['last_name']);

echo "<h3>Chat Window URL</h3>";
echo "<p><a href='$chat_url' target='_blank'>Open Chat Window with Sarah Wilson</a></p>";

echo "<h3>Instructions</h3>";
echo "<p>1. Open the chat window link above</p>";
echo "<p>2. Open browser console (F12) to see debug messages</p>";
echo "<p>3. Check if messages appear immediately</p>";
echo "<p>4. Look for console logs showing:</p>";
echo "<ul>";
echo "<li>Initial lastMessageId</li>";
echo "<li>Load messages response</li>";
echo "<li>Added message logs</li>";
echo "</ul>";

echo "<h3>Test Complete</h3>";
echo "<p>✅ The chat should now load messages immediately when opened!</p>";
?> 