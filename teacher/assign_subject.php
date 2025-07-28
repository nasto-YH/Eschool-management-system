<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id = intval($_POST['teacher_id'] ?? 0);
    $subject_id = intval($_POST['subject_id'] ?? 0);
    
    if ($teacher_id <= 0 || $subject_id <= 0) {
        die('Invalid teacher or subject ID');
    }
    
    try {
        // Check if assignment already exists
        $stmt = $pdo->prepare("SELECT 1 FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
        $stmt->execute([$teacher_id, $subject_id]);
        
        if ($stmt->fetch()) {
            die('This teacher is already assigned to this subject');
        }
        
        // Add the assignment
        $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
        $stmt->execute([$teacher_id, $subject_id]);
        
        echo "Subject assigned successfully!<br><br>";
        echo "<a href='check_assignments.php'>Back to assignments</a>";
        exit;
        
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    header('Location: check_assignments.php');
    exit();
}
?>
