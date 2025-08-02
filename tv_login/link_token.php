<?php
/**
 * TV QR Code Login - Link Token
 * Links a token to an authenticated teacher user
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

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'User not authenticated'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $db = getDB();
    
    // Verify user is a teacher
    $userSql = "SELECT u.*, ur.name as role_name 
                FROM users u 
                JOIN user_role_assignments ura ON u.id = ura.user_id 
                JOIN user_roles ur ON ura.role_id = ur.id 
                WHERE u.id = ? AND u.is_active = 1";
    $userStmt = $db->getConnection()->prepare($userSql);
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'User not found or inactive'
        ]);
        exit;
    }
    
    if ($user['role_name'] !== 'teacher') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Only teachers can link tokens'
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
    
    // Check if token exists and is in waiting status
    $tokenSql = "SELECT * FROM tv_tokens WHERE token = ? AND status = 'waiting'";
    $tokenStmt = $db->getConnection()->prepare($tokenSql);
    $tokenStmt->execute([$token]);
    $tokenData = $tokenStmt->fetch();
    
    if (!$tokenData) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Token not found or already used'
        ]);
        exit;
    }
    
    // Check if token has expired
    if (strtotime($tokenData['expires_at']) < time()) {
        // Update token status to expired
        $expireSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
        $expireStmt = $db->getConnection()->prepare($expireSql);
        $expireStmt->execute([$token]);
        
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Token has expired'
        ]);
        exit;
    }
    
    // Link the token to the user
    $linkSql = "UPDATE tv_tokens SET status = 'linked', user_id = ? WHERE token = ?";
    $linkStmt = $db->getConnection()->prepare($linkSql);
    $linkStmt->execute([$user_id, $token]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Token linked successfully',
        'teacher' => [
            'id' => $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'username' => $user['username']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to link token: ' . $e->getMessage()
    ]);
}
?> 