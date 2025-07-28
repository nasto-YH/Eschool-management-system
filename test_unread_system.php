<?php
session_start();
require_once 'config/database.php';

echo "<h2>Test Unread Messages System</h2>";

// Test 1: Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

echo "<p>✅ User logged in: " . $_SESSION['user_id'] . "</p>";

// Test 2: Check user role
$user_id = $_SESSION['user_id'];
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

// Test 3: Check if user is teacher or student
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
        
        // Test unread counts for students
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.id, s.student_id, s.user_id, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM chat_messages cm 
                    JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
                    WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = s.user_id) as unread_count
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN classes c ON s.class_id = c.id
            JOIN teacher_classes tc ON tc.class_id = s.class_id
            WHERE tc.teacher_id = ? AND s.is_active = 1
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->execute([$user_id, $user_id, $teacher['id']]);
        $students = $stmt->fetchAll();
        
        echo "<h3>Students with Unread Messages</h3>";
        if ($students) {
            foreach ($students as $student) {
                $unread_status = $student['unread_count'] > 0 ? "❌ {$student['unread_count']} unread" : "✅ All read";
                echo "<p><strong>{$student['first_name']} {$student['last_name']}</strong>: $unread_status</p>";
            }
        } else {
            echo "<p>❌ No students found</p>";
        }
    }
}

if ($is_student) {
    echo "<p>✅ User is a student</p>";
    
    // Get student info
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name 
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
    
    if ($student) {
        echo "<p>Student: " . $student['first_name'] . " " . $student['last_name'] . "</p>";
        
        // Test unread counts for teachers
        $stmt = $pdo->prepare("
            SELECT DISTINCT t.id, t.teacher_id, t.user_id, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM chat_messages cm 
                    JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
                    WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = t.user_id) as unread_count
            FROM teachers t 
            JOIN users u ON t.user_id = u.id 
            JOIN teacher_classes tc ON tc.teacher_id = t.id
            JOIN classes c ON tc.class_id = c.id
            JOIN students s2 ON s2.class_id = c.id
            WHERE s2.id = ? AND t.is_active = 1
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->execute([$user_id, $user_id, $student['id']]);
        $teachers = $stmt->fetchAll();
        
        echo "<h3>Teachers with Unread Messages</h3>";
        if ($teachers) {
            foreach ($teachers as $teacher) {
                $unread_status = $teacher['unread_count'] > 0 ? "❌ {$teacher['unread_count']} unread" : "✅ All read";
                echo "<p><strong>{$teacher['first_name']} {$teacher['last_name']}</strong>: $unread_status</p>";
            }
        } else {
            echo "<p>❌ No teachers found</p>";
        }
    }
}

// Test 4: Check recent messages
echo "<h3>Recent Messages</h3>";
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    JOIN chat_room_participants crp ON cm.room_id = crp.room_id
    WHERE crp.user_id = ?
    ORDER BY cm.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll();

if ($messages) {
    foreach ($messages as $message) {
        $read_status = $message['is_read'] ? '✅ Read' : '❌ Unread';
        $sender = $message['sender_id'] == $user_id ? 'You' : $message['first_name'] . ' ' . $message['last_name'];
        echo "<p><strong>$sender</strong>: " . substr($message['message'], 0, 50) . "... ($read_status)</p>";
    }
} else {
    echo "<p>❌ No messages found</p>";
}

// Test 5: Test API endpoints
echo "<h3>API Tests</h3>";

if ($is_teacher) {
    echo "<p><a href='test_teacher_unread_api.php' target='_blank'>Test Teacher Unread API</a></p>";
} else {
    echo "<p><a href='test_student_unread_api.php' target='_blank'>Test Student Unread API</a></p>";
}

echo "<h3>Test Complete</h3>";
echo "<p><a href='teacher/parent_chat.php'>Go to Teacher Chat</a></p>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
?> 