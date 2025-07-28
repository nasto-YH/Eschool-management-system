<?php
session_start();
require_once 'config/database.php';

// Simple test to check if chat system is working
echo "<h1>Chat System Test</h1>";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>❌ User not logged in</p>";
    echo "<p><a href='login.php'>Login here</a></p>";
    exit();
}

echo "<p style='color: green;'>✅ User logged in (ID: " . $_SESSION['user_id'] . ")</p>";

// Check database connection
try {
    $stmt = $pdo->query("SELECT 1");
    echo "<p style='color: green;'>✅ Database connection working</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit();
}

// Check if user is teacher
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if ($user_role) {
    echo "<p style='color: green;'>✅ User is a teacher</p>";
    
    // Get teacher info
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        echo "<p style='color: green;'>✅ Teacher info found: " . $teacher['first_name'] . " " . $teacher['last_name'] . "</p>";
        
        // Get students
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.id, s.student_id, s.user_id, u.first_name, u.last_name, u.email, u.phone,
                   c.name as class_name, u.profile_picture
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN classes c ON s.class_id = c.id
            JOIN teacher_classes tc ON tc.class_id = s.class_id
            WHERE tc.teacher_id = ? AND s.is_active = 1
            ORDER BY u.first_name, u.last_name
        ");
        $stmt->execute([$teacher['id']]);
        $students = $stmt->fetchAll();
        
        if (!empty($students)) {
            echo "<p style='color: green;'>✅ Found " . count($students) . " students</p>";
            echo "<ul>";
            foreach ($students as $student) {
                echo "<li>" . $student['first_name'] . " " . $student['last_name'] . " (" . $student['class_name'] . ")</li>";
            }
            echo "</ul>";
            
            // Test chat window URL
            $first_student = $students[0];
            $chat_url = "teacher/parent_chat_window.php?student_id=" . $first_student['id'] . 
                       "&user_id=" . $first_student['user_id'] . 
                       "&student_name=" . urlencode($first_student['first_name'] . " " . $first_student['last_name']);
            
            echo "<p><strong>Test Chat Window:</strong></p>";
            echo "<p><a href='$chat_url' target='_blank'>Open Chat with " . $first_student['first_name'] . "</a></p>";
            
        } else {
            echo "<p style='color: orange;'>⚠️ No students found for this teacher</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Teacher info not found</p>";
    }
    
} else {
    echo "<p style='color: orange;'>⚠️ User is not a teacher</p>";
    
    // Check if user is a student
    $stmt = $pdo->prepare("
        SELECT ur.name as role_name 
        FROM user_roles ur 
        JOIN user_role_assignments ura ON ur.id = ura.role_id 
        WHERE ura.user_id = ? AND ur.name = 'student'
    ");
    $stmt->execute([$user_id]);
    $student_role = $stmt->fetch();
    
    if ($student_role) {
        echo "<p style='color: green;'>✅ User is a student</p>";
        
        // Get student info
        $stmt = $pdo->prepare("
            SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
                   c.name as class_name
            FROM students s 
            JOIN users u ON s.user_id = u.id 
            JOIN classes c ON s.class_id = c.id
            WHERE s.user_id = ?
        ");
        $stmt->execute([$user_id]);
        $student = $stmt->fetch();
        
        if ($student) {
            echo "<p style='color: green;'>✅ Student info found: " . $student['first_name'] . " " . $student['last_name'] . "</p>";
            
            // Get teachers for this student
            $stmt = $pdo->prepare("
                SELECT DISTINCT t.id, t.employee_id, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
                       sub.name as subject_name
                FROM teachers t 
                JOIN users u ON t.user_id = u.id 
                JOIN teacher_classes tc ON tc.teacher_id = t.id
                JOIN subjects sub ON tc.subject_id = sub.id
                WHERE tc.class_id = ? AND tc.academic_session_id = ?
                ORDER BY u.first_name, u.last_name
            ");
            $stmt->execute([$student['class_id'], $student['academic_session_id']]);
            $teachers = $stmt->fetchAll();
            
            if (!empty($teachers)) {
                echo "<p style='color: green;'>✅ Found " . count($teachers) . " teachers</p>";
                echo "<ul>";
                foreach ($teachers as $teacher) {
                    echo "<li>" . $teacher['first_name'] . " " . $teacher['last_name'] . " (" . $teacher['subject_name'] . ")</li>";
                }
                echo "</ul>";
                
                // Test chat window URL
                $first_teacher = $teachers[0];
                $chat_url = "teacher/parent_chat_window.php?student_id=" . $student['id'] . 
                           "&user_id=" . $student['user_id'] . 
                           "&student_name=" . urlencode($student['first_name'] . " " . $student['last_name']) .
                           "&teacher_id=" . $first_teacher['id'] .
                           "&teacher_user_id=" . $first_teacher['user_id'] .
                           "&teacher_name=" . urlencode($first_teacher['first_name'] . " " . $first_teacher['last_name']);
                
                echo "<p><strong>Test Chat Window:</strong></p>";
                echo "<p><a href='$chat_url' target='_blank'>Open Chat with " . $first_teacher['first_name'] . "</a></p>";
                
            } else {
                echo "<p style='color: orange;'>⚠️ No teachers found for this student</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Student info not found</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ User is neither teacher nor student</p>";
    }
}

// Check if chat tables exist
$tables = ['chat_rooms', 'chat_room_participants', 'chat_messages'];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo "<p style='color: green;'>✅ Table '$table' exists ($count records)</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Table '$table' does not exist or error: " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h2>Quick Links</h2>";
echo "<ul>";
echo "<li><a href='teacher/parent_chat.php'>Teacher Chat Page</a></li>";
echo "<li><a href='student/pages/chat.php'>Student Chat Page</a></li>";
echo "<li><a href='teacher/api/chat_actions.php'>Chat API</a></li>";
echo "</ul>";
?> 