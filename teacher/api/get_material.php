<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role (same method as courses.php)
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access - Teacher role required']);
    exit();
}

// Check if material ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
    exit();
}

$material_id = intval($_GET['id']);
$teacher_id = $_SESSION['user_id'];

try {
    // Get material details
    $stmt = $pdo->prepare("SELECT 
            c.*,
            s.name AS subject_name,
            s.code AS subject_code,
            ass.name AS subsession_name,
            ass.id AS academic_session_id,
            cls.name AS class_name,
            CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
            u.email AS teacher_email
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN academic_subsessions ass ON c.academic_subsession_id = ass.id
        JOIN teachers t ON c.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        LEFT JOIN classes cls ON c.class_id = cls.id
        WHERE c.id = ? AND c.teacher_id = (SELECT id FROM teachers WHERE user_id = ?)");
    
    $stmt->execute([$material_id, $teacher_id]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$material) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Material not found or access denied']);
        exit();
    }
    
    // Get file info
    $file_path = '../../' . $material['content_url'];
    $material['file_exists'] = file_exists($file_path);
    $material['file_size'] = $material['file_exists'] ? filesize($file_path) : 0;
    $material['file_name'] = basename($material['content_url']);
    $material['file_url'] = '../../' . $material['content_url'];
    
    // Get download and view counts
    $downloads = $pdo->prepare("SELECT COUNT(*) FROM course_downloads WHERE course_id = ?");
    $downloads->execute([$material_id]);
    $material['download_count'] = $downloads->fetchColumn();
    
    $views = $pdo->prepare("SELECT COUNT(*) FROM course_views WHERE course_id = ?");
    $views->execute([$material_id]);
    $material['view_count'] = $views->fetchColumn();
    
    // Get related materials (same subject)
    $related = $pdo->prepare("SELECT id, title, content_type, file_type, created_at
        FROM courses 
        WHERE subject_id = ? AND id != ? AND teacher_id = ?
        ORDER BY created_at DESC
        LIMIT 5");  
    
    $related->execute([$material['subject_id'], $material_id, $material['teacher_id']]);
    $material['related_materials'] = $related->fetchAll(PDO::FETCH_ASSOC);
    
    // Log this view
    try {
        // First, check if a view record already exists
        $check_view = $pdo->prepare("SELECT id FROM course_views WHERE course_id = ? AND user_id = ?");
        $check_view->execute([$material_id, $teacher_id]);
        
        if ($check_view->rowCount() > 0) {
            // Update existing view
            $log_view = $pdo->prepare("UPDATE course_views SET viewed_at = NOW() WHERE course_id = ? AND user_id = ?");
        } else {
            // Insert new view
            $log_view = $pdo->prepare("INSERT INTO course_views (course_id, user_id, viewed_at) VALUES (?, ?, NOW())");
        }
        
        $log_view->execute([$material_id, $teacher_id]);
    } catch (Exception $e) {
        // Log the error but don't fail the entire request
        error_log("Error logging view: " . $e->getMessage());
    }
    
    // Return success response with material data
    echo json_encode([
        'success' => true,
        'data' => $material
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to retrieve material: ' . $e->getMessage()
    ]);
}
?>
