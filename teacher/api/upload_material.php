<?php
// Set PHP configuration for larger file uploads
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 300);
ini_set('max_input_time', 300);

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../../config/database.php';

// Set proper headers
header('Content-Type: application/json');

// Log session and request data for debugging
error_log('Upload Material API - Session data: ' . print_r($_SESSION, true));
error_log('Upload Material API - Request method: ' . $_SERVER['REQUEST_METHOD']);
error_log('Upload Material API - POST data: ' . print_r($_POST, true));
error_log('Upload Material API - FILES data: ' . print_r($_FILES, true));
error_log('Upload Material API - Content length: ' . ($_SERVER['CONTENT_LENGTH'] ?? 'Not set'));
error_log('Upload Material API - Content type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'Not set'));
error_log('Upload Material API - Upload max filesize: ' . ini_get('upload_max_filesize'));
error_log('Upload Material API - Post max size: ' . ini_get('post_max_size'));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if user has teacher role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Access denied. Teacher role required.']);
    exit();
}

// Get teacher ID
$teacher_id = $_SESSION['user_id'];
global $pdo;
$teacher = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
$teacher->execute([$teacher_id]);
$teacher = $teacher->fetch();

if (!$teacher) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Teacher profile not found']);
    exit();
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['success' => false, 'message' => 'Only POST method is allowed']);
    exit();
}

// Check if file was uploaded
if (!isset($_FILES['material_file']) || $_FILES['material_file']['error'] === UPLOAD_ERR_NO_FILE) {
    // Check if the request was too large
    $content_length = intval($_SERVER['CONTENT_LENGTH'] ?? 0);
    $post_max_size = intval(ini_get('post_max_size')) * 1024 * 1024; // Convert to bytes
    
    if ($content_length > $post_max_size) {
        header('HTTP/1.1 413 Payload Too Large');
        echo json_encode(['success' => false, 'message' => 'Request too large. Maximum allowed size is 20M']);
        exit();
    }
    
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit();
}

// Get form data
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$subject_id = intval($_POST['subject_id'] ?? 0);
$academic_subsession_id = intval($_POST['academic_subsession_id'] ?? 0);
$content_type = in_array($_POST['content_type'] ?? '', ['lesson', 'exercises']) ? $_POST['content_type'] : 'lesson';
$chapter_id = !empty($_POST['chapter_id']) ? intval($_POST['chapter_id']) : null;
$class_id = !empty($_POST['class_id']) ? intval($_POST['class_id']) : null;

// Validate required fields
if (empty($title) || $subject_id <= 0 || $academic_subsession_id <= 0) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
    exit();
}

// Check if teacher is assigned to the subject
$subject_check = $pdo->prepare("
    SELECT 1 FROM teacher_subjects 
    WHERE teacher_id = ? AND subject_id = ?
");
$subject_check->execute([$teacher['id'], $subject_id]);

if (!$subject_check->fetch()) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'You are not assigned to this subject']);
    exit();
}

// File upload handling
$file = $_FILES['material_file'];
$file_name = $file['name'];
$file_tmp = $file['tmp_name'];
$file_size = $file['size'];
$file_error = $file['error'];

// Check for upload errors
if ($file_error !== UPLOAD_ERR_OK) {
    $error_messages = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
        UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
    ];
    
    $error_message = $error_messages[$file_error] ?? 'Unknown upload error';
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'File upload failed: ' . $error_message]);
    exit();
}

// Validate file size (max 50MB)
$max_file_size = 50 * 1024 * 1024; // 50MB
if ($file_size > $max_file_size) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'File is too large. Maximum size is 50MB']);
    exit();
}

// Define allowed file extensions and their MIME types
$allowed_extensions = [
    // Documents
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/octet-stream'],
    'txt' => ['text/plain'],
    'rtf' => ['application/rtf', 'text/rtf'],
    'odt' => ['application/vnd.oasis.opendocument.text'],
    
    // Spreadsheets
    'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/octet-stream'],
    'csv' => ['text/csv', 'text/plain', 'application/vnd.ms-excel'],
    'ods' => ['application/vnd.oasis.opendocument.spreadsheet'],
    
    // Presentations
    'ppt' => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/octet-stream'],
    'odp' => ['application/vnd.oasis.opendocument.presentation'],
    
    // Images
    'jpg' => ['image/jpeg', 'image/pjpeg'],
    'jpeg' => ['image/jpeg', 'image/pjpeg'],
    'png' => ['image/png'],
    'gif' => ['image/gif'],
    'svg' => ['image/svg+xml'],
    'webp' => ['image/webp'],
    'bmp' => ['image/bmp', 'image/x-windows-bmp'],
    'tiff' => ['image/tiff', 'image/x-tiff'],
    
    // Audio
    'mp3' => ['audio/mpeg', 'audio/mp3', 'audio/mpeg3', 'audio/x-mpeg-3'],
    'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave'],
    'ogg' => ['audio/ogg', 'application/ogg'],
    'm4a' => ['audio/m4a', 'audio/x-m4a', 'audio/aac'],
    'aac' => ['audio/aac'],
    
    // Video
    'mp4' => ['video/mp4', 'video/x-m4v'],
    'mov' => ['video/quicktime', 'video/x-quicktime'],
    'avi' => ['video/x-msvideo', 'video/avi', 'video/msvideo'],
    'wmv' => ['video/x-ms-wmv'],
    'flv' => ['video/x-flv'],
    'mkv' => ['video/x-matroska'],
    'webm' => ['video/webm'],
    '3gp' => ['video/3gpp'],
    'mpeg' => ['video/mpeg'],
    'mpg' => ['video/mpeg'],
    
    // Archives
    'zip' => ['application/zip', 'application/x-zip-compressed', 'application/x-zip'],
    'rar' => ['application/x-rar-compressed', 'application/x-rar'],
    '7z' => ['application/x-7z-compressed'],
    'tar' => ['application/x-tar'],
    'gz' => ['application/gzip', 'application/x-gzip'],
    'bz2' => ['application/x-bzip2'],
    
    // Code
    'html' => ['text/html'],
    'htm' => ['text/html'],
    'css' => ['text/css'],
    'js' => ['application/javascript', 'text/javascript'],
    'php' => ['text/x-php', 'application/x-php', 'application/x-httpd-php'],
    'json' => ['application/json'],
    'xml' => ['application/xml', 'text/xml']
];

// Get file extension and MIME type
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

// Check if the file extension is allowed
if (!array_key_exists($file_ext, $allowed_extensions)) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['success' => false, 'message' => 'File type not allowed. Unsupported file extension.']);
    exit();
}

// Get the actual MIME type of the file
$file_mime = mime_content_type($file_tmp);

// Check if the MIME type is allowed for this extension
if (!in_array($file_mime, $allowed_extensions[$file_ext])) {
    // If the MIME type doesn't match, but the extension is allowed, try to get a more specific MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $file_mime = finfo_file($finfo, $file_tmp);
    finfo_close($finfo);
    
    // Check again with the more specific MIME type
    if (!in_array($file_mime, $allowed_extensions[$file_ext])) {
        // Log the mismatch for debugging
        error_log("MIME type mismatch for $file_name: Expected one of " . 
                 implode(', ', $allowed_extensions[$file_ext]) . 
                 ", got $file_mime");
        
        // For some files, we might want to be more lenient with MIME type checking
        $lenient_extensions = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'mp3', 'mp4'];
        if (!in_array($file_ext, $lenient_extensions)) {
            header('HTTP/1.1 400 Bad Request');
            echo json_encode(['success' => false, 'message' => 'File type verification failed.']);
            exit();
        }
    }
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
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
    exit();
}

// Get relative path for database
$relative_path = 'uploads/course_materials/' . date('Y/m/') . $new_filename;

// Insert into database
try {
    $pdo->beginTransaction();
    
    // Get academic session ID from the subsession
    $session_query = $pdo->prepare("SELECT session_id FROM academic_subsessions WHERE id = ? LIMIT 1");
    $session_query->execute([$academic_subsession_id]);
    $session_result = $session_query->fetch();
    
    if (!$session_result) {
        throw new Exception('Invalid academic subsession');
    }
    
    $academic_session_id = $session_result['session_id'];
    
    // If a specific class is selected, verify the teacher has access to it
    if ($class_id) {
        $class_check = $pdo->prepare("
            SELECT 1 FROM teacher_classes 
            WHERE teacher_id = ? 
            AND class_id = ?
            AND subject_id = ?
            LIMIT 1
        ");
        $class_check->execute([$teacher['id'], $class_id, $subject_id]);
        
        if (!$class_check->fetch()) {
            throw new Exception('You are not assigned to teach this class for the selected subject');
        }
    }
    
    // Insert course material
    $stmt = $pdo->prepare("INSERT INTO courses (
            title, 
            description, 
            subject_id, 
            chapter_id,
            class_id, 
            teacher_id, 
            academic_session_id, 
            academic_subsession_id, 
            content_url, 
            file_type, 
            content_type, 
            is_published
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    
    $result = $stmt->execute([
        $title,
        $description,
        $subject_id,
        $chapter_id,
        $class_id,
        $teacher['id'],
        $academic_session_id,
        $academic_subsession_id,
        $relative_path,
        $file_ext,
        $content_type
    ]);
    
    if (!$result) {
           throw new Exception('Failed to save material to database');
    }
    
    $pdo->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Material uploaded successfully',
        'data' => [
            'id' => $pdo->lastInsertId(),
            'title' => $title,
            'file_url' => $relative_path,
            'file_type' => $file_ext,
            'content_type' => $content_type,
            'uploaded_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    // Delete uploaded file if database insertion failed
    if (file_exists($destination)) {
        unlink($destination);
    }
    
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
