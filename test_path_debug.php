<?php
session_start();
require_once 'config/database.php';

echo "<h2>Path Debug Test</h2>";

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
} elseif ($is_teacher) {
    echo "<p>👨‍🏫 User is a teacher</p>";
} else {
    echo "<p>❓ User role unknown</p>";
}

echo "<h3>Current Directory Structure:</h3>";
echo "<ul>";
echo "<li>Current file: " . __FILE__ . "</li>";
echo "<li>Document root: " . $_SERVER['DOCUMENT_ROOT'] . "</li>";
echo "<li>Script name: " . $_SERVER['SCRIPT_NAME'] . "</li>";
echo "<li>Request URI: " . $_SERVER['REQUEST_URI'] . "</li>";
echo "</ul>";

echo "<h3>Path Analysis:</h3>";

// Test different paths
$paths = [
    'student/api/chat_actions.php',
    '../student/api/chat_actions.php',
    '../../student/api/chat_actions.php',
    '/Scratch_Eschoo/student/api/chat_actions.php',
    'http://localhost/Scratch_Eschoo/student/api/chat_actions.php'
];

echo "<h4>Testing Paths:</h4>";
foreach ($paths as $path) {
    $full_path = __DIR__ . '/' . $path;
    $exists = file_exists($full_path);
    $status = $exists ? '✅' : '❌';
    echo "<p>$status $path - " . ($exists ? 'EXISTS' : 'NOT FOUND') . "</p>";
    if ($exists) {
        echo "<p>&nbsp;&nbsp;&nbsp;&nbsp;Full path: $full_path</p>";
    }
}

echo "<h3>URL Test:</h3>";
echo "<p>Testing direct access to student API:</p>";

// Test direct API access
$test_url = 'http://localhost/Scratch_Eschoo/student/api/chat_actions.php';
echo "<p><a href='$test_url' target='_blank'>🔗 Test Direct API Access</a></p>";

echo "<h3>Relative Path Test:</h3>";
echo "<p>From teacher/parent_chat_window.php to student/api/chat_actions.php:</p>";
echo "<ul>";
echo "<li>Current location: teacher/parent_chat_window.php</li>";
echo "<li>Target: student/api/chat_actions.php</li>";
echo "<li>Relative path: ../../student/api/chat_actions.php</li>";
echo "</ul>";

echo "<h3>File Structure Check:</h3>";
echo "<ul>";
echo "<li>📁 Scratch_Eschoo/</li>";
echo "<li>&nbsp;&nbsp;📁 student/</li>";
echo "<li>&nbsp;&nbsp;&nbsp;&nbsp;📁 api/</li>";
echo "<li>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;📄 chat_actions.php</li>";
echo "<li>&nbsp;&nbsp;📁 teacher/</li>";
echo "<li>&nbsp;&nbsp;&nbsp;&nbsp;📄 parent_chat_window.php</li>";
echo "</ul>";

echo "<h3>Solution:</h3>";
echo "<p>The correct relative path from teacher/parent_chat_window.php to student/api/chat_actions.php should be:</p>";
echo "<p><strong>../../student/api/chat_actions.php</strong></p>";

echo "<h3>Test Current Implementation:</h3>";
echo "<p>Let's check what path is actually being used in parent_chat_window.php:</p>";

// Simulate the PHP logic
$is_teacher_sim = false; // Simulating student access
$api_path = $is_teacher_sim ? "api/chat_actions.php" : "../../student/api/chat_actions.php";
echo "<p>Simulated path: <strong>$api_path</strong></p>";

echo "<h3>Quick Fix Test:</h3>";
echo "<p>Create a test to verify the API works:</p>";

// Test the API directly
$test_data = [
    'action' => 'get_messages',
    'room_id' => 2,
    'last_message_id' => 0
];

echo "<form method='POST' action='student/api/chat_actions.php' target='_blank'>";
foreach ($test_data as $key => $value) {
    echo "<input type='hidden' name='$key' value='$value'>";
}
echo "<button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>🧪 Test API Directly</button>";
echo "</form>";

echo "<h3>Alternative Solution:</h3>";
echo "<p>If relative paths continue to fail, we can use absolute URLs:</p>";
echo "<p><code>url: 'http://localhost/Scratch_Eschoo/student/api/chat_actions.php'</code></p>";

echo "<p><strong>Next Step:</strong> Test the direct API access above to see if the API itself works.</p>";
?> 