<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Read Status System</h2>";

// Test 1: Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

echo "<p>✅ User logged in: " . $_SESSION['user_id'] . "</p>";

// Test 2: Check user role
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ?
");
$stmt->execute([$user_id]);
$roles = $stmt->fetchAll();

echo "<p>User roles: ";
foreach ($roles as $role) {
    echo $role['role_name'] . " ";
}
echo "</p>";

// Test 3: Check chat rooms
$stmt = $pdo->prepare("
    SELECT cr.id, cr.name, cr.created_at,
           COUNT(crp.user_id) as participant_count,
           COUNT(cm.id) as message_count,
           SUM(CASE WHEN cm.is_read = 0 AND cm.sender_id != ? THEN 1 ELSE 0 END) as unread_count
    FROM chat_rooms cr
    LEFT JOIN chat_room_participants crp ON cr.id = crp.room_id
    LEFT JOIN chat_messages cm ON cr.id = cm.room_id
    WHERE crp.user_id = ?
    GROUP BY cr.id
");
$stmt->execute([$user_id, $user_id]);
$chat_rooms = $stmt->fetchAll();

echo "<h3>Chat Rooms</h3>";
if ($chat_rooms) {
    foreach ($chat_rooms as $room) {
        echo "<p>Room ID: " . $room['id'] . "</p>";
        echo "<p>- Participants: " . $room['participant_count'] . "</p>";
        echo "<p>- Messages: " . $room['message_count'] . "</p>";
        echo "<p>- Unread: " . $room['unread_count'] . "</p>";
        
        // Test mark as read
        echo "<p><a href='test_mark_read.php?room_id=" . $room['id'] . "' target='_blank'>Test Mark as Read</a></p>";
    }
} else {
    echo "<p>❌ No chat rooms found</p>";
}

// Test 4: Check messages
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    JOIN chat_room_participants crp ON cm.room_id = crp.room_id
    WHERE crp.user_id = ?
    ORDER BY cm.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll();

echo "<h3>Recent Messages</h3>";
if ($messages) {
    foreach ($messages as $message) {
        $read_status = $message['is_read'] ? '✅ Read' : '❌ Unread';
        $sender = $message['sender_id'] == $user_id ? 'You' : $message['first_name'] . ' ' . $message['last_name'];
        echo "<p><strong>$sender</strong>: " . substr($message['message'], 0, 50) . "... ($read_status)</p>";
    }
} else {
    echo "<p>❌ No messages found</p>";
}

// Test 5: Test API endpoints
echo "<h3>API Tests</h3>";

// Test mark read
echo "<p><a href='test_api_mark_read.php' target='_blank'>Test Mark Read API</a></p>";

// Test check read status
echo "<p><a href='test_api_check_read.php' target='_blank'>Test Check Read Status API</a></p>";

echo "<h3>Test Complete</h3>";
echo "<p><a href='teacher/parent_chat.php'>Go to Teacher Chat</a></p>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
?> 