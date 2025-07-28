<?php
session_start();
require_once '../../config/database.php';
message
: 
"Database error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'c.subject_id' in 'on clause'"
success
: 
false

// Set headers
header('Content-Type: application/json');

// Check if user is authenticated
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get POST data
$chapter_id = intval($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$order = intval($_POST['order'] ?? 0);

// Validate input
if ($chapter_id <= 0 || empty($title)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Valid chapter ID and title are required'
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
    
    // Update the chapter
    $stmt = $pdo->prepare("
        UPDATE chapters 
        SET title = :title, 
            description = :description, 
            `order` = :order,
            updated_at = NOW()
        WHERE id = :id
    ");
    
    $stmt->execute([
        ':id' => $chapter_id,
        ':title' => $title,
        ':description' => $description ?: null,
        ':order' => $order
    ]);
    
    // Get the updated chapter
    $stmt = $pdo->prepare("
        SELECT c.*, s.name as subject_name 
        FROM chapters c
        JOIN subjects s ON c.subject_id = s.id
        WHERE c.id = :id
    ");
    $stmt->execute([':id' => $chapter_id]);
    $updated_chapter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Chapter updated successfully',
        'data' => $updated_chapter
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
