<?php
$page_title = "Academic Sub Sessions";
require_once 'includes/header.php';

// Get session ID from URL
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

if (!$session_id) {
    echo '<script>showError("No session ID provided.");</script>';
    require_once 'includes/footer.php';
    exit;
}

// Get session details
$stmt = $pdo->prepare("SELECT * FROM academic_sessions WHERE id = ?");
$stmt->execute([$session_id]);
$session = $stmt->fetch();

if (!$session) {
    echo '<script>showError("Session not found.");</script>';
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

// Get all subsessions for this session
$stmt = $pdo->prepare("SELECT * FROM academic_subsessions WHERE session_id = ? ORDER BY start_date");
$stmt->execute([$session_id]);
$subsessions = $stmt->fetchAll();
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<!-- Enhanced Responsive Header with session info -->
<div class="row g-3 g-md-4 mb-3 mb-md-4">
    <div class="col-12">
        <div class="card bg-primary text-white shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <div class="mb-2 mb-sm-0">
                        <h5 class="mb-1 mb-md-2 fw-bold">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Sub Sessions for <span class="fw-bold"><?php echo htmlspecialchars($session['name']); ?></span>
                        </h5>
                        <small class="text-white-75 d-block d-sm-inline">
                            <i class="far fa-calendar-alt me-1"></i>
                            <?php echo date('M j, Y', strtotime($session['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($session['end_date'])); ?>
                        </small>
                    </div>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="academic_sessions.php" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="d-none d-sm-inline">Back to Sessions</span>
                            <span class="d-sm-none">Back</span>
                        </a>
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#academicSubSessionModal" id="addNewSubSessionBtn">
                            <i class="fas fa-plus me-1"></i>
                            <span class="d-none d-sm-inline">Add New Sub Session</span>
                            <span class="d-sm-none">Add Sub</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Sub Sessions List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <?php if (empty($subsessions)): ?>
                    <div class="text-center py-4 px-3">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Sub Sessions Found</h5>
                        <p class="text-muted">No sub sessions have been created for this academic session yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped datatable mb-0">
                            <thead>
                                <tr>
                                    <th class="px-3">Name</th>
                                    <th class="px-3 d-none d-md-table-cell">Start Date</th>
                                    <th class="px-3 d-none d-md-table-cell">End Date</th>
                                    <th class="px-3">Duration</th>
                                    <th class="px-3">Status</th>
                                    <th class="px-3 text-center">Actions</th>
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
                                        <td class="px-3">
                                            <div class="d-flex flex-column">
                                                <strong class="text-primary"><?php echo htmlspecialchars($subsession['name']); ?></strong>
                                                <small class="text-muted d-md-none">
                                                    <?php echo date('M j, Y', strtotime($subsession['start_date'])); ?> - 
                                                    <?php echo date('M j, Y', strtotime($subsession['end_date'])); ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($subsession['start_date'])); ?></td>
                                        <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($subsession['end_date'])); ?></td>
                                        <td class="px-3">
                                            <span class="badge bg-info">
                                                <i class="fas fa-clock me-1"></i>
                                                <span class="d-none d-sm-inline"><?php echo $duration; ?> days</span>
                                                <span class="d-sm-none"><?php echo $duration; ?>d</span>
                                            </span>
                                        </td>
                                        <td class="px-3">
                                            <?php if ($subsession['is_active']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle me-1"></i>
                                                    <span class="d-none d-sm-inline">Active</span>
                                                    <span class="d-sm-none">✓</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-minus-circle me-1"></i>
                                                    <span class="d-none d-sm-inline">Inactive</span>
                                                    <span class="d-sm-none">-</span>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3">
                                                                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-subsession-btn" 
                                                    data-id="<?php echo $subsession['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($subsession['name']); ?>"
                                                    data-start_date="<?php echo $subsession['start_date']; ?>"
                                                    data-end_date="<?php echo $subsession['end_date']; ?>"
                                                    data-is_active="<?php echo $subsession['is_active']; ?>"
                                                    title="Edit Sub Session">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="schedules.php?session_id=<?php echo $session_id; ?>&subsession_id=<?php echo $subsession['id']; ?>" 
                                               class="btn btn-info" title="Manage Schedules">
                                                <i class="fas fa-calendar-week"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $subsession['id']; ?>&session_id=<?php echo $session_id; ?>', 'Are you sure you want to delete this sub session? This action cannot be undone.')" 
                                                    class="btn btn-danger" title="Delete Sub Session">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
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

<!-- Academic Sub Session Modal -->
<div class="modal fade" id="academicSubSessionModal" tabindex="-1" aria-labelledby="academicSubSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="academicSubSessionModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Sub Session</span>
                    <span class="d-sm-none">Add Sub</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="academicSubSessionForm">
                <input type="hidden" name="session_id" value="<?php echo $session_id; ?>">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="subSessionId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm fw-bold">Sub Session Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" required 
                               placeholder="e.g., First Term, Second Term">
                        <small class="form-text text-muted">e.g., First Term, Second Term, Summer Session</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="start_date" class="form-label form-label-sm fw-bold">Start Date</label>
                        <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" 
                               min="<?php echo $session['start_date']; ?>" 
                               max="<?php echo $session['end_date']; ?>" 
                               required>
                        <small class="form-text text-muted">Must be within main session period (<?php echo date('M j, Y', strtotime($session['start_date'])); ?> - <?php echo date('M j, Y', strtotime($session['end_date'])); ?>)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="end_date" class="form-label form-label-sm fw-bold">End Date</label>
                        <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" 
                               min="<?php echo $session['start_date']; ?>" 
                               max="<?php echo $session['end_date']; ?>" 
                               required>
                        <small class="form-text text-muted">Must be within main session period (<?php echo date('M j, Y', strtotime($session['start_date'])); ?> - <?php echo date('M j, Y', strtotime($session['end_date'])); ?>)</small>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch">
                            <label class="form-check-label fw-bold" for="is_active">
                                Active Sub Session
                            </label>
                        </div>
                        <small class="form-text text-muted">Only one sub session can be active per main session</small>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Sub Session</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const academicSubSessionModal = new bootstrap.Modal(document.getElementById('academicSubSessionModal'));
    const academicSubSessionForm = document.getElementById('academicSubSessionForm');
    const modalTitle = document.getElementById('academicSubSessionModalLabel');
    const formAction = document.getElementById('formAction');
    const subSessionId = document.getElementById('subSessionId');
    const nameInput = document.querySelector('#academicSubSessionModal #name');
    const startDateInput = document.querySelector('#academicSubSessionModal #start_date');
    const endDateInput = document.querySelector('#academicSubSessionModal #end_date');
    const isActiveInput = document.querySelector('#academicSubSessionModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');
    const sessionStartDate = '<?php echo $session['start_date']; ?>';
    const sessionEndDate = '<?php echo $session['end_date']; ?>';

    // Function to reset the form
    function resetForm() {
        academicSubSessionForm.reset();
        formAction.value = 'add';
        subSessionId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Sub Session';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Sub Session';
        isActiveInput.checked = false; 
        startDateInput.min = sessionStartDate;
        startDateInput.max = sessionEndDate;
        endDateInput.min = sessionStartDate;
        endDateInput.max = sessionEndDate;
    }

    // Open modal for adding new sub session
    document.getElementById('addNewSubSessionBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing sub session
    document.querySelectorAll('.edit-subsession-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            subSessionId.value = data.id;
            nameInput.value = data.name;
            startDateInput.value = data.start_date;
            endDateInput.value = data.end_date;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Sub Session';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Sub Session';

            academicSubSessionModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('academicSubSessionModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 