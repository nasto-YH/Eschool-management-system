<?php
/**
 * TV Login API - Get Class Students
 * Returns list of students in a specific class for attendance tracking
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

$token = trim($_GET['token']);
$class_id = intval($_GET['class_id']);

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

    // Get students in the class
    $studentsStmt = $db->getConnection()->prepare("
        SELECT 
            s.id,
            s.student_id as student_code,
            u.first_name,
            u.last_name,
            u.email,
            u.phone,
            s.date_of_birth,
            s.gender,
            s.enrollment_date,
            s.is_active,
            CONCAT(u.first_name, ' ', u.last_name) as full_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $studentsStmt->execute([$class_id]);
    $students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get class schedule information
    $scheduleStmt = $db->getConnection()->prepare("
        SELECT 
            cs.id as schedule_id,
            s.name as subject_name,
            s.id as subject_id,
            sal.name as salle_name,
            ts.start_time,
            ts.end_time,
            ts.day_of_week
        FROM class_schedules cs
        JOIN subjects s ON cs.subject_id = s.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        WHERE cs.class_id = ? AND cs.teacher_id = ?
        ORDER BY ts.start_time
    ");
    $scheduleStmt->execute([$class_id, $teacher['id']]);
    $schedule = $scheduleStmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'class' => [
                'id' => $class['id'],
                'name' => $class['name'],
                'description' => $class['description'],
                'capacity' => $class['capacity'],
                'current_students' => count($students)
            ],
            'students' => $students,
            'schedule' => $schedule
        ],
        'message' => 'Class students retrieved successfully',
        'count' => count($students),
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
        'message' => 'Failed to retrieve class students: ' . $e->getMessage()
    ]);
}
?>

