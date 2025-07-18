<?php
$page_title = "Academic Sub Sessions";
require_once 'includes/header.php';

// Get session ID from URL
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

if (!$session_id) {
    echo '<div class="alert alert-danger">No session ID provided.</div>';
    require_once 'includes/footer.php';
    exit;
}

// Get session details
$stmt = $pdo->prepare("SELECT * FROM academic_sessions WHERE id = ?");
$stmt->execute([$session_id]);
$session = $stmt->fetch();

if (!$session) {
    echo '<div class="alert alert-danger">Session not found.</div>';
    require_once 'includes/footer.php';
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validate dates are within session range
                if ($start_date < $session['start_date'] || $end_date > $session['end_date']) {
                    $error_message = "Sub session dates must be within the main session period.";
                } else {
                    // If this subsession is active, deactivate others in the same session
                    if ($is_active) {
                        $stmt = $pdo->prepare("UPDATE academic_subsessions SET is_active = 0 WHERE session_id = ?");
                        $stmt->execute([$session_id]);
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO academic_subsessions (session_id, name, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt->execute([$session_id, $name, $start_date, $end_date, $is_active])) {
                        $success_message = "Sub session added successfully!";
                    } else {
                        $error_message = "Error adding sub session.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validate dates are within session range
                if ($start_date < $session['start_date'] || $end_date > $session['end_date']) {
                    $error_message = "Sub session dates must be within the main session period.";
                } else {
                    // If this subsession is active, deactivate others in the same session
                    if ($is_active) {
                        $stmt = $pdo->prepare("UPDATE academic_subsessions SET is_active = 0 WHERE session_id = ? AND id != ?");
                        $stmt->execute([$session_id, $id]);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE academic_subsessions SET name = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ? AND session_id = ?");
                    if ($stmt->execute([$name, $start_date, $end_date, $is_active, $id, $session_id])) {
                        $success_message = "Sub session updated successfully!";
                    } else {
                        $error_message = "Error updating sub session.";
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if subsession has schedules
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM class_schedules WHERE academic_subsession_id = ?");
    $stmt->execute([$id]);
    $schedule_count = $stmt->fetchColumn();
    
    if ($schedule_count > 0) {
        $error_message = "Cannot delete sub session. It has {$schedule_count} schedule(s) associated with it.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM academic_subsessions WHERE id = ? AND session_id = ?");
        if ($stmt->execute([$id, $session_id])) {
            $success_message = "Sub session deleted successfully!";
        } else {
            $error_message = "Error deleting sub session.";
        }
    }
}

// Get subsession for editing
$edit_subsession = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM academic_subsessions WHERE id = ? AND session_id = ?");
    $stmt->execute([$id, $session_id]);
    $edit_subsession = $stmt->fetch();
}

// Get all subsessions for this session
$stmt = $pdo->prepare("SELECT * FROM academic_subsessions WHERE session_id = ? ORDER BY start_date");
$stmt->execute([$session_id]);
$subsessions = $stmt->fetchAll();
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

<!-- Header with session info -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Sub Sessions Management
                        </h4>
                        <p class="mb-0">
                            <strong>Session:</strong> <?php echo htmlspecialchars($session['name']); ?> 
                            (<?php echo date('M j, Y', strtotime($session['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($session['end_date'])); ?>)
                        </p>
                    </div>
                    <a href="academic_sessions.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-1"></i> Back to Sessions
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_subsession ? 'Edit Sub Session' : 'Add New Sub Session'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_subsession ? 'edit' : 'add'; ?>">
                    <?php if ($edit_subsession): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_subsession['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Sub Session Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_subsession ? htmlspecialchars($edit_subsession['name']) : ''; ?>" 
                               required>
                        <small class="form-text text-muted">e.g., First Term, Second Term, Summer Session</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $edit_subsession ? $edit_subsession['start_date'] : ''; ?>" 
                               min="<?php echo $session['start_date']; ?>" 
                               max="<?php echo $session['end_date']; ?>" 
                               required>
                        <small class="form-text text-muted">Must be within session period</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $edit_subsession ? $edit_subsession['end_date'] : ''; ?>" 
                               min="<?php echo $session['start_date']; ?>" 
                               max="<?php echo $session['end_date']; ?>" 
                               required>
                        <small class="form-text text-muted">Must be within session period</small>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_subsession && $edit_subsession['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Sub Session
                            </label>
                        </div>
                        <small class="form-text text-muted">Only one sub session can be active at a time</small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_subsession ? 'Update Sub Session' : 'Add Sub Session'; ?>
                        </button>
                        <?php if ($edit_subsession): ?>
                            <a href="academic_subsessions.php?session_id=<?php echo $session_id; ?>" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Sub Sessions List</h5>
            </div>
            <div class="card-body">
                <?php if (empty($subsessions)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Sub Sessions</h5>
                        <p class="text-muted">No sub sessions have been created for this academic session yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped datatable">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subsessions as $subsession): ?>
                                    <?php 
                                    $start = new DateTime($subsession['start_date']);
                                    $end = new DateTime($subsession['end_date']);
                                    $duration = $start->diff($end)->days + 1;
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($subsession['name']); ?></strong>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($subsession['start_date'])); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($subsession['end_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $duration; ?> days</span>
                                        </td>
                                        <td>
                                            <?php if ($subsession['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="?edit=<?php echo $subsession['id']; ?>&session_id=<?php echo $session_id; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="schedules.php?session_id=<?php echo $session_id; ?>&subsession_id=<?php echo $subsession['id']; ?>" 
                                               class="btn btn-sm btn-outline-info" title="Manage Schedules">
                                                <i class="fas fa-calendar-week"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $subsession['id']; ?>&session_id=<?php echo $session_id; ?>', 'Are you sure you want to delete this sub session? This action cannot be undone.')" 
                                                    class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 