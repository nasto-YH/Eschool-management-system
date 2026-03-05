<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$response = ['nav_links' => []];

if (isset($_GET['role_id'])) {
    $role_id = intval($_GET['role_id']);
    
    // Get role's current navigation links
    $stmt = $pdo->prepare("
        SELECT nav_link 
        FROM role_nav_links 
        WHERE role_id = ?
        ORDER BY nav_link
    ");
    $stmt->execute([$role_id]);
    $nav_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $response['nav_links'] = $nav_links;
}

echo json_encode($response);
?> 