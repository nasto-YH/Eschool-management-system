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
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<div class="row">
    <div class="col-12 mb-4 text-end">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#subjectModal" id="addNewSubjectBtn">
            <i class="fas fa-plus me-2"></i>Add New Subject
        </button>
    </div>
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-book-open me-2"></i>Subjects List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Subject Name</th>
                                <th>Code</th>
                                <th>Description</th>
                                <th class="text-center">Teachers</th>
                                <th class="text-center">Classes</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($subject['name']); ?></strong></td>
                                    <td><code><?php echo htmlspecialchars($subject['code']); ?></code></td>
                                    <td><?php echo htmlspecialchars($subject['description']); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><i class="fas fa-chalkboard-teacher me-1"></i><?php echo $subject['teacher_count']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning"><i class="fas fa-school me-1"></i><?php echo $subject['class_count']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($subject['is_active']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-minus-circle me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" style="display: flex;">
                                        <button class="btn btn-sm btn-primary edit-subject-btn me-1" 
                                                data-id="<?php echo $subject['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                data-code="<?php echo htmlspecialchars($subject['code']); ?>"
                                                data-description="<?php echo htmlspecialchars($subject['description']); ?>"
                                                data-is_active="<?php echo $subject['is_active']; ?>"
                                                title="Edit Subject">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <button onclick="confirmDelete('?delete=<?php echo $subject['id']; ?>', 'Are you sure you want to delete this subject? This will also affect teachers and classes assigned to this subject.')" 
                                                class="btn btn-sm btn-danger" title="Delete Subject">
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

<!-- Subject Modal -->
<div class="modal fade" id="subjectModal" tabindex="-1" aria-labelledby="subjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="subjectModalLabel"><i class="fas fa-plus me-2"></i>Add New Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="subjectForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="subjectId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm">Subject Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" 
                               placeholder="e.g., Mathematics" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="code" class="form-label form-label-sm">Subject Code</label>
                        <input type="text" class="form-control form-control-sm" id="code" name="code" 
                               placeholder="e.g., MATH101" required>
                        <small class="form-text text-muted">e.g., MATH101, PHY101</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label form-label-sm">Description</label>
                        <textarea class="form-control form-control-sm" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label" for="is_active">
                                Active Subject
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn"><i class="fas fa-save me-2"></i>Add Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const subjectModal = new bootstrap.Modal(document.getElementById('subjectModal'));
    const subjectForm = document.getElementById('subjectForm');
    const modalTitle = document.getElementById('subjectModalLabel');
    const formAction = document.getElementById('formAction');
    const subjectId = document.getElementById('subjectId');
    const nameInput = document.querySelector('#subjectModal #name');
    const codeInput = document.querySelector('#subjectModal #code');
    const descriptionInput = document.querySelector('#subjectModal #description');
    const isActiveInput = document.querySelector('#subjectModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        subjectForm.reset();
        formAction.value = 'add';
        subjectId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Subject';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Subject';
        isActiveInput.checked = true; // Default to active for new subject
    }

    // Open modal for adding new subject
    document.getElementById('addNewSubjectBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing subject
    document.querySelectorAll('.edit-subject-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            subjectId.value = data.id;
            nameInput.value = data.name;
            codeInput.value = data.code;
            descriptionInput.value = data.description;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Subject';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Subject';

            subjectModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('subjectModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 