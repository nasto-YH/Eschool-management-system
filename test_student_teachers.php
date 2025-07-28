<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Student Teachers Issue</h2>";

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
echo "<p>Class: " . $student['class_name'] . " (ID: " . $student['class_id'] . ")</p>";
echo "<p>Academic Session: " . $student['academic_session_id'] . "</p>";

// Test 1: Check teacher_classes table
echo "<h3>Test 1: Teacher Classes</h3>";
$stmt = $pdo->prepare("
    SELECT tc.*, t.teacher_id, u.first_name, u.last_name, s.name as subject_name
    FROM teacher_classes tc
    JOIN teachers t ON tc.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN subjects s ON tc.subject_id = s.id
    WHERE tc.class_id = ? AND tc.academic_session_id = ?
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
$teacher_classes = $stmt->fetchAll();

if ($teacher_classes) {
    echo "<p>✅ Found " . count($teacher_classes) . " teacher-class assignments:</p>";
    foreach ($teacher_classes as $tc) {
        echo "<p>- {$tc['first_name']} {$tc['last_name']} teaches {$tc['subject_name']}</p>";
    }
} else {
    echo "<p>❌ No teacher-class assignments found</p>";
}

// Test 2: Check teachers table
echo "<h3>Test 2: Teachers</h3>";
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name
    FROM teachers t
    JOIN users u ON t.user_id = u.id
    WHERE t.is_active = 1
");
$stmt->execute();
$all_teachers = $stmt->fetchAll();

echo "<p>Total active teachers: " . count($all_teachers) . "</p>";

// Test 3: Check the exact query from chat.php
echo "<h3>Test 3: Exact Query from chat.php</h3>";
$stmt = $pdo->prepare("
    SELECT DISTINCT t.id, t.employee_id, t.user_id, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           sub.name as subject_name,
           (SELECT COUNT(*) FROM chat_messages cm 
            JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
            WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = t.user_id) as unread_count
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    JOIN teacher_classes tc ON tc.teacher_id = t.id
    JOIN subjects sub ON tc.subject_id = sub.id
    WHERE tc.class_id = ? AND tc.academic_session_id = ?
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$user_id, $user_id, $student['class_id'], $student['academic_session_id']]);
$teachers = $stmt->fetchAll();

if ($teachers) {
    echo "<p>✅ Found " . count($teachers) . " teachers for this student:</p>";
    foreach ($teachers as $teacher) {
        echo "<p>- {$teacher['first_name']} {$teacher['last_name']} ({$teacher['subject_name']}) - Unread: {$teacher['unread_count']}</p>";
    }
} else {
    echo "<p>❌ No teachers found for this student</p>";
    
    // Debug: Check each part of the query
    echo "<h4>Debug: Checking each part</h4>";
    
    // Check if there are any teachers at all
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teachers WHERE is_active = 1");
    $stmt->execute();
    $teacher_count = $stmt->fetch();
    echo "<p>Total active teachers: " . $teacher_count['count'] . "</p>";
    
    // Check if there are any teacher_classes for this class
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teacher_classes WHERE class_id = ?");
    $stmt->execute([$student['class_id']]);
    $tc_count = $stmt->fetch();
    echo "<p>Teacher-class assignments for this class: " . $tc_count['count'] . "</p>";
    
    // Check if there are any teacher_classes for this academic session
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teacher_classes WHERE academic_session_id = ?");
    $stmt->execute([$student['academic_session_id']]);
    $tc_session_count = $stmt->fetch();
    echo "<p>Teacher-class assignments for this session: " . $tc_session_count['count'] . "</p>";
}

// Test 4: Check if there are any subjects
echo "<h3>Test 4: Subjects</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM subjects");
$stmt->execute();
$subject_count = $stmt->fetch();
echo "<p>Total subjects: " . $subject_count['count'] . "</p>";

// Test 5: Check academic sessions
echo "<h3>Test 5: Academic Sessions</h3>";
$stmt = $pdo->prepare("SELECT * FROM academic_sessions ORDER BY id DESC LIMIT 5");
$stmt->execute();
$sessions = $stmt->fetchAll();
echo "<p>Recent academic sessions:</p>";
foreach ($sessions as $session) {
    $current = ($session['id'] == $student['academic_session_id']) ? " (CURRENT)" : "";
    echo "<p>- {$session['name']} (ID: {$session['id']})$current</p>";
}

echo "<h3>Test Complete</h3>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
echo "<p><a href='test_unread_system.php'>Test Unread System</a></p>";
?> 