<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$response = ['ticket' => null, 'responses' => []];

if (isset($_GET['id'])) {
    $ticket_id = $_GET['id'];

    // Fetch ticket details
    $stmt = $pdo->prepare("
        SELECT t.*,
               CONCAT(rp.first_name, ' ', rp.last_name) AS reporter_name,
               CONCAT(us.first_name, ' ', us.last_name) AS assigned_to_name,
               tc.name AS category_name
        FROM tickets t
        JOIN users rp ON t.created_by = rp.id
        LEFT JOIN users us ON t.assigned_to = us.id
        JOIN ticket_categories tc ON t.category_id = tc.id
        WHERE t.id = ?
    ");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        $response['ticket'] = $ticket;

        // Fetch ticket responses
        $stmt = $pdo->prepare("
            SELECT tr.*, CONCAT(u.first_name, ' ', u.last_name) AS responder_name
            FROM ticket_responses tr
            JOIN users u ON tr.created_by = u.id
            WHERE tr.ticket_id = ?
            ORDER BY tr.created_at ASC
        ");
        $stmt->execute([$ticket_id]);
        $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $response['responses'] = $responses;
    }
}

echo json_encode($response);
?>