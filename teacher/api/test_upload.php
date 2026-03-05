<?php
session_start();

// Get PHP file upload settings
$php_settings = [
    'file_uploads' => ini_get('file_uploads'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'max_input_time' => ini_get('max_input_time')
];

// Test session
$session_info = [
    'session_id' => session_id(),
    'user_id' => $_SESSION['user_id'] ?? 'Not set',
    'role' => $_SESSION['role'] ?? 'Not set',
    'session_status' => session_status()
];

// Test database connection
$db_status = 'Not tested';
try {
    require_once '../../config/database.php';
    $db_status = 'Connected successfully';
} catch (Exception $e) {
    $db_status = 'Connection failed: ' . $e->getMessage();
}

// Test if we can access raw input
$raw_input = file_get_contents('php://input');
$raw_input_length = strlen($raw_input);

echo json_encode([
    'success' => true,
    'message' => 'Test endpoint working',
    'php_version' => PHP_VERSION,
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'Not set',
    'post_count' => count($_POST ?? []),
    'files_count' => count($_FILES ?? []),
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'Not set',
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? 'Not set',
    'php_settings' => $php_settings,
    'session_info' => $session_info,
    'db_status' => $db_status,
    'raw_input_length' => $raw_input_length,
    'raw_input_preview' => substr($raw_input, 0, 200) . (strlen($raw_input) > 200 ? '...' : ''),
    'post_data' => $_POST ?? [],
    'files_data' => $_FILES ?? []
]);
?>
