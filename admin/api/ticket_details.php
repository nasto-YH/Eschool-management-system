<?php
session_start();
require_once '../../config/database.php';
$pdo = getConnection();

// تحقق من صلاحية الأدمن
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) die('<div class="alert alert-danger">Unauthorized</div>');
$stmt = $pdo->prepare("SELECT ur.name FROM user_roles ur JOIN user_role_assignments ura ON ur.id = ura.role_id WHERE ura.user_id = ?");
$stmt->execute([$user_id]);
$user_roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('admin', $user_roles) && !in_array('super_admin', $user_roles)) die('<div class="alert alert-danger">Unauthorized</div>');

$ticket_id = intval($_GET['id'] ?? 0);
if (!$ticket_id) die('<div class="alert alert-danger">Invalid ticket ID</div>');

// جلب تفاصيل التذكرة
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
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();
if (!$ticket) die('<div class="alert alert-danger">Ticket not found</div>');

// جلب الردود
$stmt = $pdo->prepare("
    SELECT tr.*, CONCAT(u.first_name, ' ', u.last_name) as responder_name
    FROM ticket_responses tr
    JOIN users u ON tr.created_by = u.id
    WHERE tr.ticket_id = ?
    ORDER BY tr.created_at ASC
");
$stmt->execute([$ticket_id]);
$responses = $stmt->fetchAll();

// جلب المعلمين للتعيين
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
<div class="modal-header">
    <h5 class="modal-title">Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <div class="row mb-3">
        <div class="col-md-6">
            <strong>Title:</strong> <?php echo htmlspecialchars($ticket['title']); ?>
        </div>
        <div class="col-md-6">
            <strong>Category:</strong> <?php echo htmlspecialchars($ticket['category_name']); ?>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-6">
            <strong>Created By:</strong> <?php echo htmlspecialchars($ticket['created_by_name']); ?>
        </div>
        <div class="col-md-6">
            <strong>Created:</strong> <?php echo date('M j, Y H:i', strtotime($ticket['created_at'])); ?>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-6">
            <strong>Priority:</strong> 
            <span class="badge bg-<?php echo $ticket['priority'] == 'high' ? 'danger' : ($ticket['priority'] == 'medium' ? 'warning' : 'secondary'); ?>">
                <?php echo ucfirst($ticket['priority']); ?>
            </span>
        </div>
        <div class="col-md-6">
            <strong>Status:</strong> 
            <span class="badge bg-<?php echo $ticket['status'] == 'open' ? 'danger' : ($ticket['status'] == 'in_progress' ? 'warning' : 'success'); ?>">
                <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
            </span>
        </div>
    </div>
    <div class="mb-3">
        <strong>Description:</strong>
        <div class="border rounded p-3 bg-light">
            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
        </div>
    </div>
    <!-- Update Status Form -->
    <form method="POST" action="tickets.php" class="mb-4">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
        <div class="row">
            <div class="col-md-4">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" name="status" required>
                    <option value="open" <?php echo $ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                    <option value="in_progress" <?php echo $ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $ticket['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="closed" <?php echo $ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="assigned_to" class="form-label">Assign To</label>
                <select class="form-control" name="assigned_to">
                    <option value="">Unassigned</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>" <?php echo $ticket['assigned_to'] == $teacher['id'] ? 'selected' : ''; ?>>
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
    <?php if (empty($responses)): ?>
        <p class="text-muted">No responses yet.</p>
    <?php else: ?>
        <?php foreach ($responses as $response): ?>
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
    <form method="POST" action="tickets.php" class="mt-3">
        <input type="hidden" name="action" value="add_response">
        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
        <div class="mb-3">
            <label for="response" class="form-label">Add Response</label>
            <textarea class="form-control" name="response" rows="3" placeholder="Enter your response..."></textarea>
        </div>
        <button type="submit" class="btn btn-success">Add Response</button>
    </form>
</div> 