<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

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

// Get filter parameters
$content_type = isset($_GET['content_type']) && in_array($_GET['content_type'], ['lesson', 'exercises']) 
    ? $_GET['content_type'] : null;
    
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : null;
$subsession_id = isset($_GET['subsession_id']) ? intval($_GET['subsession_id']) : null;

try {
    // Log the start of the script
    error_log('Starting get_materials.php');
    
    // Log the database connection status
    error_log('Database connection status: ' . ($pdo ? 'Connected' : 'Not connected'));
    // Base query
    $query = "
        SELECT 
            c.id,
            c.title,
            c.description,
            c.content_url,
            c.file_type,
            c.content_type,
            c.created_at,
            c.updated_at,
            s.name AS subject_name,
            s.id AS subject_id,
            ass.name AS subsession_name,
            ass.id AS subsession_id,
            NULL AS chapter_name,  -- Temporarily set to NULL since chapter_id column is missing
            NULL AS chapter_id,    -- Temporarily set to NULL since chapter_id column is missing
            CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
            cls.name AS class_name,
            cls.id AS class_id,
            (SELECT COUNT(*) FROM course_downloads WHERE course_id = c.id) AS download_count,
            (SELECT COUNT(*) FROM course_views WHERE course_id = c.id) AS view_count
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN academic_subsessions ass ON c.academic_subsession_id = ass.id
        JOIN teachers t ON c.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        LEFT JOIN classes cls ON c.class_id = cls.id
        WHERE c.teacher_id = :teacher_id
    ";
    
    $params = [':teacher_id' => $teacher['id']];
    
    // Add filters
    if ($content_type) {
        $query .= " AND c.content_type = :content_type";
        $params[':content_type'] = $content_type;
    }
    
    if ($subject_id) {
        $query .= " AND c.subject_id = :subject_id";
        $params[':subject_id'] = $subject_id;
    }
    
    if ($subsession_id) {
        $query .= " AND c.academic_subsession_id = :subsession_id";
        $params[':subsession_id'] = $subsession_id;
    }
    
    // Order by most recent first
    $query .= " ORDER BY c.created_at DESC";
    
    // Prepare and execute query
    // Log the final query and parameters
    error_log('Executing query: ' . $query);
    error_log('With parameters: ' . print_r($params, true));
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the number of materials found
    error_log('Number of materials found: ' . count($materials));
    
    // Add file size and formatted date to each material
    foreach ($materials as &$material) {
        $file_path = '../../' . $material['content_url'];
        $material['file_size'] = file_exists($file_path) ? filesize($file_path) : 0;
        $material['file_name'] = basename($material['content_url']);
        $material['upload_date'] = date('M d, Y', strtotime($material['created_at']));
        $material['file_url'] = '../../' . $material['content_url'];
        
        // Remove sensitive data
        unset($material['content_url']);
    }
    
    // Return success response with materials
    echo json_encode([
        'success' => true,
        'data' => $materials,
        'count' => count($materials)
    ]);
    
} catch (Exception $e) {
    // Log the full error with trace
    error_log('Error in get_materials.php: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    // Return a more detailed error response
    $errorResponse = [
        'success' => false,
        'message' => 'Failed to fetch materials',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
    
    http_response_code(500);
    echo json_encode($errorResponse, JSON_PRETTY_PRINT);
}
?>
