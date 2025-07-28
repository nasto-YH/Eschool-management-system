<?php
$page_title = "Payments Management";
require_once 'includes/header.php';

// Debug: Show student data in development
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    echo '<div class="alert alert-info">';
    echo '<h4>Debug Information:</h4>';
    echo '<p>Check browser console for JavaScript debug info.</p>';
    echo '</div>';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $student_id = $_POST['student_id'];
                
                // Get the student's payment category from the database
                $stmt = $pdo->prepare("SELECT payment_category_id FROM students WHERE id = ?");
                $stmt->execute([$student_id]);
                $student_data = $stmt->fetch();
                $payment_category_id = $student_data['payment_category_id'];
                
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $status = $_POST['status'];
                $payment_method = $_POST['payment_method'];
                $transaction_id = trim($_POST['transaction_id']);
                $receipt_url = trim($_POST['receipt_url']);
                $remarks = trim($_POST['remarks']);
                
                // Validate that student has a payment category
                if (!$payment_category_id) {
                    $error_message = "This student does not have a payment category assigned. Please assign a payment category to the student first.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO student_payments (student_id, payment_category_id, amount, payment_date, status, payment_method, transaction_id, receipt_url, remarks, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                        if ($stmt->execute([$student_id, $payment_category_id, $amount, $payment_date, $status, $payment_method, $transaction_id, $receipt_url, $remarks, $_SESSION['user_id']])) {
                        $success_message = "Payment added successfully!";
                    } else {
                        $error_message = "Error adding payment.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $student_id = $_POST['student_id'];
                
                // Get the student's payment category from the database
                $stmt = $pdo->prepare("SELECT payment_category_id FROM students WHERE id = ?");
                $stmt->execute([$student_id]);
                $student_data = $stmt->fetch();
                $payment_category_id = $student_data['payment_category_id'];
                
                $amount = $_POST['amount'];
                $payment_date = $_POST['payment_date'];
                $status = $_POST['status'];
                $payment_method = $_POST['payment_method'];
                $transaction_id = trim($_POST['transaction_id']);
                $receipt_url = trim($_POST['receipt_url']);
                $remarks = trim($_POST['remarks']);
                
                // Validate that student has a payment category
                if (!$payment_category_id) {
                    $error_message = "This student does not have a payment category assigned. Please assign a payment category to the student first.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE student_payments 
                        SET student_id = ?, payment_category_id = ?, amount = ?, payment_date = ?, status = ?, payment_method = ?, transaction_id = ?, receipt_url = ?, remarks = ? 
                        WHERE id = ?
                    ");
                        if ($stmt->execute([$student_id, $payment_category_id, $amount, $payment_date, $status, $payment_method, $transaction_id, $receipt_url, $remarks, $id])) {
                        $success_message = "Payment updated successfully!";
                    } else {
                        $error_message = "Error updating payment.";
                    }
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

// Get student payment summary with categories and totals
$stmt = $pdo->prepare("
    SELECT 
        s.id as student_id,
        s.student_id as student_number,
        CONCAT(u.first_name, ' ', u.last_name) as student_name,
        c.name as class_name,
        pc.name as payment_category_name,
        pc.amount as category_amount,
        COALESCE(SUM(sp.amount), 0) as total_paid,
        (pc.amount - COALESCE(SUM(sp.amount), 0)) as remaining_amount,
        CASE 
            WHEN pc.amount > 0 THEN (COALESCE(SUM(sp.amount), 0) / pc.amount) * 100
            ELSE 0 
        END as payment_progress
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    LEFT JOIN payment_categories pc ON s.payment_category_id = pc.id
    LEFT JOIN student_payments sp ON s.id = sp.student_id AND sp.status = 'paid'
    WHERE s.is_active = 1
    GROUP BY s.id, s.student_id, u.first_name, u.last_name, c.name, pc.name, pc.amount
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$student_payments = $stmt->fetchAll();

// Get students with their payment categories
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, s.payment_category_id, 
           CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name,
           pc.name as payment_category_name, pc.amount as payment_category_amount
    FROM students s 
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    LEFT JOIN payment_categories pc ON s.payment_category_id = pc.id
    WHERE s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

// Debug: Check if students have payment categories
foreach ($students as $student) {
    if (!$student['payment_category_id']) {
        error_log("Student {$student['name']} (ID: {$student['id']}) has no payment category assigned");
    }
}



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
                <h3><?php echo number_format($total_payments, 2); ?></h3>
                <p>Total Payments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body text-center">
                <h3><?php echo number_format($total_paid, 2); ?></h3>
                <p>Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);">
            <div class="card-body text-center">
                <h3><?php echo number_format($total_pending, 2); ?></h3>
                <p>Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
            <div class="card-body text-center">
                <h3><?php echo number_format($total_overdue, 2); ?></h3>
                <p>Overdue</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
                         <div class="card-header d-flex justify-content-between align-items-center">
                 <h5 class="mb-0">
                     <?php echo $edit_payment ? 'Edit Payment' : 'Add New Payment'; ?>
                 </h5>
                 <a href="payment_categories.php" class="btn btn-outline-secondary btn-sm">
                     <i class="fas fa-cog"></i> Manage Categories
                 </a>
             </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_payment ? 'edit' : 'add'; ?>">
                    <?php if ($edit_payment): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_payment['id']; ?>">
                    <?php endif; ?>
                    
                                         <div class="mb-3">
                         <label for="student_id" class="form-label">Student *</label>
                         <select class="form-control" id="student_id" name="student_id" required>
                             <option value="">Select Student</option>
                             <?php foreach ($students as $student): ?>
                                 <option value="<?php echo $student['id']; ?>" 
                                         data-payment-category-id="<?php echo $student['payment_category_id']; ?>"
                                         data-payment-category-name="<?php echo htmlspecialchars($student['payment_category_name'] ?? ''); ?>"
                                         data-payment-category-amount="<?php echo $student['payment_category_amount'] ?? ''; ?>"
                                         <?php echo ($edit_payment && $edit_payment['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                                     <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ') - ' . $student['class_name']); ?>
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
                    
                    <div class="mb-3">
                        <label for="payment_date" class="form-label">Payment Date</label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date" 
                               value="<?php echo $edit_payment ? $edit_payment['payment_date'] : date('Y-m-d'); ?>" 
                               required>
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
                         <label for="receipt_url" class="form-label">Receipt URL</label>
                         <input type="url" class="form-control" id="receipt_url" name="receipt_url" 
                                value="<?php echo $edit_payment ? htmlspecialchars($edit_payment['receipt_url']) : ''; ?>" 
                                placeholder="Optional - Link to receipt document">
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
                <h5 class="mb-0">Student Payment Summary</h5>
                <small class="text-muted">Shows payment categories, total paid amounts, and remaining balances for each student</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Payment Category</th>
                                <th>Category Amount</th>
                                <th>Total Paid</th>
                                <th>Remaining</th>
                                <th>Progress</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($student_payments)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">No student payment records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($student_payments as $student): ?>
                                    <tr data-student-id="<?php echo $student['student_id']; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($student['student_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($student['student_number']); ?> - <?php echo htmlspecialchars($student['class_name']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($student['payment_category_name']): ?>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($student['payment_category_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">No Category</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($student['category_amount']): ?>
                                                <strong>$<?php echo number_format($student['category_amount'], 2); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">Not Set</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="text-success">$<?php echo number_format($student['total_paid'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($student['remaining_amount'] > 0): ?>
                                                <strong class="text-warning">$<?php echo number_format($student['remaining_amount'], 2); ?></strong>
                                            <?php else: ?>
                                                <strong class="text-success">$0.00</strong>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($student['category_amount'] > 0): ?>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar <?php echo $student['payment_progress'] >= 100 ? 'bg-success' : 'bg-warning'; ?>" 
                                                         role="progressbar" 
                                                         style="width: <?php echo min($student['payment_progress'], 100); ?>%">
                                                        <?php echo round($student['payment_progress'], 1); ?>%
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="student_payment_history.php?student_id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-eye"></i> View History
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
    // Initialize Select2 for better dropdown experience
    $('#student_id').select2({
        placeholder: "Search for a student...",
        allowClear: true,
        width: '100%'
    });
    
    // Auto-fill amount when student is selected
    $('#student_id').on('select2:select', function(e) {
        console.log('Student selected:', e.params.data);
        
        const selectedStudentId = $(this).val();
        console.log('Selected student ID:', selectedStudentId);
        
        if (selectedStudentId) {
            // Get the selected option element
            const selectedOption = $(this).find('option[value="' + selectedStudentId + '"]');
            console.log('Selected option:', selectedOption);
            
            const paymentCategoryAmount = selectedOption.data('payment-category-amount');
            
            console.log('Payment category amount:', paymentCategoryAmount);
            
            // Auto-fill amount if category has a default amount
            if (paymentCategoryAmount && paymentCategoryAmount > 0) {
                $('#amount').val(paymentCategoryAmount);
                showAlert('Amount automatically set to: $' + paymentCategoryAmount, 'success');
            }
        }
    });
    
    // Handle clearing the student selection
    $('#student_id').on('select2:clear', function(e) {
        $('#amount').val('');
    });
    
    // Fallback: Also listen for regular change event
    $('#student_id').on('change', function() {
        const selectedStudentId = $(this).val();
        console.log('Change event - Selected student ID:', selectedStudentId);
        
        if (selectedStudentId) {
            const selectedOption = $(this).find('option[value="' + selectedStudentId + '"]');
            const paymentCategoryAmount = selectedOption.data('payment-category-amount');
            
            if (paymentCategoryAmount && paymentCategoryAmount > 0) {
                $('#amount').val(paymentCategoryAmount);
                showAlert('Amount automatically set to: $' + paymentCategoryAmount, 'success');
            }
        }
    });
    

    
    // Auto-fill payment date with today's date
    if (!$('#payment_date').val()) {
        $('#payment_date').val(new Date().toISOString().split('T')[0]);
    }
    

    
    // Debug: Log student data
    console.log('Students data:', <?php echo json_encode($students); ?>);
});
});

// Function to show alerts
function showAlert(message, type) {
    const alertDiv = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
        message +
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
        '</div>');
    
    // Remove any existing alerts
    $('.alert').remove();
    
    // Add new alert at the top of the form
    $('.card-body form').prepend(alertDiv);
    
    // Auto-dismiss after 5 seconds
    setTimeout(function() {
        alertDiv.alert('close');
    }, 5000);
}
</script>

<?php require_once 'includes/footer.php'; ?> 