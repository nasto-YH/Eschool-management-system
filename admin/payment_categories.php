<?php
$page_title = "Payment Categories Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $amount = $_POST['amount'];
                $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;
                
                $stmt = $pdo->prepare("
                    INSERT INTO payment_categories (name, description, amount, is_recurring) 
                    VALUES (?, ?, ?, ?)
                ");
                if ($stmt->execute([$name, $description, $amount, $is_recurring])) {
                    $success_message = "Payment category added successfully!";
                } else {
                    $error_message = "Error adding payment category.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $amount = $_POST['amount'];
                $is_recurring = isset($_POST['is_recurring']) ? 1 : 0;
                
                $stmt = $pdo->prepare("
                    UPDATE payment_categories 
                    SET name = ?, description = ?, amount = ?, is_recurring = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$name, $description, $amount, $is_recurring, $id])) {
                    $success_message = "Payment category updated successfully!";
                } else {
                    $error_message = "Error updating payment category.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if category is being used in payments
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM student_payments WHERE payment_category_id = ?");
    $stmt->execute([$id]);
    $usage_count = $stmt->fetch()['count'];
    
    if ($usage_count > 0) {
        $error_message = "Cannot delete category. It is being used in $usage_count payment(s).";
    } else {
        $stmt = $pdo->prepare("DELETE FROM payment_categories WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_message = "Payment category deleted successfully!";
        } else {
            $error_message = "Error deleting payment category.";
        }
    }
}

// Get payment categories
$stmt = $pdo->prepare("SELECT * FROM payment_categories ORDER BY name");
$stmt->execute();
$payment_categories = $stmt->fetchAll();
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
                <i class="fas fa-credit-card me-2 text-primary"></i>Payment Categories Management
            </h4>
            <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Category</span>
                <span class="d-sm-none">Add Category</span>
            </button>
        </div>
    </div>
    
    <!-- Enhanced Responsive Payment Categories Table -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Payment Categories</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table id="categoriesTable" class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Name</th>
                                <th class="px-3 d-none d-md-table-cell">Description</th>
                                <th class="px-3">Amount</th>
                                <th class="px-3">Type</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payment_categories)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No payment categories found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payment_categories as $category): ?>
                                    <tr>
                                        <td class="px-3">
                                            <div class="d-flex flex-column">
                                                <strong class="text-primary"><?php echo htmlspecialchars($category['name']); ?></strong>
                                                <small class="text-muted d-md-none">
                                                    <?php echo htmlspecialchars($category['description']); ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($category['description']); ?></td>
                                        <td class="px-3">
                                            <span class="badge bg-success fs-6">
                                                <i class="fas fa-dollar-sign me-1"></i><?php echo number_format($category['amount'], 2); ?>
                                            </span>
                                        </td>
                                        <td class="px-3">
                                            <?php if ($category['is_recurring']): ?>
                                                <span class="badge bg-info">
                                                    <i class="fas fa-sync-alt me-1"></i>Recurring
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-calendar-check me-1"></i>One-time
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3">
                                            <div class="d-flex justify-content-center gap-1 flex-wrap">
                                                <button type="button" class="btn btn-primary btn-sm" onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)" title="Edit Category">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="deleteCategory(<?php echo $category['id']; ?>)" title="Delete Category">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Payment Category</span>
                    <span class="d-sm-none">Add Category</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="name" class="form-label fw-bold">Category Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="Enter category name" required>
                        </div>
                        
                        <div class="col-12">
                            <label for="description" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Enter category description"></textarea>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="amount" class="form-label fw-bold">Default Amount *</label>
                            <input type="number" class="form-control" id="amount" name="amount" 
                                   step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <div class="form-check mt-4 pt-3">
                                <input class="form-check-input" type="checkbox" id="is_recurring" name="is_recurring">
                                <label class="form-check-label fw-bold" for="is_recurring">
                                    <i class="fas fa-sync-alt me-2"></i>Recurring Payment (Monthly/Regular)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg-md">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Category</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-edit me-2"></i>
                    <span class="d-none d-sm-inline">Edit Payment Category</span>
                    <span class="d-sm-none">Edit Category</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="edit_name" class="form-label fw-bold">Category Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" 
                                   placeholder="Enter category name" required>
                        </div>
                        
                        <div class="col-12">
                            <label for="edit_description" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3" 
                                      placeholder="Enter category description"></textarea>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="edit_amount" class="form-label fw-bold">Default Amount *</label>
                            <input type="number" class="form-control" id="edit_amount" name="amount" 
                                   step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <div class="form-check mt-4 pt-3">
                                <input class="form-check-input" type="checkbox" id="edit_is_recurring" name="is_recurring">
                                <label class="form-check-label fw-bold" for="edit_is_recurring">
                                    <i class="fas fa-sync-alt me-2"></i>Recurring Payment (Monthly/Regular)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg-md">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Update Category</span>
                        <span class="d-sm-none">Update</span>
                    </button>
                </div>
            </form>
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
    
    /* Enhanced responsive styles for payment categories */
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
    
    /* Enhanced Table Responsiveness - Matching other admin files */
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
    
    /* Badge enhancements - Matching other admin files */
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
    
    /* Button enhancements - Matching other admin files */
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
    
    /* Card enhancements - Matching other admin files */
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
    
    /* Responsive table improvements */
    @media (max-width: 767.98px) {
        .table-responsive {
            border: none;
        }
        
        .table td, .table th {
            padding: 0.75rem 0.5rem;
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
            font-size: 16px; /* Prevent zoom on iOS */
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
    
    /* Hover effects for better UX */
    .table tbody tr {
        transition: background-color 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.08);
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
    
    /* Enhanced Typography - Matching other admin files */
    .text-primary {
        color: var(--primary-color) !important;
    }
    
    /* Responsive Spacing - Matching other admin files */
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
    
    /* Enhanced Shadows - Matching other admin files */
    .shadow-sm {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
    }
    
    /* Responsive Padding - Matching other admin files */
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
    
    /* Payment category specific responsive adjustments */
    @media (max-width: 767.98px) {
        .form-check {
            margin-top: 0.5rem !important;
            padding-top: 0.5rem !important;
        }
        
        .form-check-label {
            font-size: 0.9rem;
        }
    }
    
    /* Enhanced form layout for mobile */
    @media (max-width: 575.98px) {
        .row.g-3 > [class*="col-"] {
            margin-bottom: 0.5rem;
        }
        
        /* Make form fields full width on very small screens */
        .col-12.col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        
        .form-check {
            margin-top: 0.25rem !important;
            padding-top: 0.25rem !important;
        }
    }
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#categoriesTable').DataTable({
        "pageLength": 10,
        "order": [[0, "asc"]],
        "responsive": true
    });
});

function editCategory(category) {
    $('#edit_id').val(category.id);
    $('#edit_name').val(category.name);
    $('#edit_description').val(category.description);
    $('#edit_amount').val(category.amount);
    $('#edit_is_recurring').prop('checked', category.is_recurring == 1);
    
    $('#editCategoryModal').modal('show');
}

function deleteCategory(id) {
    if (confirm('Are you sure you want to delete this payment category?')) {
        window.location.href = '?delete=' + id;
    }
}
</script>

<?php require_once 'includes/footer.php'; ?> 