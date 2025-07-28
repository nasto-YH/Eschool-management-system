<?php
session_start();
require_once 'config/database.php';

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

echo "<h2>Check HTML Debug Comments</h2>";
echo "<p>Student: {$student['first_name']} {$student['last_name']} (ID: {$student['id']}, User ID: {$student['user_id']})</p>";
echo "<p>Teacher: {$sarah['first_name']} {$sarah['last_name']} (ID: {$sarah['id']}, User ID: {$sarah['user_id']})</p>";

echo "<h3>Instructions:</h3>";
echo "<ol>";
echo "<li>Click the link below to open chat window</li>";
echo "<li>Right-click on the page and select 'View Page Source' (or press Ctrl+U)</li>";
echo "<li>Search for 'Debug:' in the source code</li>";
echo "<li>Copy ALL debug comments and send them to me</li>";
echo "</ol>";

echo "<p><a href='$chat_url' target='_blank' style='font-size: 18px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>🔍 Open Chat Window & Check HTML Source</a></p>";

echo "<h3>Expected Debug Comments:</h3>";
echo "<ul>";
echo "<li><!-- Debug: current_user_id = X, other_user_id = Y --></li>";
echo "<li><!-- Debug: user_id = X, student_user_id = Y, teacher_user_id = Z --></li>";
echo "<li><!-- Debug: room_id = X, room_name = ... --></li>";
echo "<li><!-- Debug: Found N messages for room_id = X --></li>";
echo "</ul>";

echo "<p><strong>Note:</strong> You must view the page source (Ctrl+U) to see HTML comments. They won't appear in the browser console.</p>";

echo "<h3>Alternative Method:</h3>";
echo "<p>If you can't find the debug comments, try this:</p>";
echo "<ol>";
echo "<li>Open chat window</li>";
echo "<li>Press F12 to open developer tools</li>";
echo "<li>Go to 'Elements' tab</li>";
echo "<li>Press Ctrl+F and search for 'Debug:'</li>";
echo "<li>Look for HTML comments in the code</li>";
echo "</ol>";
?> 