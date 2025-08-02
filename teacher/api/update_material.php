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

// Get request data
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['id', 'title', 'subject_id', 'academic_subsession_id', 'content_type'];
foreach ($required_fields as $field) {
    if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

$material_id = intval($data['id']);
$title = trim($data['title']);
$description = isset($data['description']) ? trim($data['description']) : '';
$subject_id = intval($data['subject_id']);
$academic_subsession_id = intval($data['academic_subsession_id']);
$content_type = in_array($data['content_type'], ['lesson', 'exercises']) ? $data['content_type'] : 'lesson';
$is_published = isset($data['is_published']) ? (bool)$data['is_published'] : true;

// Get teacher ID
$teacher_id = $_SESSION['user_id'];
$pdo->beginTransaction();

try {
    // Verify the material exists and belongs to the teacher
    $verify = $pdo->prepare("
        SELECT c.id, c.content_url, c.teacher_id 
        FROM courses c 
        JOIN teachers t ON c.teacher_id = t.id 
        WHERE c.id = ? AND t.user_id = ?
    ");
    
    $verify->execute([$material_id, $teacher_id]);
    $material = $verify->fetch(PDO::FETCH_ASSOC);
    
    if (!$material) {
        throw new Exception('Material not found or access denied');
    }
    
    // Check if teacher is assigned to the subject
    $subject_check = $pdo->prepare("SELECT 1 FROM teacher_subjects WHERE teacher_id = ? AND subject_id = ?");
    
    $subject_check->execute([$material['teacher_id'], $subject_id]);
    
    if (!$subject_check->fetch()) {
        throw new Exception('You are not assigned to this subject');
    }
    
    // Handle file upload if a new file is provided
    $file_update = [];
    $file_path = '';
    
    if (!empty($_FILES['file'])) {
        $file = $_FILES['file'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_error = $file['error'];
        
        // Validate file upload
        if ($file_error !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed with error code: ' . $file_error);
        }
        
        // Validate file size (max 50MB)
        $max_file_size = 50 * 1024 * 1024; // 50MB
        if ($file_size > $max_file_size) {
            throw new Exception('File is too large. Maximum size is 50MB');
        }
        
        // Validate file type (same as in upload_material.php)
        $allowed_extensions = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'txt' => 'text/plain',
            'rtf' => 'application/rtf',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv' => 'text/csv',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            '7z' => 'application/x-7z-compressed',
            'tar' => 'application/x-tar',
            'gz' => 'application/gzip'
        ];
        
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_mime = mime_content_type($file_tmp);
        
        if (!array_key_exists($file_ext, $allowed_extensions) || 
            !in_array($file_mime, array_values($allowed_extensions)) ||
            $allowed_extensions[$file_ext] !== $file_mime) {
            throw new Exception('File type not allowed');
        }
        
        // Create upload directory if it doesn't exist
        $upload_dir = '../../uploads/course_materials/' . date('Y/m/');
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $new_filename = uniqid('mat_') . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $file_name);
        $destination = $upload_dir . $new_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file_tmp, $destination)) {
            throw new Exception('Failed to save file');
        }
        
        // Get relative path for database
        $relative_path = 'uploads/course_materials/' . date('Y/m/') . $new_filename;
        
        // Set file update data
        $file_update = [
            'content_url' => $relative_path,
            'file_type' => $file_ext
        ];
        
        // Delete old file if it exists
        $old_file_path = '../../' . $material['content_url'];
        if (file_exists($old_file_path)) {
            unlink($old_file_path);
        }
    }
    
    // Update material in database
    $update_fields = [
        'title' => $title,
        'description' => $description,
        'subject_id' => $subject_id,
        'academic_subsession_id' => $academic_subsession_id,
        'content_type' => $content_type,
        'is_published' => $is_published ? 1 : 0,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Add file update fields if a new file was uploaded
    if (!empty($file_update)) {
        $update_fields = array_merge($update_fields, $file_update);
    }
    
    // Build the update query
    $set_parts = [];
    $params = [];
    
    foreach ($update_fields as $field => $value) {
        $set_parts[] = "$field = ?";
        $params[] = $value;
    }
    
    $params[] = $material_id;
    
    $query = "UPDATE courses SET " . implode(', ', $set_parts) . " WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $result = $stmt->execute($params);
    
    if (!$result) {
        throw new Exception('Failed to update material');
    }
    
    $pdo->commit();
    
    // Get updated material data
    $updated = $pdo->prepare("SELECT c.*, s.name AS subject_name, ass.name AS subsession_name FROM courses c JOIN subjects s ON c.subject_id = s.id JOIN academic_subsessions ass ON c.academic_subsession_id = ass.id WHERE c.id = ?");
    
    $updated->execute([$material_id]);
    $material_data = $updated->fetch(PDO::FETCH_ASSOC);
    
    // Add file URL if it was updated
    if (!empty($file_update)) {
        $material_data['file_url'] = '../../' . $file_update['content_url'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Material updated successfully',
        'data' => $material_data
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    // Delete the uploaded file if there was an error
    if (!empty($destination) && file_exists($destination)) {
        unlink($destination);
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to update material: ' . $e->getMessage()
    ]);
}
?>
