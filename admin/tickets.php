<?php
$page_title = "Tickets Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                $ticket_id = $_POST['ticket_id'];
                $status = $_POST['status'];
                $assigned_to = $_POST['assigned_to'] ?: null;
                
                $stmt = $pdo->prepare("UPDATE tickets SET status = ?, assigned_to = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                if ($stmt->execute([$status, $assigned_to, $ticket_id])) {
                    $success_message = "Ticket status updated successfully!";
                } else {
                    $error_message = "Error updating ticket status.";
                }
                break;
                
            case 'add_response':
                $ticket_id = $_POST['ticket_id'];
                $response = trim($_POST['response']);
                
                if (!empty($response)) {
                    $stmt = $pdo->prepare("INSERT INTO ticket_responses (ticket_id, response, created_by) VALUES (?, ?, ?)");
                    if ($stmt->execute([$ticket_id, $response, $user_id])) {
                        // Update ticket status to in_progress if it was open
                        $stmt = $pdo->prepare("UPDATE tickets SET status = 'in_progress', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'open'");
                        $stmt->execute([$ticket_id]);
                        
                        $success_message = "Response added successfully!";
                    } else {
                        $error_message = "Error adding response.";
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $pdo->beginTransaction();
        
        // Delete ticket responses first
        $stmt = $pdo->prepare("DELETE FROM ticket_responses WHERE ticket_id = ?");
        $stmt->execute([$id]);
        
        // Delete ticket
        $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        $success_message = "Ticket deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting ticket: " . $e->getMessage();
    }
}

// Get ticket details for modal
$ticket_details = null;
if (isset($_GET['view'])) {
    $id = $_GET['view'];
    $stmt = $pdo->prepare("
        SELECT t.*, tc.name as category_name, 
               CONCAT(u1.first_name, ' ', u1.last_name) as created_by_name,
               CONCAT(u2.first_name, ' ', u2.last_name) as assigned_to_name
        FROM tickets t 
        JOIN ticket_categories tc ON t.category_id = tc.id
        JOIN users u1 ON t.created_by = u1.id
        LEFT JOIN users u2 ON t.assigned_to = u2.id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $ticket_details = $stmt->fetch();
    
    // Get ticket responses
    $stmt = $pdo->prepare("
        SELECT tr.*, CONCAT(u.first_name, ' ', u.last_name) as responder_name
        FROM ticket_responses tr
        JOIN users u ON tr.created_by = u.id
        WHERE tr.ticket_id = ?
        ORDER BY tr.created_at ASC
    ");
    $stmt->execute([$id]);
    $ticket_responses = $stmt->fetchAll();
}

// Get all tickets with filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "t.status = ?";
    $params[] = $status_filter;
}

if ($category_filter) {
    $where_conditions[] = "t.category_id = ?";
    $params[] = $category_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("
    SELECT t.*, tc.name as category_name, 
           CONCAT(u1.first_name, ' ', u1.last_name) as created_by_name,
           CONCAT(u2.first_name, ' ', u2.last_name) as assigned_to_name,
           COUNT(tr.id) as response_count
    FROM tickets t 
    JOIN ticket_categories tc ON t.category_id = tc.id
    JOIN users u1 ON t.created_by = u1.id
    LEFT JOIN users u2 ON t.assigned_to = u2.id
    LEFT JOIN ticket_responses tr ON t.id = tr.ticket_id
    $where_clause
    GROUP BY t.id
    ORDER BY t.created_at DESC
");
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Get categories for filter
$stmt = $pdo->prepare("SELECT id, name FROM ticket_categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Get teachers for assignment
$stmt = $pdo->prepare("
    SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$teachers = $stmt->fetchAll();
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                    <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-control" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="tickets.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tickets List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Tickets List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped datatable">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Created By</th>
                        <th>Assigned To</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Responses</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($ticket['ticket_number']); ?></code></td>
                            <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['created_by_name']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['assigned_to_name'] ?: 'Unassigned'); ?></td>
                            <td>
                                <?php
                                $priority_colors = [
                                    'low' => 'bg-secondary',
                                    'medium' => 'bg-warning',
                                    'high' => 'bg-danger',
                                    'urgent' => 'bg-dark'
                                ];
                                $color = $priority_colors[$ticket['priority']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?php echo $color; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                            </td>
                            <td>
                                <?php
                                $status_colors = [
                                    'open' => 'bg-danger',
                                    'in_progress' => 'bg-warning',
                                    'resolved' => 'bg-success',
                                    'closed' => 'bg-secondary'
                                ];
                                $color = $status_colors[$ticket['status']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?php echo $color; ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo $ticket['response_count']; ?></span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($ticket['created_at'])); ?></td>
                            <td>
                                <a href="?view=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ticketModal">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button onclick="confirmDelete('?delete=<?php echo $ticket['id']; ?>', 'Are you sure you want to delete this ticket?')" 
                                        class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Ticket Details Modal -->
<?php if ($ticket_details): ?>
<div class="modal fade" id="ticketModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ticket #<?php echo htmlspecialchars($ticket_details['ticket_number']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Title:</strong> <?php echo htmlspecialchars($ticket_details['title']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Category:</strong> <?php echo htmlspecialchars($ticket_details['category_name']); ?>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Created By:</strong> <?php echo htmlspecialchars($ticket_details['created_by_name']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Created:</strong> <?php echo date('M j, Y H:i', strtotime($ticket_details['created_at'])); ?>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Priority:</strong> 
                        <span class="badge bg-<?php echo $ticket_details['priority'] == 'high' ? 'danger' : ($ticket_details['priority'] == 'medium' ? 'warning' : 'secondary'); ?>">
                            <?php echo ucfirst($ticket_details['priority']); ?>
                        </span>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong> 
                        <span class="badge bg-<?php echo $ticket_details['status'] == 'open' ? 'danger' : ($ticket_details['status'] == 'in_progress' ? 'warning' : 'success'); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $ticket_details['status'])); ?>
                        </span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <div class="border rounded p-3 bg-light">
                        <?php echo nl2br(htmlspecialchars($ticket_details['description'])); ?>
                    </div>
                </div>
                
                <!-- Update Status Form -->
                <form method="POST" class="mb-4">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="ticket_id" value="<?php echo $ticket_details['id']; ?>">
                    <div class="row">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" name="status" required>
                                <option value="open" <?php echo $ticket_details['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                                <option value="in_progress" <?php echo $ticket_details['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $ticket_details['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="closed" <?php echo $ticket_details['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="assigned_to" class="form-label">Assign To</label>
                            <select class="form-control" name="assigned_to">
                                <option value="">Unassigned</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>" <?php echo $ticket_details['assigned_to'] == $teacher['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">Update Status</button>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Responses -->
                <h6>Responses</h6>
                <?php if (empty($ticket_responses)): ?>
                    <p class="text-muted">No responses yet.</p>
                <?php else: ?>
                    <?php foreach ($ticket_responses as $response): ?>
                        <div class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo htmlspecialchars($response['responder_name']); ?></strong>
                                <small class="text-muted"><?php echo date('M j, Y H:i', strtotime($response['created_at'])); ?></small>
                            </div>
                            <div class="mt-2">
                                <?php echo nl2br(htmlspecialchars($response['response'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Add Response Form -->
                <form method="POST" class="mt-3">
                    <input type="hidden" name="action" value="add_response">
                    <input type="hidden" name="ticket_id" value="<?php echo $ticket_details['id']; ?>">
                    <div class="mb-3">
                        <label for="response" class="form-label">Add Response</label>
                        <textarea class="form-control" name="response" rows="3" placeholder="Enter your response..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Add Response</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?> 