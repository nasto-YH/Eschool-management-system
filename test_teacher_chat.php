<?php
session_start();
require_once 'config/database.php';

echo "<h2>Teacher Chat Test - Sarah Wilson</h2>";

// Check if user is logged in as Sarah Wilson
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != 5) {
    echo "<p>❌ Please login as Sarah Wilson (User ID: 5)</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

echo "<p>✅ Logged in as Sarah Wilson (Teacher)</p>";

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = 5
");
$stmt->execute();
$teacher = $stmt->fetch();

// Get Alice Johnson student
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    WHERE u.first_name = 'Alice' AND u.last_name = 'Johnson'
");
$stmt->execute();
$alice = $stmt->fetch();

$chat_url = "teacher/parent_chat_window.php?student_id={$alice['id']}&user_id={$alice['user_id']}&student_name=" . urlencode($alice['first_name'] . ' ' . $alice['last_name']) . "&teacher_id={$teacher['id']}&teacher_user_id={$teacher['user_id']}&teacher_name=" . urlencode($teacher['first_name'] . ' ' . $teacher['last_name']);

echo "<p><strong>Teacher:</strong> {$teacher['first_name']} {$teacher['last_name']} (ID: {$teacher['id']}, User ID: {$teacher['user_id']})</p>";
echo "<p><strong>Student:</strong> {$alice['first_name']} {$alice['last_name']} (ID: {$alice['id']}, User ID: {$alice['user_id']})</p>";

echo "<h3>🔧 Latest Fix Applied:</h3>";
echo "<ul>";
echo "<li>✅ All API paths changed to absolute URLs</li>";
echo "<li>✅ No more 404 errors expected</li>";
echo "<li>✅ Messages should load immediately</li>";
echo "<li>✅ Send/receive messages should work</li>";
echo "</ul>";

echo "<h3>🚀 Quick Test:</h3>";
echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>💬 Open Chat with Alice</a></p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ Chat window opens without errors</li>";
echo "<li>✅ Messages appear immediately</li>";
echo "<li>✅ No 404 errors in console</li>";
echo "<li>✅ Can send new messages</li>";
echo "<li>✅ Read status updates correctly</li>";
echo "</ul>";

echo "<h3>Debug Info:</h3>";
echo "<ul>";
echo "<li>Teacher User ID: {$teacher['user_id']}</li>";
echo "<li>Student User ID: {$alice['user_id']}</li>";
echo "<li>Chat Room: Should be room 2 (Alice-Sarah)</li>";
echo "<li>API Path: /Scratch_Eschoo/student/api/chat_actions.php</li>";
echo "</ul>";

echo "<h3>Alternative Tests:</h3>";
echo "<ul>";
echo "<li><a href='test_path_debug.php'>🔍 Path Debug Test</a></li>";
echo "<li><a href='test_absolute_paths.php'>🔧 Absolute Paths Test</a></li>";
echo "<li><a href='debug_chat_room.php'>🔍 Debug Chat Room</a></li>";
echo "</ul>";

echo "<p><strong>Click the blue button above to test the chat system!</strong></p>";
?> 