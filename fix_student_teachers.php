<?php
session_start();
require_once 'config/database.php';

echo "<h2>Fix Student Teachers Issue</h2>";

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

// Check if academic_session_id is null or 0
if (!$student['academic_session_id']) {
    echo "<p>⚠️ Student has no academic session ID!</p>";
    
    // Get the most recent academic session
    $stmt = $pdo->prepare("SELECT id, name FROM academic_sessions ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $latest_session = $stmt->fetch();
    
    if ($latest_session) {
        echo "<p>Latest academic session: " . $latest_session['name'] . " (ID: " . $latest_session['id'] . ")</p>";
        
        // Update student's academic session
        $stmt = $pdo->prepare("UPDATE students SET academic_session_id = ? WHERE id = ?");
        $stmt->execute([$latest_session['id'], $student['id']]);
        
        echo "<p>✅ Updated student's academic session to: " . $latest_session['name'] . "</p>";
        
        // Update student variable
        $student['academic_session_id'] = $latest_session['id'];
    } else {
        echo "<p>❌ No academic sessions found in database</p>";
    }
}

// Check if there are any teacher_classes for this student
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM teacher_classes 
    WHERE class_id = ? AND academic_session_id = ?
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
$tc_count = $stmt->fetch();

if ($tc_count['count'] == 0) {
    echo "<p>⚠️ No teacher-class assignments found for this student!</p>";
    
    // Get all active teachers
    $stmt = $pdo->prepare("
        SELECT t.id, t.teacher_id, u.first_name, u.last_name
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE t.is_active = 1
    ");
    $stmt->execute();
    $teachers = $stmt->fetchAll();
    
    // Get all subjects
    $stmt = $pdo->prepare("SELECT id, name FROM subjects");
    $stmt->execute();
    $subjects = $stmt->fetchAll();
    
    if ($teachers && $subjects) {
        echo "<p>Found " . count($teachers) . " teachers and " . count($subjects) . " subjects</p>";
        
        // Create teacher-class assignments
        $assignments_created = 0;
        foreach ($teachers as $teacher) {
            foreach ($subjects as $subject) {
                // Check if assignment already exists
                $stmt = $pdo->prepare("
                    SELECT id FROM teacher_classes 
                    WHERE teacher_id = ? AND class_id = ? AND subject_id = ? AND academic_session_id = ?
                ");
                $stmt->execute([$teacher['id'], $student['class_id'], $subject['id'], $student['academic_session_id']]);
                
                if (!$stmt->fetch()) {
                    // Create new assignment
                    $stmt = $pdo->prepare("
                        INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$teacher['id'], $student['class_id'], $subject['id'], $student['academic_session_id']]);
                    $assignments_created++;
                    
                    echo "<p>✅ Created assignment: {$teacher['first_name']} {$teacher['last_name']} teaches {$subject['name']}</p>";
                }
            }
        }
        
        echo "<p>✅ Created $assignments_created teacher-class assignments</p>";
    } else {
        echo "<p>❌ No teachers or subjects found</p>";
    }
} else {
    echo "<p>✅ Found " . $tc_count['count'] . " teacher-class assignments</p>";
}

// Now test the query again
echo "<h3>Testing Query Again</h3>";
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
    echo "<p>✅ SUCCESS! Found " . count($teachers) . " teachers for this student:</p>";
    foreach ($teachers as $teacher) {
        echo "<p>- {$teacher['first_name']} {$teacher['last_name']} ({$teacher['subject_name']}) - Unread: {$teacher['unread_count']}</p>";
    }
} else {
    echo "<p>❌ Still no teachers found</p>";
}

echo "<h3>Fix Complete</h3>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
echo "<p><a href='test_student_teachers.php'>Test Student Teachers</a></p>";
?> 