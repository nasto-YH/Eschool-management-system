<?php
/**
 * TV Login API - Get Attendance History
 * Returns attendance history for a specific class on a specific date
 * Uses token-based authentication via tv_tokens table (status = 'linked')
 */

require_once '../../config/database.php';

// Headers
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token parameter is required']);
    exit();
}

// Check if class_id is provided
if (!isset($_GET['class_id']) || empty($_GET['class_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Class ID parameter is required']);
    exit();
}

// Check if date is provided
if (!isset($_GET['date']) || empty($_GET['date'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Date parameter is required']);
    exit();
}

$token = trim($_GET['token']);
$class_id = intval($_GET['class_id']);
$date = $_GET['date'];

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD']);
    exit();
}

try {
    $db = getDB();

    // Validate token: must exist, linked, not expired
    $sql = "SELECT t.*, u.id as user_id, ur.name as role_name
            FROM tv_tokens t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN user_role_assignments ura ON u.id = ura.user_id
            LEFT JOIN user_roles ur ON ura.role_id = ur.id
            WHERE t.token = ?";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();

    if (!$tokenData || $tokenData['status'] !== 'linked') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token not linked to user']);
        exit();
    }

    if (strtotime($tokenData['expires_at']) < time()) {
        // Update token status to expired
        $updateSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
        $updateStmt = $db->getConnection()->prepare($updateSql);
        $updateStmt->execute([$token]);

        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token has expired']);
        exit();
    }

    // Verify user is a teacher
    if ($tokenData['role_name'] !== 'teacher') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Only teachers can access this API']);
        exit();
    }

    // Get teacher ID from token's user_id
    $teacherUserId = $tokenData['user_id'];

    // Get teacher record
    $teacherStmt = $db->getConnection()->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $teacherStmt->execute([$teacherUserId]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Teacher not found']);
        exit();
    }

    // Verify teacher has access to this class
    $classAccessStmt = $db->getConnection()->prepare("
        SELECT COUNT(*) as has_access 
        FROM class_schedules 
        WHERE class_id = ? AND teacher_id = ?
    ");
    $classAccessStmt->execute([$class_id, $teacher['id']]);
    $classAccess = $classAccessStmt->fetch();

    if ($classAccess['has_access'] == 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Teacher does not have access to this class']);
        exit();
    }

    // Get class information
    $classStmt = $db->getConnection()->prepare("
        SELECT id, name, description, capacity 
        FROM classes 
        WHERE id = ? AND is_active = 1
    ");
    $classStmt->execute([$class_id]);
    $class = $classStmt->fetch();

    if (!$class) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Class not found']);
        exit();
    }

    // Get all students in the class
    $studentsStmt = $db->getConnection()->prepare("
        SELECT 
            s.id,
            s.student_id as student_code,
            u.first_name,
            u.last_name,
            CONCAT(u.first_name, ' ', u.last_name) as full_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $studentsStmt->execute([$class_id]);
    $allStudents = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get attendance records for the specific date
    $attendanceStmt = $db->getConnection()->prepare("
        SELECT 
            sa.student_id,
            sa.subject_id,
            sa.status,
            sa.remarks,
            sa.created_at,
            sa.updated_at,
            s.name as subject_name
        FROM student_attendance sa
        JOIN subjects s ON sa.subject_id = s.id
        WHERE sa.class_id = ? AND sa.date = ? AND sa.teacher_id = ?
        ORDER BY sa.student_id, sa.subject_id
    ");
    $attendanceStmt->execute([$class_id, $date, $teacher['id']]);
    $attendanceRecords = $attendanceStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get subjects taught by this teacher in this class with schedule information
    $subjectsStmt = $db->getConnection()->prepare("
        SELECT DISTINCT
            s.id,
            s.name,
            s.code,
            s.description,
            cs.id as schedule_id,
            ts.start_time,
            ts.end_time,
            ts.day_of_week,
            sal.name as salle_name,
            sal.id as salle_id
        FROM class_schedules cs
        JOIN subjects s ON cs.subject_id = s.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        JOIN salles sal ON cs.salle_id = sal.id
        WHERE cs.class_id = ? AND cs.teacher_id = ?
        ORDER BY ts.start_time ASC
    ");
    $subjectsStmt->execute([$class_id, $teacher['id']]);
    $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Organize attendance data by student and subject
    $attendanceByStudent = [];
    foreach ($allStudents as $student) {
        $attendanceByStudent[$student['id']] = [
            'student' => $student,
            'subjects' => []
        ];
        
        // Initialize all subjects for this student
        foreach ($subjects as $subject) {
            $attendanceByStudent[$student['id']]['subjects'][$subject['id']] = [
                'subject' => $subject,
                'attendance' => null
            ];
        }
    }

    // Fill in actual attendance records
    foreach ($attendanceRecords as $record) {
        $student_id = $record['student_id'];
        $subject_id = $record['subject_id'];
        
        if (isset($attendanceByStudent[$student_id]['subjects'][$subject_id])) {
            $attendanceByStudent[$student_id]['subjects'][$subject_id]['attendance'] = [
                'status' => $record['status'],
                'remarks' => $record['remarks'],
                'created_at' => $record['created_at'],
                'updated_at' => $record['updated_at']
            ];
        }
    }

    // Calculate summary statistics
    $total_students = count($allStudents);
    $total_subjects = count($subjects);
    $attendance_summary = [
        'present' => 0,
        'absent' => 0,
        'late' => 0,
        'excused' => 0,
        'not_recorded' => 0
    ];

    foreach ($attendanceByStudent as $studentData) {
        foreach ($studentData['subjects'] as $subjectData) {
            if ($subjectData['attendance']) {
                $status = $subjectData['attendance']['status'];
                if (isset($attendance_summary[$status])) {
                    $attendance_summary[$status]++;
                }
            } else {
                $attendance_summary['not_recorded']++;
            }
        }
    }

    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'class' => [
                'id' => $class['id'],
                'name' => $class['name'],
                'description' => $class['description'],
                'capacity' => $class['capacity']
            ],
            'date' => $date,
            'subjects' => $subjects,
            'students' => array_values($attendanceByStudent),
            'summary' => [
                'total_students' => $total_students,
                'total_subjects' => $total_subjects,
                'total_records' => $total_students * $total_subjects,
                'attendance_breakdown' => $attendance_summary
            ]
        ],
        'message' => 'Attendance history retrieved successfully',
        'teacher' => [
            'id' => $teacher['id'],
            'user_id' => $tokenData['user_id']
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to retrieve attendance history: ' . $e->getMessage()
    ]);
}
?>

