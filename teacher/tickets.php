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

$page_title = 'Tickets';
$active_page = 'tickets';

// جلب جميع التذاكر التي أنشأها هذا المعلم
$stmt = $conn->prepare('SELECT t.*, c.name AS category_name FROM tickets t JOIN ticket_categories c ON t.category_id = c.id WHERE t.created_by = ? ORDER BY t.created_at DESC');
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة إنشاء تذكرة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_ticket'])) {
    $title = trim($_POST['title']);
    $category_id = intval($_POST['category_id']);
    $priority = $_POST['priority'];
    $description = trim($_POST['description']);
    if ($title && $category_id && $priority && $description) {
        // توليد رقم تذكرة فريد
        $ticket_number = 'TCKT-' . strtoupper(uniqid());
        $stmt = $conn->prepare('INSERT INTO tickets (ticket_number, title, category_id, description, priority, status, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
        $stmt->execute([$ticket_number, $title, $category_id, $description, $priority, 'open', $user_id]);
        $new_ticket_id = $conn->lastInsertId();
        header('Location: ticket_view.php?id=' . $new_ticket_id);
        exit();
    } else {
        $error = 'Please fill in all fields.';
    }
}

// جلب التصنيفات
$categories = $conn->query('SELECT id, name FROM ticket_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>


            <!-- Statistics Cards Row -->
            <div class="row mt-4">
                <div class="col-xl-3 col-md-6 col-6 mb-4">
                    <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($tickets); ?></div>
                            <div class="stats-label">Total Tickets</div>
                            <div class="stats-trend">
                                <i class="fas fa-chart-line"></i>
                                <span>All Time</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
                    <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count(array_filter($tickets, function($t) { return $t['status'] === 'resolved'; })); ?></div>
                            <div class="stats-label">Resolved</div>
                            <div class="stats-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>Completed</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
                    <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count(array_filter($tickets, function($t) { return $t['status'] === 'open'; })); ?></div>
                            <div class="stats-label">Open</div>
                            <div class="stats-trend">
                                <i class="fas fa-exclamation"></i>
                                <span>Pending</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
                    <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-spinner"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count(array_filter($tickets, function($t) { return $t['status'] === 'in_progress'; })); ?></div>
                            <div class="stats-label">In Progress</div>
                            <div class="stats-trend">
                                <i class="fas fa-cog"></i>
                                <span>Working</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="row">
                <!-- Tickets List -->
                <div class="col-12 mb-4">
                    <div class="content-card">
                        <div class="card-header-modern">
                            <div class="header-content">
                                <div class="header-left">
                                    <i class="fas fa-list"></i>
                                    <h3>Tickets Management</h3>
                                </div>
                                <div class="header-right">
                                    <!-- Desktop Button -->
                                    <div class="d-none d-md-block">
                                        <button type="button" class="btn-modern" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                                            <i class="fas fa-plus"></i>
                                            Create New Ticket
                                        </button>
                                    </div>
                                    
                                    <!-- Mobile Button -->
                                    <div class="d-md-none">
                                        <button type="button" class="btn-modern w-100" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                                            <i class="fas fa-plus"></i>
                                            Create New Ticket
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body-modern">
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($tickets)): ?>
                                <!-- Desktop Table View -->
                                <div class="table-responsive d-none d-md-block">
                                    <table class="table table-hover exam-schedules-table">
                                        <thead>
                                            <tr>
                                                <th>Ticket #</th>
                                                <th>Title</th>
                                                <th>Category</th>
                                                <th>Priority</th>
                                                <th>Status</th>
                                                <th>Created</th>
                                                <th class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tickets as $ticket): ?>
                                            <tr class="ticket-row">
                                                <td>
                                                    <code class="ticket-number"><?php echo htmlspecialchars($ticket['ticket_number']); ?></code>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($ticket['title']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($ticket['category_name']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        switch($ticket['priority']) {
                                                            case 'urgent': echo 'danger'; break;
                                                            case 'high': echo 'warning'; break;
                                                            case 'medium': echo 'info'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>">
                                                        <i class="fas fa-<?php
                                                            switch($ticket['priority']) {
                                                                case 'urgent': echo 'fire'; break;
                                                                case 'high': echo 'exclamation-triangle'; break;
                                                                case 'medium': echo 'info-circle'; break;
                                                                default: echo 'minus-circle';
                                                            }
                                                        ?> me-1"></i>
                                                        <?php echo ucfirst($ticket['priority']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php
                                                        switch($ticket['status']) {
                                                            case 'open': echo 'primary'; break;
                                                            case 'in_progress': echo 'warning'; break;
                                                            case 'resolved': echo 'success'; break;
                                                            case 'closed': echo 'secondary'; break;
                                                            default: echo 'light';
                                                        }
                                                    ?>">
                                                        <i class="fas fa-<?php
                                                            switch($ticket['status']) {
                                                                case 'open': echo 'folder-open'; break;
                                                                case 'in_progress': echo 'spinner'; break;
                                                                case 'resolved': echo 'check-circle'; break;
                                                                case 'closed': echo 'times-circle'; break;
                                                                default: echo 'question-circle';
                                                            }
                                                        ?> me-1"></i>
                                                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo date('M j, Y', strtotime($ticket['created_at'])); ?>
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="exam-action-btn primary" title="View ticket details">
                                                        <i class="fas fa-eye"></i>
                                                        <span>View</span>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Mobile Card View -->
                                <div class="d-md-none">
                                    <?php foreach ($tickets as $ticket): ?>
                                    <div class="ticket-card mb-3">
                                        <div class="ticket-card-header">
                                            <div class="ticket-number-mobile">
                                                <code><?php echo htmlspecialchars($ticket['ticket_number']); ?></code>
                                            </div>
                                            <div class="ticket-status-mobile">
                                                <span class="badge bg-<?php
                                                    switch($ticket['status']) {
                                                        case 'open': echo 'primary'; break;
                                                        case 'in_progress': echo 'warning'; break;
                                                        case 'resolved': echo 'success'; break;
                                                        case 'closed': echo 'secondary'; break;
                                                        default: echo 'light';
                                                    }
                                                ?>">
                                                    <i class="fas fa-<?php
                                                        switch($ticket['status']) {
                                                            case 'open': echo 'folder-open'; break;
                                                            case 'in_progress': echo 'spinner'; break;
                                                            case 'resolved': echo 'check-circle'; break;
                                                            case 'closed': echo 'times-circle'; break;
                                                            default: echo 'question-circle';
                                                        }
                                                    ?> me-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="ticket-card-body">
                                            <h6 class="ticket-title-mobile"><?php echo htmlspecialchars($ticket['title']); ?></h6>
                                            <div class="ticket-meta-mobile">
                                                <div class="meta-item">
                                                    <i class="fas fa-tag me-1"></i>
                                                    <span><?php echo htmlspecialchars($ticket['category_name']); ?></span>
                                                </div>
                                                <div class="meta-item">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    <span class="badge bg-<?php
                                                        switch($ticket['priority']) {
                                                            case 'urgent': echo 'danger'; break;
                                                            case 'high': echo 'warning'; break;
                                                            case 'medium': echo 'info'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>">
                                                        <?php echo ucfirst($ticket['priority']); ?>
                                                    </span>
                                                </div>
                                                <div class="meta-item">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <span><?php echo date('M j, Y', strtotime($ticket['created_at'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ticket-card-footer">
                                            <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="btn btn-primary btn-sm w-100">
                                                <i class="fas fa-eye me-1"></i> View Details
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-ticket-alt"></i>
                                    <h4>No tickets found</h4>
                                    <p>You haven't created any support tickets yet. Click the "Create New Ticket" button to get started.</p>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                                        <i class="fas fa-plus me-1"></i> Create Your First Ticket
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Compact New Ticket Modal -->
<div class="modal fade" id="newTicketModal" tabindex="-1" aria-labelledby="newTicketModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%); color: white; border-bottom: none;">
                <h5 class="modal-title" id="newTicketModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>New Support Ticket
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body" style="padding: 1.5rem;">
                    <input type="hidden" name="new_ticket" value="1">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="title" class="form-label fw-bold">
                                <i class="fas fa-heading me-1" style="color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;"></i>Title
                            </label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   placeholder="Enter ticket title" required>
                        </div>
                        
                        <div class="col-lg-6 col-md-12 mb-3">
                            <label for="category_id" class="form-label fw-bold">
                                <i class="fas fa-tag me-1" style="color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;"></i>Category
                            </label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-lg-6 col-md-12 mb-3">
                            <label for="priority" class="form-label fw-bold">
                                <i class="fas fa-exclamation-triangle me-1" style="color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;"></i>Priority
                            </label>
                            <select class="form-select" id="priority" name="priority" required>
                                <option value="low">🟢 Low</option>
                                <option value="medium">🟡 Medium</option>
                                <option value="high">🟠 High</option>
                                <option value="urgent">🔴 Urgent</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="description" class="form-label fw-bold">
                                <i class="fas fa-align-left me-1" style="color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;"></i>Description
                            </label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Describe your issue..." required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e9ecef; padding: 1rem;">
                    <div class="d-flex flex-column flex-sm-row gap-2 w-100">
                        <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary w-100 w-sm-auto" style="background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%); border: none;">
                            <i class="fas fa-plus me-1"></i> Create
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Tickets Page Responsive Styles */

/* Ticket Card Mobile Styles */
.ticket-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.ticket-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.ticket-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.ticket-number-mobile code {
    background: #e9ecef;
    color: #495057;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 600;
}

.ticket-status-mobile .badge {
    font-size: 0.8rem;
    padding: 0.4rem 0.6rem;
}

.ticket-card-body {
    padding: 1rem;
}

.ticket-title-mobile {
    margin: 0 0 0.75rem 0;
    color: #495057;
    font-weight: 600;
    font-size: 1rem;
    line-height: 1.4;
}

.ticket-meta-mobile {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #6c757d;
}

.meta-item i {
    width: 16px;
    color: #adb5bd;
}

.meta-item .badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

.ticket-card-footer {
    padding: 1rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.ticket-card-footer .btn {
    padding: 0.5rem 1rem;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Header Content Responsive */
.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

@media (max-width: 767px) {

    
    .header-left {
        text-align: center;
    }
    
    .header-right {
        display: flex;
        justify-content: center;
    }
}

/* Button Modern Responsive */
.btn-modern {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    cursor: pointer;
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.btn-modern:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    color: white;
    text-decoration: none;
}

.btn-modern i {
    font-size: 0.9rem;
}

/* Modal Responsive */
.modal-dialog {
    margin: 1rem;
}

@media (min-width: 576px) {
    .modal-dialog {
        margin: 1.75rem auto;
    }
}

.modal-footer .btn {
    min-height: 44px;
}

/* Form Control Responsive */
.form-control, .form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Form Label Responsive */
.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .form-control, .form-select {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .btn-modern {
        padding: 0.6rem 1.2rem;
        font-size: 0.9rem;
    }
    
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-footer .btn {
        min-height: 40px;
    }
    
    .ticket-card-header {
        padding: 0.75rem;
    }
    
    .ticket-card-body {
        padding: 0.75rem;
    }
    
    .ticket-card-footer {
        padding: 0.75rem;
    }
}

@media (max-width: 576px) {
    .form-control, .form-select {
        padding: 6px 10px;
        font-size: 0.85rem;
    }
    
    .btn-modern {
        padding: 0.5rem 1rem;
        font-size: 0.85rem;
    }
    
    .modal-dialog {
        margin: 0.25rem;
    }
    
    .modal-footer .btn {
        min-height: 36px;
    }
    
    .ticket-card-header {
        padding: 0.5rem;
    }
    
    .ticket-card-body {
        padding: 0.5rem;
    }
    
    .ticket-card-footer {
        padding: 0.5rem;
    }
    
    .ticket-title-mobile {
        font-size: 0.9rem;
    }
    
    .meta-item {
        font-size: 0.8rem;
    }
}

/* Empty State Responsive */
.empty-state {
    text-align: center;
    padding: 2rem 1rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

.empty-state h4 {
    margin-bottom: 0.5rem;
    color: #495057;
}

.empty-state p {
    margin-bottom: 1.5rem;
    font-size: 0.95rem;
}

@media (max-width: 576px) {
    .empty-state {
        padding: 1.5rem 0.75rem;
    }
    
    .empty-state i {
        font-size: 2rem;
    }
    
    .empty-state h4 {
        font-size: 1.1rem;
    }
    
    .empty-state p {
        font-size: 0.9rem;
    }
}

/* Table Responsive */
.exam-schedules-table {
    font-size: 0.9rem;
}

.exam-schedules-table th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    color: #495057;
    padding: 12px 8px;
}

.exam-schedules-table td {
    padding: 12px 8px;
    vertical-align: middle;
}

.exam-schedules-table .badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.6rem;
}

.exam-schedules-table .ticket-number code {
    background: #e9ecef;
    color: #495057;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
}

/* Action Button Responsive */
.exam-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.exam-action-btn.primary {
    background: #007bff;
    color: white;
}

.exam-action-btn.primary:hover {
    background: #0056b3;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Modal Content Responsive */
.modal-body {
    padding: 1rem;
}

@media (min-width: 576px) {
    .modal-body {
        padding: 1.5rem;
    }
}

/* Form Row Responsive */
.row.g-3 > [class*="col-"] {
    margin-bottom: 1rem;
}

.row.g-3 > [class*="col-"]:last-child {
    margin-bottom: 0;
}

/* Button Hover Effects */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Stats Card Responsive */
.stats-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

@media (max-width: 576px) {
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .stats-content .stats-number {
        font-size: 1.5rem;
    }
    
    .stats-content .stats-label {
        font-size: 0.9rem;
    }
    
    .stats-content .stats-trend {
        font-size: 0.8rem;
    }
}

/* Content Card Responsive */
.content-card {
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .content-card {
        margin-bottom: 1rem;
    }
}

/* Card Header Modern Responsive */
.card-header-modern {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    padding: 1rem;
}

@media (max-width: 576px) {
    .card-header-modern {
        padding: 0.75rem;
    }
}

/* Card Body Modern Responsive */
.card-body-modern {
    padding: 1rem;
}

@media (max-width: 576px) {
    .card-body-modern {
        padding: 0.75rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 