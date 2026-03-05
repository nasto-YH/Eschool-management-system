<?php
session_start();
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
// Always deny student and parent
if (in_array($_SESSION['role'] ?? '', ['student', 'parent'])) {
    header('Location: ../login.php');
    exit();
}

$current_file = basename(__FILE__);
$stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN (SELECT role_id FROM user_role_assignments WHERE user_id = ?)");
$stmt->execute([$_SESSION['user_id']]);
$allowed_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($current_file, $allowed_links) && ($_SESSION['role'] ?? '') !== 'admin' && ($_SESSION['role'] ?? '') !== 'super_admin') {
    header('Location: ../login.php');
    exit();
}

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
                    if ($stmt->execute([$ticket_id, $response, $_SESSION['user_id']])) {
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

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-ticket-alt me-2 text-primary"></i>Support Tickets
            </h4>
        </div>
    </div>
    
    <!-- Enhanced Responsive Filters -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4 bg-transparent">
                <h5 class="mb-0 fw-bold"><i class="fas fa-filter me-2"></i>Filters</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="GET" class="row g-3">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="status" class="form-label fw-bold">Status</label>
                        <select class="form-control" id="status" name="status">
                            <option value="">All Status</option>
                            <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="category" class="form-label fw-bold">Category</label>
                        <select class="form-control" id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-12 col-md-6">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <button type="submit" class="btn btn-primary btn-lg-md">
                                <i class="fas fa-filter me-2"></i>
                                <span class="d-none d-sm-inline">Apply Filters</span>
                                <span class="d-sm-none">Filter</span>
                            </button>
                            <a href="tickets.php" class="btn btn-secondary btn-lg-md">
                                <i class="fas fa-times me-2"></i>
                                <span class="d-none d-sm-inline">Clear Filters</span>
                                <span class="d-sm-none">Clear</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Enhanced Responsive Tickets List -->
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Tickets List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Title</th>
                                <th class="px-3 d-none d-md-table-cell">Category</th>
                                <th class="px-3 d-none d-lg-table-cell">Created By</th>
                                <th class="px-3 d-none d-lg-table-cell">Assigned To</th>
                                <th class="px-3">Priority</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 d-none d-sm-table-cell">Responses</th>
                                <th class="px-3 d-none d-md-table-cell">Created</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($ticket['title']); ?></strong>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($ticket['category_name']); ?> • 
                                                <?php echo htmlspecialchars($ticket['created_by_name']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($ticket['category_name']); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($ticket['created_by_name']); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($ticket['assigned_to_name'] ?: 'Unassigned'); ?></td>
                                    <td class="px-3">
                                        <?php
                                        $priority_colors = [
                                            'low' => 'bg-secondary',
                                            'medium' => 'bg-warning',
                                            'high' => 'bg-danger',
                                            'urgent' => 'bg-dark'
                                        ];
                                        $color = $priority_colors[$ticket['priority']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <i class="fas fa-flag me-1"></i><?php echo ucfirst($ticket['priority']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <?php
                                        $status_colors = [
                                            'open' => 'bg-danger',
                                            'in_progress' => 'bg-warning',
                                            'resolved' => 'bg-success',
                                            'closed' => 'bg-secondary'
                                        ];
                                        $color = $status_colors[$ticket['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <i class="fas fa-circle me-1"></i><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <span class="badge bg-info">
                                            <i class="fas fa-comments me-1"></i><?php echo $ticket['response_count']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($ticket['created_at'])); ?></td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <a href="#" class="btn btn-primary view-ticket-btn" 
                                               data-ticket-id="<?php echo $ticket['id']; ?>" 
                                               data-bs-toggle="modal" 
                                               data-bs-target="#ticketModal"
                                               title="View Ticket">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $ticket['id']; ?>', 'Are you sure you want to delete this ticket?')" 
                                                    class="btn btn-danger" 
                                                    title="Delete Ticket">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Ticket Details Modal -->
<div class="modal fade" id="ticketModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center p-5">
                <span class="loading"></span> Loading...
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive CSS Styles -->
<style>
    /* Mobile-first responsive utilities */
    .btn-lg-md {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    @media (min-width: 768px) {
        .btn-lg-md {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
        }
    }
    
    /* Enhanced responsive styles for tickets */
    .table th {
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #dee2e6;
        white-space: nowrap;
    }
    
    .table td {
        vertical-align: middle;
        border-bottom: 1px solid #dee2e6;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
    }
    
    /* Enhanced Table Responsiveness - Matching classes.php */
    .table-responsive {
        border-radius: 0.375rem;
        overflow: hidden;
    }
    
    .table th, .table td {
        vertical-align: middle;
        border-top: none;
    }
    
    .table thead th {
        background-color: var(--background-light);
        border-bottom: 2px solid var(--border-color);
        font-weight: 600;
        color: var(--text-dark);
        font-size: 0.9rem;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    /* Mobile Table Optimizations */
    @media (max-width: 767.98px) {
        .table th, .table td {
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
        }
        
        .table thead th {
            font-size: 0.8rem;
            padding: 0.5rem;
        }
        
        /* Hide less important columns on mobile */
        .d-none.d-md-table-cell {
            display: none !important;
        }
        
        /* Show mobile-friendly content */
        .d-md-none {
            display: block !important;
        }
        
        /* Better mobile spacing */
        .card-header, .card-body {
            padding: 1rem !important;
        }
    }
    
    /* Extra Small Mobile Table Optimizations */
    @media (max-width: 575.98px) {
        .d-none.d-sm-table-cell {
            display: none !important;
        }
        
        .d-sm-none {
            display: block !important;
        }
    }
    
    /* Badge enhancements - Matching classes.php */
    .badge {
        font-size: 0.7rem;
        padding: 0.35em 0.65em;
    }
    
    @media (max-width: 575.98px) {
        .badge {
            font-size: 0.65rem;
            padding: 0.25em 0.5em;
        }
    }
    
    /* Priority badge colors */
    .badge.bg-secondary {
        background-color: #6c757d !important;
    }
    
    .badge.bg-warning {
        background-color: #ffc107 !important;
        color: #212529 !important;
    }
    
    .badge.bg-danger {
        background-color: #dc3545 !important;
    }
    
    .badge.bg-dark {
        background-color: #212529 !important;
    }
    
    .badge.bg-info {
        background-color: #0dcaf0 !important;
        color: #212529 !important;
    }
    
    /* Status badge colors */
    .badge.bg-success {
        background-color: #198754 !important;
    }
    
    /* Button enhancements - Matching classes.php */
    .btn {
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    /* Form controls */
    .form-control {
        border-radius: 0.5rem;
        border: 1px solid #dee2e6;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.5rem;
    }
    
    /* Card enhancements - Matching classes.php */
    .card {
        border: none;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        transition: all 0.2s ease;
    }
    
    .card:hover {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }
    
    .card-header {
        background-color: var(--background-card);
        border-bottom: 1px solid var(--border-color);
        font-weight: 600;
    }
    
    /* Modal enhancements */
    .modal-content {
        border-radius: 0.75rem;
        border: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        border-bottom: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    .modal-footer {
        border-top: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    /* Loading animation */
    .loading {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #0d6efd;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-right: 10px;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    /* Responsive table improvements */
    @media (max-width: 767.98px) {
        .table-responsive {
            border: none;
        }
        
        .table td, .table th {
            padding: 0.75rem 0.5rem;
        }
        
        .badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .card-body {
            padding: 1rem;
        }
    }
    
    /* Enhanced mobile experience */
    @media (max-width: 575.98px) {
        .table td, .table th {
            padding: 0.5rem 0.25rem;
        }
        
        .badge {
            font-size: 0.65rem;
            padding: 0.2rem 0.4rem;
        }
        
        .btn-sm {
            padding: 0.2rem 0.4rem;
            font-size: 0.7rem;
        }
        
        .card-header, .card-body {
            padding: 0.75rem;
        }
        
        .row.g-3 > [class*="col-"] {
            margin-bottom: 0.5rem;
        }
    }
    
    /* Filter form responsive */
    @media (max-width: 767.98px) {
        .form-control {
            font-size: 0.875rem;
        }
        
        .btn-lg-md {
            width: 100%;
            margin-bottom: 0.5rem;
        }
    }
    
    /* Accessibility improvements */
    .form-control:focus,
    .btn:focus {
        outline: none;
    }
    
    /* Smooth transitions */
    * {
        transition: color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
    }
    
    /* DataTable responsive enhancements */
    .datatable {
        width: 100% !important;
    }
    
    .datatable thead th {
        position: sticky;
        top: 0;
        background-color: #fff;
        z-index: 10;
    }
    
    /* Hover effects for better UX */
    .table tbody tr {
        transition: background-color 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.08);
    }
    
    /* Code element styling */
    code {
        background-color: #f8f9fa;
        color: #e83e8c;
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.875em;
    }
    
    /* Text utilities for mobile */
    .text-muted {
        color: #6c757d !important;
    }
    
    .fw-bold {
        font-weight: 600 !important;
    }
    
    /* Gap utilities */
    .gap-1 {
        gap: 0.25rem !important;
    }
    
    .gap-2 {
        gap: 0.5rem !important;
    }
    
    /* Enhanced Typography - Matching classes.php */
    .text-primary {
        color: var(--primary-color) !important;
    }
    
    /* Responsive Spacing - Matching classes.php */
    .g-3.g-md-4 {
        --bs-gutter-x: 1rem;
        --bs-gutter-y: 1rem;
    }
    
    @media (min-width: 768px) {
        .g-3.g-md-4 {
            --bs-gutter-x: 1.5rem;
            --bs-gutter-y: 1.5rem;
        }
    }
    
    /* Enhanced Shadows - Matching classes.php */
    .shadow-sm {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
    }
    
    /* Responsive Padding - Matching classes.php */
    .p-3.p-md-4 {
        padding: 1rem !important;
    }
    
    @media (min-width: 768px) {
        .p-3.p-md-4 {
            padding: 1.5rem !important;
        }
    }
    
    .p-0.p-md-3 {
        padding: 0 !important;
    }
    
    @media (min-width: 768px) {
        .p-0.p-md-3 {
            padding: 1rem !important;
        }
    }
</style>
<script>
document.querySelectorAll('.view-ticket-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const ticketId = this.getAttribute('data-ticket-id');
        fetch('api/ticket_details.php?id=' + ticketId)
            .then(res => res.text())
            .then(html => {
                document.querySelector('#ticketModal .modal-content').innerHTML = html;
            });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 