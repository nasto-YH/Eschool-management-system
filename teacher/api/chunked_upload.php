<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable HTML error output
ini_set('log_errors', 1); // Enable error logging

session_start();
require_once '../../config/database.php';

// Set proper headers
header('Content-Type: application/json');

// Function to log errors
function logError($message) {
    error_log("Chunked Upload Error: " . $message);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if user is a teacher
if ($_SESSION['role'] !== 'teacher') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

// Handle chunked upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'start_upload') {
        // Start new chunked upload
        $file_name = $_POST['file_name'] ?? '';
        $file_size = intval($_POST['file_size'] ?? 0);
        $total_chunks = intval($_POST['total_chunks'] ?? 0);
        
        if (empty($file_name) || $file_size === 0 || $total_chunks === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid upload parameters']);
            exit();
        }
        
        // Create upload session
        $upload_id = uniqid('upload_');
        $_SESSION['chunked_upload'] = [
            'id' => $upload_id,
            'file_name' => $file_name,
            'file_size' => $file_size,
            'total_chunks' => $total_chunks,
            'received_chunks' => 0,
            'chunks' => []
        ];
        
        echo json_encode([
            'success' => true, 
            'upload_id' => $upload_id,
            'message' => 'Upload session started'
        ]);
        
    } elseif ($action === 'upload_chunk') {
        // Upload a chunk
        $upload_id = $_POST['upload_id'] ?? '';
        $chunk_index = intval($_POST['chunk_index'] ?? -1);
        
        // Debug logging
        error_log("Chunk upload - ID: $upload_id, Index: $chunk_index, Files: " . print_r($_FILES, true));
        
        if (empty($upload_id) || $chunk_index === -1 || !isset($_FILES['chunk_file'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid chunk data']);
            exit();
        }
        
        if (!isset($_SESSION['chunked_upload']) || $_SESSION['chunked_upload']['id'] !== $upload_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid upload session']);
            exit();
        }
        
        // Check for upload errors
        if ($_FILES['chunk_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'File upload error: ' . $_FILES['chunk_file']['error']]);
            exit();
        }
        
        // Read the uploaded chunk file
        $chunk_content = file_get_contents($_FILES['chunk_file']['tmp_name']);
        if ($chunk_content === false) {
            echo json_encode(['success' => false, 'message' => 'Failed to read chunk file']);
            exit();
        }
        
        // Store chunk
        $_SESSION['chunked_upload']['chunks'][$chunk_index] = $chunk_content;
        $_SESSION['chunked_upload']['received_chunks']++;
        
        error_log("Chunk stored successfully - Total received: " . $_SESSION['chunked_upload']['received_chunks']);
        
        echo json_encode([
            'success' => true,
            'chunk_received' => $chunk_index,
            'total_received' => $_SESSION['chunked_upload']['received_chunks']
        ]);
        
    } elseif ($action === 'finish_upload') {
        try {
            // Combine chunks and save file
            $upload_id = $_POST['upload_id'] ?? '';
            $title = $_POST['title'] ?? '';
            $subject_id = $_POST['subject_id'] ?? '';
            $academic_subsession_id = $_POST['academic_subsession_id'] ?? '';
            $chapter_id = $_POST['chapter_id'] ?? '';
            $class_id = $_POST['class_id'] ?? '';
            $content_type = $_POST['content_type'] ?? '';
            $description = $_POST['description'] ?? '';
            
            // Convert empty strings to NULL for optional fields
            $chapter_id = empty($chapter_id) ? null : intval($chapter_id);
            $class_id = empty($class_id) ? null : intval($class_id);
            $description = empty($description) ? null : $description;
            
            // Get academic_session_id from academic_subsession_id
            global $pdo;
            $session_stmt = $pdo->prepare("SELECT session_id FROM academic_subsessions WHERE id = ?");
            $session_stmt->execute([$academic_subsession_id]);
            $session_data = $session_stmt->fetch();
            $academic_session_id = $session_data ? $session_data['session_id'] : 1; // Default to 1 if not found
            
            logError("Finish upload - ID: $upload_id, Title: $title, Subject: $subject_id");
            
            if (empty($upload_id) || empty($title) || empty($subject_id)) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit();
            }
            
            if (!isset($_SESSION['chunked_upload']) || $_SESSION['chunked_upload']['id'] !== $upload_id) {
                echo json_encode(['success' => false, 'message' => 'Invalid upload session']);
                exit();
            }
            
            $upload_data = $_SESSION['chunked_upload'];
            
            // Check if all chunks received
            if ($upload_data['received_chunks'] !== $upload_data['total_chunks']) {
                echo json_encode(['success' => false, 'message' => 'Not all chunks received. Expected: ' . $upload_data['total_chunks'] . ', Received: ' . $upload_data['received_chunks']]);
                exit();
            }
            
            // Combine chunks
            $file_content = '';
            for ($i = 0; $i < $upload_data['total_chunks']; $i++) {
                if (!isset($upload_data['chunks'][$i])) {
                    echo json_encode(['success' => false, 'message' => 'Missing chunk: ' . $i]);
                    exit();
                }
                $file_content .= $upload_data['chunks'][$i];
            }
            
            // Verify file size
            if (strlen($file_content) !== $upload_data['file_size']) {
                echo json_encode(['success' => false, 'message' => 'File size mismatch. Expected: ' . $upload_data['file_size'] . ', Actual: ' . strlen($file_content)]);
                exit();
            }
            
            // Save file
            $upload_dir = '../../uploads/course_materials/' . date('Y/m/');
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    logError("Failed to create directory: $upload_dir");
                    echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
                    exit();
                }
            }
            
            $file_extension = pathinfo($upload_data['file_name'], PATHINFO_EXTENSION);
            $new_filename = 'mat_' . uniqid() . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $new_filename;
            
            if (file_put_contents($file_path, $file_content) === false) {
                logError("Failed to save file: $file_path");
                echo json_encode(['success' => false, 'message' => 'Failed to save file']);
                exit();
            }
            
            // Get teacher ID
            $teacher_id = $_SESSION['user_id'];
            global $pdo;
            $teacher = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
            $teacher->execute([$teacher_id]);
            $teacher_data = $teacher->fetch();
            
            if (!$teacher_data) {
                echo json_encode(['success' => false, 'message' => 'Teacher not found']);
                exit();
            }
            
            // Save to database
            $stmt = $pdo->prepare("
                INSERT INTO courses (title, description, content_url, subject_id, 
                                    academic_session_id, academic_subsession_id, chapter_id, class_id, content_type, 
                                    teacher_id, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $relative_path = 'uploads/course_materials/' . date('Y/m/') . $new_filename;
            
            if ($stmt->execute([
                $title, $description, $relative_path,
                $subject_id, $academic_session_id, $academic_subsession_id, $chapter_id, $class_id,
                $content_type, $teacher_data['id']
            ])) {
                // Clean up session
                unset($_SESSION['chunked_upload']);
                
                logError("Upload completed successfully: $relative_path");
                echo json_encode([
                    'success' => true,
                    'message' => 'File uploaded successfully',
                    'file_path' => $relative_path
                ]);
            } else {
                logError("Database error: " . print_r($stmt->errorInfo(), true));
                echo json_encode(['success' => false, 'message' => 'Failed to save to database']);
            }
        } catch (Exception $e) {
            logError("Exception in finish_upload: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
