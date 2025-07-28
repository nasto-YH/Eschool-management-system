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
$title = trim($_POST['title'] ?? '');
$subject_id = intval($_POST['subject_id'] ?? 0);
$description = trim($_POST['description'] ?? '');
$order = intval($_POST['order'] ?? 0);

// Validate input
if (empty($title) || $subject_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Title and subject are required'
    ]);
    exit;
}

// Debug: Log the user ID and subject ID
error_log("Debug - User ID: " . $_SESSION['user_id'] . ", Subject ID: " . $subject_id);

// Verify the teacher has access to this subject
try {
    // First, check if the teacher is assigned to this subject
    $stmt = $pdo->prepare("
        SELECT ts.*, s.name as subject_name, t.user_id 
        FROM teacher_subjects ts
        JOIN subjects s ON ts.subject_id = s.id
        JOIN teachers t ON ts.teacher_id = t.id
        WHERE t.user_id = :user_id AND ts.subject_id = :subject_id
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':subject_id' => $subject_id
    ]);
    
    $teacher_subject = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher_subject) {
        // Log detailed error for debugging
        error_log("Permission denied - Teacher ID: " . $_SESSION['user_id'] . " not assigned to Subject ID: " . $subject_id);
        
        // Get the subject name for better error message
        $stmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
        $stmt->execute([$subject_id]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);
        $subject_name = $subject ? $subject['name'] : 'Unknown Subject';
        
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to add chapters to ' . $subject_name
        ]);
        exit;
    }
    
    // Insert the new chapter
    $stmt = $pdo->prepare("
        INSERT INTO chapters (subject_id, title, description, `order`, created_at, updated_at)
        VALUES (:subject_id, :title, :description, :order, NOW(), NOW())
    ");
    
    $stmt->execute([
        ':subject_id' => $subject_id,
        ':title' => $title,
        ':description' => $description ?: null,
        ':order' => $order
    ]);
    
    $chapter_id = $pdo->lastInsertId();
    
    // Get the created chapter
    $stmt = $pdo->prepare("
        SELECT c.*, s.name as subject_name 
        FROM chapters c
        JOIN subjects s ON c.subject_id = s.id
        WHERE c.id = :id
    ");
    $stmt->execute([':id' => $chapter_id]);
    $chapter = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Chapter created successfully',
        'data' => $chapter
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
