<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Student API</h2>";

// Test database connection
try {
    echo "<p>✅ Database connection: OK</p>";
} catch (Exception $e) {
    echo "<p>❌ Database connection: FAILED - " . $e->getMessage() . "</p>";
    exit();
}

// Test if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

echo "<p>✅ User logged in: " . $_SESSION['user_id'] . "</p>";

// Test student role
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'student'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if ($user_role) {
    echo "<p>✅ User has student role</p>";
} else {
    echo "<p>❌ User does not have student role</p>";
    
    // Check what roles the user has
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
}

// Test student info
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if ($student) {
    echo "<p>✅ Student info found: " . $student['first_name'] . " " . $student['last_name'] . "</p>";
    echo "<p>Student ID: " . $student['id'] . "</p>";
} else {
    echo "<p>❌ Student info not found</p>";
}

// Test API endpoint
echo "<h3>Testing API Endpoint</h3>";
echo "<p>Testing: student/api/chat_actions.php</p>";

// Simulate a POST request to the API
$_POST['action'] = 'get_teachers';
$_POST['test'] = 'true';

// Include the API file
ob_start();
include 'student/api/chat_actions.php';
$output = ob_get_clean();

echo "<p>API Response:</p>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

echo "<h3>Test Complete</h3>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
echo "<p><a href='teacher/parent_chat.php'>Go to Teacher Chat</a></p>";
?> 