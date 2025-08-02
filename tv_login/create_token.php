<?php
/**
 * TV QR Code Login - Create Token
 * Generates a unique random token for TV app QR code login
 */

require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    $db = getDB();
    
    // Generate a unique 32-character token
    $token = bin2hex(random_bytes(16));
    
    // Set expiration time (3 minutes from now)
    $expires_at = date('Y-m-d H:i:s', strtotime('+3 minutes'));
    
    // Insert the token into database
    $sql = "INSERT INTO tv_tokens (token, status, expires_at) VALUES (?, 'waiting', ?)";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token, $expires_at]);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'token' => $token,
        'expires_at' => $expires_at,
        'message' => 'Token created successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to create token: ' . $e->getMessage()
    ]);
}
?> 