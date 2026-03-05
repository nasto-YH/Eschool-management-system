<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$response = ['roles' => []];

if (isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    
    // Get user's current roles (excluding system roles)
    $stmt = $pdo->prepare("
        SELECT ur.id, ur.name 
        FROM user_roles ur
        JOIN user_role_assignments ura ON ur.id = ura.role_id
        WHERE ura.user_id = ? AND ur.name NOT IN ('super_admin', 'student', 'teacher')
        ORDER BY ur.name
    ");
    $stmt->execute([$user_id]);
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response['roles'] = $roles;
}

echo json_encode($response);
?> 