<?php
require_once 'config/database.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Starting to insert test data...\n";
    
    // 1. Insert Subjects
    echo "Inserting subjects...\n";
    $subjects = [
        ['Mathematics', 'MATH101', 'Advanced mathematics including algebra, calculus, and geometry'],
        ['English Literature', 'ENG101', 'Study of English literature and composition'],
        ['Physics', 'PHYS101', 'Fundamental principles of physics and mechanics'],
        ['Chemistry', 'CHEM101', 'Study of chemical reactions and molecular structures'],
        ['Biology', 'BIO101', 'Study of living organisms and biological systems'],
        ['History', 'HIST101', 'World history and historical analysis'],
        ['Computer Science', 'CS101', 'Programming and computer fundamentals'],
        ['Art', 'ART101', 'Creative arts and design principles'],
        ['Physical Education', 'PE101', 'Physical fitness and sports activities'],
        ['French', 'FRENCH101', 'French language and culture']
    ];
    $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
    foreach ($subjects as $subject) {
        $stmt->execute($subject);
    }
    echo "Subjects inserted successfully.\n";
    
    // 2. Insert Additional Classes
    echo "Inserting additional classes...\n";
    $classes = [
        ['Class 9A', 'Grade 9 Section A', 30],
        ['Class 9B', 'Grade 9 Section B', 28],
        ['Class 10B', 'Grade 10 Section B', 32],
        ['Class 11A', 'Grade 11 Section A', 25],
        ['Class 11B', 'Grade 11 Section B', 27],
        ['Class 12A', 'Grade 12 Section A', 30],
        ['Class 12B', 'Grade 12 Section B', 29]
    ];
    $stmt = $pdo->prepare("INSERT INTO classes (name, description, capacity) VALUES (?, ?, ?)");
    foreach ($classes as $class) {
        $stmt->execute($class);
    }
    echo "Classes inserted successfully.\n";
    
    // 3. Insert Additional Teachers
    echo "Inserting additional teachers...\n";
    $teachers = [
        ['sarah.wilson', 'sarah.wilson@school.com', 'Sarah', 'Wilson', '+1 (555) 111-1111', 'EMP0003', '2025-08-01', 'Master of Arts', 'English Literature'],
        ['mike.chen', 'mike.chen@school.com', 'Mike', 'Chen', '+1 (555) 222-2222', 'EMP0004', '2025-08-01', 'Master of Science', 'Physics'],
        ['emma.davis', 'emma.davis@school.com', 'Emma', 'Davis', '+1 (555) 333-3333', 'EMP0005', '2025-08-01', 'Master of Science', 'Chemistry'],
        ['david.brown', 'david.brown@school.com', 'David', 'Brown', '+1 (555) 444-4444', 'EMP0006', '2025-08-01', 'Master of Science', 'Biology'],
        ['lisa.garcia', 'lisa.garcia@school.com', 'Lisa', 'Garcia', '+1 (555) 555-5555', 'EMP0007', '2025-08-01', 'Master of Arts', 'History'],
        ['james.lee', 'james.lee@school.com', 'James', 'Lee', '+1 (555) 666-6666', 'EMP0008', '2025-08-01', 'Master of Science', 'Computer Science'],
        ['anna.martinez', 'anna.martinez@school.com', 'Anna', 'Martinez', '+1 (555) 777-7777', 'EMP0009', '2025-08-01', 'Master of Fine Arts', 'Art'],
        ['robert.taylor', 'robert.taylor@school.com', 'Robert', 'Taylor', '+1 (555) 888-8888', 'EMP0010', '2025-08-01', 'Master of Education', 'Physical Education'],
        ['marie.dubois', 'marie.dubois@school.com', 'Marie', 'Dubois', '+1 (555) 999-9999', 'EMP0011', '2025-08-01', 'Master of Arts', 'French Literature']
    ];
    $userStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $teacherStmt = $pdo->prepare("INSERT INTO teachers (user_id, employee_id, hire_date, qualification, specialization, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $roleStmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, 3)");
    $defaultPassword = password_hash('password123', PASSWORD_DEFAULT);
    foreach ($teachers as $teacher) {
        $userStmt->execute([$teacher[0], $teacher[1], $defaultPassword, $teacher[2], $teacher[3], $teacher[4]]);
        $user_id = $pdo->lastInsertId();
        $teacherStmt->execute([$user_id, $teacher[5], $teacher[6], $teacher[7], $teacher[8]]);
        $roleStmt->execute([$user_id]);
    }
    echo "Teachers inserted successfully.\n";
    
    // 4. Insert Students
    echo "Inserting students...\n";
    $students = [
        ['emma.thompson', 'emma.thompson@student.com', 'Emma', 'Thompson', '+1 (555) 100-0001', 'STU0004', 1, '2010-06-03', 'female'],
        ['alex.rodriguez', 'alex.rodriguez@student.com', 'Alex', 'Rodriguez', '+1 (555) 100-0002', 'STU0005', 2, '2010-07-07', 'male'],
        ['sophia.kim', 'sophia.kim@student.com', 'Sophia', 'Kim', '+1 (555) 100-0003', 'STU0006', 3, '2010-08-12', 'female'],
        ['michael.nguyen', 'michael.nguyen@student.com', 'Michael', 'Nguyen', '+1 (555) 100-0004', 'STU0007', 4, '2010-09-15', 'male'],
        ['olivia.patel', 'olivia.patel@student.com', 'Olivia', 'Patel', '+1 (555) 100-0005', 'STU0008', 5, '2010-10-20', 'female'],
        ['william.anderson', 'william.anderson@student.com', 'William', 'Anderson', '+1 (555) 100-0006', 'STU0009', 6, '2010-11-25', 'male'],
        ['ava.thomas', 'ava.thomas@student.com', 'Ava', 'Thomas', '+1 (555) 100-0007', 'STU0010', 7, '2010-12-30', 'female']
    ];
    $userStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $studentStmt = $pdo->prepare("INSERT INTO students (user_id, student_id, class_id, academic_session_id, enrollment_date, date_of_birth, gender, is_active) VALUES (?, ?, ?, 1, CURDATE(), ?, ?, 1)");
    $roleStmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, 4)");
    $defaultPassword = password_hash('password123', PASSWORD_DEFAULT);
    foreach ($students as $student) {
        $userStmt->execute([$student[0], $student[1], $defaultPassword, $student[2], $student[3], $student[4]]);
        $user_id = $pdo->lastInsertId();
        $studentStmt->execute([$user_id, $student[5], $student[6], $student[7], $student[8]]);
        $roleStmt->execute([$user_id]);
    }
    echo "Students inserted successfully.\n";
    
    // 5. Insert Teacher-Subject Assignments
    echo "Inserting teacher-subject assignments...\n";
    $teacherSubjects = [
        [1, 1], // John Smith - Mathematics
        [2, 3], // Sarah Wilson - English Literature
        [3, 4], // Mike Chen - Physics
        [4, 5], // Emma Davis - Chemistry
        [5, 6], // David Brown - Biology
        [6, 7], // Lisa Garcia - History
        [7, 8], // James Lee - Computer Science
        [8, 9], // Anna Martinez - Art
        [9, 10], // Robert Taylor - Physical Education
        [10, 11] // Marie Dubois - French
    ];
    $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
    foreach ($teacherSubjects as $assignment) {
        $stmt->execute($assignment);
    }
    echo "Teacher-subject assignments inserted successfully.\n";
    
    // 6. Insert Class-Subject Assignments
    echo "Inserting class-subject assignments...\n";
    $classSubjects = [
        [1, 1], [1, 2], [1, 3], [1, 4], [1, 5], [1, 6], [1, 7], [1, 8], [1, 10],
        [2, 1], [2, 2], [2, 3], [2, 4], [2, 5], [2, 6], [2, 7], [2, 8],
        [3, 1], [3, 2], [3, 3], [3, 4], [3, 5], [3, 6], [3, 7], [3, 8],
        [4, 1], [4, 2], [4, 3], [4, 4], [4, 5], [4, 6], [4, 7], [4, 8],
        [5, 1], [5, 2], [5, 3], [5, 4], [5, 5], [5, 6], [5, 7], [5, 8],
        [6, 1], [6, 2], [6, 3], [6, 4], [6, 5], [6, 6], [6, 7], [6, 8],
        [7, 1], [7, 2], [7, 3], [7, 4], [7, 5], [7, 6], [7, 7], [7, 8],
        [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 6], [8, 7], [8, 8]
    ];
    $stmt = $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
    foreach ($classSubjects as $assignment) {
        $stmt->execute($assignment);
    }
    echo "Class-subject assignments inserted successfully.\n";
    
    // 7. Insert Teacher-Class Assignments
    echo "Inserting teacher-class assignments...\n";
    $teacherClasses = [
        [1, 1, 1, 1], // John Smith - Class 10A - Mathematics
        [2, 1, 2, 1], // Sarah Wilson - Class 10A - English Literature
        [3, 1, 3, 1], // Mike Chen - Class 10A - Physics
        [4, 1, 4, 1], // Emma Davis - Class 10A - Chemistry
        [5, 1, 5, 1], // David Brown - Class 10A - Biology
        [6, 1, 6, 1], // Lisa Garcia - Class 10A - History
        [7, 1, 7, 1], // James Lee - Class 10A - Computer Science
        [8, 1, 8, 1], // Anna Martinez - Class 10A - Art
        [9, 1, 9, 1], // Robert Taylor - Class 10A - Physical Education
        [10, 1, 10, 1] // Marie Dubois - Class 10A - French
    ];
    $stmt = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) VALUES (?, ?, ?, 1)");
    foreach ($teacherClasses as $assignment) {
        $stmt->execute($assignment);
    }
    echo "Teacher-class assignments inserted successfully.\n";
    
    //8. Insert Class Schedules
    echo "Inserting class schedules...\n";
    $schedules = [
        [1, 1, 1, 1, 1, 1], // Mathematics - John Smith - Monday 8-9 - Salle 204
        [1, 2, 2, 1, 1, 1], // Mathematics - John Smith - Monday 9-10 - Salle 205
        [1, 3, 3, 1, 1, 1], // Mathematics - John Smith - Monday 10-11 - Salle 206
        [1, 4, 4, 1, 1, 1], // Mathematics - John Smith - Monday 11-12 - Salle 207
        [1, 5, 5, 1, 1, 1], // Mathematics - John Smith - Monday 12-13 - Salle 208
        [1, 6, 6, 1, 1, 1], // Mathematics - John Smith - Monday 13-14 - Salle 209
        [1, 7, 7, 1, 1, 1], // Mathematics - John Smith - Monday 14-15 - Salle 210
        [1, 8, 8, 1, 1, 1], // Mathematics - John Smith - Monday 15-16 - Salle 211
        [1, 9, 9, 1, 1, 1], // Mathematics - John Smith - Monday 16-17 - Salle 212
        [1, 10, 10, 1, 1, 1], // Mathematics - John Smith - Monday 17-18 - Salle 213
        [2, 1, 1, 1, 1, 1], // English Literature - Sarah Wilson - Monday 8-9 - Salle 105
        [2, 2, 2, 1, 1, 1], // English Literature - Sarah Wilson - Monday 9-10 - Salle 106
        [2, 3, 3, 1, 1, 1], // English Literature - Sarah Wilson - Monday 10-11 - Salle 107
        [2, 4, 4, 1, 1, 1], // English Literature - Sarah Wilson - Monday 11-12 - Salle 108
        [2, 5, 5, 1, 1, 1], // English Literature - Sarah Wilson - Monday 12-13 - Salle 109
        [2, 6, 6, 1, 1, 1], // English Literature - Sarah Wilson - Monday 13-14 - Salle 110
        [2, 7, 7, 1, 1, 1], // English Literature - Sarah Wilson - Monday 14-15 - Salle 111
        [2, 8, 8, 1, 1, 1], // English Literature - Sarah Wilson - Monday 15-16 - Salle 112
        [2, 9, 9, 1, 1, 1], // English Literature - Sarah Wilson - Monday 16-17 - Salle 113
        [2, 10, 10, 1, 1, 1], // English Literature - Sarah Wilson - Monday 17-18 - Salle 114
        [3, 1, 1, 1, 1, 1], // Physics - Mike Chen - Monday 8-9 - Lab 1
        [3, 2, 2, 1, 1, 1], // Physics - Mike Chen - Monday 9-10 - Lab 2
        [3, 3, 3, 1, 1, 1], // Physics - Mike Chen - Monday 10-11 - Lab 3
        [3, 4, 4, 1, 1, 1], // Physics - Mike Chen - Monday 11-12 - Lab 4
        [3, 5, 5, 1, 1, 1], // Physics - Mike Chen - Monday 12-13 - Lab 5
        [3, 6, 6, 1, 1, 1], // Physics - Mike Chen - Monday 13-14 - Lab 6
        [3, 7, 7, 1, 1, 1], // Physics - Mike Chen - Monday 14-15 - Lab 7
        [3, 8, 8, 1, 1, 1], // Physics - Mike Chen - Monday 15-16 - Lab 8
        [4, 1, 1, 1, 1, 1], // Chemistry - Emma Davis - Monday 8-9 - Salle 301
        [4, 2, 2, 1, 1, 1], // Chemistry - Emma Davis - Monday 9-10 - Salle 302
        [4, 3, 3, 1, 1, 1], // Chemistry - Emma Davis - Monday 10-11 - Salle 303
        [4, 4, 4, 1, 1, 1], // Chemistry - Emma Davis - Monday 11-12 - Salle 304
        [4, 5, 5, 1, 1, 1], // Chemistry - Emma Davis - Monday 12-13 - Salle 305
        [4, 6, 6, 1, 1, 1], // Chemistry - Emma Davis - Monday 13-14 - Salle 306
        [4, 7, 7, 1, 1, 1], // Chemistry - Emma Davis - Monday 14-15 - Salle 307
        [4, 8, 8, 1, 1, 1], // Chemistry - Emma Davis - Monday 15-16 - Salle 308
        [5, 1, 1, 1, 1, 1], // Biology - David Brown - Monday 8-9 - Salle 204
        [5, 2, 2, 1, 1, 1], // Biology - David Brown - Monday 9-10 - Salle 205
        [5, 3, 3, 1, 1, 1], // Biology - David Brown - Monday 10-11 - Salle 206
        [5, 4, 4, 1, 1, 1], // Biology - David Brown - Monday 11-12 - Salle 207
        [5, 5, 5, 1, 1, 1], // Biology - David Brown - Monday 12-13 - Salle 208
        [5, 6, 6, 1, 1, 1], // Biology - David Brown - Monday 13-14 - Salle 209
        [5, 7, 7, 1, 1, 1], // Biology - David Brown - Monday 14-15 - Salle 210
        [5, 8, 8, 1, 1, 1], // Biology - David Brown - Monday 15-16 - Salle 211
        [6, 1, 1, 1, 1, 1], // History - Lisa Garcia - Monday 8-9 - Salle 204
        [6, 2, 2, 1, 1, 1], // History - Lisa Garcia - Monday 9-10 - Salle 205
        [6, 3, 3, 1, 1, 1], // History - Lisa Garcia - Monday 10-11 - Salle 206
        [6, 4, 4, 1, 1, 1], // History - Lisa Garcia - Monday 11-12 - Salle 207
        [6, 5, 5, 1, 1, 1], // History - Lisa Garcia - Monday 12-13 - Salle 208
        [6, 6, 6, 1, 1, 1], // History - Lisa Garcia - Monday 13-14 - Salle 209
        [6, 7, 7, 1, 1, 1], // History - Lisa Garcia - Monday 14-15 - Salle 210
        [6, 8, 8, 1, 1, 1], // History - Lisa Garcia - Monday 15-16 - Salle 211
        [7, 1, 1, 1, 1, 1], // Computer Science - James Lee - Monday 8-9 - Salle 105
        [7, 2, 2, 1, 1, 1], // Computer Science - James Lee - Monday 9-10 - Salle 106
        [7, 3, 3, 1, 1, 1], // Computer Science - James Lee - Monday 10-11 - Salle 107
        [7, 4, 4, 1, 1, 1], // Computer Science - James Lee - Monday 11-12 - Salle 108
        [7, 5, 5, 1, 1, 1], // Computer Science - James Lee - Monday 12-13 - Salle 109
        [7, 6, 6, 1, 1, 1], // Computer Science - James Lee - Monday 13-14 - Salle 110
        [7, 7, 7, 1, 1, 1], // Computer Science - James Lee - Monday 14-15 - Salle 111
        [7, 8, 8, 1, 1, 1], // Computer Science - James Lee - Monday 15-16 - Salle 112
        [8, 1, 1, 1, 1, 1], // Art - Anna Martinez - Monday 8-9 - Salle 105
        [8, 2, 2, 1, 1, 1], // Art - Anna Martinez - Monday 9-10 - Salle 106
        [8, 3, 3, 1, 1, 1], // Art - Anna Martinez - Monday 10-11 - Salle 107
        [8, 4, 4, 1, 1, 1], // Art - Anna Martinez - Monday 11-12 - Salle 108
        [8, 5, 5, 1, 1, 1], // Art - Anna Martinez - Monday 12-13 - Salle 109
        [8, 6, 6, 1, 1, 1], // Art - Anna Martinez - Monday 13-14 - Salle 110
        [8, 7, 7, 1, 1, 1], // Art - Anna Martinez - Monday 14-15 - Salle 111
        [8, 8, 8, 1, 1, 1], // Art - Anna Martinez - Monday 15-16 - Salle 112
        [9, 1, 1, 1, 1, 1], // Physical Education - Robert Taylor - Monday 8-9 - Salle 301
        [9, 2, 2, 1, 1, 1], // Physical Education - Robert Taylor - Monday 9-10 - Salle 302
        [9, 3, 3, 1, 1, 1], // Physical Education - Robert Taylor - Monday 10-11 - Salle 303
        [9, 4, 4, 1, 1, 1], // Physical Education - Robert Taylor - Monday 11-12 - Salle 304
        [9, 5, 5, 1, 1, 1], // Physical Education - Robert Taylor - Monday 12-13 - Salle 305
        [9, 6, 6, 1, 1, 1], // Physical Education - Robert Taylor - Monday 13-14 - Salle 306
        [9, 7, 7, 1, 1, 1], // Physical Education - Robert Taylor - Monday 14-15 - Salle 307
        [9, 8, 8, 1, 1, 1], // Physical Education - Robert Taylor - Monday 15-16 - Salle 308
        [10, 1, 1, 1, 1, 1], // French - Marie Dubois - Monday 8-9 - Salle 105
        [10, 2, 2, 1, 1, 1], // French - Marie Dubois - Monday 9-10 - Salle 106
        [10, 3, 3, 1, 1, 1], // French - Marie Dubois - Monday 10-11 - Salle 107
        [10, 4, 4, 1, 1, 1], // French - Marie Dubois - Monday 11-12 - Salle 108
        [10, 5, 5, 1, 1, 1], // French - Marie Dubois - Monday 12-13 - Salle 109
        [10, 6, 6, 1, 1, 1], // French - Marie Dubois - Monday 13-14 - Salle 110
        [10, 7, 7, 1, 1, 1], // French - Marie Dubois - Monday 14-15 - Salle 111
        [10, 8, 8, 1, 1, 1]  // French - Marie Dubois - Monday 15-16 - Salle 112
    ];
    $stmt = $pdo->prepare("INSERT INTO class_schedules (class_id, subject_id, teacher_id, time_slot_id, salle_id, academic_session_id) VALUES (?, ?, ?, ?, ?, 1)");
    foreach ($schedules as $schedule) {
        $stmt->execute($schedule);
    }
    echo "Class schedules inserted successfully.\n";
    
    // 9. Insert Attendance Data
    echo "Inserting attendance data...\n";
    $attendanceData = [];
    $studentIds = [3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30]; // Student IDs
    $statuses = ['present', 'absent', 'late', 'excused'];
    
    // Generate attendance for the last 30 days
    for ($day = 0; $day < 30; $day++) {
        $date = date('Y-m-d', strtotime("-$day days"));
        foreach ($studentIds as $student_id) {
            $status = $statuses[array_rand($statuses)];
            $remarks = $status === 'absent' ? 'Sick leave' : ($status === 'late' ? 'Traffic delay' : null);
            
            $attendanceData[] = [$student_id, 1, 2, $date, $status, $remarks, 2];
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($attendanceData as $attendance) {
        $stmt->execute($attendance);
    }
    echo "Attendance data inserted successfully.\n";
    
    //10. Insert Exam Schedules
    echo "Inserting exam schedules...\n";
    $examSchedules = [
        ['Mathematics Mid-Term', 1, 1, 2, '2025-02-15', '09:00:00', '11:00:00', 1, 100, 40, 'Bring calculator and ruler'],
        ['English Literature Quiz', 2, 1, 1, '2025-02-20', '10:00:00', '11:00:00', 2, 20, 8, 'Open book exam'],
        ['Physics Final', 3, 1, 3, '2025-03-10', '14:00:00', '16:00:00', 3, 100, 40, 'Formula sheet provided'],
        ['Chemistry Assignment', 4, 1, 4, '2025-02-25', '15:00:00', '16:00:00', 4, 30, 15, 'Lab report submission'],
        ['Biology Quiz', 5, 1, 1, '2025-03-05', '11:00:00', '12:00:00', 5, 20, 8, 'Multiple choice questions']
    ];
    $stmt = $pdo->prepare("INSERT INTO exam_schedules (title, subject_id, class_id, exam_type_id, exam_date, start_time, end_time, salle_id, total_marks, passing_marks, instructions, academic_session_id, academic_subsession_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)");
    foreach ($examSchedules as $exam) {
        $stmt->execute($exam);
    }
    echo "Exam schedules inserted successfully.\n";

    // 11. Insert Student Grades
    echo "Inserting student grades...\n";
    $grades = [
        // [student_id, exam_schedule_id, marks_obtained, percentage, grade, remarks, created_by]
        [1, 1, 85, 85.00, 'B', 'Good job', 2],
        [2, 1, 92, 92.00, 'A', 'Excellent', 2],
        [3, 1, 78, 78.00, 'C', 'Needs improvement', 2],
        [4, 2, 88, 88.00, 'B', 'Well done', 2],
        [5, 2, 95, 95.00, 'A', 'Outstanding', 2],
        [6, 3, 67, 67.00, 'D', 'Study harder', 2],
        [7, 3, 80, 80.00, 'B', 'Solid work', 2]
    ];
    $stmt = $pdo->prepare("INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, percentage, grade, remarks, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($grades as $grade) {
        $stmt->execute($grade);
    }
    echo "Student grades inserted successfully.\n";

    // 12. Insert Courses/Materials
    echo "Inserting course materials...\n";
    $courses = [
        // [title, description, subject_id, class_id, teacher_id, academic_session_id, academic_subsession_id, content_url, file_type, is_published]
        ['Algebra Fundamentals', 'Introduction to algebraic expressions and equations', 1, 1, 1, 1, 1, 'https://example.com/algebra.pdf', 'pdf', 1],
        ['Shakespeare Analysis', 'Study of Shakespearean literature and themes', 2, 1, 2, 1, 1, 'https://example.com/shakespeare.doc', 'doc', 1],
        ['Mechanics Basics', 'Fundamental principles of classical mechanics', 3, 1, 3, 1, 1, 'https://example.com/mechanics.ppt', 'ppt', 1],
        ['Chemical Reactions', 'Types of chemical reactions and balancing equations', 4, 1, 4, 1, 1, 'https://example.com/chemistry.mp4', 'video', 1],
        ['Cell Biology', 'Structure and function of cells', 5, 1, 5, 1, 1, 'https://example.com/biology.pdf', 'pdf', 1]
    ];
    $stmt = $pdo->prepare("INSERT INTO courses (title, description, subject_id, class_id, teacher_id, academic_session_id, academic_subsession_id, content_url, file_type, is_published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($courses as $course) {
        $stmt->execute($course);
    }
    echo "Course materials inserted successfully.\n";

    // 13. Insert Events
    echo "Inserting events...\n";
    $events = [
        // [title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active, created_by]
        ['Parent-Teacher Meeting', 'Quarterly parent-teacher conference', '2025-02-28', '14:00:00', '16:00:00', 'School Auditorium', 'meeting', 'all', null, 1, 1],
        ['Science Fair', 'Annual science project exhibition', '2025-03-15', '09:00:00', '15:00:00', 'School Gymnasium', 'academic', 'students', null, 1, 1],
        ['Sports Day', 'Annual athletic competition', '2025-04-10', '08:00:00', '17:00:00', 'School Grounds', 'sports', 'all', null, 1, 1],
        ['Art Exhibition', 'Student artwork showcase', '2025-05-20', '10:00:00', '18:00:00', 'Art Gallery', 'cultural', 'all', null, 1, 1],
        ['Graduation Ceremony', 'Class of 2025 graduation', '2025-06-15', '18:00:00', '20:00:00', 'School Auditorium', 'academic', 'all', null, 1, 1]
    ];
    $stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($events as $event) {
        $stmt->execute($event);
    }
    echo "Events inserted successfully.\n";

    // 14. Insert Chat Rooms and Messages
    echo "Inserting chat rooms and messages...\n";
    $chatRooms = [
        // [room_name, room_type]
        ['Class 10A General', 'student_teacher'],
        ['Mathematics Help', 'student_teacher'],
        ['English Literature Discussion', 'student_teacher'],
        ['Science Club', 'student_teacher']
    ];
    $stmtRoom = $pdo->prepare("INSERT INTO chat_rooms (room_name, room_type) VALUES (?, ?)");
    $roomIds = [];
    foreach ($chatRooms as $room) {
        $stmtRoom->execute($room);
        $roomIds[] = $pdo->lastInsertId();
    }
    // Add participants (for simplicity, add user IDs 1-10 to each room)
    $stmtParticipant = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?)");
    foreach ($roomIds as $room_id) {
        for ($user_id = 1; $user_id <= 10; $user_id++) {
            $stmtParticipant->execute([$room_id, $user_id]);
        }
    }
    // Add some sample messages
    $messages = [
        // [room_id, sender_id, message, message_type, is_read]
        [$roomIds[0], 1, 'Welcome to Class 10A!', 'text', 0],
        [$roomIds[0], 2, 'Hello everyone!', 'text', 0],
        [$roomIds[1], 3, 'Any questions about today\'s math lesson?', 'text', 0],
        [$roomIds[1], 4, 'I need help with algebra.', 'text', 0],
        [$roomIds[2], 5, 'Don\'t forget to read Chapter 5 for tomorrow.', 'text', 0],
        [$roomIds[3], 6, 'Great work on the physics experiment!', 'text', 0]
    ];
    $stmtMsg = $pdo->prepare("INSERT INTO chat_messages (room_id, sender_id, message, message_type, is_read) VALUES (?, ?, ?, ?, ?)");
    foreach ($messages as $msg) {
        $stmtMsg->execute($msg);
    }
    echo "Chat rooms and messages inserted successfully.\n";

    // 15. Insert Support Tickets
    echo "Inserting support tickets...\n";
    $tickets = [
        // [title, description, category_id, priority, status, created_by, assigned_to]
        ['Technical Issue with Login', 'I cannot access my account. Getting an error message.', 1, 'high', 'open', 3, null],
        ['Question about Assignment', 'I need clarification on the math homework due tomorrow.', 2, 'medium', 'open', 4, null],
        ['Payment Issue', 'I paid the tuition fee but it still shows as pending.', 3, 'high', 'in_progress', 5, null],
        ['General Inquiry', 'What are the school hours for next week?', 4, 'low', 'resolved', 6, null],
        ['Grade Dispute', 'I believe there was an error in my physics exam grade.', 2, 'high', 'open', 7, null]
    ];
    $stmt = $pdo->prepare("INSERT INTO tickets (title, description, category_id, priority, status, created_by, assigned_to) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($tickets as $ticket) {
        $stmt->execute($ticket);
    }
    echo "Support tickets inserted successfully.\n";

    // 16. Insert Notifications
    echo "Inserting notifications...\n";
    $notifications = [
        // [user_id, type_id, title, message, related_entity_type, related_entity_id, is_read]
        [1, 1, 'Grade Updated', 'Your mathematics grade has been updated.', 'grade', 1, 0],
        [2, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 1, 0],
        [3, 3, 'Attendance Marked', 'Your attendance has been marked for today.', 'attendance', 1, 0],
        [4, 4, 'Schedule Update', 'Your class schedule has been updated.', 'schedule', 1, 0],
        [5, 5, 'Exam Reminder', 'Don\'t forget about tomorrow\'s physics exam.', 'exam', 3, 0],
        [6, 6, 'New Message', 'You have a new message in the class chat.', 'chat', 1, 0],
        [7, 7, 'Ticket Update', 'Your support ticket has been updated.', 'ticket', 1, 0],
        [8, 8, 'Payment Confirmed', 'Your payment has been confirmed.', 'payment', 1, 0],
        [9, 9, 'New Event', 'A new event has been scheduled.', 'event', 1, 0]
    ];
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type_id, title, message, related_entity_type, related_entity_id, is_read) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($notifications as $notification) {
        $stmt->execute($notification);
    }
    echo "Notifications inserted successfully.\n";

    echo "✅ All test data has been inserted successfully!\n";
    echo "📊 Summary of inserted data:\n";
    echo "- 10 subjects\n";
    echo "- 8 classes\n";
    echo "- 9 additional teachers\n";
    echo "- 7 students\n";
    echo "- Teacher-Subject Assignments\n";
    echo "- Class-Subject Assignments\n";
    echo "- Teacher-Class Assignments\n";
    echo "- Class Schedules\n";
    echo "- 30 days of Attendance Data\n";
    echo "- 5 exam schedules\n";
    echo "- Student Grades\n";
    echo "- 5 course materials\n";
    echo "- 5 events\n";
    echo "- ChatRooms and Messages\n";
    echo "- 5 support tickets\n";
    echo "- 9 notifications\n";
    echo "🎯 You can now test the teacher portal with this comprehensive dataset!\n";
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
} 