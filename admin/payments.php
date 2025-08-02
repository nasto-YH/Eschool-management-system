<?php
$page_title = "Payments Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $student_id = $_POST['student_id'];
                $payment_category_id = $_POST['payment_category_id'];
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $due_date = $_POST['due_date'];
                $status = $_POST['status'];
                $payment_method = $_POST['payment_method'];
                $transaction_id = trim($_POST['transaction_id']);
                $remarks = trim($_POST['remarks']);
                
                $stmt = $pdo->prepare("
                    INSERT INTO student_payments (student_id, payment_category_id, amount, payment_date, due_date, status, payment_method, transaction_id, remarks, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$student_id, $payment_category_id, $amount, $payment_date, $due_date, $status, $payment_method, $transaction_id, $remarks, $_SESSION['user_id']])) {
                    $success_message = "Payment added successfully!";
                } else {
                    $error_message = "Error adding payment.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $student_id = $_POST['student_id'];
                $payment_category_id = $_POST['payment_category_id'];
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $due_date = $_POST['due_date'];
                $status = $_POST['status'];
                $payment_method = $_POST['payment_method'];
                $transaction_id = trim($_POST['transaction_id']);
                $remarks = trim($_POST['remarks']);
                
                $stmt = $pdo->prepare("
                    UPDATE student_payments 
                    SET student_id = ?, payment_category_id = ?, amount = ?, payment_date = ?, due_date = ?, status = ?, payment_method = ?, transaction_id = ?, remarks = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$student_id, $payment_category_id, $amount, $payment_date, $due_date, $status, $payment_method, $transaction_id, $remarks, $id])) {
                    $success_message = "Payment updated successfully!";
                } else {
                    $error_message = "Error updating payment.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM student_payments WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Payment deleted successfully!";
    } else {
        $error_message = "Error deleting payment.";
    }
}

// Get payment for editing
$edit_payment = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM student_payments WHERE id = ?");
    $stmt->execute([$id]);
    $edit_payment = $stmt->fetch();
}

// Get all payments with details
$stmt = $pdo->prepare("
    SELECT sp.*, s.student_id as student_number, 
           CONCAT(u.first_name, ' ', u.last_name) as student_name,
           c.name as class_name, pc.name as category_name, pc.amount as category_amount,
           CONCAT(admin.first_name, ' ', admin.last_name) as admin_name
    FROM student_payments sp
    JOIN students s ON sp.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    JOIN payment_categories pc ON sp.payment_category_id = pc.id
    JOIN users admin ON sp.created_by = admin.id
    ORDER BY sp.payment_date DESC, sp.created_at DESC
");
$stmt->execute();
$payments = $stmt->fetchAll();

// Get data for dropdowns
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    WHERE s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name, amount FROM payment_categories ORDER BY name");
$stmt->execute();
$payment_categories = $stmt->fetchAll();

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

<!-- Payment Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <h3>DTN <?php echo number_format($total_payments, 2); ?></h3>
                <p>Total Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body text-center">
                <h3>DTN <?php echo number_format($total_paid, 2); ?></h3>
                <p>Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
            <div class="card-body text-center">
                <h3>DTN <?php echo number_format($total_pending, 2); ?></h3>
                <p>Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
            <div class="card-body text-center">
                <h3>DTN <?php echo number_format($total_overdue, 2); ?></h3>
                <p>Overdue</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_payment ? 'Edit Payment' : 'Add New Payment'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_payment ? 'edit' : 'add'; ?>">
                    <?php if ($edit_payment): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_payment['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="student_id" class="form-label">Student</label>
                        <select class="form-control" id="student_id" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" 
                                        <?php echo ($edit_payment && $edit_payment['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ') - ' . $student['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="payment_category_id" class="form-label">Payment Category</label>
                        <select class="form-control" id="payment_category_id" name="payment_category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($payment_categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        data-amount="<?php echo $category['amount']; ?>"
                                        <?php echo ($edit_payment && $edit_payment['payment_category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name'] . ' - DTN ' . number_format($category['amount'], 2)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label">Amount</label>
                        <input type="number" class="form-control" id="amount" name="amount" 
                               value="<?php echo $edit_payment ? $edit_payment['amount'] : ''; ?>" 
                               min="0" max="10000" step="0.01" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="payment_date" class="form-label">Payment Date</label>
                                <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                       value="<?php echo $edit_payment ? $edit_payment['payment_date'] : date('Y-m-d'); ?>" 
                                       required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="due_date" class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" 
                                       value="<?php echo $edit_payment ? $edit_payment['due_date'] : date('Y-m-d', strtotime('+30 days')); ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status" required>
                                    <option value="pending" <?php echo ($edit_payment && $edit_payment['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="paid" <?php echo ($edit_payment && $edit_payment['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                    <option value="overdue" <?php echo ($edit_payment && $edit_payment['status'] == 'overdue') ? 'selected' : ''; ?>>Overdue</option>
                                    <option value="cancelled" <?php echo ($edit_payment && $edit_payment['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment Method</label>
                                <select class="form-control" id="payment_method" name="payment_method" required>
                                    <option value="cash" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="bank_transfer" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                    <option value="online" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'online') ? 'selected' : ''; ?>>Online</option>
                                    <option value="check" <?php echo ($edit_payment && $edit_payment['payment_method'] == 'check') ? 'selected' : ''; ?>>Check</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="transaction_id" class="form-label">Transaction ID</label>
                        <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                               value="<?php echo $edit_payment ? htmlspecialchars($edit_payment['transaction_id']) : ''; ?>" 
                               placeholder="Optional">
                    </div>
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo $edit_payment ? htmlspecialchars($edit_payment['remarks']) : ''; ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_payment ? 'Update Payment' : 'Add Payment'; ?>
                        </button>
                        <?php if ($edit_payment): ?>
                            <a href="payments.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payment Records</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Payment Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Method</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($payment['student_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo $payment['student_number'] . ' - ' . $payment['class_name']; ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($payment['category_name']); ?></td>
                                    <td>DTN <?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($payment['due_date'])); ?></td>
                                    <td>
                                        <?php
                                        $status_colors = [
                                            'paid' => 'bg-success',
                                            'pending' => 'bg-warning',
                                            'overdue' => 'bg-danger',
                                            'cancelled' => 'bg-secondary'
                                        ];
                                        $color = $status_colors[$payment['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $payment['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $payment['id']; ?>', 'Are you sure you want to delete this payment record?')" 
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
    </div>
</div>

<script>
// Auto-fill amount when payment category is selected
document.getElementById('payment_category_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const amount = selectedOption.getAttribute('data-amount');
    if (amount) {
        document.getElementById('amount').value = amount;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 