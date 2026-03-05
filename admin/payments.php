<?php
$page_title = "Payments Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $student_id = $_POST['student_id'];
                $payment_type = $_POST['payment_type'];
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $payment_method = $_POST['payment_method'];
                $reference_number = trim($_POST['reference_number']);
                $description = trim($_POST['description']);
                $status = $_POST['status'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO student_payments (student_id, payment_category_id, amount, payment_date, due_date, status, payment_method, transaction_id, remarks, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$student_id, $payment_type, $amount, $payment_date, $payment_date, $status, $payment_method, $reference_number, $description, $_SESSION['user_id']])) {
                    $success_message = "Payment record added successfully!";
                } else {
                    $error_message = "Error adding payment record.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $payment_type = $_POST['payment_type'];
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $payment_method = $_POST['payment_method'];
                $reference_number = trim($_POST['reference_number']);
                $description = trim($_POST['description']);
                $status = $_POST['status'];
                
                $stmt = $pdo->prepare("
                    UPDATE student_payments 
                    SET payment_category_id = ?, amount = ?, payment_date = ?, due_date = ?, status = ?, payment_method = ?, transaction_id = ?, remarks = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                if ($stmt->execute([$payment_type, $amount, $payment_date, $payment_date, $status, $payment_method, $reference_number, $description, $id])) {
                    $success_message = "Payment record updated successfully!";
                } else {
                    $error_message = "Error updating payment record.";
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
        $success_message = "Payment record deleted successfully!";
    } else {
        $error_message = "Error deleting payment record.";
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
    SELECT sp.*, 
           CONCAT(s.first_name, ' ', s.last_name) as student_name,
           c.name as class_name,
           pc.name as payment_type
    FROM student_payments sp
    JOIN students st ON sp.student_id = st.id
    JOIN users s ON st.user_id = s.id
    JOIN classes c ON st.class_id = c.id
    LEFT JOIN payment_categories pc ON sp.payment_category_id = pc.id
    ORDER BY sp.payment_date DESC, s.first_name, s.last_name
");
$stmt->execute();
$payments = $stmt->fetchAll();

// Get data for dropdowns
$stmt = $pdo->prepare("
    SELECT st.id, CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name 
    FROM students st 
    JOIN users u ON st.user_id = u.id 
    JOIN classes c ON st.class_id = c.id 
    WHERE st.is_active = 1 
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

// Get payment categories
$stmt = $pdo->prepare("SELECT id, name FROM payment_categories ORDER BY name");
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
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <!-- Enhanced Responsive Payment Statistics Cards -->
    <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-4">
        <div class="card bg-primary text-white h-100 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title mb-1 fs-6">Total Payments</h6>
                        <h4 class="mb-0 fs-4 fs-md-3 fs-lg-2"><?php echo number_format($total_payments, 2); ?> DTN</h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-4">
        <div class="card bg-success text-white h-100 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title mb-1 fs-6">Paid</h6>
                        <h4 class="mb-0 fs-4 fs-md-3 fs-lg-2"><?php echo number_format($total_paid, 2); ?> DTN</h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-check-circle fa-2x fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-4">
        <div class="card bg-warning text-dark h-100 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title mb-1 fs-6">Pending</h6>
                        <h4 class="mb-0 fs-4 fs-md-3 fs-lg-2"><?php echo number_format($total_pending, 2); ?> DTN</h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-clock fa-2x fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-4">
        <div class="card bg-danger text-white h-100 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title mb-1 fs-6">Overdue</h6>
                        <h4 class="mb-0 fs-4 fs-md-3 fs-lg-2"><?php echo number_format($total_overdue, 2); ?> DTN</h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-exclamation-triangle fa-2x fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-credit-card me-2 text-primary"></i>Payments Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#paymentModal" id="addNewPaymentBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add Payment</span>
                    <span class="d-sm-none">Add</span>
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Payment Records</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Student</th>
                                <th class="px-3 d-none d-sm-table-cell">Class</th>
                                <th class="px-3 d-none d-md-table-cell">Type</th>
                                <th class="px-3">Amount</th>
                                <th class="px-3 d-none d-sm-table-cell">Date</th>
                                <th class="px-3 d-none d-md-table-cell">Method</th>
                                <th class="px-3 d-none d-lg-table-cell">Reference</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($payment['student_name']); ?></strong>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($payment['class_name']); ?>
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($payment['payment_type'] ?? 'N/A'); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($payment['class_name']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell">
                                        <span class="badge bg-info">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($payment['payment_type'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <strong class="text-success"><?php echo number_format($payment['amount'], 2); ?> DTN</strong>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                    <td class="px-3 d-none d-md-table-cell">
                                        <span class="badge badge-<?php echo strtolower($payment['payment_method']); ?>">
                                            <i class="fas fa-<?php echo $payment['payment_method'] == 'Cash' ? 'money-bill' : ($payment['payment_method'] == 'Card' ? 'credit-card' : ($payment['payment_method'] == 'Bank Transfer' ? 'university' : 'globe')); ?> me-1"></i>
                                            <?php echo htmlspecialchars($payment['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                                    <td class="px-3">
                                        <span class="badge badge-<?php echo $payment['status']; ?>">
                                            <i class="fas fa-<?php echo $payment['status'] == 'paid' ? 'check' : ($payment['status'] == 'pending' ? 'clock' : ($payment['status'] == 'overdue' ? 'exclamation' : 'times')); ?> me-1"></i>
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-payment-btn" 
                                                    data-id="<?php echo $payment['id']; ?>"
                                                    data-student_id="<?php echo $payment['student_id']; ?>"
                                                    data-payment_type="<?php echo $payment['payment_category_id']; ?>"
                                                    data-amount="<?php echo $payment['amount']; ?>"
                                                    data-payment_date="<?php echo $payment['payment_date']; ?>"
                                                    data-payment_method="<?php echo htmlspecialchars($payment['payment_method']); ?>"
                                                    data-reference_number="<?php echo htmlspecialchars($payment['transaction_id']); ?>"
                                                    data-description="<?php echo htmlspecialchars($payment['remarks']); ?>"
                                                    data-status="<?php echo $payment['status']; ?>"
                                                    title="Edit Payment">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="confirmDelete('?delete=<?php echo $payment['id']; ?>', 'Are you sure you want to delete this payment record?')" 
                                                    class="btn btn-danger" title="Delete Payment">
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

<!-- Enhanced Responsive Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="paymentModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add Payment Record</span>
                    <span class="d-sm-none">Add Payment</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="paymentForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="paymentId">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="student_id" class="form-label form-label-sm fw-bold">Student</label>
                            <select class="form-control form-control-sm" id="student_id" name="student_id" required>
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name'] . ' (' . $student['class_name'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="payment_type" class="form-label form-label-sm fw-bold">Payment Type</label>
                            <select class="form-control form-control-sm" id="payment_type" name="payment_type" required>
                                <option value="">Select Payment Type</option>
                                <?php foreach ($payment_categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="amount" class="form-label form-label-sm fw-bold">Amount (DTN)</label>
                            <input type="number" class="form-control form-control-sm" id="amount" name="amount" 
                                   min="0" step="0.01" placeholder="Enter amount" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="payment_date" class="form-label form-label-sm fw-bold">Payment Date</label>
                            <input type="date" class="form-control form-control-sm" id="payment_date" name="payment_date" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="payment_method" class="form-label form-label-sm fw-bold">Payment Method</label>
                            <select class="form-control form-control-sm" id="payment_method" name="payment_method" required>
                                <option value="">Select Payment Method</option>
                                <option value="Cash">Cash</option>
                                <option value="Card">Card</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Online Payment">Online Payment</option>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="reference_number" class="form-label form-label-sm fw-bold">Reference Number</label>
                            <input type="text" class="form-control form-control-sm" id="reference_number" name="reference_number" 
                                   placeholder="Transaction/Receipt number">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="status" class="form-label form-label-sm fw-bold">Status</label>
                            <select class="form-control form-control-sm" id="status" name="status" required>
                                <option value="">Select Status</option>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="overdue">Overdue</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="description" class="form-label form-label-sm fw-bold">Description</label>
                            <textarea class="form-control form-control-sm" id="description" name="description" 
                                      rows="2" placeholder="Additional notes or description"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Save Payment</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
    const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
    const paymentForm = document.getElementById('paymentForm');
    const modalTitle = document.getElementById('paymentModalLabel');
    const formAction = document.getElementById('formAction');
    const paymentId = document.getElementById('paymentId');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the payment form
    function resetPaymentForm() {
        paymentForm.reset();
        formAction.value = 'add';
        paymentId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add Payment Record';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save Payment';
    }

    // Open modal for adding new payment
    document.getElementById('addNewPaymentBtn').addEventListener('click', function() {
        resetPaymentForm();
        paymentModal.show();
    });

    // Open modal for editing payment
    document.querySelectorAll('.edit-payment-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetPaymentForm();
            
            const data = this.dataset;
            formAction.value = 'edit';
            paymentId.value = data.id;
            document.getElementById('student_id').value = data.student_id;
            document.getElementById('payment_type').value = data.payment_type;
            document.getElementById('amount').value = data.amount;
            document.getElementById('payment_date').value = data.payment_date;
            document.getElementById('payment_method').value = data.payment_method;
            document.getElementById('reference_number').value = data.reference_number;
            document.getElementById('description').value = data.description;
            document.getElementById('status').value = data.status;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Payment Record';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Payment';

            paymentModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('paymentModal').addEventListener('hidden.bs.modal', function () {
        resetPaymentForm();
    });
    });
</script>

<?php require_once 'includes/footer.php'; ?> 