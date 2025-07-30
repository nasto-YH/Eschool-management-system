<?php
require_once 'config/database.php';

// Database connection
$db = getDB();
$pdo = $db->getConnection();

// Function to execute an INSERT query and return the last insert ID
function dbInsert($table, $data) {
    global $pdo;
    $columns = implode(', ', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    
    $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = $pdo->prepare($sql);
    
    foreach ($data as $key => $value) {
        $stmt->bindValue(":$key", $value);
    }
    
    $stmt->execute();
    return $pdo->lastInsertId();
}

// Function to generate random data
function generateRandomName($type = 'first') {
    $firstNames = ['John', 'Jane', 'Michael', 'Emily', 'David', 'Sarah', 'Robert', 'Lisa', 'James', 'Jennifer'];
    $lastNames = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Miller', 'Davis', 'Garcia', 'Rodriguez', 'Wilson'];
    
    if ($type === 'first') {
        return $firstNames[array_rand($firstNames)];
    } else {
        return $lastNames[array_rand($lastNames)];
    }
}

// 1. Check if 'math1' class exists, if not create it
try {
    $class = $db->fetch("SELECT id FROM classes WHERE name = 'math1'");
    
    if (!$class) {
        // Create math1 class
        $classData = [
            'name' => 'math1',
            'section' => 'A',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $classId = dbInsert('classes', $classData);
        echo "Created new class 'math1' with ID: $classId\n";
    } else {
        $classId = $class['id'];
        echo "Using existing class 'math1' with ID: $classId\n";
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}

// 2. Get all subjects
$subjects = $db->fetchAll("SELECT id, name FROM subjects WHERE is_active = 1");

// 3. Ensure each subject has at least one teacher
echo "\nEnsuring teachers for each subject...\n";
$teacherCount = 0;

foreach ($subjects as $subject) {
    // Check if subject has any teachers
    $teacher = $db->fetch("SELECT COUNT(*) as count FROM teacher_subjects WHERE subject_id = ?", [$subject['id']]);
    
    if ($teacher['count'] == 0) {
        // Create a teacher for this subject
        $username = strtolower(str_replace(' ', '', $subject['name'])) . '_teacher';
        $email = $username . '@school.com';
        
        // Check if teacher user already exists
        $existingUser = $db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
        
        if (!$existingUser) {
            // Create user
            $userData = [
                'username' => $username,
                'email' => $email,
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'first_name' => generateRandomName('first'),
                'last_name' => generateRandomName('last'),
                'phone' => '+1 (555) ' . rand(100, 999) . '-' . rand(1000, 9999),
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $userId = $db->insert('users', $userData);
            
            // Assign teacher role
            $role = $db->fetch("SELECT id FROM user_roles WHERE name = 'teacher'");
            if ($role) {
                $db->insert('user_role_assignments', [
                    'user_id' => $userId,
                    'role_id' => $role['id']
                ]);
            }
            
            // Create teacher record
            $teacherData = [
                'user_id' => $userId,
                'qualification' => 'Masters in ' . $subject['name'],
                'joining_date' => date('Y-m-d', strtotime('-' . rand(1, 5) . ' years')),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $teacherId = $db->insert('teachers', $teacherData);
            
            // Assign subject to teacher
            $db->insert('teacher_subjects', [
                'teacher_id' => $teacherId,
                'subject_id' => $subject['id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            echo "Created teacher '{$username}' for subject '{$subject['name']}'\n";
            $teacherCount++;
        }
    }
}

echo "Ensured teachers for all subjects. Created $teacherCount new teachers.\n";

// 4. Create 10 students in math1 class
echo "\nCreating 10 students for math1 class...\n";
$studentCount = 0;

for ($i = 1; $i <= 10; $i++) {
    $username = 'student' . ($i + 10); // Start from student11 to avoid conflicts
    $email = $username . '@school.com';
    
    // Check if student already exists
    $existingUser = $db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
    
    if (!$existingUser) {
        // Create user
        $userData = [
            'username' => $username,
            'email' => $email,
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'first_name' => 'Student' . $i,
            'last_name' => 'Last' . $i,
            'phone' => '+1 (555) ' . rand(100, 999) . '-' . rand(1000, 9999),
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $userId = dbInsert('users', $userData);
        
        // Assign student role
        $role = $db->fetch("SELECT id FROM user_roles WHERE name = 'student'");
        if ($role) {
            dbInsert('user_role_assignments', [
                'user_id' => $userId,
                'role_id' => $role['id']
            ]);
        }
        
        // Create student record
        $studentData = [
            'user_id' => $userId,
            'admission_number' => 'STU' . date('Y') . str_pad($i, 4, '0', STR_PAD_LEFT),
            'admission_date' => date('Y-m-d', strtotime('-' . rand(1, 12) . ' months')),
            'class_id' => $classId,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        dbInsert('students', $studentData);
        
        echo "Created student '{$username}' in math1 class\n";
        $studentCount++;
    }
}

echo "Created $studentCount new students in math1 class.\n";

// 5. Create a schedule for math1 class
echo "\nCreating schedule for math1 class...\n";

// Sample schedule data (Mon-Fri, 5 periods per day)
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$periods = [1, 2, 3, 4, 5];
$scheduleEntries = 0;

foreach ($days as $day) {
    // Shuffle subjects for each day
    shuffle($subjects);
    
    foreach ($periods as $period) {
        // Get a random subject for this period
        $subject = $subjects[array_rand($subjects)];
        
        // Get a teacher for this subject
        $teacher = $db->fetch("
            SELECT t.id 
            FROM teachers t
            JOIN teacher_subjects ts ON t.id = ts.teacher_id
            WHERE ts.subject_id = ?
            ORDER BY RAND()
            LIMIT 1
        ", [$subject['id']]);
        
        if ($teacher) {
            // Check if schedule entry already exists
            $exists = $db->fetch("
                SELECT id FROM class_schedules 
                WHERE class_id = ? AND day = ? AND period = ?
            ", [$classId, $day, $period]);
            
            if (!$exists) {
                $scheduleData = [
                    'class_id' => $classId,
                    'subject_id' => $subject['id'],
                    'teacher_id' => $teacher['id'],
                    'day' => $day,
                    'period' => $period,
                    'start_time' => date('H:i:s', strtotime('08:00:00') + (($period - 1) * 3600)),
                    'end_time' => date('H:i:s', strtotime('08:45:00') + (($period - 1) * 3600)),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                dbInsert('class_schedules', $scheduleData);
                $scheduleEntries++;
            }
        }
    }
}

echo "Created $scheduleEntries schedule entries for math1 class.\n";

// 6. Create sample courses and lessons
echo "\nCreating sample courses and lessons...\n";
$courseCount = 0;
$lessonCount = 0;

foreach ($subjects as $subject) {
    // Create a course for each subject
    $courseData = [
        'title' => $subject['name'] . ' Fundamentals',
        'description' => 'Introduction to ' . $subject['name'],
        'subject_id' => $subject['id'],
        'class_id' => $classId,
        'created_by' => 1, // Assuming admin user with ID 1
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $courseId = dbInsert('courses', $courseData);
    $courseCount++;
    
    // Create 3-5 lessons for each course
    $numLessons = rand(3, 5);
    for ($i = 1; $i <= $numLessons; $i++) {
dbInsert('lessons', [
            'course_id' => $courseId,
            'title' => 'Lesson ' . $i . ': Introduction to ' . $subject['name'] . ' Part ' . $i,
            'content' => 'This is the content for ' . $subject['name'] . ' Lesson ' . $i . '.',
            'order' => $i,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        $lessonCount++;
    }
    
    echo "Created course '{$courseData['title']}' with $numLessons lessons\n";
}

echo "\nSetup complete! Created $courseCount courses and $lessonCount lessons.\n";

echo "\nTest Environment Setup Summary:";
echo "\n- Ensured 'math1' class exists";
echo "\n- Created $teacherCount new teachers for subjects";
echo "\n- Created $studentCount new students in math1 class";
echo "\n- Created $scheduleEntries schedule entries for math1 class";
echo "\n- Created $courseCount courses with $lessonCount total lessons";
echo "\n\nDefault password for all accounts: password123\n";
?>
