<?php
/**
 * TV QR Code Login - Check Token Status
 * Checks if a token exists and returns its status and associated teacher data
 */

require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Check if token parameter is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Token parameter is required'
    ]);
    exit;
}

$token = trim($_GET['token']);

try {
    $db = getDB();
    
    // Check if token exists and get its status
    $sql = "SELECT t.*, u.id as user_id, u.first_name, u.last_name, u.email, u.username, ur.name as role_name 
            FROM tv_tokens t 
            LEFT JOIN users u ON t.user_id = u.id 
            LEFT JOIN user_role_assignments ura ON u.id = ura.user_id 
            LEFT JOIN user_roles ur ON ura.role_id = ur.id 
            WHERE t.token = ?";
    
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();
    
    if (!$tokenData) {
        echo json_encode([
            'success' => true,
            'status' => 'invalid',
            'message' => 'Token not found'
        ]);
        exit;
    }
    
    // Check if token has expired
    if (strtotime($tokenData['expires_at']) < time()) {
        // Update token status to expired
        $updateSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
        $updateStmt = $db->getConnection()->prepare($updateSql);
        $updateStmt->execute([$token]);
        
        echo json_encode([
            'success' => true,
            'status' => 'expired',
            'message' => 'Token has expired'
        ]);
        exit;
    }
    
    // Return token status and user data if linked
    $response = [
        'success' => true,
        'status' => $tokenData['status'],
        'token' => $token,
        'created_at' => $tokenData['created_at'],
        'expires_at' => $tokenData['expires_at']
    ];
    
    // If token is linked, include teacher data
    if ($tokenData['status'] === 'linked' && $tokenData['user_id']) {
        // Verify user is a teacher
        if ($tokenData['role_name'] === 'teacher') {
            $response['teacher'] = [
                'id' => $tokenData['user_id'],
                'first_name' => $tokenData['first_name'],
                'last_name' => $tokenData['last_name'],
                'email' => $tokenData['email'],
                'username' => $tokenData['username'],
                'role' => $tokenData['role_name']
            ];
        } else {
            // If linked user is not a teacher, mark token as expired
            $updateSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
            $updateStmt = $db->getConnection()->prepare($updateSql);
            $updateStmt->execute([$token]);
            
            $response['status'] = 'expired';
            $response['message'] = 'Linked user is not a teacher';
        }
    }

    // If this is an expired QR token with a generated API token attached, return it for the TV app
    if ($tokenData['status'] === 'expired' && !empty($tokenData['linked_api_token'])) {
        $response['api_token'] = $tokenData['linked_api_token'];
        $response['message'] = 'QR token expired - API token generated';
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to check token: ' . $e->getMessage()
    ]);
}
?> 