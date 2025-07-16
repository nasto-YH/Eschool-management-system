<?php
$page_title = "Classes Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("INSERT INTO classes (name, description, capacity, is_active) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $description, $capacity, $is_active])) {
                    $success_message = "Class added successfully!";
                } else {
                    $error_message = "Error adding class.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE classes SET name = ?, description = ?, capacity = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $description, $capacity, $is_active, $id])) {
                    $success_message = "Class updated successfully!";
                } else {
                    $error_message = "Error updating class.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Class deleted successfully!";
    } else {
        $error_message = "Error deleting class.";
    }
}

// Get class for editing
$edit_class = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$id]);
    $edit_class = $stmt->fetch();
}

// Get all classes with student count
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(s.id) as student_count
    FROM classes c 
    LEFT JOIN students s ON c.id = s.class_id AND s.is_active = 1
    GROUP BY c.id
    ORDER BY c.name
");
$stmt->execute();
$classes = $stmt->fetchAll();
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

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_class ? 'Edit Class' : 'Add New Class'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_class ? 'edit' : 'add'; ?>">
                    <?php if ($edit_class): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_class['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Class Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_class ? htmlspecialchars($edit_class['name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_class ? htmlspecialchars($edit_class['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" 
                               value="<?php echo $edit_class ? $edit_class['capacity'] : 30; ?>" 
                               min="1" max="100" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_class && $edit_class['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Class
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_class ? 'Update Class' : 'Add Class'; ?>
                        </button>
                        <?php if ($edit_class): ?>
                            <a href="classes.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Classes List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Class Name</th>
                                <th>Description</th>
                                <th>Students</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($class['name']); ?></td>
                                    <td><?php echo htmlspecialchars($class['description']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $class['student_count']; ?></span>
                                    </td>
                                    <td><?php echo $class['capacity']; ?></td>
                                    <td>
                                        <?php if ($class['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="class_subjects.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Subjects">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <a href="class_schedule.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning" title="View Schedule">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $class['id']; ?>', 'Are you sure you want to delete this class? This will also affect students assigned to this class.')" 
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

<?php require_once 'includes/footer.php'; ?> 