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

// Get the teacher ID
$teacher_id = $_SESSION['user_id'];

// Get query parameters
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : null;

// Debug: Log the teacher ID and subject ID
error_log("Get Chapters - Teacher ID: " . $teacher_id . ", Subject ID: " . ($subject_id ?: 'all'));

// Build the query to get chapters for subjects the teacher is assigned to
$query = "
    SELECT c.*, s.name as subject_name, s.id as subject_id
    FROM chapters c
    JOIN subjects s ON c.subject_id = s.id
    WHERE c.subject_id IN (
        SELECT ts.subject_id 
        FROM teacher_subjects ts
        JOIN teachers t ON ts.teacher_id = t.id
        WHERE t.user_id = :teacher_id
    )
";

$params = [':teacher_id' => $teacher_id];

// Add subject filter if provided
if ($subject_id) {
    $query .= " AND c.subject_id = :subject_id";
    $params[':subject_id'] = $subject_id;
}

// Debug: Log the final query
error_log("Chapters Query: " . $query);
error_log("Query Params: " . print_r($params, true));

$query .= " ORDER BY c.`order` ASC, c.title ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $chapters
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
