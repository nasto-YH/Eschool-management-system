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

// Get teacher for editing
$edit_teacher = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name, u.phone, u.email, u.username
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $edit_teacher = $stmt->fetch();
}

// Get all teachers with their subjects
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.is_active as user_active,
           GROUP_CONCAT(s.name SEPARATOR ', ') as subjects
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

// Get teacher's current subjects if editing
$teacher_subjects = [];
if ($edit_teacher) {
    $stmt = $pdo->prepare("SELECT subject_id FROM teacher_subjects WHERE teacher_id = ?");
    $stmt->execute([$edit_teacher['id']]);
    $teacher_subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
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

.subject-option {
    padding: 0.5rem;
    border-radius: 0.25rem;
    transition: all 0.2s ease;
    cursor: pointer;
}

.subject-option:hover {
    background-color: #f8f9fa;
}

.subject-option .form-check {
    margin: 0;
}

.subject-option .form-check-label {
    cursor: pointer;
    width: 100%;
    display: block;
    padding: 0.25rem 0;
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
                    <?php echo $edit_teacher ? 'Edit Teacher' : 'Add New Teacher'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_teacher ? 'edit' : 'add'; ?>">
                    <?php if ($edit_teacher): ?>
                        <input type="hidden" name="teacher_id" value="<?php echo $edit_teacher['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $edit_teacher['user_id']; ?>">
                    <?php endif; ?>
                    
                    <?php if (!$edit_teacher): ?>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['first_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['last_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['phone']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Employee ID</label>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['employee_id']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hire_date" class="form-label">Hire Date</label>
                        <input type="date" class="form-control" id="hire_date" name="hire_date" 
                               value="<?php echo $edit_teacher ? $edit_teacher['hire_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualification" class="form-label">Qualification</label>
                        <textarea class="form-control" id="qualification" name="qualification" rows="2"><?php echo $edit_teacher ? htmlspecialchars($edit_teacher['qualification']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="specializations" class="form-label">Specializations (Subjects)</label>
                        <div class="subject-selection-container">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control" id="subject_search" placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container">
                                <div class="subject-options" id="subject_options">
                                    <?php foreach ($subjects as $subject): ?>
                                        <div class="subject-option" data-subject-id="<?php echo $subject['id']; ?>">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="specializations[]" 
                                                       value="<?php echo $subject['id']; ?>" 
                                                       id="subject_<?php echo $subject['id']; ?>"
                                                       <?php echo in_array($subject['id'], $teacher_subjects) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="subject_<?php echo $subject['id']; ?>">
                                                    <i class="fas fa-book me-2"></i>
                                                    <?php echo htmlspecialchars($subject['name']); ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="selected-subjects mt-2" id="selected_subjects">
                                <small class="text-muted">Selected subjects will appear here</small>
                            </div>
                        </div>
                        <small class="form-text text-muted">Click on subjects to select/deselect them</small>
                    </div>
                    
                    <?php if ($edit_teacher): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?php echo $edit_teacher['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active Teacher
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_teacher ? 'Update Teacher' : 'Add Teacher'; ?>
                        </button>
                        <?php if ($edit_teacher): ?>
                            <a href="teachers.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Teachers List</h5>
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
                                <th>Subjects</th>
                                <th>Hire Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td>
                                        <?php if ($teacher['subjects']): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($teacher['subjects']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">No subjects assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($teacher['hire_date'])); ?></td>
                                    <td>
                                        <?php if ($teacher['is_active'] && $teacher['user_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="teacher_subjects.php?teacher_id=<?php echo $teacher['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Subjects">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $teacher['id']; ?>', 'Are you sure you want to delete this teacher? This will also delete their user account.')" 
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const subjectSearch = document.getElementById('subject_search');
    const subjectOptions = document.querySelectorAll('.subject-option');
    const selectedSubjectsContainer = document.getElementById('selected_subjects');
    const subjectCheckboxes = document.querySelectorAll('input[name="specializations[]"]');
    
    // Search functionality
    if (subjectSearch) {
        subjectSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            
            subjectOptions.forEach(option => {
                const subjectName = option.querySelector('.form-check-label').textContent.toLowerCase();
                if (subjectName.includes(searchTerm)) {
                    option.classList.remove('hidden');
                } else {
                    option.classList.add('hidden');
                }
            });
        });
    }
    
    // Handle checkbox changes and update selected subjects display
    function updateSelectedSubjects() {
        const selectedSubjects = [];
        
        subjectCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                const label = checkbox.nextElementSibling;
                const subjectName = label.textContent.trim();
                selectedSubjects.push({
                    id: checkbox.value,
                    name: subjectName
                });
            }
        });
        
        // Update the selected subjects display
        if (selectedSubjects.length > 0) {
            selectedSubjectsContainer.innerHTML = '';
            selectedSubjects.forEach(subject => {
                const tag = document.createElement('span');
                tag.className = 'selected-subject-tag';
                tag.innerHTML = `
                    ${subject.name}
                    <span class="remove-subject" onclick="removeSubject(${subject.id})">
                        <i class="fas fa-times"></i>
                    </span>
                `;
                selectedSubjectsContainer.appendChild(tag);
            });
        } else {
            selectedSubjectsContainer.innerHTML = '<small class="text-muted">Selected subjects will appear here</small>';
        }
    }
    
    // Remove subject function (global scope)
    window.removeSubject = function(subjectId) {
        const checkbox = document.querySelector(`input[name="specializations[]"][value="${subjectId}"]`);
        if (checkbox) {
            checkbox.checked = false;
            updateSelectedSubjects();
        }
    };
    
    // Add event listeners to checkboxes
    subjectCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedSubjects);
    });
    
    // Initialize selected subjects display
    updateSelectedSubjects();
    
    // Add click event to subject options for better UX
    subjectOptions.forEach(option => {
        option.addEventListener('click', function(e) {
            // Don't trigger if clicking on the checkbox directly
            if (e.target.type !== 'checkbox') {
                const checkbox = this.querySelector('input[type="checkbox"]');
                checkbox.checked = !checkbox.checked;
                updateSelectedSubjects();
            }
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 