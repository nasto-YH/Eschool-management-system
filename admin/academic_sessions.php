<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
// Always deny student and parent
if (in_array($_SESSION['role'] ?? '', ['student', 'parent'])) {
    header('Location: ../login.php');
    exit();
}

$current_file = basename(__FILE__);
$stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN (SELECT role_id FROM user_role_assignments WHERE user_id = ?)");
$stmt->execute([$_SESSION['user_id']]);
$allowed_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($current_file, $allowed_links) && ($_SESSION['role'] ?? '') !== 'admin' && ($_SESSION['role'] ?? '') !== 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = "Academic Sessions";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // If this session is active, deactivate others
                if ($is_active) {
                    $stmt = $pdo->prepare("UPDATE academic_sessions SET is_active = 0");
                    $stmt->execute();
                }
                
                $stmt = $pdo->prepare("INSERT INTO academic_sessions (name, start_date, end_date, is_active) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $start_date, $end_date, $is_active])) {
                    $success_message = "Academic session added successfully!";
                } else {
                    $error_message = "Error adding academic session.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // If this session is active, deactivate others
                if ($is_active) {
                    $stmt = $pdo->prepare("UPDATE academic_sessions SET is_active = 0 WHERE id != ?");
                    $stmt->execute([$id]);
                }
                
                $stmt = $pdo->prepare("UPDATE academic_sessions SET name = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $start_date, $end_date, $is_active, $id])) {
                    $success_message = "Academic session updated successfully!";
                } else {
                    $error_message = "Error updating academic session.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM academic_sessions WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Academic session deleted successfully!";
    } else {
        $error_message = "Error deleting academic session.";
    }
}

// Get sessions for editing
$edit_session = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM academic_sessions WHERE id = ?");
    $stmt->execute([$id]);
    $edit_session = $stmt->fetch();
}

// Get all academic sessions
$stmt = $pdo->prepare("SELECT * FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$sessions = $stmt->fetchAll();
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
                    <?php echo $edit_session ? 'Edit Academic Session' : 'Add New Academic Session'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_session ? 'edit' : 'add'; ?>">
                    <?php if ($edit_session): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_session['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Session Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_session ? htmlspecialchars($edit_session['name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $edit_session ? $edit_session['start_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $edit_session ? $edit_session['end_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_session && $edit_session['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Session
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_session ? 'Update Session' : 'Add Session'; ?>
                        </button>
                        <?php if ($edit_session): ?>
                            <a href="academic_sessions.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Academic Sessions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $session): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($session['name']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($session['start_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($session['end_date'])); ?></td>
                                    <td>
                                        <?php if ($session['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $session['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="academic_subsessions.php?session_id=<?php echo $session['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Subsessions">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $session['id']; ?>', 'Are you sure you want to delete this academic session? This will also delete all related data.')" 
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