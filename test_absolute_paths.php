<?php
session_start();
require_once 'config/database.php';

echo "<h2>Absolute Path Fix Test</h2>";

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
$is_teacher = false;
foreach ($roles as $role) {
    if ($role['role_name'] === 'student') {
        $is_student = true;
    }
    if ($role['role_name'] === 'teacher') {
        $is_teacher = true;
    }
}

echo "<p>✅ User is logged in (ID: $user_id)</p>";

if ($is_student) {
    echo "<p>🎓 User is a student</p>";
    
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
    
    echo "<p>Student: {$student['first_name']} {$student['last_name']} (ID: {$student['id']}, User ID: {$student['user_id']})</p>";
    echo "<p>Teacher: {$sarah['first_name']} {$sarah['last_name']} (ID: {$sarah['id']}, User ID: {$sarah['user_id']})</p>";
    
} else {
    echo "<p>👨‍🏫 User is a teacher</p>";
    
    // Get teacher info
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $teacher = $stmt->fetch();
    
    // Find Alice Johnson student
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
    
    echo "<p>Teacher: {$teacher['first_name']} {$teacher['last_name']} (ID: {$teacher['id']}, User ID: {$teacher['user_id']})</p>";
    echo "<p>Student: {$alice['first_name']} {$alice['last_name']} (ID: {$alice['id']}, User ID: {$alice['user_id']})</p>";
}

echo "<p><strong>Chat URL:</strong> $chat_url</p>";

echo "<h3>🔧 FIX APPLIED:</h3>";
echo "<ul>";
echo "<li>✅ Changed all relative paths to absolute paths</li>";
echo "<li>✅ From: ../../student/api/chat_actions.php</li>";
echo "<li>✅ To: /Scratch_Eschoo/student/api/chat_actions.php</li>";
echo "<li>✅ This should fix the 404 errors</li>";
echo "</ul>";

echo "<h3>Updated Functions:</h3>";
echo "<ul>";
echo "<li>✅ markAllMessagesAsRead()</li>";
echo "<li>✅ loadNewMessages()</li>";
echo "<li>✅ checkSentMessagesReadStatus()</li>";
echo "<li>✅ sendMessage()</li>";
echo "</ul>";

echo "<h3>Test Instructions:</h3>";
echo "<ol>";
echo "<li>Click the link below to open chat window</li>";
echo "<li>Open browser console (F12)</li>";
echo "<li>Check if there are any 404 errors</li>";
echo "<li>Messages should load immediately</li>";
echo "<li>Try sending a message</li>";
echo "</ol>";

echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🚀 Test Fixed Chat System</a></p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ No 404 errors in console</li>";
echo "<li>✅ Messages load immediately</li>";
echo "<li>✅ Send message works</li>";
echo "<li>✅ Read status updates correctly</li>";
echo "</ul>";

echo "<h3>Previous Error:</h3>";
echo "<p style='color: red;'>❌ Failed to load resource: the server responded with a status of 404 (Not Found)</p>";
echo "<p style='color: red;'>❌ /student/api/chat_actions.php</p>";

echo "<h3>New Path:</h3>";
echo "<p style='color: green;'>✅ /Scratch_Eschoo/student/api/chat_actions.php</p>";

echo "<p><strong>This should completely fix the 404 errors!</strong></p>";
?> 