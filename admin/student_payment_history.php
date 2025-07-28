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

<!-- Student Information -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Student Information</h5>
                <a href="payments.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Payments
                </a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Student Details</h6>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($student['student_name']); ?></p>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_number']); ?></p>
                        <p><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Payment Category</h6>
                        <?php if ($student['payment_category_name']): ?>
                            <p><strong>Category:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($student['payment_category_name']); ?></span></p>
                            <p><strong>Total Required:</strong> <strong>$<?php echo number_format($student['category_amount'], 2); ?></strong></p>
                        <?php else: ?>
                            <p><strong>Category:</strong> <span class="badge bg-warning">No Category Assigned</span></p>
                            <p><strong>Total Required:</strong> <span class="text-muted">Not Set</span></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <h3>$<?php echo number_format($total_payments, 2); ?></h3>
                <p>Total Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body text-center">
                <h3>$<?php echo number_format($total_paid, 2); ?></h3>
                <p>Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
            <div class="card-body text-center">
                <h3>$<?php echo number_format($total_pending, 2); ?></h3>
                <p>Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
            <div class="card-body text-center">
                <h3>$<?php echo number_format($total_overdue, 2); ?></h3>
                <p>Overdue</p>
            </div>
        </div>
    </div>
</div>

<!-- Payment Progress -->
<?php if ($student['category_amount'] > 0): ?>
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Progress</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar <?php echo $payment_progress >= 100 ? 'bg-success' : 'bg-warning'; ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo min($payment_progress, 100); ?>%">
                                <?php echo round($payment_progress, 1); ?>%
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <h6>Remaining: <strong class="<?php echo $remaining_amount > 0 ? 'text-warning' : 'text-success'; ?>">$<?php echo number_format($remaining_amount, 2); ?></strong></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Payment History -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Payment Date</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment Method</th>
                                <th>Transaction ID</th>
                                <th>Receipt</th>
                                <th>Remarks</th>
                                <th>Created By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="10" class="text-center">No payment records found for this student.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($payment['category_name']); ?></span>
                                        </td>
                                        <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge 
                                                <?php 
                                                    echo $payment['status'] == 'paid' ? 'bg-success' : 
                                                         ($payment['status'] == 'pending' ? 'bg-warning' : 
                                                         ($payment['status'] == 'overdue' ? 'bg-danger' : 'bg-secondary')); 
                                                ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                        <td>
                                            <?php if ($payment['transaction_id']): ?>
                                                <code><?php echo htmlspecialchars($payment['transaction_id']); ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($payment['receipt_url']): ?>
                                                <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-external-link-alt"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($payment['remarks']): ?>
                                                <span title="<?php echo htmlspecialchars($payment['remarks']); ?>">
                                                    <?php echo htmlspecialchars(substr($payment['remarks'], 0, 30)) . (strlen($payment['remarks']) > 30 ? '...' : ''); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($payment['admin_name']); ?></td>
                                        <td>
                                            <a href="payments.php?edit=<?php echo $payment['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="payments.php?delete=<?php echo $payment['id']; ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this payment?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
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