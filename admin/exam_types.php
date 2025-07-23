<?php
$page_title = "Exam Types Management";
require_once 'includes/header.php';
require_once '../config/database.php';

$pdo = getConnection();

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name']);
            if ($name) {
                $stmt = $pdo->prepare("INSERT INTO exam_types (name) VALUES (?)");
                $stmt->execute([$name]);
                $success_message = "Exam type added successfully!";
            }
        } elseif ($_POST['action'] === 'edit') {
            $id = intval($_POST['id']);
            $name = trim($_POST['name']);
            if ($id && $name) {
                $stmt = $pdo->prepare("UPDATE exam_types SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $success_message = "Exam type updated successfully!";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = intval($_POST['id']);
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM exam_types WHERE id = ?");
                $stmt->execute([$id]);
                $success_message = "Exam type deleted successfully!";
            }
        }
    }
}

// Get all exam types
$stmt = $pdo->prepare("SELECT * FROM exam_types ORDER BY name");
$stmt->execute();
$exam_types = $stmt->fetchAll();

// For edit form
$edit_type = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM exam_types WHERE id = ?");
    $stmt->execute([$id]);
    $edit_type = $stmt->fetch();
}
?>
<div class="container mt-4">
    <h2 class="mb-4">Exam Types Management</h2>
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"> <?= htmlspecialchars($success_message) ?> </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <?php echo $edit_type ? 'Edit Exam Type' : 'Add New Exam Type'; ?>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="action" value="<?php echo $edit_type ? 'edit' : 'add'; ?>">
                        <?php if ($edit_type): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_type['id']; ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="name" class="form-label">Exam Type Name</label>
                            <input type="text" name="name" id="name" class="form-control" value="<?php echo $edit_type ? htmlspecialchars($edit_type['name']) : ''; ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><?php echo $edit_type ? 'Update' : 'Add'; ?></button>
                        <?php if ($edit_type): ?>
                            <a href="exam_types.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">All Exam Types</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exam_types as $i => $type): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($type['name']); ?></td>
                                    <td>
                                        <a href="exam_types.php?edit=<?php echo $type['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="post" action="" style="display:inline-block" onsubmit="return confirm('Delete this exam type?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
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
