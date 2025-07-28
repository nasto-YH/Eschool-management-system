<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if material ID is provided
$data = json_decode(file_get_contents('php://input'), true);
$material_id = isset($data['id']) ? intval($data['id']) : 0;

if ($material_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
    exit();
}

// Get teacher ID
$teacher_id = $_SESSION['user_id'];
$pdo->beginTransaction();

try {
    // Get material details to verify ownership and get file path
    $stmt = $pdo->prepare("SELECT c.*, t.id AS teacher_id
        FROM courses c
        JOIN teachers t ON c.teacher_id = t.id
        WHERE c.id = ? AND t.user_id = ?");
    
    $stmt->execute([$material_id, $teacher_id]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$material) {
        throw new Exception('Material not found or access denied');
    }
    
    // Construct the correct file path
    $file_path = __DIR__ . '/../' . $material['content_url'];
    
    // Delete associated records first (downloads, views, etc.)
    $delete_downloads = $pdo->prepare("DELETE FROM course_downloads WHERE course_id = ?");
    $delete_views = $pdo->prepare("DELETE FROM course_views WHERE course_id = ?");
    
    $delete_downloads->execute([$material_id]);
    $delete_views->execute([$material_id]);
    
    // Delete the material record
    $delete_material = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $result = $delete_material->execute([$material_id]);
    
    if (!$result) {
        throw new Exception('Failed to delete material record');
    }
    
    // Delete the file if it exists
    if (file_exists($file_path)) {
        if (!unlink($file_path)) {
            throw new Exception('Failed to delete file');
        }
    }
    
    // Delete the directory if it's empty
    $directory = dirname($file_path);
    if (is_dir($directory) && count(scandir($directory)) === 2) { // 2 for . and ..
        rmdir($directory);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Material deleted successfully'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to delete material: ' . $e->getMessage()
    ]);
}
?>
