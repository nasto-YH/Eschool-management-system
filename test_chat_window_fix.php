<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Chat Window Fix</h2>";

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

$is_teacher = false;
$is_student = false;

foreach ($roles as $role) {
    if ($role['role_name'] === 'teacher') {
        $is_teacher = true;
    }
    if ($role['role_name'] === 'student') {
        $is_student = true;
    }
}

echo "<p>User ID: $user_id</p>";
echo "<p>Roles: ";
foreach ($roles as $role) {
    echo $role['role_name'] . " ";
}
echo "</p>";

if ($is_teacher) {
    echo "<p>✅ User is a teacher</p>";
    
    // Get teacher info
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        echo "<p>Teacher: " . $teacher['first_name'] . " " . $teacher['last_name'] . "</p>";
        
        // Get students
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.id, s.student_id, s.user_id, u.first_name, u.last_name,
                   c.name as class_name
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN classes c ON s.class_id = c.id
            JOIN teacher_classes tc ON tc.class_id = s.class_id
            WHERE tc.teacher_id = ? AND s.is_active = 1
            ORDER BY u.first_name, u.last_name
            LIMIT 3
        ");
        $stmt->execute([$teacher['id']]);
        $students = $stmt->fetchAll();
        
        echo "<h3>Test Chat Window URLs</h3>";
        foreach ($students as $student) {
            $url = "teacher/parent_chat_window.php?student_id={$student['id']}&user_id={$student['user_id']}&student_name=" . urlencode($student['first_name'] . ' ' . $student['last_name']);
            echo "<p><a href='$url' target='_blank'>Chat with {$student['first_name']} {$student['last_name']} ({$student['class_name']})</a></p>";
        }
    }
}

if ($is_student) {
    echo "<p>✅ User is a student</p>";
    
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
    
    if ($student) {
        echo "<p>Student: " . $student['first_name'] . " " . $student['last_name'] . " ({$student['class_name']})</p>";
        
        // Get teachers
        $stmt = $pdo->prepare("
            SELECT DISTINCT t.id, t.teacher_id, t.user_id, u.first_name, u.last_name
            FROM teachers t 
            JOIN users u ON t.user_id = u.id 
            JOIN teacher_classes tc ON tc.teacher_id = t.id
            WHERE tc.class_id = ? AND tc.academic_session_id = ?
            ORDER BY u.first_name, u.last_name
            LIMIT 3
        ");
        $stmt->execute([$student['class_id'], $student['academic_session_id']]);
        $teachers = $stmt->fetchAll();
        
        echo "<h3>Test Chat Window URLs</h3>";
        foreach ($teachers as $teacher) {
            $url = "teacher/parent_chat_window.php?student_id={$student['id']}&user_id={$student['user_id']}&student_name=" . urlencode($student['first_name'] . ' ' . $student['last_name']) . "&teacher_id={$teacher['id']}&teacher_user_id={$teacher['user_id']}&teacher_name=" . urlencode($teacher['first_name'] . ' ' . $teacher['last_name']);
            echo "<p><a href='$url' target='_blank'>Chat with {$teacher['first_name']} {$teacher['last_name']}</a></p>";
        }
    }
}

echo "<h3>Test Complete</h3>";
echo "<p>✅ The class_name error should now be fixed!</p>";
echo "<p><a href='teacher/parent_chat.php'>Go to Teacher Chat</a></p>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
?> 