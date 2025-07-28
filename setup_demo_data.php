<?php
session_start();
require_once 'config/database.php';

echo "<h2>Setup Demo Data for Chat System</h2>";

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

$is_admin = false;
foreach ($roles as $role) {
    if ($role['role_name'] === 'admin') {
        $is_admin = true;
        break;
    }
}

if (!$is_admin) {
    echo "<p>⚠️ This script should be run by an admin</p>";
    echo "<p>But we'll continue anyway...</p>";
}

echo "<p>✅ User logged in (ID: $user_id)</p>";

// Step 1: Check and create academic sessions
echo "<h3>Step 1: Academic Sessions</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM academic_sessions");
$stmt->execute();
$session_count = $stmt->fetch();

if ($session_count['count'] == 0) {
    echo "<p>Creating academic sessions...</p>";
    
    $sessions = [
        ['name' => '2024-2025 Academic Year', 'start_date' => '2024-09-01', 'end_date' => '2025-06-30', 'is_active' => 1],
        ['name' => '2023-2024 Academic Year', 'start_date' => '2023-09-01', 'end_date' => '2024-06-30', 'is_active' => 0]
    ];
    
    foreach ($sessions as $session) {
        $stmt = $pdo->prepare("
            INSERT INTO academic_sessions (name, start_date, end_date, is_active) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$session['name'], $session['start_date'], $session['end_date'], $session['is_active']]);
        echo "<p>✅ Created: {$session['name']}</p>";
    }
} else {
    echo "<p>✅ Found " . $session_count['count'] . " academic sessions</p>";
}

// Step 2: Check and create classes
echo "<h3>Step 2: Classes</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes");
$stmt->execute();
$class_count = $stmt->fetch();

if ($class_count['count'] == 0) {
    echo "<p>Creating classes...</p>";
    
    $classes = [
        ['name' => 'Grade 10A', 'description' => 'Grade 10 Section A'],
        ['name' => 'Grade 10B', 'description' => 'Grade 10 Section B'],
        ['name' => 'Grade 11A', 'description' => 'Grade 11 Section A'],
        ['name' => 'Grade 11B', 'description' => 'Grade 11 Section B']
    ];
    
    foreach ($classes as $class) {
        $stmt = $pdo->prepare("
            INSERT INTO classes (name, description) 
            VALUES (?, ?)
        ");
        $stmt->execute([$class['name'], $class['description']]);
        echo "<p>✅ Created: {$class['name']}</p>";
    }
} else {
    echo "<p>✅ Found " . $class_count['count'] . " classes</p>";
}

// Step 3: Check and create subjects
echo "<h3>Step 3: Subjects</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM subjects");
$stmt->execute();
$subject_count = $stmt->fetch();

if ($subject_count['count'] == 0) {
    echo "<p>Creating subjects...</p>";
    
    $subjects = [
        ['name' => 'Mathematics', 'description' => 'Advanced Mathematics'],
        ['name' => 'Physics', 'description' => 'Physics and Mechanics'],
        ['name' => 'Chemistry', 'description' => 'Chemistry and Reactions'],
        ['name' => 'Biology', 'description' => 'Biology and Life Sciences'],
        ['name' => 'English', 'description' => 'English Language and Literature'],
        ['name' => 'Arabic', 'description' => 'Arabic Language and Literature'],
        ['name' => 'History', 'description' => 'World History'],
        ['name' => 'Geography', 'description' => 'Geography and Earth Sciences']
    ];
    
    foreach ($subjects as $subject) {
        $stmt = $pdo->prepare("
            INSERT INTO subjects (name, description) 
            VALUES (?, ?)
        ");
        $stmt->execute([$subject['name'], $subject['description']]);
        echo "<p>✅ Created: {$subject['name']}</p>";
    }
} else {
    echo "<p>✅ Found " . $subject_count['count'] . " subjects</p>";
}

// Step 4: Check and create teachers
echo "<h3>Step 4: Teachers</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teachers");
$stmt->execute();
$teacher_count = $stmt->fetch();

if ($teacher_count['count'] == 0) {
    echo "<p>Creating teachers...</p>";
    
    // First create users for teachers
    $teacher_users = [
        ['first_name' => 'Ahmed', 'last_name' => 'Mohammed', 'email' => 'ahmed@school.com', 'phone' => '123456789'],
        ['first_name' => 'Fatima', 'last_name' => 'Ali', 'email' => 'fatima@school.com', 'phone' => '123456790'],
        ['first_name' => 'Omar', 'last_name' => 'Hassan', 'email' => 'omar@school.com', 'phone' => '123456791'],
        ['first_name' => 'Aisha', 'last_name' => 'Khalil', 'email' => 'aisha@school.com', 'phone' => '123456792']
    ];
    
    foreach ($teacher_users as $user_data) {
        // Create user
        $stmt = $pdo->prepare("
            INSERT INTO users (first_name, last_name, email, phone, password, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_data['first_name'], $user_data['last_name'], $user_data['email'], $user_data['phone'], password_hash('123456', PASSWORD_DEFAULT)]);
        $user_id = $pdo->lastInsertId();
        
        // Create teacher
        $stmt = $pdo->prepare("
            INSERT INTO teachers (teacher_id, user_id, is_active) 
            VALUES (?, ?, 1)
        ");
        $stmt->execute(['T' . $user_id, $user_id]);
        
        // Assign teacher role
        $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'teacher'");
        $stmt->execute();
        $teacher_role = $stmt->fetch();
        
        if ($teacher_role) {
            $stmt = $pdo->prepare("
                INSERT INTO user_role_assignments (user_id, role_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$user_id, $teacher_role['id']]);
        }
        
        echo "<p>✅ Created teacher: {$user_data['first_name']} {$user_data['last_name']}</p>";
    }
} else {
    echo "<p>✅ Found " . $teacher_count['count'] . " teachers</p>";
}

// Step 5: Check and create students
echo "<h3>Step 5: Students</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students");
$stmt->execute();
$student_count = $stmt->fetch();

if ($student_count['count'] == 0) {
    echo "<p>Creating students...</p>";
    
    // Get first class and academic session
    $stmt = $pdo->prepare("SELECT id FROM classes LIMIT 1");
    $stmt->execute();
    $class = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1");
    $stmt->execute();
    $session = $stmt->fetch();
    
    if ($class && $session) {
        // Create users for students
        $student_users = [
            ['first_name' => 'Mohammed', 'last_name' => 'Ahmed', 'email' => 'mohammed@student.com', 'phone' => '123456793'],
            ['first_name' => 'Sara', 'last_name' => 'Omar', 'email' => 'sara@student.com', 'phone' => '123456794'],
            ['first_name' => 'Ali', 'last_name' => 'Fatima', 'email' => 'ali@student.com', 'phone' => '123456795'],
            ['first_name' => 'Layla', 'last_name' => 'Hassan', 'email' => 'layla@student.com', 'phone' => '123456796']
        ];
        
        foreach ($student_users as $user_data) {
            // Create user
            $stmt = $pdo->prepare("
                INSERT INTO users (first_name, last_name, email, phone, password, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$user_data['first_name'], $user_data['last_name'], $user_data['email'], $user_data['phone'], password_hash('123456', PASSWORD_DEFAULT)]);
            $user_id = $pdo->lastInsertId();
            
            // Create student
            $stmt = $pdo->prepare("
                INSERT INTO students (student_id, user_id, class_id, academic_session_id, is_active) 
                VALUES (?, ?, ?, ?, 1)
            ");
            $stmt->execute(['S' . $user_id, $user_id, $class['id'], $session['id']]);
            
            // Assign student role
            $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'student'");
            $stmt->execute();
            $student_role = $stmt->fetch();
            
            if ($student_role) {
                $stmt = $pdo->prepare("
                    INSERT INTO user_role_assignments (user_id, role_id) 
                    VALUES (?, ?)
                ");
                $stmt->execute([$user_id, $student_role['id']]);
            }
            
            echo "<p>✅ Created student: {$user_data['first_name']} {$user_data['last_name']}</p>";
        }
    } else {
        echo "<p>❌ No class or session found for students</p>";
    }
} else {
    echo "<p>✅ Found " . $student_count['count'] . " students</p>";
}

// Step 6: Create teacher-class assignments
echo "<h3>Step 6: Teacher-Class Assignments</h3>";
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teacher_classes");
$stmt->execute();
$tc_count = $stmt->fetch();

if ($tc_count['count'] == 0) {
    echo "<p>Creating teacher-class assignments...</p>";
    
    // Get all teachers, classes, subjects, and active session
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE is_active = 1");
    $stmt->execute();
    $teachers = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT id FROM classes");
    $stmt->execute();
    $classes = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT id FROM subjects");
    $stmt->execute();
    $subjects = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1");
    $stmt->execute();
    $session = $stmt->fetch();
    
    if ($teachers && $classes && $subjects && $session) {
        $assignments_created = 0;
        
        // Assign each teacher to teach some subjects in some classes
        foreach ($teachers as $teacher) {
            // Randomly select 2-3 subjects for each teacher
            $teacher_subjects = array_rand($subjects, min(3, count($subjects)));
            if (!is_array($teacher_subjects)) {
                $teacher_subjects = [$teacher_subjects];
            }
            
            foreach ($teacher_subjects as $subject_index) {
                $subject = $subjects[$subject_index];
                
                // Assign to 1-2 classes
                $teacher_classes = array_rand($classes, min(2, count($classes)));
                if (!is_array($teacher_classes)) {
                    $teacher_classes = [$teacher_classes];
                }
                
                foreach ($teacher_classes as $class_index) {
                    $class = $classes[$class_index];
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$teacher['id'], $class['id'], $subject['id'], $session['id']]);
                    $assignments_created++;
                }
            }
        }
        
        echo "<p>✅ Created $assignments_created teacher-class assignments</p>";
    } else {
        echo "<p>❌ Missing data for teacher-class assignments</p>";
    }
} else {
    echo "<p>✅ Found " . $tc_count['count'] . " teacher-class assignments</p>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p>✅ Demo data has been created successfully</p>";
echo "<p><a href='test_student_teachers.php'>Test Student Teachers</a></p>";
echo "<p><a href='fix_student_teachers.php'>Fix Student Teachers</a></p>";
echo "<p><a href='student/pages/chat.php'>Go to Student Chat</a></p>";
echo "<p><a href='teacher/parent_chat.php'>Go to Teacher Chat</a></p>";
?> 