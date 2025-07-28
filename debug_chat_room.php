<?php
session_start();
require_once 'config/database.php';

echo "<h2>Debug Chat Room Issue</h2>";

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

// Test 1: Check all chat rooms
echo "<h3>Test 1: All Chat Rooms</h3>";
$stmt = $pdo->prepare("
    SELECT cr.*, 
           GROUP_CONCAT(crp.user_id) as participant_ids,
           GROUP_CONCAT(u.first_name) as participant_names
    FROM chat_rooms cr
    JOIN chat_room_participants crp ON cr.id = crp.room_id
    JOIN users u ON crp.user_id = u.id
    WHERE cr.room_type = 'student_teacher'
    GROUP BY cr.id
    ORDER BY cr.id
");
$stmt->execute();
$all_rooms = $stmt->fetchAll();

echo "<p>All chat rooms:</p>";
foreach ($all_rooms as $room) {
    echo "<p>- Room ID: {$room['id']}, Name: {$room['room_name']}, Participants: {$room['participant_names']} (IDs: {$room['participant_ids']})</p>";
}

// Test 2: Check specific room for student and Sarah
echo "<h3>Test 2: Specific Room Search</h3>";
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
    $room_id = $chat_room['id'];
} else {
    echo "<p>❌ No chat room found for student {$student['user_id']} and teacher {$sarah['user_id']}</p>";
    exit();
}

// Test 3: Check messages in this room
echo "<h3>Test 3: Messages in Room $room_id</h3>";
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.room_id = ?
    ORDER BY cm.created_at ASC
");
$stmt->execute([$room_id]);
$messages = $stmt->fetchAll();

echo "<p>Messages in room $room_id (" . count($messages) . "):</p>";
foreach ($messages as $message) {
    $sender = $message['sender_id'] == $student['user_id'] ? 'Student' : 'Teacher';
    echo "<p>- $sender ({$message['first_name']}): " . substr($message['message'], 0, 50) . "... (ID: {$message['id']})</p>";
}

// Test 4: Simulate the exact query from parent_chat_window.php
echo "<h3>Test 4: Simulate parent_chat_window.php Query</h3>";

// Simulate the user ID logic
$current_user_id = $student['user_id'];
$other_user_id = $sarah['user_id'];

echo "<p>Simulated current_user_id: $current_user_id</p>";
echo "<p>Simulated other_user_id: $other_user_id</p>";

$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name 
    FROM chat_rooms cr
    JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
    JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
    WHERE cr.room_type = 'student_teacher' 
    AND crp1.user_id = ? AND crp2.user_id = ?
    LIMIT 1
");
$stmt->execute([$current_user_id, $other_user_id]);
$simulated_room = $stmt->fetch();

if ($simulated_room) {
    echo "<p>✅ Simulated query found room: " . $simulated_room['room_name'] . " (ID: " . $simulated_room['id'] . ")</p>";
    
    // Check messages with simulated room_id
    $stmt = $pdo->prepare("
        SELECT cm.*, u.first_name, u.last_name, u.profile_picture
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.room_id = ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$simulated_room['id']]);
    $simulated_messages = $stmt->fetchAll();
    
    echo "<p>Simulated query found " . count($simulated_messages) . " messages</p>";
} else {
    echo "<p>❌ Simulated query found no room</p>";
}

echo "<h3>Debug Complete</h3>";
echo "<p><a href='test_chat_fix.php'>Back to Test Chat Fix</a></p>";
?> 