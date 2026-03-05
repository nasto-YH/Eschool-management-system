<?php
/**
 * Secure Material Serving Endpoint
 * Validates API token (tv_tokens) and streams a file from uploads/ safely.
 * Usage: /tv_login/serve_material.php?token=API_TOKEN&path=uploads/course_materials/2025/07/file.pdf
 */

require_once '../config/database.php';

// Basic headers
if (!headers_sent()) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Validate inputs
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$pathParam = isset($_GET['path']) ? trim($_GET['path']) : '';

if ($token === '' || $pathParam === '') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'token and path are required']);
    exit;
}

try {
    $db = getDB();

    // Validate token: must exist, linked, not expired
    $sql = "SELECT t.*, u.id as user_id, ur.name as role_name
            FROM tv_tokens t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN user_role_assignments ura ON u.id = ura.user_id
            LEFT JOIN user_roles ur ON ura.role_id = ur.id
            WHERE t.token = ?";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();

    if (!$tokenData || $tokenData['status'] !== 'linked' || strtotime($tokenData['expires_at']) < time()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
        exit;
    }

    // Optional: Only teachers are allowed
    if ($tokenData['role_name'] !== 'teacher') {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    // Sanitize and resolve path
    $relativePath = ltrim(str_replace(['\\', "\0"], ['/', ''], $pathParam), '/');

    // Only allow files under uploads/
    $uploadsBase = realpath(__DIR__ . '/../uploads');
    if ($uploadsBase === false) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Uploads directory not found']);
        exit;
    }

    $target = realpath(__DIR__ . '/../' . $relativePath);

    // Validate resolved path is within uploads/
    if ($target === false || strpos($target, $uploadsBase) !== 0) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid path']);
        exit;
    }

    if (!is_file($target) || !is_readable($target)) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'File not found']);
        exit;
    }

    // Detect mime type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $target) : 'application/octet-stream';
    if ($finfo) { finfo_close($finfo); }

    // Output file
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($target));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');

    // For images and common files, inline display is fine
    $basename = basename($target);
    header('Content-Disposition: inline; filename="' . rawurlencode($basename) . '"');

    // Clear buffers and read
    if (function_exists('ob_get_level')) {
        while (ob_get_level() > 0) { ob_end_clean(); }
    }
    readfile($target);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to serve file: ' . $e->getMessage()]);
    exit;
}
?>


