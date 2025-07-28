@ -1,269 +0,0 @@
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

<!-- Add Category Button -->
<div class="row mb-4">
    <div class="col-12">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fas fa-plus"></i> Add New Category
        </button>
    </div>
</div>

<!-- Payment Categories Table -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Payment Categories</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="categoriesTable" class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Actions</th>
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
                                <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($category['description']); ?></td>
                                <td><strong>$<?php echo number_format($category['amount'], 2); ?></strong></td>
                                <td>
                                    <?php if ($category['is_recurring']): ?>
                                        <span class="badge bg-info">Recurring</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">One-time</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Payment Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="amount" class="form-label">Default Amount *</label>
                        <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_recurring" name="is_recurring">
                            <label class="form-check-label" for="is_recurring">
                                Recurring Payment (Monthly/Regular)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Payment Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_amount" class="form-label">Default Amount *</label>
                        <input type="number" class="form-control" id="edit_amount" name="amount" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="edit_is_recurring" name="is_recurring">
                            <label class="form-check-label" for="edit_is_recurring">
                                Recurring Payment (Monthly/Regular)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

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