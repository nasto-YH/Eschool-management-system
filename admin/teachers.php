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

$page_title = "Teachers Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $phone = trim($_POST['phone']);
                $employee_id = trim($_POST['employee_id']);
                $hire_date = $_POST['hire_date'];
                $qualification = trim($_POST['qualification']);
                $specializations = $_POST['specializations'] ?? [];
                
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $error_message = "Username or email already exists.";
                } else {
                    // Check if employee ID already exists
                    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ?");
                    $stmt->execute([$employee_id]);
                    if ($stmt->fetch()) {
                        $error_message = "Employee ID already exists.";
                    } else {
                        try {
                            $pdo->beginTransaction();
                            
                            // Create user account
                            $password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $phone]);
                            $user_id = $pdo->lastInsertId();
                            
                            // Assign teacher role
                            $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'teacher'");
                            $stmt->execute();
                            $role_id = $stmt->fetch()['id'];
                            
                            $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                            $stmt->execute([$user_id, $role_id]);
                            
                            // Create teacher record
                            $stmt = $pdo->prepare("INSERT INTO teachers (user_id, employee_id, hire_date, qualification, specialization) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$user_id, $employee_id, $hire_date, $qualification, '']);
                            $teacher_id = $pdo->lastInsertId();
                            
                            // Add teacher subjects
                            if (!empty($specializations)) {
                                $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                                foreach ($specializations as $subject_id) {
                                    $stmt->execute([$teacher_id, $subject_id]);
                                }
                            }
                            
                            $pdo->commit();
                            $success_message = "Teacher added successfully!";
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error_message = "Error adding teacher: " . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'edit':
                $teacher_id = $_POST['teacher_id'];
                $user_id = $_POST['user_id'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $phone = trim($_POST['phone']);
                $employee_id = trim($_POST['employee_id']);
                $hire_date = $_POST['hire_date'];
                $qualification = trim($_POST['qualification']);
                $specializations = $_POST['specializations'] ?? [];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if employee ID already exists for other teachers
                $stmt = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ? AND id != ?");
                $stmt->execute([$employee_id, $teacher_id]);
                if ($stmt->fetch()) {
                    $error_message = "Employee ID already exists.";
                } else {
                    try {
                        $pdo->beginTransaction();
                        
                        // Update user info
                        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?");
                        $stmt->execute([$first_name, $last_name, $phone, $user_id]);
                        
                        // Update teacher info
                        $stmt = $pdo->prepare("UPDATE teachers SET employee_id = ?, hire_date = ?, qualification = ?, specialization = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$employee_id, $hire_date, $qualification, '', $is_active, $teacher_id]);
                        
                        // Update teacher subjects
                        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                        $stmt->execute([$teacher_id]);
                        
                        if (!empty($specializations)) {
                            $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                            foreach ($specializations as $subject_id) {
                                $stmt->execute([$teacher_id, $subject_id]);
                            }
                        }
                        
                        $pdo->commit();
                        $success_message = "Teacher updated successfully!";
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = "Error updating teacher: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $teacher_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();
        
        // Get user_id first
        $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        $user_id = $stmt->fetch()['user_id'];
        
        // Delete teacher subjects
        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete teacher record
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete user role assignments
        $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Delete user account
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        $success_message = "Teacher deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting teacher: " . $e->getMessage();
    }
}

// Get all teachers with their subjects
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.is_active as user_active,
           GROUP_CONCAT(s.name SEPARATOR ', ') as subjects,
           GROUP_CONCAT(ts.subject_id) as selected_subjects
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN teacher_subjects ts ON t.id = ts.teacher_id
    LEFT JOIN subjects s ON ts.subject_id = s.id
    GROUP BY t.id
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$teachers = $stmt->fetchAll();

// Get all subjects for specialization dropdown
$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();
?>

<style>
.subject-selection-container {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    background: #fff;
}

.subject-search-box {
    padding: 0.75rem;
    border-bottom: 1px solid #dee2e6;
    background: #f8f9fa;
}

.subject-options-container {
    max-height: 200px;
    overflow-y: auto;
}

.subject-options {
    padding: 0.5rem;
}

.table th, .table td {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 150px; /* Adjust as needed */
}

.subject-option {
    padding: 0.5rem;
    border-radius: 0.25rem;
    transition: all 0.2s ease;
    cursor: pointer;
}

.subject-option:hover {
    background-color: var(--background-light); /* Use a consistent hover color */
}

.subject-option .form-check {
    margin: 0;
}

.subject-option .form-check-label {
    cursor: pointer;
    width: 100%;
    display: block;
    padding: 0; /* Removed vertical padding, let .subject-option handle it */
}

.subject-option .form-check-input:checked + .form-check-label {
    color: #0d6efd;
    font-weight: 500;
}

.selected-subjects {
    padding: 0.75rem;
    border-top: 1px solid #dee2e6;
    background: #f8f9fa;
    min-height: 40px;
}

.selected-subject-tag {
    display: inline-block;
    background: #0d6efd;
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    margin: 0.125rem;
    font-size: 0.875rem;
    position: relative;
}

.selected-subject-tag .remove-subject {
    margin-left: 0.5rem;
    cursor: pointer;
    opacity: 0.8;
}

.selected-subject-tag .remove-subject:hover {
    opacity: 1;
}

.subject-option.hidden {
    display: none;
}
.form-check{
    padding-left: 0;
}

.subject-option .form-check-input {
    display: none; /* Hide the actual checkbox */

}

/* Custom scrollbar for subject options */
.subject-options-container::-webkit-scrollbar {
    width: 6px;
}

.subject-options-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.subject-options-container::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.subject-options-container::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<div class="row">
    <div class="col-12 mb-4 text-end">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#teacherModal" id="addNewTeacherBtn">
            <i class="fas fa-plus me-2"></i>Add New Teacher
        </button>
    </div>
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Teachers List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Employee ID</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th class="text-center">Subjects</th>
                                <th>Hire Date</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($teacher['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td class="text-center">
                                        <?php if ($teacher['subjects']): ?>
                                            <span class="badge bg-info"><i class="fas fa-book me-1"></i><?php echo htmlspecialchars($teacher['subjects']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-book-open me-1"></i>No subjects</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($teacher['hire_date'])); ?></td>
                                    <td>
                                        <?php if ($teacher['is_active'] && $teacher['user_active']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-minus-circle me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary edit-teacher-btn me-1" 
                                                data-id="<?php echo $teacher['id']; ?>"
                                                data-user_id="<?php echo $teacher['user_id']; ?>"
                                                data-first_name="<?php echo htmlspecialchars($teacher['first_name']); ?>"
                                                data-last_name="<?php echo htmlspecialchars($teacher['last_name']); ?>"
                                                data-phone="<?php echo htmlspecialchars($teacher['phone']); ?>"
                                                data-employee_id="<?php echo htmlspecialchars($teacher['employee_id']); ?>"
                                                data-hire_date="<?php echo $teacher['hire_date']; ?>"
                                                data-qualification="<?php echo htmlspecialchars($teacher['qualification']); ?>"
                                                data-is_active="<?php echo $teacher['is_active']; ?>"
                                                data-subjects="<?php echo htmlspecialchars(json_encode($teacher['selected_subjects'] ?? [])); ?>" 
                                                title="Edit Teacher">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="teacher_subjects.php?teacher_id=<?php echo $teacher['id']; ?>" 
                                           class="btn btn-sm btn-info me-1" title="Manage Subjects">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $teacher['id']; ?>', 'Are you sure you want to delete this teacher? This will also delete their user account.')" 
                                                class="btn btn-sm btn-danger" title="Delete Teacher">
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

<!-- Teacher Modal -->
<div class="modal fade" id="teacherModal" tabindex="-1" aria-labelledby="teacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="teacherModalLabel"><i class="fas fa-plus me-2"></i>Add New Teacher</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="teacherForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="teacher_id" id="teacherId">
                    <input type="hidden" name="user_id" id="userId">
                    
                    <div id="newTeacherFields">
                        <div class="mb-3">
                            <label for="username" class="form-label form-label-sm">Username</label>
                            <input type="text" class="form-control form-control-sm" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label form-label-sm">Email</label>
                            <input type="email" class="form-control form-control-sm" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label form-label-sm">Password</label>
                            <input type="password" class="form-control form-control-sm" id="password" name="password" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label form-label-sm">First Name</label>
                        <input type="text" class="form-control form-control-sm" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label form-label-sm">Last Name</label>
                        <input type="text" class="form-control form-control-sm" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label form-label-sm">Phone</label>
                        <input type="text" class="form-control form-control-sm" id="phone" name="phone">
                    </div>
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label form-label-sm">Employee ID</label>
                        <input type="text" class="form-control form-control-sm" id="employee_id" name="employee_id" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hire_date" class="form-label form-label-sm">Hire Date</label>
                        <input type="date" class="form-control form-control-sm" id="hire_date" name="hire_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualification" class="form-label form-label-sm">Qualification</label>
                        <textarea class="form-control form-control-sm" id="qualification" name="qualification" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="specializations" class="form-label form-label-sm">Specializations (Subjects)</label>
                        <div class="subject-selection-container">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control form-control-sm" id="subject_search_modal" placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container" style="max-height: 150px; padding: 0.5rem;">
                                <div class="subject-options" id="subject_options_modal">
                                    <?php foreach ($subjects as $subject): ?>
                                        <div class="subject-option" data-subject-id="<?php echo $subject['id']; ?>">
                                            <div class="form-check form-check-sm">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="specializations[]" 
                                                       value="<?php echo $subject['id']; ?>" 
                                                       id="subject_modal_<?php echo $subject['id']; ?>">
                                                <label class="form-check-label" for="subject_modal_<?php echo $subject['id']; ?>">
                                                    <i class="fas fa-book me-2"></i>
                                                    <?php echo htmlspecialchars($subject['name']); ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="selected-subjects mt-2 p-2" id="selected_subjects_modal" style="min-height: 38px;">
                                <small class="text-muted">Selected subjects will appear here</small>
                            </div>
                        </div>
                        <small class="form-text text-muted">Click on subjects to select/deselect them</small>
                    </div>
                    
                    <div class="mb-3" id="teacherStatusSwitch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label" for="is_active">
                                Active Teacher
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn"><i class="fas fa-save me-2"></i>Add Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const teacherModal = new bootstrap.Modal(document.getElementById('teacherModal'));
    const teacherForm = document.getElementById('teacherForm');
    const modalTitle = document.getElementById('teacherModalLabel');
    const formAction = document.getElementById('formAction');
    const teacherId = document.getElementById('teacherId');
    const userId = document.getElementById('userId');
    const newTeacherFields = document.getElementById('newTeacherFields');
    const usernameInput = document.querySelector('#teacherModal #username');
    const emailInput = document.querySelector('#teacherModal #email');
    const passwordInput = document.querySelector('#teacherModal #password');
    const firstNameInput = document.querySelector('#teacherModal #first_name');
    const lastNameInput = document.querySelector('#teacherModal #last_name');
    const phoneInput = document.querySelector('#teacherModal #phone');
    const employeeIdInput = document.querySelector('#teacherModal #employee_id');
    const hireDateInput = document.querySelector('#teacherModal #hire_date');
    const qualificationInput = document.querySelector('#teacherModal #qualification');
    const isActiveInput = document.querySelector('#teacherModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');
    const teacherStatusSwitch = document.getElementById('teacherStatusSwitch');

    // Subject selection elements (for modal)
    const subjectSearchModal = document.getElementById('subject_search_modal');
    const subjectOptionsModal = document.querySelectorAll('#subject_options_modal .subject-option');
    const selectedSubjectsModalContainer = document.getElementById('selected_subjects_modal');
    const subjectCheckboxesModal = document.querySelectorAll('#subject_options_modal input[name="specializations[]"]');

    // Function to reset the form and subject selection
    function resetForm() {
        teacherForm.reset();
        formAction.value = 'add';
        teacherId.value = '';
        userId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Teacher';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Teacher';
        newTeacherFields.style.display = 'block'; // Show fields for new teacher
        passwordInput.setAttribute('required', 'required'); // Make password required for new teacher
        teacherStatusSwitch.style.display = 'none'; // Hide status switch for new teacher

        // Reset subject selection
        subjectCheckboxesModal.forEach(checkbox => {
            checkbox.checked = false;
        });
        updateSelectedSubjectsModal();
        subjectSearchModal.value = ''; // Clear search
        subjectOptionsModal.forEach(option => option.classList.remove('hidden')); // Show all options
        isActiveInput.checked = true; // Default to active for new
    }

    // Open modal for adding new teacher
    document.getElementById('addNewTeacherBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing teacher
    document.querySelectorAll('.edit-teacher-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            teacherId.value = data.id;
            userId.value = data.user_id;
            firstNameInput.value = data.first_name;
            lastNameInput.value = data.last_name;
            phoneInput.value = data.phone;
            employeeIdInput.value = data.employee_id;
            hireDateInput.value = data.hire_date;
            qualificationInput.value = data.qualification;
            isActiveInput.checked = data.is_active == '1';

            newTeacherFields.style.display = 'none'; // Hide username/email/password for edit
            passwordInput.removeAttribute('required'); // Password not required for edit
            teacherStatusSwitch.style.display = 'block'; // Show status switch for edit

            // Set selected subjects
            const selectedSubjects = JSON.parse(data.subjects || '[]');
            subjectCheckboxesModal.forEach(checkbox => {
                checkbox.checked = selectedSubjects.includes(parseInt(checkbox.value));
            });
            updateSelectedSubjectsModal();

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Teacher';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Teacher';

            teacherModal.show();
        });
    });

    // Subject selection search functionality for modal
    subjectSearchModal.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        subjectOptionsModal.forEach(option => {
            const subjectName = option.querySelector('.form-check-label').textContent.toLowerCase();
            if (subjectName.includes(searchTerm)) {
                option.classList.remove('hidden');
            } else {
                option.classList.add('hidden');
            }
        });
    });

    // Update selected subjects display for modal
    function updateSelectedSubjectsModal() {
        const selectedSubjects = [];
        subjectCheckboxesModal.forEach(checkbox => {
            if (checkbox.checked) {
                const label = checkbox.nextElementSibling;
                const subjectName = label.textContent.trim();
                selectedSubjects.push({
                    id: checkbox.value,
                    name: subjectName
                });
            }
        });
        
        if (selectedSubjects.length > 0) {
            selectedSubjectsModalContainer.innerHTML = '';
            selectedSubjects.forEach(subject => {
                const tag = document.createElement('span');
                tag.className = 'badge bg-primary me-1 mb-1'; // Use badge styling
                tag.innerHTML = `
                    ${subject.name}
                    <i class="fas fa-times-circle ms-1 remove-subject-modal" data-subject-id="${subject.id}" style="cursor: pointer;"></i>
                `;
                selectedSubjectsModalContainer.appendChild(tag);
            });
        } else {
            selectedSubjectsModalContainer.innerHTML = '<small class="text-muted">Selected subjects will appear here</small>';
        }

        // Add event listeners to newly created remove icons
        document.querySelectorAll('.remove-subject-modal').forEach(icon => {
            icon.addEventListener('click', function() {
                const subjectIdToRemove = this.dataset.subjectId;
                const checkbox = document.querySelector(`#subject_modal_${subjectIdToRemove}`);
                if (checkbox) {
                    checkbox.checked = false;
                    updateSelectedSubjectsModal();
                }
            });
        });
    }
    
    // Add event listeners to modal checkboxes
    subjectCheckboxesModal.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedSubjectsModal);
    });
    
    // Add click event to subject options for better UX in modal
    subjectOptionsModal.forEach(option => {
        option.addEventListener('click', function(e) {
            // Don't trigger if clicking on the checkbox directly
            const checkbox = this.querySelector('input[type="checkbox"]');
            checkbox.checked = !checkbox.checked;
            updateSelectedSubjectsModal();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('teacherModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 