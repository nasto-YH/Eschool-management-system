<?php
/**
 * TV Login API - Update Attendance
 * Updates existing attendance records for students
 * Uses token-based authentication via tv_tokens table (status = 'linked')
 */

require_once '../../config/database.php';

// Headers
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: PUT');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Check if it's a PUT request
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use PUT']);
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
$required_fields = ['token', 'updates'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

$token = trim($input['token']);
$updates = $input['updates'];

// Validate updates structure
if (!is_array($updates)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'updates must be an array']);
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

    // Start transaction
    $db->getConnection()->beginTransaction();

    $success_count = 0;
    $error_count = 0;
    $errors = [];
    $updated_records = [];

    foreach ($updates as $update) {
        // Validate update record structure
        if (!isset($update['attendance_id']) || !isset($update['status'])) {
            $error_count++;
            $errors[] = "Invalid update record structure. Missing attendance_id or status";
            continue;
        }

        $attendance_id = intval($update['attendance_id']);
        $status = strtolower(trim($update['status']));
        $remarks = isset($update['remarks']) ? trim($update['remarks']) : '';

        // Validate status
        $valid_statuses = ['present', 'absent', 'late', 'excused'];
        if (!in_array($status, $valid_statuses)) {
            $error_count++;
            $errors[] = "Invalid status '$status'. Valid statuses: " . implode(', ', $valid_statuses);
            continue;
        }

        // Verify attendance record exists and belongs to this teacher with schedule information
        $attendanceStmt = $db->getConnection()->prepare("
            SELECT 
                sa.id,
                sa.student_id,
                sa.class_id,
                sa.subject_id,
                sa.date,
                sa.status as current_status,
                sa.remarks as current_remarks,
                c.name as class_name,
                s.name as subject_name,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                cs.id as schedule_id,
                ts.start_time,
                ts.end_time,
                ts.day_of_week,
                sal.name as salle_name
            FROM student_attendance sa
            JOIN classes c ON sa.class_id = c.id
            JOIN subjects s ON sa.subject_id = s.id
            JOIN students st ON sa.student_id = st.id
            JOIN users u ON st.user_id = u.id
            LEFT JOIN class_schedules cs ON cs.class_id = sa.class_id AND cs.subject_id = sa.subject_id AND cs.teacher_id = sa.teacher_id
            LEFT JOIN time_slots ts ON cs.time_slot_id = ts.id
            LEFT JOIN salles sal ON cs.salle_id = sal.id
            WHERE sa.id = ? AND sa.teacher_id = ?
        ");
        $attendanceStmt->execute([$attendance_id, $teacher['id']]);
        $attendanceRecord = $attendanceStmt->fetch();

        if (!$attendanceRecord) {
            $error_count++;
            $errors[] = "Attendance record ID $attendance_id not found or access denied";
            continue;
        }

        // Update the attendance record
        $updateStmt = $db->getConnection()->prepare("
            UPDATE student_attendance 
            SET status = ?, remarks = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $updateStmt->execute([$status, $remarks, $attendance_id]);

        // Record the update details
        $updated_records[] = [
            'attendance_id' => $attendance_id,
            'student_name' => $attendanceRecord['student_name'],
            'class_name' => $attendanceRecord['class_name'],
            'subject_name' => $attendanceRecord['subject_name'],
            'date' => $attendanceRecord['date'],
            'schedule' => [
                'schedule_id' => $attendanceRecord['schedule_id'],
                'start_time' => $attendanceRecord['start_time'],
                'end_time' => $attendanceRecord['end_time'],
                'day_of_week' => $attendanceRecord['day_of_week'],
                'salle_name' => $attendanceRecord['salle_name']
            ],
            'previous_status' => $attendanceRecord['current_status'],
            'new_status' => $status,
            'previous_remarks' => $attendanceRecord['current_remarks'],
            'new_remarks' => $remarks
        ];

        $success_count++;
    }

    // Commit transaction
    $db->getConnection()->commit();

    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'records_processed' => count($updates),
            'success_count' => $success_count,
            'error_count' => $error_count,
            'updated_records' => $updated_records
        ],
        'message' => "Attendance updated successfully. $success_count records updated, $error_count errors.",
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
        'message' => 'Failed to update attendance: ' . $e->getMessage()
    ]);
}
?>

