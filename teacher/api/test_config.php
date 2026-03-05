<?php
session_start();
header('Content-Type: application/json');

// Test PHP configuration for file uploads
$config = [
    'file_uploads' => ini_get('file_uploads'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'max_input_time' => ini_get('max_input_time'),
    'session_status' => session_status(),
    'session_id' => session_id()
];

// Convert sizes to bytes for comparison
function sizeToBytes($size) {
    $unit = strtolower(substr($size, -1));
    $value = (int)substr($size, 0, -1);
    switch($unit) {
        case 'k': return $value * 1024;
        case 'm': return $value * 1024 * 1024;
        case 'g': return $value * 1024 * 1024 * 1024;
        default: return $value;
    }
}

$upload_max_bytes = sizeToBytes(ini_get('upload_max_filesize'));
$post_max_bytes = sizeToBytes(ini_get('post_max_size'));
$test_size = 20 * 1024 * 1024; // 20MB in bytes

$results = [
    'config' => $config,
    'upload_max_bytes' => $upload_max_bytes,
    'post_max_bytes' => $post_max_bytes,
    'test_size' => $test_size,
    'can_upload_20mb' => ($upload_max_bytes >= $test_size && $post_max_bytes >= $test_size),
    'session_active' => isset($_SESSION['user_id']),
    'user_id' => $_SESSION['user_id'] ?? 'Not set',
    'role' => $_SESSION['role'] ?? 'Not set'
];

echo json_encode([
    'success' => true,
    'results' => $results
]);
?>
