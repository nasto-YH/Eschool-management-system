<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if possible
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get PHP settings
$php_settings = [
    'file_uploads' => ini_get('file_uploads'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'memory_limit' => ini_get('memory_limit')
];

// Return debug info
echo json_encode([
    'success' => true,
    'debug' => [
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'Not set',
        'post' => $_POST ?? [],
        'files' => $_FILES ?? [],
        'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'Not set',
        'content_length' => $_SERVER['CONTENT_LENGTH'] ?? 'Not set',
        'material_file_exists' => isset($_FILES['material_file']),
        'php_settings' => $php_settings,
        'post_count' => count($_POST ?? []),
        'files_count' => count($_FILES ?? []),
        'raw_input' => file_get_contents('php://input') ?: 'No raw input'
    ]
]);
?>
