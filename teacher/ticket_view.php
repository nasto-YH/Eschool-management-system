<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = 'Ticket View';
$active_page = 'tickets';

// Get ticket ID
$ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$ticket_id) {
    die('Invalid ticket ID.');
}

// Fetch ticket (ensure it belongs to this teacher)
$stmt = $conn->prepare('SELECT t.*, c.name AS category_name FROM tickets t JOIN ticket_categories c ON t.category_id = c.id WHERE t.id = ? AND t.created_by = ?');
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ticket) {
    die('Ticket not found or access denied.');
}

// Handle new reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $message = trim($_POST['message']);
    if ($message) {
        $stmt = $conn->prepare('INSERT INTO ticket_responses (ticket_id, response, created_by) VALUES (?, ?, ?)');
        $stmt->execute([$ticket_id, $message, $user_id]);
        // Update ticket updated_at
        $conn->prepare('UPDATE tickets SET updated_at = NOW() WHERE id = ?')->execute([$ticket_id]);
        header('Location: ticket_view.php?id=' . $ticket_id . '&success=1');
        exit();
    } else {
        $error = 'Please enter a message.';
    }
}

// Fetch all responses for this ticket
$responses = $conn->prepare('SELECT r.*, u.first_name, u.last_name FROM ticket_responses r JOIN users u ON r.created_by = u.id WHERE r.ticket_id = ? ORDER BY r.created_at ASC');
$responses->execute([$ticket_id]);
$responses = $responses->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<!-- Ticket Details Section -->
                    <div class="content-card">
                        <div class="card-header-modern">
                            <div class="header-content">
                                <div class="header-left">
                <i class="fas fa-ticket-alt"></i>
                <h3>Ticket Details</h3>
                                </div>
                                <div class="header-right">
                                    <!-- Desktop Button -->
                                    <div class="d-none d-md-block">
                                        <a href="tickets.php" class="btn-modern">
                                            <i class="fas fa-arrow-left"></i>
                                            Back to Tickets
                                        </a>
                                    </div>
                                    
                                    <!-- Mobile Button -->
                                    <div class="d-md-none">
                                        <a href="tickets.php" class="btn-modern w-100">
                                            <i class="fas fa-arrow-left"></i>
                                            Back to Tickets
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body-modern">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                Reply sent successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Ticket Information -->
        <div class="row mb-4">
            <div class="col-lg-8 col-md-12 mb-3">
                <h4 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h4>
                <p class="text-muted mb-3 ticket-description"><?php echo htmlspecialchars($ticket['description']); ?></p>
            </div>
            <div class="col-lg-4 col-md-12">
                <div class="ticket-meta-card">
                    <div class="meta-item">
                        <strong>Ticket #:</strong>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($ticket['ticket_number']); ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Category:</strong>
                        <span class="badge bg-info"><?php echo htmlspecialchars($ticket['category_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Priority:</strong>
                        <span class="badge bg-<?php
                            switch($ticket['priority']) {
                                case 'urgent': echo 'danger'; break;
                                case 'high': echo 'warning'; break;
                                case 'medium': echo 'info'; break;
                                default: echo 'success';
                            }
                        ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Status:</strong>
                        <span class="badge bg-<?php
                            switch($ticket['status']) {
                                case 'open': echo 'primary'; break;
                                case 'in_progress': echo 'warning'; break;
                                case 'resolved': echo 'success'; break;
                                case 'closed': echo 'secondary'; break;
                                default: echo 'light';
                            }
                        ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span>
                    </div>
                    <div class="meta-item">
                        <strong>Created:</strong>
                        <small class="text-muted"><?php echo date('M j, Y H:i', strtotime($ticket['created_at'])); ?></small>
                    </div>
                    <?php if ($ticket['updated_at'] !== $ticket['created_at']): ?>
                    <div class="meta-item">
                        <strong>Updated:</strong>
                        <small class="text-muted"><?php echo date('M j, Y H:i', strtotime($ticket['updated_at'])); ?></small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Responses Section -->
        <div class="mt-4">
            <h5><i class="fas fa-comments me-2"></i>Responses</h5>
            
            <?php if (empty($responses)): ?>
                <div class="empty-state">
                    <i class="fas fa-comment-slash"></i>
                    <h4>No responses yet</h4>
                    <p>Be the first to add a response to this ticket.</p>
                                </div>
            <?php else: ?>
                <div class="responses-list">
                    <?php foreach ($responses as $response): ?>
                        <div class="response-item mb-3 p-3 border rounded">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong><?php echo htmlspecialchars($response['first_name'] . ' ' . $response['last_name']); ?></strong>
                                    <small class="text-muted ms-2"><?php echo date('M j, Y H:i', strtotime($response['created_at'])); ?></small>
                                </div>
                            </div>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($response['response'])); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
            </div>

        <!-- Add Response Form -->
        <div class="mt-4">
            <h5><i class="fas fa-reply me-2"></i>Add Response</h5>
                            <form method="post">
                                <div class="mb-3">
                    <textarea class="form-control" name="message" rows="4" placeholder="Enter your response..." required></textarea>
                </div>
                <button type="submit" name="reply" class="btn btn-primary">
                    <i class="fas fa-paper-plane me-1"></i> Send Response
                </button>
            </form>
            </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>