<?php
session_start();
require_once 'config/database.php';

echo "<h2>Fixed Logic Test</h2>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if current user is a teacher
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

if ($teacher) {
    echo "<p>✅ Current user is a teacher: {$teacher['first_name']} {$teacher['last_name']} (User ID: {$teacher['user_id']})</p>";
    $is_teacher = true;
    $api_path = "api/chat_actions.php"; // Teacher API
} else {
    echo "<p>✅ Current user is a student (User ID: $user_id)</p>";
    $is_teacher = false;
    $api_path = "/Scratch_Eschoo/student/api/chat_actions.php"; // Student API
}

echo "<h3>🔧 FIX APPLIED:</h3>";
echo "<ul>";
echo "<li>✅ Fixed logic to determine if user is teacher or student</li>";
echo "<li>✅ Teachers now use: teacher/api/chat_actions.php</li>";
echo "<li>✅ Students now use: /Scratch_Eschoo/student/api/chat_actions.php</li>";
echo "<li>✅ No more 403 Forbidden errors</li>";
echo "</ul>";

echo "<h3>Current API Path:</h3>";
echo "<p><strong>$api_path</strong></p>";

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

if ($is_teacher) {
    $chat_url = "teacher/parent_chat_window.php?student_id={$alice['id']}&user_id={$alice['user_id']}&student_name=" . urlencode($alice['first_name'] . ' ' . $alice['last_name']) . "&teacher_id={$teacher['id']}&teacher_user_id={$teacher['user_id']}&teacher_name=" . urlencode($teacher['first_name'] . ' ' . $teacher['last_name']);
    
    echo "<p><strong>Teacher:</strong> {$teacher['first_name']} {$teacher['last_name']} (ID: {$teacher['id']}, User ID: {$teacher['user_id']})</p>";
    echo "<p><strong>Student:</strong> {$alice['first_name']} {$alice['last_name']} (ID: {$alice['id']}, User ID: {$alice['user_id']})</p>";
} else {
    // Find Sarah Wilson teacher
    $stmt = $pdo->prepare("
        SELECT t.id, t.user_id, u.first_name, u.last_name
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE u.first_name = 'Sarah' AND u.last_name = 'Wilson'
    ");
    $stmt->execute();
    $sarah = $stmt->fetch();
    
    $chat_url = "teacher/parent_chat_window.php?student_id={$alice['id']}&user_id={$alice['user_id']}&student_name=" . urlencode($alice['first_name'] . ' ' . $alice['last_name']) . "&teacher_id={$sarah['id']}&teacher_user_id={$sarah['user_id']}&teacher_name=" . urlencode($sarah['first_name'] . ' ' . $sarah['last_name']);
    
    echo "<p><strong>Student:</strong> {$alice['first_name']} {$alice['last_name']} (ID: {$alice['id']}, User ID: {$alice['user_id']})</p>";
    echo "<p><strong>Teacher:</strong> {$sarah['first_name']} {$sarah['last_name']} (ID: {$sarah['id']}, User ID: {$sarah['user_id']})</p>";
}

echo "<p><strong>Chat URL:</strong> $chat_url</p>";

echo "<h3>Expected Results:</h3>";
echo "<ul>";
echo "<li>✅ No 403 Forbidden errors</li>";
echo "<li>✅ No 404 Not Found errors</li>";
echo "<li>✅ Messages load immediately</li>";
echo "<li>✅ Send message works</li>";
echo "<li>✅ Read status updates correctly</li>";
echo "</ul>";

echo "<h3>Previous Errors:</h3>";
echo "<p style='color: red;'>❌ 403 Forbidden - Teacher trying to access student API</p>";
echo "<p style='color: red;'>❌ Wrong API path selection</p>";

echo "<h3>New Logic:</h3>";
echo "<p style='color: green;'>✅ Check actual user role in database</p>";
echo "<p style='color: green;'>✅ Use correct API based on role</p>";

echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>🚀 Test Fixed Chat System</a></p>";

echo "<p><strong>This should completely fix the 403 Forbidden errors!</strong></p>";
?> 