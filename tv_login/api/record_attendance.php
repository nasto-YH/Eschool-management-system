<?php
/**
 * TV Login API - Record Attendance
 * Records attendance for students in a specific class and subject
 * Uses token-based authentication via tv_tokens table (status = 'linked')
 */

require_once '../../config/database.php';

// Headers
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit();
}

// Validate required fields
$required_fields = ['token', 'class_id', 'subject_id', 'date', 'attendance_data'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

$token = trim($input['token']);
$class_id = intval($input['class_id']);
$subject_id = intval($input['subject_id']);
$date = $input['date'];
$attendance_data = $input['attendance_data'];

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD']);
    exit();
}

// Validate attendance_data structure
if (!is_array($attendance_data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'attendance_data must be an array']);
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

    // Verify teacher has access to this class and subject with schedule information
    $classAccessStmt = $db->getConnection()->prepare("
        SELECT cs.id as schedule_id, cs.schedule_date, ts.start_time, ts.end_time, ts.day_of_week, sal.name as salle_name
        FROM class_schedules cs
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        JOIN salles sal ON cs.salle_id = sal.id
        WHERE cs.class_id = ? AND cs.subject_id = ? AND cs.teacher_id = ?
    ");
    $classAccessStmt->execute([$class_id, $subject_id, $teacher['id']]);
    $classAccess = $classAccessStmt->fetch();

    if (!$classAccess) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Teacher does not have access to this class/subject combination']);
        exit();
    }

    // Verify class exists
    $classStmt = $db->getConnection()->prepare("SELECT id, name FROM classes WHERE id = ? AND is_active = 1");
    $classStmt->execute([$class_id]);
    $class = $classStmt->fetch();

    if (!$class) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Class not found']);
        exit();
    }

    // Verify subject exists
    $subjectStmt = $db->getConnection()->prepare("SELECT id, name FROM subjects WHERE id = ? AND is_active = 1");
    $subjectStmt->execute([$subject_id]);
    $subject = $subjectStmt->fetch();

    if (!$subject) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Subject not found']);
        exit();
    }

    // Start transaction
    $db->getConnection()->beginTransaction();

    $success_count = 0;
    $error_count = 0;
    $errors = [];

    foreach ($attendance_data as $attendance) {
        // Validate attendance record structure
        if (!isset($attendance['student_id']) || !isset($attendance['status'])) {
            $error_count++;
            $errors[] = "Invalid attendance record structure for student";
            continue;
        }

        $student_id = intval($attendance['student_id']);
        $status = strtolower(trim($attendance['status']));
        $remarks = isset($attendance['remarks']) ? trim($attendance['remarks']) : '';

        // Validate status
        $valid_statuses = ['present', 'absent', 'late', 'excused'];
        if (!in_array($status, $valid_statuses)) {
            $error_count++;
            $errors[] = "Invalid status '$status' for student ID $student_id. Valid statuses: " . implode(', ', $valid_statuses);
            continue;
        }

        // Verify student exists and is in the class
        $studentStmt = $db->getConnection()->prepare("
            SELECT id FROM students 
            WHERE id = ? AND class_id = ? AND is_active = 1
        ");
        $studentStmt->execute([$student_id, $class_id]);
        $student = $studentStmt->fetch();

        if (!$student) {
            $error_count++;
            $errors[] = "Student ID $student_id not found in class $class_id";
            continue;
        }

        // Check if attendance already exists for this student on this date
        $existingStmt = $db->getConnection()->prepare("
            SELECT id FROM student_attendance 
            WHERE student_id = ? AND class_id = ? AND subject_id = ? AND date = ?
        ");
        $existingStmt->execute([$student_id, $class_id, $subject_id, $date]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            // Update existing attendance
            $updateStmt = $db->getConnection()->prepare("
                UPDATE student_attendance 
                SET status = ?, remarks = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$status, $remarks, $existing['id']]);
        } else {
            // Insert new attendance
            $insertStmt = $db->getConnection()->prepare("
                INSERT INTO student_attendance 
                (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $insertStmt->execute([$student_id, $class_id, $subject_id, $teacher['id'], $date, $status, $remarks, $teacher['id']]);
        }

        $success_count++;
    }

    // Commit transaction
    $db->getConnection()->commit();

    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'class' => [
                'id' => $class['id'],
                'name' => $class['name']
            ],
            'subject' => [
                'id' => $subject['id'],
                'name' => $subject['name']
            ],
            'date' => $date,
            'schedule' => [
                'schedule_id' => $classAccess['schedule_id'],
                'schedule_date' => $classAccess['schedule_date'],
                'start_time' => $classAccess['start_time'],
                'end_time' => $classAccess['end_time'],
                'day_of_week' => $classAccess['day_of_week'],
                'salle_name' => $classAccess['salle_name']
            ],
            'records_processed' => count($attendance_data),
            'success_count' => $success_count,
            'error_count' => $error_count
        ],
        'message' => "Attendance recorded successfully. $success_count records processed, $error_count errors.",
        'teacher' => [
            'id' => $teacher['id'],
            'user_id' => $tokenData['user_id']
        ]
    ];

    if ($error_count > 0) {
        $response['errors'] = $errors;
    }

    echo json_encode($response);

} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($db) && $db->getConnection()->inTransaction()) {
        $db->getConnection()->rollBack();
    }

    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to record attendance: ' . $e->getMessage()
    ]);
}
?>

