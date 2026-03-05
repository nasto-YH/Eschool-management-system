<?php
// Note: $card_gradients are already generated in header.php using interpolateColor()
// This uses the same dynamic color logic as other student pages

// Get student's payment records
$stmt = $pdo->prepare("
    SELECT sp.*, pc.name as category_name, pc.description as category_description,
           CONCAT(u.first_name, ' ', u.last_name) as admin_name
    FROM student_payments sp
    JOIN payment_categories pc ON sp.payment_category_id = pc.id
    LEFT JOIN users u ON sp.created_by = u.id
    WHERE sp.student_id = ?
    ORDER BY sp.payment_date DESC, sp.created_at DESC
");
$stmt->execute([$student['id']]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payment category and amount for the student
$category_name = null;
$category_amount = null;
if (!empty($student['payment_category_id'])) {
    $stmt = $pdo->prepare("SELECT name, amount FROM payment_categories WHERE id = ?");
    $stmt->execute([$student['payment_category_id']]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cat) {
        $category_name = $cat['name'];
        $category_amount = $cat['amount'];
    }
}

$paid_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'paid' ? $payment['amount'] : 0;
}, $payments));
$pending_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'pending' ? $payment['amount'] : 0;
}, $payments));
$overdue_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'overdue' ? $payment['amount'] : 0;
}, $payments));
$remaining = $category_amount !== null ? max(0, $category_amount - $paid_amount) : null;
$payment_percentage = ($category_amount && $category_amount > 0) ? min(100, ($paid_amount / $category_amount) * 100) : 0;

?>

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $category_amount !== null ? number_format($category_amount, 0) : '0'; ?> DH</div>
                <div class="stats-label">Total Amount</div>
                <div class="stats-trend">
                    <i class="fas fa-calculator"></i>
                    <span>Required</span>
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
                <div class="stats-number"><?php echo number_format($paid_amount, 0); ?> DH</div>
                <div class="stats-label">Paid Amount</div>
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
                <div class="stats-number"><?php echo number_format($pending_amount, 0); ?> DH</div>
                <div class="stats-label">Pending</div>
                <div class="stats-trend">
                    <i class="fas fa-hourglass-half"></i>
                    <span>Waiting</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-<?php echo ($remaining > 0) ? 'exclamation-triangle' : 'check-double'; ?>"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $remaining !== null ? number_format($remaining, 0) : '0'; ?> DH</div>
                <div class="stats-label">Remaining</div>
                <div class="stats-trend">
                    <i class="fas fa-<?php echo ($remaining > 0) ? 'minus' : 'check'; ?>"></i>
                    <span><?php echo ($remaining > 0) ? 'Due' : 'Complete'; ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Student Info Card -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-user"></i>
                        <h3>Student Information</h3>
                    </div>
                    <div class="header-right">
                        <?php echo $category_name ? '<span class="badge bg-info">' . htmlspecialchars($category_name) . '</span>' : '<span class="badge bg-warning">Not Assigned</span>'; ?>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Student Info -->
                <div class="d-none d-lg-block">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <h5 class="mb-1"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h5>
                            <div class="text-muted">ID: <?php echo htmlspecialchars($student['student_id']); ?> | Class: <?php echo htmlspecialchars($student['class_name']); ?></div>
                        </div>
                        <div class="col-md-8">
                            <div class="row text-center">
                                <div class="col-md-3">
                                    <div class="mini-stat">
                                        <div class="mini-stat-number"><?php echo round($payment_percentage, 1); ?>%</div>
                                        <div class="mini-stat-label">Progress</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mini-stat">
                                        <div class="mini-stat-number"><?php echo count($payments); ?></div>
                                        <div class="mini-stat-label">Transactions</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mini-stat">
                                        <div class="mini-stat-number"><?php echo number_format($overdue_amount, 0); ?> DH</div>
                                        <div class="mini-stat-label">Overdue</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mini-stat">
                                        <div class="mini-stat-number"><?php echo $category_name ? 'Assigned' : 'None'; ?></div>
                                        <div class="mini-stat-label">Category</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Student Info -->
                <div class="d-lg-none">
                    <div class="mobile-student-info">
                        <div class="student-header">
                            <h5 class="mb-2"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h5>
                            <div class="student-details">
                                <span class="badge bg-secondary me-2">ID: <?php echo htmlspecialchars($student['student_id']); ?></span>
                                <span class="badge bg-info"><?php echo htmlspecialchars($student['class_name']); ?></span>
                            </div>
                        </div>
                        <div class="student-stats">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo round($payment_percentage, 1); ?>%</div>
                                <div class="stat-label">Progress</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo count($payments); ?></div>
                                <div class="stat-label">Transactions</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo number_format($overdue_amount, 0); ?> DH</div>
                                <div class="stat-label">Overdue</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $category_name ? 'Assigned' : 'None'; ?></div>
                                <div class="stat-label">Category</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Progress Bar -->
<?php if ($category_amount): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-line"></i>
                        <h3>Payment Progress</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-<?php echo $payment_percentage >= 100 ? 'success' : 'warning'; ?>">
                            <?php echo round($payment_percentage, 1); ?>% Complete
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="progress" style="height: 35px; border-radius: 10px;">
                    <div class="progress-bar <?php echo $payment_percentage >= 100 ? 'bg-success' : 'bg-warning'; ?>" 
                         role="progressbar" 
                         style="width: <?php echo $payment_percentage; ?>%; border-radius: 10px;">
                        <span class="fw-bold"><?php echo round($payment_percentage, 1); ?>%</span>
                    </div>
                </div>
                <!-- Desktop Progress Details -->
                <div class="d-none d-md-block">
                    <div class="row mt-3 text-center">
                        <div class="col-md-4">
                            <small class="text-muted">Paid: <?php echo number_format($paid_amount, 2); ?> DH</small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">Remaining: <?php echo number_format($remaining, 2); ?> DH</small>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">Total: <?php echo number_format($category_amount, 2); ?> DH</small>
                        </div>
                    </div>
                </div>
                <!-- Mobile Progress Details -->
                <div class="d-md-none">
                    <div class="mobile-progress-details mt-3">
                        <div class="progress-detail-item">
                            <span class="detail-label">Paid:</span>
                            <span class="detail-value"><?php echo number_format($paid_amount, 2); ?> DH</span>
                        </div>
                        <div class="progress-detail-item">
                            <span class="detail-label">Remaining:</span>
                            <span class="detail-value"><?php echo number_format($remaining, 2); ?> DH</span>
                        </div>
                        <div class="progress-detail-item">
                            <span class="detail-label">Total:</span>
                            <span class="detail-value"><?php echo number_format($category_amount, 2); ?> DH</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Payment History Table -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-history"></i>
                        <h3>Payment History</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-primary"><?php echo count($payments); ?> transactions</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-money-bill-wave"></i>
                        <h4>No Payments Found</h4>
                        <p>There are no payment records registered for you.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Payment Table -->
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-hover datatable">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Category</th>
                                        <th>Amount</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Method</th>
                                        <th>Remarks</th>
                                        <th>Receipt</th>
                                        <th>Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <?php $is_overdue = $payment['status'] === 'pending' && strtotime($payment['due_date']) < time(); ?>
                                        <tr class="<?php echo $is_overdue ? 'table-danger' : ''; ?>">
                                            <td>
                                                <strong><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($payment['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($payment['category_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($payment['category_description']); ?></small>
                                            </td>
                                            <td><strong><?php echo number_format($payment['amount'], 2); ?> DH</strong></td>
                                            <td><strong><?php echo date('d/m/Y', strtotime($payment['due_date'])); ?></strong><?php if ($is_overdue): ?><br><span class="badge bg-danger">Overdue</span><?php endif; ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                $status_icon = '';
                                                switch ($payment['status']) {
                                                    case 'paid': $status_class = 'success'; $status_icon = 'check-circle'; break;
                                                    case 'pending': $status_class = 'warning'; $status_icon = 'clock'; break;
                                                    case 'overdue': $status_class = 'danger'; $status_icon = 'exclamation-triangle'; break;
                                                    case 'cancelled': $status_class = 'secondary'; $status_icon = 'times-circle'; break;
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?> payment-status">
                                                    <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                                    <?php 
                                                    switch ($payment['status']) {
                                                        case 'paid': echo 'Paid'; break;
                                                        case 'pending': echo 'Pending'; break;
                                                        case 'overdue': echo 'Overdue'; break;
                                                        case 'cancelled': echo 'Cancelled'; break;
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($payment['payment_method']): ?>
                                                    <span class="badge bg-info">
                                                        <?php 
                                                        switch ($payment['payment_method']) {
                                                            case 'cash': echo 'Cash'; break;
                                                            case 'bank_transfer': echo 'Bank Transfer'; break;
                                                            case 'online': echo 'Online'; break;
                                                            case 'check': echo 'Check'; break;
                                                            default: echo ucfirst($payment['payment_method']);
                                                        }
                                                        ?>
                                                    </span>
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
                                            <td>
                                                <?php if ($payment['receipt_url']): ?>
                                                    <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-external-link-alt"></i> View
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($payment['admin_name'] ?? 'System'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Mobile Payment Cards -->
                    <div class="d-lg-none">
                        <div class="mobile-payments-list">
                            <?php foreach ($payments as $payment): ?>
                                <?php $is_overdue = $payment['status'] === 'pending' && strtotime($payment['due_date']) < time(); ?>
                                <div class="mobile-payment-item <?php echo $is_overdue ? 'overdue' : ''; ?>">
                                    <div class="payment-header">
                                        <div class="payment-date">
                                            <div class="date-main"><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></div>
                                            <div class="date-time"><?php echo date('H:i', strtotime($payment['created_at'])); ?></div>
                                        </div>
                                        <div class="payment-status">
                                            <?php
                                            $status_class = '';
                                            $status_icon = '';
                                            switch ($payment['status']) {
                                                case 'paid': $status_class = 'success'; $status_icon = 'check-circle'; break;
                                                case 'pending': $status_class = 'warning'; $status_icon = 'clock'; break;
                                                case 'overdue': $status_class = 'danger'; $status_icon = 'exclamation-triangle'; break;
                                                case 'cancelled': $status_class = 'secondary'; $status_icon = 'times-circle'; break;
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                                <?php 
                                                switch ($payment['status']) {
                                                    case 'paid': echo 'Paid'; break;
                                                    case 'pending': echo 'Pending'; break;
                                                    case 'overdue': echo 'Overdue'; break;
                                                    case 'cancelled': echo 'Cancelled'; break;
                                                }
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-content">
                                        <div class="payment-category">
                                            <h6 class="category-name"><?php echo htmlspecialchars($payment['category_name']); ?></h6>
                                            <p class="category-description"><?php echo htmlspecialchars($payment['category_description']); ?></p>
                                        </div>
                                        
                                        <div class="payment-amount">
                                            <span class="amount-value"><?php echo number_format($payment['amount'], 2); ?> DH</span>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-details">
                                        <div class="detail-row">
                                            <div class="detail-item">
                                                <span class="detail-label">Due Date:</span>
                                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($payment['due_date'])); ?></span>
                                                <?php if ($is_overdue): ?>
                                                    <span class="badge bg-danger ms-2">Overdue</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-row">
                                            <div class="detail-item">
                                                <span class="detail-label">Method:</span>
                                                <span class="detail-value">
                                                    <?php if ($payment['payment_method']): ?>
                                                        <?php 
                                                        switch ($payment['payment_method']) {
                                                            case 'cash': echo 'Cash'; break;
                                                            case 'bank_transfer': echo 'Bank Transfer'; break;
                                                            case 'online': echo 'Online'; break;
                                                            case 'check': echo 'Check'; break;
                                                            default: echo ucfirst($payment['payment_method']);
                                                        }
                                                        ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($payment['remarks']): ?>
                                        <div class="detail-row">
                                            <div class="detail-item">
                                                <span class="detail-label">Remarks:</span>
                                                <span class="detail-value"><?php echo htmlspecialchars($payment['remarks']); ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="detail-row">
                                            <div class="detail-item">
                                                <span class="detail-label">Recorded By:</span>
                                                <span class="detail-value"><?php echo htmlspecialchars($payment['admin_name'] ?? 'System'); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($payment['receipt_url']): ?>
                                    <div class="payment-actions">
                                        <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                                            <i class="fas fa-external-link-alt me-1"></i>
                                            View Receipt
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('.datatable').DataTable({
        "order": [[0, "desc"]],
        "pageLength": 25,
        "responsive": true
    });
});
</script>

<style>
/* Mobile Student Info */
.mobile-student-info {
    text-align: center;
}

.student-header {
    margin-bottom: 1.5rem;
}

.student-header h5 {
    color: #495057;
    font-weight: 600;
}

.student-details .badge {
    font-size: 0.8rem;
    padding: 0.5rem 0.75rem;
}

.student-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.stat-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
}

.stat-number {
    font-size: 1.25rem;
    font-weight: 700;
    color: #495057;
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    text-transform: uppercase;
    font-weight: 500;
}

/* Mobile Progress Details */
.mobile-progress-details {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.progress-detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #e9ecef;
}

.progress-detail-item:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 500;
    color: #6c757d;
}

.detail-value {
    font-weight: 600;
    color: #495057;
}

/* Mobile Payment Cards */
.mobile-payments-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-payment-item {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

.mobile-payment-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.mobile-payment-item.overdue {
    border-color: #dc3545;
    background: #fff5f5;
}

.payment-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.payment-date {
    text-align: left;
}

.date-main {
    font-size: 1rem;
    font-weight: 600;
    color: #495057;
    line-height: 1;
}

.date-time {
    font-size: 0.8rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.payment-status .badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

.payment-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.payment-category {
    flex: 1;
    min-width: 0;
}

.category-name {
    margin: 0 0 0.25rem 0;
    font-weight: 600;
    color: #495057;
}

.category-description {
    margin: 0;
    font-size: 0.85rem;
    color: #6c757d;
    line-height: 1.4;
}

.payment-amount .amount-value {
    font-size: 1.1rem;
    font-weight: 700;
    color: #28a745;
}

.payment-details {
    margin-bottom: 1rem;
}

.detail-row {
    margin-bottom: 0.75rem;
}

.detail-row:last-child {
    margin-bottom: 0;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.detail-label {
    font-weight: 500;
    color: #6c757d;
    min-width: 80px;
    font-size: 0.85rem;
}

.detail-value {
    font-weight: 500;
    color: #495057;
    font-size: 0.85rem;
}

.payment-actions {
    padding-top: 1rem;
    border-top: 1px solid #e9ecef;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .content-card {
        margin-bottom: 1.5rem;
    }
    
    .student-stats {
        grid-template-columns: 1fr 1fr;
    }
    
    .stat-item {
        padding: 0.75rem;
    }
    
    .stat-number {
        font-size: 1.1rem;
    }
    
    .stat-label {
        font-size: 0.75rem;
    }
}

@media (max-width: 576px) {
    .mobile-payment-item {
        padding: 0.75rem;
    }
    
    .payment-header {
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .payment-content {
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .payment-amount .amount-value {
        font-size: 1rem;
    }
    
    .student-stats {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    
    .detail-label {
        min-width: auto;
    }
}
</style> 