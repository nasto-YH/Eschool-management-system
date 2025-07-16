<?php
$page_title = "Subjects Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $code = trim($_POST['code']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if subject code already exists
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetch()) {
                    $error_message = "Subject code already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description, is_active) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$name, $code, $description, $is_active])) {
                        $success_message = "Subject added successfully!";
                    } else {
                        $error_message = "Error adding subject.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $code = trim($_POST['code']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if subject code already exists for other subjects
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ? AND id != ?");
                $stmt->execute([$code, $id]);
                if ($stmt->fetch()) {
                    $error_message = "Subject code already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ?, is_active = ? WHERE id = ?");
                    if ($stmt->execute([$name, $code, $description, $is_active, $id])) {
                        $success_message = "Subject updated successfully!";
                    } else {
                        $error_message = "Error updating subject.";
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Subject deleted successfully!";
    } else {
        $error_message = "Error deleting subject.";
    }
}

// Get subject for editing
$edit_subject = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ?");
    $stmt->execute([$id]);
    $edit_subject = $stmt->fetch();
}

// Get all subjects with teacher count
$stmt = $pdo->prepare("
    SELECT s.*, COUNT(DISTINCT ts.teacher_id) as teacher_count, COUNT(DISTINCT cs.class_id) as class_count
    FROM subjects s 
    LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
    LEFT JOIN class_subjects cs ON s.id = cs.subject_id
    GROUP BY s.id
    ORDER BY s.name
");
$stmt->execute();
$subjects = $stmt->fetchAll();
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
                    <?php echo $edit_subject ? 'Edit Subject' : 'Add New Subject'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_subject ? 'edit' : 'add'; ?>">
                    <?php if ($edit_subject): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_subject['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Subject Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_subject ? htmlspecialchars($edit_subject['name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="code" class="form-label">Subject Code</label>
                        <input type="text" class="form-control" id="code" name="code" 
                               value="<?php echo $edit_subject ? htmlspecialchars($edit_subject['code']) : ''; ?>" 
                               required>
                        <small class="form-text text-muted">e.g., MATH101, PHY101</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_subject ? htmlspecialchars($edit_subject['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_subject && $edit_subject['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Subject
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_subject ? 'Update Subject' : 'Add Subject'; ?>
                        </button>
                        <?php if ($edit_subject): ?>
                            <a href="subjects.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Subjects List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Subject Name</th>
                                <th>Code</th>
                                <th>Description</th>
                                <th>Teachers</th>
                                <th>Classes</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                    <td><code><?php echo htmlspecialchars($subject['code']); ?></code></td>
                                    <td><?php echo htmlspecialchars($subject['description']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $subject['teacher_count']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $subject['class_count']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($subject['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $subject['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="subject_teachers.php?subject_id=<?php echo $subject['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Teachers">
                                            <i class="fas fa-chalkboard-teacher"></i>
                                        </a>
                                        <a href="subject_classes.php?subject_id=<?php echo $subject['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning" title="Manage Classes">
                                            <i class="fas fa-school"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $subject['id']; ?>', 'Are you sure you want to delete this subject? This will also affect teachers and classes assigned to this subject.')" 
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