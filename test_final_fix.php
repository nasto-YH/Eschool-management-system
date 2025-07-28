<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Final Fix - User ID Logic</h2>";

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
    exit();
}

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

// Find Sarah Wilson teacher
$stmt = $pdo->prepare("
    SELECT t.id, t.user_id, u.first_name, u.last_name
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE u.first_name = 'Sarah' AND u.last_name = 'Wilson'
");
$stmt->execute();
$sarah = $stmt->fetch();

$chat_url = "teacher/parent_chat_window.php?student_id={$student['id']}&user_id={$student['user_id']}&student_name=" . urlencode($student['first_name'] . ' ' . $student['last_name']) . "&teacher_id={$sarah['id']}&teacher_user_id={$sarah['user_id']}&teacher_name=" . urlencode($sarah['first_name'] . ' ' . $sarah['last_name']);

echo "<p>✅ User is a student (ID: $user_id)</p>";
echo "<p>Student: {$student['first_name']} {$student['last_name']} (ID: {$student['id']}, User ID: {$student['user_id']})</p>";
echo "<p>Teacher: {$sarah['first_name']} {$sarah['last_name']} (ID: {$sarah['id']}, User ID: {$sarah['user_id']})</p>";

echo "<h3>Expected User ID Logic:</h3>";
echo "<ul>";
echo "<li>is_teacher = false (because teacher_id is provided)</li>";
echo "<li>current_user_id = {$student['user_id']} (student from URL)</li>";
echo "<li>other_user_id = {$sarah['user_id']} (teacher from URL)</li>";
echo "</ul>";

echo "<h3>Chat Room Search:</h3>";
echo "<p>Looking for chat room with participants: {$student['user_id']} and {$sarah['user_id']}</p>";

// Test the exact query that parent_chat_window.php uses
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
    echo "<p>✅ Found chat room: " . $chat_room['room_name'] . " (ID: " . $chat_room['id'] . ")</p>";
    
    // Check messages in this room
    $stmt = $pdo->prepare("
        SELECT cm.*, u.first_name, u.last_name, u.profile_picture
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.room_id = ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$chat_room['id']]);
    $messages = $stmt->fetchAll();
    
    echo "<p>✅ Found " . count($messages) . " messages in room " . $chat_room['id'] . "</p>";
    
    foreach ($messages as $message) {
        $sender = $message['sender_id'] == $student['user_id'] ? 'Student' : 'Teacher';
        echo "<p>- $sender ({$message['first_name']}): " . substr($message['message'], 0, 50) . "... (ID: {$message['id']})</p>";
    }
} else {
    echo "<p>❌ No chat room found for participants {$student['user_id']} and {$sarah['user_id']}</p>";
}

echo "<p><strong>Fixed Chat URL:</strong> $chat_url</p>";

echo "<h3>What was fixed:</h3>";
echo "<ul>";
echo "<li>✅ Removed conflicting user ID logic</li>";
echo "<li>✅ Simplified user ID determination</li>";
echo "<li>✅ Now correctly sets current_user_id and other_user_id based on URL parameters</li>";
echo "</ul>";

echo "<h3>Test Instructions:</h3>";
echo "<ol>";
echo "<li>Click the link below to open chat window</li>";
echo "<li>Open browser console (F12)</li>";
echo "<li>Check if messages appear immediately</li>";
echo "<li>Look for debug comments in HTML source (Ctrl+U)</li>";
echo "</ol>";

echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🔧 Test Final Fix</a></p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ Messages should appear immediately when window opens</li>";
echo "<li>✅ Debug comments should show correct room_id and message count</li>";
echo "<li>✅ No more 'Initial messages count: 0' error</li>";
echo "<li>✅ Load messages response should show messages array with 2 items</li>";
echo "</ul>";

echo "<p><a href='check_html_debug.php'>🔍 Check HTML Debug Comments</a></p>";
?> 