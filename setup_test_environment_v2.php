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

// Function to generate a random student ID
function generateStudentId() {
    return 'STU' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
}

// Get active academic session and subsession
function getActiveAcademicSession() {
    global $db;
    $session = $db->fetch("SELECT * FROM academic_sessions WHERE is_active = 1 LIMIT 1");
    if (!$session) {
        die("No active academic session found. Please create one first.\n");
    }
    
    $subsession = $db->fetch("SELECT * FROM academic_subsessions WHERE session_id = ? AND is_active = 1 LIMIT 1", [$session['id']]);
    if (!$subsession) {
        die("No active academic subsession found. Please create one first.\n");
    }
    
    return [
        'session_id' => $session['id'],
        'session_name' => $session['name'],
        'subsession_id' => $subsession['id'],
        'subsession_name' => $subsession['name']
    ];
}

// Start the setup
echo "=== Starting Test Environment Setup ===\n";

// 1. Get active academic session and subsession
echo "Checking academic session...\n";
$academicInfo = getActiveAcademicSession();
$academicSessionId = $academicInfo['session_id'];
$academicSubsessionId = $academicInfo['subsession_id'];

echo "Using academic session: {$academicInfo['session_name']} (Subsession: {$academicInfo['subsession_name']})\n\n";

// 2. Check if 'math1' class exists, if not create it
try {
    echo "Checking for 'math1' class...\n";
    $class = $db->fetch("SELECT id FROM classes WHERE name = 'math1'");
    
    if (!$class) {
        // Create math1 class
        $classData = [
            'name' => 'math1',
            'description' => 'First year mathematics class',
            'capacity' => 30,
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

// 3. Ensure each subject has a teacher
echo "\nEnsuring teachers for each subject...\n";
$subjects = $db->fetchAll("SELECT * FROM subjects WHERE is_active = 1");
$teacherIds = [];

foreach ($subjects as $subject) {
    // Check if subject has any teachers
    $teacher = $db->fetch("SELECT teacher_id FROM teacher_subjects WHERE subject_id = ? LIMIT 1", [$subject['id']]);
    
    if (!$teacher) {
        // Create a teacher for this subject
        $username = strtolower(str_replace(' ', '_', $subject['name'])) . '_teacher';
        $email = $username . '@school.com';
        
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
        
        $userId = dbInsert('users', $userData);
        
        // Assign teacher role (assuming role ID 2 is for teachers)
        $role = $db->fetch("SELECT id FROM user_roles WHERE name = 'teacher'");
        if ($role) {
            dbInsert('user_role_assignments', [
                'user_id' => $userId,
                'role_id' => $role['id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        // Add to teachers table
        $teacherId = dbInsert('teachers', [
            'user_id' => $userId,
            'qualification' => 'Masters in ' . $subject['name'],
            'joining_date' => date('Y-m-d', strtotime('-1 year')),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        // Assign subject to teacher
        dbInsert('teacher_subjects', [
            'teacher_id' => $teacherId,
            'subject_id' => $subject['id'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        echo "Created teacher '{$userData['first_name']} {$userData['last_name']}' for subject: {$subject['name']}\n";
        $teacherIds[$subject['id']] = $teacherId;
    } else {
        $teacherIds[$subject['id']] = $teacher['user_id'];
    }
}

// 4. Create 10 students for the math1 class
echo "\nCreating 10 students for math1 class...\n";

// Get the last student number to continue numbering
$lastStudent = $db->fetch("SELECT COUNT(*) as count FROM students");
$startNumber = $lastStudent ? $lastStudent['count'] + 1 : 1;

for ($i = 0; $i < 10; $i++) {
    $studentNumber = $startNumber + $i;
    $username = 'student' . $studentNumber;
    $email = $username . '@school.com';
    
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
    
    $userId = dbInsert('users', $userData);
    
    // Assign student role (assuming role ID 3 is for students)
    $role = $db->fetch("SELECT id FROM user_roles WHERE name = 'student'");
    if ($role) {
        dbInsert('user_role_assignments', [
            'user_id' => $userId,
            'role_id' => $role['id'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    // Add to students table
    $studentId = dbInsert('students', [
        'user_id' => $userId,
        'student_id' => 'STU' . str_pad($studentNumber, 4, '0', STR_PAD_LEFT),
        'class_id' => $classId,
        'academic_session_id' => $academicSessionId,
        'enrollment_date' => date('Y-m-d'),
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ]);
    
    echo "Created student {$userData['first_name']} {$userData['last_name']} with ID: STU" . str_pad($studentNumber, 4, '0', STR_PAD_LEFT) . "\n";
}

// 5. Create a weekly schedule for math1 class
echo "\nCreating weekly schedule for math1 class...\n";

// Get available time slots
$timeSlots = $db->fetchAll("SELECT * FROM time_slots WHERE is_active = 1 ORDER BY start_time");
if (empty($timeSlots)) {
    die("No time slots found. Please create time slots first.\n");
}

// Get available rooms
$rooms = $db->fetchAll("SELECT id, name FROM salles WHERE is_active = 1");
if (empty($rooms)) {
    die("No rooms found. Please create rooms first.\n");
}

// Days of the week (1 = Monday, 7 = Sunday)
$daysOfWeek = [1, 2, 3, 4, 5]; // Monday to Friday
$startDate = new DateTime('next Monday');

// Create schedule for 2 weeks
for ($week = 0; $week < 2; $week++) {
    foreach ($daysOfWeek as $day) {
        $scheduleDate = clone $startDate;
        $scheduleDate->modify("+$day days");
        
        // Assign 3-4 subjects per day
        $subjectCount = min(4, count($subjects));
        $subjectCount = rand(3, $subjectCount);
        
        // Select random subjects for the day
        $daySubjects = array_rand(array_flip(array_column($subjects, 'id')), $subjectCount);
        if (!is_array($daySubjects)) {
            $daySubjects = [$daySubjects];
        }
        
        // Select random time slots for the day
        $availableSlots = array_rand($timeSlots, $subjectCount);
        if (!is_array($availableSlots)) {
            $availableSlots = [$availableSlots];
        }
        
        foreach ($availableSlots as $index => $slotIndex) {
            $slot = $timeSlots[$slotIndex];
            $subjectId = is_array($daySubjects) ? $daySubjects[$index] : $daySubjects;
            $room = $rooms[array_rand($rooms)];
            
            // Get teacher for this subject
            $teacher = $db->fetch("SELECT teacher_id FROM teacher_subjects WHERE subject_id = ? LIMIT 1", [$subjectId]);
            if (!$teacher) continue;
            
            dbInsert('class_schedules', [
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'teacher_id' => $teacher['teacher_id'],
                'salle_id' => $room['id'],
                'time_slot_id' => $slot['id'],
                'academic_session_id' => $academicSessionId,
                'academic_subsession_id' => $academicSubsessionId,
                'schedule_date' => $scheduleDate->format('Y-m-d'),
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
            $subjectName = $db->fetch("SELECT name FROM subjects WHERE id = ?", [$subjectId])['name'];
            echo "Scheduled $subjectName on {$scheduleDate->format('l, Y-m-d')} at {$slot['start_time']} in {$room['name']}\n";
        }
    }
    
    // Move to next week
    $startDate->modify('+1 week');
}

echo "\n=== Test environment setup completed successfully! ===\n";
