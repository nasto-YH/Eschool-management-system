<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Chat Messages Issue</h2>";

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
echo "<p>Student User ID: " . $student['user_id'] . "</p>";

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
echo "<p>Sarah Wilson User ID: " . $sarah['user_id'] . "</p>";

// Test 1: Check if chat room exists
echo "<h3>Test 1: Chat Room</h3>";
$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name, cr.room_type
    FROM chat_rooms cr
    JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
    JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
    WHERE cr.room_type = 'student_teacher' 
    AND crp1.user_id = ? AND crp2.user_id = ?
");
$stmt->execute([$student['user_id'], $sarah['user_id']]);
$chat_room = $stmt->fetch();

if ($chat_room) {
    echo "<p>✅ Chat room found: " . $chat_room['room_name'] . " (ID: " . $chat_room['id'] . ")</p>";
    $room_id = $chat_room['id'];
} else {
    echo "<p>❌ No chat room found between student and Sarah Wilson</p>";
    echo "<p>Creating chat room...</p>";
    
    $room_name = "Chat between " . $student['first_name'] . " and " . $sarah['first_name'];
    $stmt = $pdo->prepare("INSERT INTO chat_rooms (room_name, room_type) VALUES (?, 'student_teacher')");
    $stmt->execute([$room_name]);
    $room_id = $pdo->lastInsertId();
    
    // Add participants
    $stmt = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?)");
    $stmt->execute([$room_id, $student['user_id']]);
    $stmt->execute([$room_id, $sarah['user_id']]);
    
    echo "<p>✅ Created chat room: " . $room_name . " (ID: " . $room_id . ")</p>";
}

// Test 2: Check existing messages
echo "<h3>Test 2: Existing Messages</h3>";
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.room_id = ?
    ORDER BY cm.created_at ASC
");
$stmt->execute([$room_id]);
$messages = $stmt->fetchAll();

if ($messages) {
    echo "<p>✅ Found " . count($messages) . " messages:</p>";
    foreach ($messages as $message) {
        $sender = $message['sender_id'] == $student['user_id'] ? 'Student' : 'Teacher';
        echo "<p>- $sender ({$message['first_name']}): " . substr($message['message'], 0, 50) . "...</p>";
    }
} else {
    echo "<p>❌ No messages found</p>";
    echo "<p>Creating test messages...</p>";
    
    // Create test messages
    $test_messages = [
        ['sender_id' => $sarah['user_id'], 'message' => 'Hello! How are you doing today?', 'message_type' => 'text'],
        ['sender_id' => $student['user_id'], 'message' => 'Hi Sarah! I\'m doing well, thank you.', 'message_type' => 'text'],
        ['sender_id' => $sarah['user_id'], 'message' => 'Great! Do you have any questions about the physics assignment?', 'message_type' => 'text'],
        ['sender_id' => $student['user_id'], 'message' => 'Yes, I have a question about the homework.', 'message_type' => 'text']
    ];
    
    foreach ($test_messages as $msg) {
        $stmt = $pdo->prepare("
            INSERT INTO chat_messages (room_id, sender_id, message, message_type, is_read) 
            VALUES (?, ?, ?, ?, 0)
        ");
        $stmt->execute([$room_id, $msg['sender_id'], $msg['message'], $msg['message_type']]);
    }
    
    echo "<p>✅ Created " . count($test_messages) . " test messages</p>";
}

// Test 3: Check the exact query from parent_chat_window.php
echo "<h3>Test 3: Exact Query from parent_chat_window.php</h3>";
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name, u.profile_picture
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.room_id = ?
    ORDER BY cm.created_at ASC
");
$stmt->execute([$room_id]);
$window_messages = $stmt->fetchAll();

if ($window_messages) {
    echo "<p>✅ Query returns " . count($window_messages) . " messages</p>";
    foreach ($window_messages as $message) {
        $sender = $message['sender_id'] == $student['user_id'] ? 'Student' : 'Teacher';
        echo "<p>- $sender ({$message['first_name']}): " . substr($message['message'], 0, 50) . "...</p>";
    }
} else {
    echo "<p>❌ Query returns no messages</p>";
}

// Test 4: Check chat room participants
echo "<h3>Test 4: Chat Room Participants</h3>";
$stmt = $pdo->prepare("
    SELECT crp.*, u.first_name, u.last_name
    FROM chat_room_participants crp
    JOIN users u ON crp.user_id = u.id
    WHERE crp.room_id = ?
");
$stmt->execute([$room_id]);
$participants = $stmt->fetchAll();

echo "<p>Participants in room $room_id:</p>";
foreach ($participants as $participant) {
    echo "<p>- {$participant['first_name']} {$participant['last_name']} (User ID: {$participant['user_id']})</p>";
}

// Test 5: Generate chat window URL
echo "<h3>Test 5: Chat Window URL</h3>";
$chat_url = "teacher/parent_chat_window.php?student_id={$student['id']}&user_id={$student['user_id']}&student_name=" . urlencode($student['first_name'] . ' ' . $student['last_name']) . "&teacher_id={$sarah['id']}&teacher_user_id={$sarah['user_id']}&teacher_name=" . urlencode($sarah['first_name'] . ' ' . $sarah['last_name']);

echo "<p><a href='$chat_url' target='_blank'>Open Chat Window with Sarah Wilson</a></p>";

// Test 6: Check API endpoint
echo "<h3>Test 6: API Endpoint Test</h3>";
echo "<p><a href='test_api_messages.php?room_id=$room_id' target='_blank'>Test API Messages Endpoint</a></p>";

echo "<h3>Test Complete</h3>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
?> 