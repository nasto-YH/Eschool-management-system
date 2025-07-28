<?php
// Test the API directly
echo "<h2>Direct API Test</h2>";

// Test teacher API
echo "<h3>Testing Teacher API</h3>";
$_POST['action'] = 'send_message';
$_POST['room_id'] = '1';
$_POST['message'] = 'Test message';
$_POST['message_type'] = 'text';

// Capture output
ob_start();
include 'teacher/api/chat_actions.php';
$teacher_output = ob_get_clean();

echo "<p>Teacher API Response:</p>";
echo "<pre>" . htmlspecialchars($teacher_output) . "</pre>";

// Test student API
echo "<h3>Testing Student API</h3>";
$_POST['action'] = 'send_message';
$_POST['room_id'] = '1';
$_POST['message'] = 'Test message';
$_POST['message_type'] = 'text';

// Capture output
ob_start();
include 'student/api/chat_actions.php';
$student_output = ob_get_clean();

echo "<p>Student API Response:</p>";
echo "<pre>" . htmlspecialchars($student_output) . "</pre>";

echo "<h3>Test Complete</h3>";
?> 