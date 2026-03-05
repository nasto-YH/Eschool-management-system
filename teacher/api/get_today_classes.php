<?php
/**
 * Get Today's Classes API for Teachers
 * Returns all classes the authenticated teacher will teach today
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';

// Set headers only if not already sent
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Content-Type');
}

// Log session and request data for debugging
error_log('Session data: ' . print_r($_SESSION, true));
error_log('Request data: ' . print_r($_REQUEST, true));

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get teacher ID
$teacher_id = $_SESSION['user_id'];
$teacher = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
$teacher->execute([$teacher_id]);
$teacher = $teacher->fetch();

if (!$teacher) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Teacher not found']);
    exit();
}

try {
    // Get today's date
    $today = date('Y-m-d');
    
    // Get the day of week for today (lowercase for database enum)
    $day_of_week = strtolower(date('l')); // Monday, Tuesday, etc.
    
    // Log the query parameters
    error_log('Today: ' . $today);
    error_log('Day of week: ' . $day_of_week);
    error_log('Teacher ID: ' . $teacher['id']);
    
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
            sal.name AS salle_name,
            sal.id AS salle_id,
            ts.start_time,
            ts.end_time,
            ts.day_of_week,
            CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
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
    
    $stmt = $pdo->prepare($query);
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
    
    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'classes' => $classes,
            'summary' => [
                'total_classes' => $total_classes,
                'total_students' => $total_students,
                'unique_subjects' => $unique_subjects,
                'unique_classes' => $unique_classes,
                'date' => $today,
                'day_of_week' => ucfirst($day_of_week)
            ]
        ],
        'message' => 'Today\'s classes retrieved successfully',
        'count' => $total_classes
    ];
    
    // Log the response for debugging
    error_log('Response: ' . json_encode($response));
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('Error in get_today_classes.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to retrieve today\'s classes: ' . $e->getMessage()
    ]);
}
?> 