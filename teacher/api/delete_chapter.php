<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get POST data
$chapter_id = intval($_POST['id'] ?? 0);

// Validate input
if ($chapter_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Valid chapter ID is required'
    ]);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Verify the teacher has access to this chapter
    $stmt = $pdo->prepare("
        SELECT c.* 
        FROM chapters c
        JOIN teacher_subjects ts ON c.subject_id = ts.subject_id
        WHERE c.id = :chapter_id AND ts.teacher_id = :teacher_id
        FOR UPDATE
    
    ");
    
    $stmt->execute([
        ':chapter_id' => $chapter_id,
        ':teacher_id' => $_SESSION['user_id']
    ]);
    
    $chapter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$chapter) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Chapter not found or access denied'
        ]);
        exit;
    }
    
    // First, update any courses that reference this chapter to set chapter_id to NULL
    $stmt = $pdo->prepare("UPDATE courses SET chapter_id = NULL WHERE chapter_id = :chapter_id");
    $stmt->execute([':chapter_id' => $chapter_id]);
    
    // Then delete the chapter
    $stmt = $pdo->prepare("DELETE FROM chapters WHERE id = :id");
    $stmt->execute([':id' => $chapter_id]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Chapter deleted successfully'
    ]);
    
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
