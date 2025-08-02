<?php
/**
 * TV QR Code Login - Logout Token
 * Invalidates or marks a token as expired for TV logout
 */

require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

// Get token from POST data
$input = json_decode(file_get_contents('php://input'), true);
$token = isset($input['token']) ? trim($input['token']) : '';

if (empty($token)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Token is required'
    ]);
    exit;
}

try {
    $db = getDB();
    
    // Check if token exists
    $checkSql = "SELECT * FROM tv_tokens WHERE token = ?";
    $checkStmt = $db->getConnection()->prepare($checkSql);
    $checkStmt->execute([$token]);
    $tokenData = $checkStmt->fetch();
    
    if (!$tokenData) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Token not found'
        ]);
        exit;
    }
    
    // Mark token as expired
    $logoutSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
    $logoutStmt = $db->getConnection()->prepare($logoutSql);
    $logoutStmt->execute([$token]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Token logged out successfully',
        'token' => $token
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to logout token: ' . $e->getMessage()
    ]);
}
?> 