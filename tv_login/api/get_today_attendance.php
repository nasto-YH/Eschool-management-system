<?php
/**
 * TV Login API - Get Today's Attendance Schedule
 * Returns all classes scheduled for today with times for attendance tracking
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

$token = trim($_GET['token']);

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

    // Get teacher record with user details
    $teacherStmt = $db->getConnection()->prepare("
        SELECT t.id, u.first_name, u.last_name, u.email, u.username 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.user_id = ?
    ");
    $teacherStmt->execute([$teacherUserId]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Teacher not found']);
        exit();
    }

    // Get today's date
    $today = date('Y-m-d');
    
    // Get the day of week for today (lowercase for database enum)
    $day_of_week = strtolower(date('l')); // Monday, Tuesday, etc.

    // Query to get today's classes for the teacher
    $query = "
        SELECT 
            cs.id AS schedule_id,
            cs.schedule_date,
            c.name AS class_name,
            c.id AS class_id,
            c.description AS class_description,
            c.capacity AS class_capacity,
            s.name AS subject_name,
            s.id AS subject_id,
            s.description AS subject_description,
            s.code AS subject_code,
            sal.name AS salle_name,
            sal.id AS salle_id,
            ts.start_time,
            ts.end_time,
            ts.day_of_week,
            CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
            u.first_name AS teacher_first_name,
            u.last_name AS teacher_last_name,
            u.email AS teacher_email,
            u.username AS teacher_username,
            ass.name AS subsession_name,
            ass.id AS subsession_id,
            aas.name AS session_name,
            aas.id AS session_id,
            (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.is_active = 1) AS student_count
        FROM class_schedules cs
        JOIN classes c ON cs.class_id = c.id
        JOIN subjects s ON cs.subject_id = s.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        JOIN teachers t ON cs.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        LEFT JOIN academic_subsessions ass ON cs.academic_subsession_id = ass.id
        LEFT JOIN academic_sessions aas ON cs.academic_session_id = aas.id
        WHERE cs.teacher_id = :teacher_id 
        AND cs.schedule_date = :today
        ORDER BY ts.start_time ASC
    ";

    $stmt = $db->getConnection()->prepare($query);
    $stmt->execute([
        ':teacher_id' => $teacher['id'],
        ':today' => $today
    ]);

    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get summary statistics
    $total_classes = count($classes);
    $total_students = array_sum(array_column($classes, 'student_count'));
    $unique_subjects = count(array_unique(array_column($classes, 'subject_name')));
    $unique_classes = count(array_unique(array_column($classes, 'class_name')));
    
    // Get unique subjects with details
    $subjects = [];
    $subjectIds = [];
    foreach ($classes as $class) {
        if (!in_array($class['subject_id'], $subjectIds)) {
            $subjects[] = [
                'id' => $class['subject_id'],
                'name' => $class['subject_name'],
                'description' => $class['subject_description'] ?? null,
                'code' => $class['subject_code'] ?? null
            ];
            $subjectIds[] = $class['subject_id'];
        }
    }

    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'classes' => $classes,
            'subjects' => $subjects,
            'summary' => [
                'total_classes' => $total_classes,
                'total_students' => $total_students,
                'unique_subjects' => $unique_subjects,
                'unique_classes' => $unique_classes,
                'date' => $today,
                'day_of_week' => ucfirst($day_of_week)
            ]
        ],
        'message' => 'Today\'s attendance schedule retrieved successfully',
        'count' => $total_classes,
        'teacher' => [
            'id' => $teacher['id'],
            'first_name' => $teacher['first_name'],
            'last_name' => $teacher['last_name'],
            'email' => $teacher['email'],
            'username' => $teacher['username'],
            'full_name' => $teacher['first_name'] . ' ' . $teacher['last_name']
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to retrieve today\'s attendance schedule: ' . $e->getMessage()
    ]);
}
?>

