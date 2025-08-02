<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit();
}

// Get student ID from request
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Student ID is required']);
    exit();
}

try {
    // Get student grades with exam details
    $stmt = $pdo->prepare("
        SELECT 
            sg.marks_obtained,
            sg.remarks,
            es.title as exam_title,
            es.exam_date,
            es.total_marks,
            s.name as subject_name,
            et.name as exam_type
        FROM student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        JOIN subjects s ON es.subject_id = s.id
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE sg.student_id = ?
        ORDER BY es.exam_date DESC, sg.created_at DESC
    ");
    
    $stmt->execute([$student_id]);
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'grades' => $grades,
        'count' => count($grades)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?> 