<?php
$page_title = "Student Payment History";
require_once 'includes/header.php';

// Get student ID from URL
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    header('Location: payments.php');
    exit;
}

// Get student information
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id as student_number, 
           CONCAT(u.first_name, ' ', u.last_name) as student_name,
           c.name as class_name, pc.name as payment_category_name, pc.amount as category_amount
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    LEFT JOIN payment_categories pc ON s.payment_category_id = pc.id
    WHERE s.id = ? AND s.is_active = 1
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: payments.php');
    exit;
}

// Get all payments for this student
$stmt = $pdo->prepare("
    SELECT sp.*, pc.name as category_name, pc.amount as category_amount,
           CONCAT(admin.first_name, ' ', admin.last_name) as admin_name
    FROM student_payments sp
    JOIN payment_categories pc ON sp.payment_category_id = pc.id
    JOIN users admin ON sp.created_by = admin.id
    WHERE sp.student_id = ?
    ORDER BY sp.payment_date DESC, sp.created_at DESC
");
$stmt->execute([$student_id]);
$payments = $stmt->fetchAll();

// Calculate payment statistics
$total_payments = 0;
$total_paid = 0;
$total_pending = 0;
$total_overdue = 0;

foreach ($payments as $payment) {
    $total_payments += $payment['amount'];
    if ($payment['status'] == 'paid') {
        $total_paid += $payment['amount'];
    } elseif ($payment['status'] == 'pending') {
        $total_pending += $payment['amount'];
    } elseif ($payment['status'] == 'overdue') {
        $total_overdue += $payment['amount'];
    }
}

$remaining_amount = $student['category_amount'] - $total_paid;
$payment_progress = $student['category_amount'] > 0 ? ($total_paid / $student['category_amount']) * 100 : 0;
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
    <!-- Enhanced Responsive Student Information -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <h5 class="mb-2 mb-sm-0 fw-bold">Student Information</h5>
                    <a href="payments.php" class="btn btn-secondary btn-lg-md">
                        <i class="fas fa-arrow-left me-2"></i>
                        <span class="d-none d-sm-inline">Back to Payments</span>
                        <span class="d-sm-none">Back</span>
                    </a>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <h6 class="fw-bold text-primary"><i class="fas fa-user me-2"></i>Student Details</h6>
                        <div class="d-flex flex-column gap-2">
                            <div><strong>Name:</strong> <?php echo htmlspecialchars($student['student_name']); ?></div>
                            <div><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_number']); ?></div>
                            <div><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name']); ?></div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <h6 class="fw-bold text-primary"><i class="fas fa-credit-card me-2"></i>Payment Category</h6>
                        <?php if ($student['payment_category_name']): ?>
                            <div class="d-flex flex-column gap-2">
                                <div><strong>Category:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($student['payment_category_name']); ?></span></div>
                                <div><strong>Total Required:</strong> <strong class="text-success">$<?php echo number_format($student['category_amount'], 2); ?></strong></div>
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <div><strong>Category:</strong> <span class="badge bg-warning">No Category Assigned</span></div>
                                <div><strong>Total Required:</strong> <span class="text-muted">Not Set</span></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Responsive Payment Statistics -->
    <div class="col-6 col-sm-6 col-md-3">
        <div class="card stats-card h-100 shadow-sm">
            <div class="card-body text-center p-3 p-md-4">
                <h3 class="text-primary fw-bold mb-2">$<?php echo number_format($total_payments, 2); ?></h3>
                <p class="mb-0 text-muted small">Total Payments</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body text-center p-3 p-md-4">
                <h3 class="text-white fw-bold mb-2">$<?php echo number_format($total_paid, 2); ?></h3>
                <p class="mb-0 text-white-75 small">Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
            <div class="card-body text-center p-3 p-md-4">
                <h3 class="text-white fw-bold mb-2">$<?php echo number_format($total_pending, 2); ?></h3>
                <p class="mb-0 text-white-75 small">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
            <div class="card-body text-center p-3 p-md-4">
                <h3 class="text-white fw-bold mb-2">$<?php echo number_format($total_overdue, 2); ?></h3>
                <p class="mb-0 text-white-75 small">Overdue</p>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Responsive Payment Progress -->
    <?php if ($student['category_amount'] > 0): ?>
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-chart-line me-2"></i>Payment Progress</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar <?php echo $payment_progress >= 100 ? 'bg-success' : 'bg-warning'; ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo min($payment_progress, 100); ?>%">
                                <?php echo round($payment_progress, 1); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4 text-center text-md-end">
                        <h6 class="mb-0">Remaining: <strong class="<?php echo $remaining_amount > 0 ? 'text-warning' : 'text-success'; ?>">$<?php echo number_format($remaining_amount, 2); ?></strong></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Enhanced Responsive Payment History -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Payment History</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Payment Date</th>
                                <th class="px-3 d-none d-md-table-cell">Category</th>
                                <th class="px-3">Amount</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 d-none d-lg-table-cell">Payment Method</th>
                                <th class="px-3 d-none d-lg-table-cell">Transaction ID</th>
                                <th class="px-3 d-none d-md-table-cell">Receipt</th>
                                <th class="px-3 d-none d-lg-table-cell">Remarks</th>
                                <th class="px-3 d-none d-md-table-cell">Created By</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No payment records found for this student.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td class="px-3">
                                            <div class="d-flex flex-column">
                                                <strong><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></strong>
                                                <small class="text-muted d-md-none">
                                                    <?php echo htmlspecialchars($payment['category_name']); ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell">
                                            <span class="badge bg-info"><?php echo htmlspecialchars($payment['category_name']); ?></span>
                                        </td>
                                        <td class="px-3">
                                            <strong class="text-success">$<?php echo number_format($payment['amount'], 2); ?></strong>
                                        </td>
                                        <td class="px-3">
                                            <span class="badge 
                                                <?php 
                                                    echo $payment['status'] == 'paid' ? 'bg-success' : 
                                                         ($payment['status'] == 'pending' ? 'bg-warning' : 
                                                         ($payment['status'] == 'overdue' ? 'bg-danger' : 'bg-secondary')); 
                                                ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-3 d-none d-lg-table-cell"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                        <td class="px-3 d-none d-lg-table-cell">
                                            <?php if ($payment['transaction_id']): ?>
                                                <code class="small"><?php echo htmlspecialchars($payment['transaction_id']); ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell">
                                            <?php if ($payment['receipt_url']): ?>
                                                <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-external-link-alt"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 d-none d-lg-table-cell">
                                            <?php if ($payment['remarks']): ?>
                                                <span title="<?php echo htmlspecialchars($payment['remarks']); ?>">
                                                    <?php echo htmlspecialchars(substr($payment['remarks'], 0, 30)) . (strlen($payment['remarks']) > 30 ? '...' : ''); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($payment['admin_name']); ?></td>
                                        <td class="px-3">
                                            <div class="d-flex justify-content-center gap-1 flex-wrap">
                                                <a href="payments.php?edit=<?php echo $payment['id']; ?>" class="btn btn-primary btn-sm" title="Edit Payment">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="payments.php?delete=<?php echo $payment['id']; ?>" class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Are you sure you want to delete this payment?');" title="Delete Payment">
                                                    <i class="fas fa-trash"></i>
                                                </a>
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
    
    /* Enhanced responsive styles for student payment history */
    .stats-card {
        transition: transform 0.2s ease-in-out;
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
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
        
        .d-none.d-lg-table-cell {
            display: none !important;
        }
        
        /* Show mobile-friendly content */
        .d-md-none, .d-lg-none {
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
    
    /* Student payment history specific responsive adjustments */
    @media (max-width: 767.98px) {
        .stats-card .card-body {
            padding: 1rem !important;
        }
        
        .stats-card h3 {
            font-size: 1.5rem !important;
        }
        
        .stats-card p {
            font-size: 0.8rem !important;
        }
        
        /* Stack payment progress on mobile */
        .col-12.col-md-8, .col-12.col-md-4 {
            margin-bottom: 1rem;
        }
    }
    
    @media (max-width: 575.98px) {
        .stats-card .card-body {
            padding: 0.75rem !important;
        }
        
        .stats-card h3 {
            font-size: 1.25rem !important;
        }
        
        .stats-card p {
            font-size: 0.75rem !important;
        }
        
        /* Reduce spacing between stats cards on mobile */
        .col-6.col-sm-6.col-md-3 {
            margin-bottom: 0.5rem;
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
    }
    
    /* Progress bar responsiveness */
    @media (max-width: 767.98px) {
        .progress {
            height: 25px !important;
        }
        
        .progress-bar {
            font-size: 0.8rem;
            line-height: 25px;
        }
    }
    
    @media (max-width: 575.98px) {
        .progress {
            height: 20px !important;
        }
        
        .progress-bar {
            font-size: 0.7rem;
            line-height: 20px;
        }
    }
    
    /* Payment statistics responsive */
    @media (max-width: 767.98px) {
        .stats-card {
            margin-bottom: 0.5rem;
        }
        
        .stats-card .card-body {
            padding: 1rem !important;
        }
    }
    
    /* Enhanced mobile experience for payment history */
    @media (max-width: 767.98px) {
        .table td, .table th {
            padding: 0.5rem 0.25rem;
        }
        
        .btn-sm {
            padding: 0.2rem 0.4rem;
            font-size: 0.7rem;
        }
        
        /* Better mobile spacing for payment details */
        .d-flex.flex-column.gap-2 {
            gap: 0.5rem !important;
        }
    }
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('.datatable').DataTable({
        "order": [[0, "desc"]], // Sort by payment date descending
        "pageLength": 25,
        "responsive": true
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 