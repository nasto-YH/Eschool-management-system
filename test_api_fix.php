<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test API Path Fix</h2>";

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

echo "<h3>What was fixed:</h3>";
echo "<ul>";
echo "<li>✅ Fixed API paths in parent_chat_window.php</li>";
echo "<li>✅ Changed '../student/api/chat_actions.php' to '../../student/api/chat_actions.php'</li>";
echo "<li>✅ This should fix the 404 Not Found errors</li>";
echo "</ul>";

echo "<h3>Fixed Functions:</h3>";
echo "<ul>";
echo "<li>✅ markAllMessagesAsRead()</li>";
echo "<li>✅ checkSentMessagesReadStatus()</li>";
echo "<li>✅ loadNewMessages()</li>";
echo "<li>✅ sendMessage()</li>";
echo "</ul>";

echo "<h3>Test Instructions:</h3>";
echo "<ol>";
echo "<li>Click the link below to open chat window</li>";
echo "<li>Open browser console (F12)</li>";
echo "<li>Check if 404 errors are gone</li>";
echo "<li>Try sending a message</li>";
echo "<li>Check if messages load properly</li>";
echo "</ol>";

echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🔧 Test API Fix</a></p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ No more 404 Not Found errors</li>";
echo "<li>✅ Messages should load properly</li>";
echo "<li>✅ Sending messages should work</li>";
echo "<li>✅ Read status should update correctly</li>";
echo "</ul>";

echo "<h3>API Paths Fixed:</h3>";
echo "<ul>";
echo "<li>From: ../student/api/chat_actions.php</li>";
echo "<li>To: ../../student/api/chat_actions.php</li>";
echo "<li>Reason: parent_chat_window.php is in teacher/ folder</li>";
echo "</ul>";

echo "<p><a href='test_final_fix.php'>🔍 Back to Final Fix Test</a></p>";
?> 