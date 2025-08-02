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

// Get all academic sessions
$stmt = $pdo->prepare("SELECT * FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$sessions = $stmt->fetchAll();
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<style>
    /* Ensure table content stays on one line and is smaller */
    .table th, .table td {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 150px; /* Adjust as needed */
    }
</style>

<div class="row">
    <div class="col-12 mb-4 text-end">
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#academicSessionModal" id="addNewSessionBtn">
            <i class="fas fa-plus me-2"></i>Add New Academic Session
        </button>
    </div>
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Academic Sessions List</h5>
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
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $session): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($session['name']); ?></strong></td>
                                    <td><?php echo date('M j, Y', strtotime($session['start_date'])); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($session['end_date'])); ?></td>
                                    <td>
                                        <?php if ($session['is_active']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-minus-circle me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary edit-session-btn me-1" 
                                                data-id="<?php echo $session['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($session['name']); ?>"
                                                data-start_date="<?php echo $session['start_date']; ?>"
                                                data-end_date="<?php echo $session['end_date']; ?>"
                                                data-is_active="<?php echo $session['is_active']; ?>"
                                                title="Edit Session">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="academic_subsessions.php?session_id=<?php echo $session['id']; ?>" 
                                           class="btn btn-sm btn-info me-1" title="Manage Subsessions">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $session['id']; ?>', 'Are you sure you want to delete this academic session? This will also delete all related data.')" 
                                                class="btn btn-sm btn-danger" title="Delete Session">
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

<!-- Academic Session Modal -->
<div class="modal fade" id="academicSessionModal" tabindex="-1" aria-labelledby="academicSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md"> <!-- Changed to modal-md for consistent smallness -->
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="academicSessionModalLabel"><i class="fas fa-calendar-plus me-2"></i>Add New Academic Session</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="academicSessionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="sessionId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm">Session Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="start_date" class="form-label form-label-sm">Start Date</label>
                        <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="end_date" class="form-label form-label-sm">End Date</label>
                        <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch">
                            <label class="form-check-label" for="is_active">
                                Active Session
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn"><i class="fas fa-save me-2"></i>Add Session</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const academicSessionModal = new bootstrap.Modal(document.getElementById('academicSessionModal'));
    const academicSessionForm = document.getElementById('academicSessionForm');
    const modalTitle = document.getElementById('academicSessionModalLabel');
    const formAction = document.getElementById('formAction');
    const sessionId = document.getElementById('sessionId');
    const nameInput = document.querySelector('#academicSessionModal #name');
    const startDateInput = document.querySelector('#academicSessionModal #start_date');
    const endDateInput = document.querySelector('#academicSessionModal #end_date');
    const isActiveInput = document.querySelector('#academicSessionModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        academicSessionForm.reset();
        formAction.value = 'add';
        sessionId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Add New Academic Session';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Session';
        isActiveInput.checked = false; // Ensure checkbox is unchecked for new sessions
    }

    // Open modal for adding new session
    document.getElementById('addNewSessionBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing session
    document.querySelectorAll('.edit-session-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            sessionId.value = data.id;
            nameInput.value = data.name;
            startDateInput.value = data.start_date;
            endDateInput.value = data.end_date;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Academic Session';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Session';

            academicSessionModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('academicSessionModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 