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

$page_title = "Classes Management";
require_once 'includes/header.php';

// جلب السنة الأكاديمية النشطة
$active_session_id = $pdo->query("SELECT id FROM academic_sessions WHERE is_active = 1 ORDER BY start_date DESC LIMIT 1")->fetchColumn();
if (!$active_session_id) {
    die('<div class="alert alert-danger">No active academic session found. Please add or activate an academic session first.</div>');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
                $subject_teachers = isset($_POST['subject_teachers']) ? $_POST['subject_teachers'] : [];
                $stmt = $pdo->prepare("INSERT INTO classes (name, description, capacity, is_active) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $description, $capacity, $is_active])) {
                    $class_id = $pdo->lastInsertId();
                    // ربط المواد
                    if (!empty($subjects)) {
                        $stmt2 = $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                        foreach ($subjects as $sid) {
                            $stmt2->execute([$class_id, $sid]);
                            // ربط المعلمين لكل مادة
                            if (!empty($subject_teachers[$sid])) {
                                $stmt3 = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) VALUES (?, ?, ?, ?)");
                                foreach ($subject_teachers[$sid] as $tid) {
                                    $stmt3->execute([$tid, $class_id, $sid, $active_session_id]);
                                }
                            }
                        }
                    }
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
                $subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
                $subject_teachers = isset($_POST['subject_teachers']) ? $_POST['subject_teachers'] : [];
                $stmt = $pdo->prepare("UPDATE classes SET name = ?, description = ?, capacity = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $description, $capacity, $is_active, $id])) {
                    // حذف الربط القديم
                    $pdo->prepare("DELETE FROM class_subjects WHERE class_id = ?")->execute([$id]);
                    $pdo->prepare("DELETE FROM teacher_classes WHERE class_id = ?")->execute([$id]);
                    // ربط المواد والمعلمين الجدد
                    if (!empty($subjects)) {
                        $stmt2 = $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                        foreach ($subjects as $sid) {
                            $stmt2->execute([$id, $sid]);
                            if (!empty($subject_teachers[$sid])) {
                                $stmt3 = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) VALUES (?, ?, ?, ?)");
                                foreach ($subject_teachers[$sid] as $tid) {
                                    $stmt3->execute([$tid, $id, $sid, $active_session_id]);
                                }
                            }
                        }
                    }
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

// جلب قائمة المعلمين
$teachers = $pdo->query("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.is_active = 1 ORDER BY u.first_name, u.last_name")->fetchAll();

// جلب المواد
$subjects = $pdo->query("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name")->fetchAll();
// جلب معلمي كل مادة
$subject_teachers = [];
foreach ($subjects as $subj) {
    $stmt = $pdo->prepare("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teacher_subjects ts JOIN teachers t ON ts.teacher_id = t.id JOIN users u ON t.user_id = u.id WHERE ts.subject_id = ? AND t.is_active = 1 ORDER BY u.first_name, u.last_name");
    $stmt->execute([$subj['id']]);
    $subject_teachers[$subj['id']] = $stmt->fetchAll();
}

// Prepare selected subjects and teachers for each class to be passed to JavaScript
$selected_subjects_for_class = [];
$selected_subject_teachers_for_class = [];

foreach ($classes as $class) {
    $stmt_subjects = $pdo->prepare("SELECT subject_id FROM class_subjects WHERE class_id = ?");
    $stmt_subjects->execute([$class['id']]);
    $selected_subjects_for_class[$class['id']] = $stmt_subjects->fetchAll(PDO::FETCH_COLUMN);

    $selected_subject_teachers_for_class[$class['id']] = [];
    foreach ($selected_subjects_for_class[$class['id']] as $sid) {
        $stmt_teachers = $pdo->prepare("SELECT teacher_id FROM teacher_classes WHERE class_id = ? AND subject_id = ?");
        $stmt_teachers->execute([$class['id'], $sid]);
        $selected_subject_teachers_for_class[$class['id']][$sid] = $stmt_teachers->fetchAll(PDO::FETCH_COLUMN);
    }
}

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
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#classModal" id="addNewClassBtn">
            <i class="fas fa-plus me-2"></i>Add New Class
        </button>
    </div>
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chalkboard me-2"></i>Classes List</h5>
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
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($class['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($class['description']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><i class="fas fa-user-graduate me-1"></i><?php echo $class['student_count']; ?></span>
                                    </td>
                                    <td><?php echo $class['capacity']; ?></td>
                                    <td>
                                        <?php if ($class['is_active']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-minus-circle me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary edit-class-btn me-1" 
                                                data-id="<?php echo $class['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($class['name']); ?>"
                                                data-description="<?php echo htmlspecialchars($class['description']); ?>"
                                                data-capacity="<?php echo $class['capacity']; ?>"
                                                data-is_active="<?php echo $class['is_active']; ?>"
                                                data-selected_subjects="<?php echo htmlspecialchars(json_encode($selected_subjects_for_class[$class['id']] ?? [])); ?>"
                                                data-selected_subject_teachers="<?php echo htmlspecialchars(json_encode($selected_subject_teachers_for_class[$class['id']] ?? [])); ?>"
                                                title="Edit Class">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete('?delete=<?php echo $class['id']; ?>', 'Are you sure you want to delete this class? This will also affect students assigned to this class.')" 
                                                class="btn btn-sm btn-danger" title="Delete Class">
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

<!-- Class Modal -->
<div class="modal fade" id="classModal" tabindex="-1" aria-labelledby="classModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="classModalLabel"><i class="fas fa-plus me-2"></i>Add New Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="classForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="classId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm">Class Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label form-label-sm">Description</label>
                        <textarea class="form-control form-control-sm" id="description" name="description" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label form-label-sm">Capacity</label>
                        <input type="number" class="form-control form-control-sm" id="capacity" name="capacity" min="1" max="100" value="30" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label" for="is_active">
                                Active Class
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label form-label-sm">Assign Subjects & Teachers</label>
                        <div class="subject-selection-container p-2 border rounded" style="background-color: var(--background-light);">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control form-control-sm" id="subject_search" placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container overflow-auto" id="subject_options" style="max-height: 200px; /* Reduced max height */">
                                <?php foreach ($subjects as $subject): ?>
                                <div class="subject-card mb-1 p-2 border rounded" data-subject-id="<?php echo $subject['id']; ?>">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input subject-checkbox me-2" type="checkbox" name="subjects[]" value="<?php echo $subject['id']; ?>" id="subject_<?php echo $subject['id']; ?>">
                                        <label class="form-label form-label-sm fw-bold mb-0" for="subject_<?php echo $subject['id']; ?>">
                                            <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($subject['name']); ?>
                                        </label>
                                        <span class="badge bg-primary ms-auto" id="teacher_count_<?php echo $subject['id']; ?>">0</span>
                                    </div>
                                    <div class="teacher-select mt-1 p-2 rounded" style="display:none; background-color: var(--background-card);">
                                        <label class="form-label small">Assign Teacher(s) for this subject:</label>
                                        <div class="row g-1">
                                        <?php foreach ($subject_teachers[$subject['id']] as $teacher): ?>
                                            <div class="col-6">
                                                <div class="form-check form-check-sm">
                                                    <input class="form-check-input teacher-checkbox" type="checkbox" name="subject_teachers[<?php echo $subject['id']; ?>][]" value="<?php echo $teacher['id']; ?>" id="teacher_<?php echo $subject['id'].'_'.$teacher['id']; ?>">
                                                    <label class="form-check-label form-label-sm" for="teacher_<?php echo $subject['id'].'_'.$teacher['id']; ?>">
                                                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($teacher['name']); ?>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        </div>
                                        <?php if (count($subject_teachers[$subject['id']]) > 1): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2 select-all-teachers"><i class="fas fa-check-double me-1"></i>Select All</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <small class="form-text text-muted">Search and select subjects, then assign teachers for each subject.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitClassModalBtn"><i class="fas fa-save me-2"></i>Add Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.subject-selection-container { padding: 0.8rem; } /* Slightly reduced padding */
.subject-card { 
    border: 1px solid var(--border-color); 
    border-radius: var(--border-radius-sm); 
    background: var(--background-card); 
    transition: box-shadow 0.2s, border-color 0.2s;
}
.subject-card.selected { 
    box-shadow: var(--shadow-light); 
    border-color: var(--primary-color); 
    background-color: var(--background-light);
}
.teacher-select { 
    background: var(--background-light); 
    border-radius: var(--border-radius-sm); 
    padding: 0.4rem 0.6rem; /* Further reduced padding */ 
    margin-top: 0.4rem; /* Further reduced margin */ 
}
.subject-card .badge { 
    font-size: 0.65em; /* Even smaller badge font */ 
    padding: 0.2em 0.5em; /* Further reduced padding */
}
.subject-card .form-label { cursor: pointer; margin-bottom: 0; font-size: 0.8rem; } /* Smaller label font */
.subject-options-container { border: 1px solid var(--border-color); border-radius: var(--border-radius-sm); }
.form-check-sm .form-check-input { width: 1em; height: 1em; margin-top: 0.1em; } /* Even smaller checkboxes */
.form-check-sm .form-check-label { font-size: 0.8rem; } /* Even smaller checkbox label font */
</style>
<script>
// Pass PHP data to JavaScript for modal
const allSubjects = <?php echo json_encode($subjects); ?>;
const allSubjectTeachers = <?php echo json_encode($subject_teachers); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const classModal = new bootstrap.Modal(document.getElementById('classModal'));
    const classForm = document.getElementById('classForm');
    const modalTitle = document.getElementById('classModalLabel');
    const formAction = document.getElementById('formAction');
    const classId = document.getElementById('classId');
    const nameInput = document.querySelector('#classModal #name');
    const descriptionInput = document.querySelector('#classModal #description');
    const capacityInput = document.querySelector('#classModal #capacity');
    const isActiveInput = document.querySelector('#classModal #is_active');
    const submitModalBtn = document.getElementById('submitClassModalBtn');
    const subjectSearch = document.getElementById('subject_search');
    const subjectOptionsContainer = document.getElementById('subject_options');

    // Function to reset the form and clear dynamic content
    function resetForm() {
        classForm.reset();
        formAction.value = 'add';
        classId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Class';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Class';
        isActiveInput.checked = true; // Default to active for new class
        subjectSearch.value = '';

        // Reset subject and teacher selections
        subjectOptionsContainer.querySelectorAll('.subject-card').forEach(card => {
            card.classList.remove('selected');
            card.querySelector('.subject-checkbox').checked = false;
            card.querySelector('.teacher-select').style.display = 'none';
            card.querySelectorAll('.teacher-checkbox').forEach(tcb => tcb.checked = false);
            card.querySelector('.badge').textContent = '0';
            card.style.display = ''; // Show all subjects
        });
    }

    // Populate subject options and attach event listeners dynamically
    function populateSubjectOptions(selectedSubjects = [], selectedSubjectTeachers = {}) {
        subjectOptionsContainer.innerHTML = ''; // Clear existing content
        allSubjects.forEach(subject => {
            const isSelected = selectedSubjects.includes(subject.id.toString());
            let teacherHtml = '';
            if (allSubjectTeachers[subject.id] && allSubjectTeachers[subject.id].length > 0) {
                allSubjectTeachers[subject.id].forEach(teacher => {
                    const isTeacherSelected = isSelected && selectedSubjectTeachers[subject.id] && selectedSubjectTeachers[subject.id].includes(teacher.id.toString());
                    teacherHtml += `
                        <div class="col-6">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input teacher-checkbox" type="checkbox" name="subject_teachers[${subject.id}][]" value="${teacher.id}" id="teacher_${subject.id}_${teacher.id}" ${isTeacherSelected ? 'checked' : ''}>
                                <label class="form-check-label form-label-sm" for="teacher_${subject.id}_${teacher.id}">
                                    <i class="fas fa-user me-1"></i> ${teacher.name}
                                </label>
                            </div>
                        </div>
                    `;
                });
                if (allSubjectTeachers[subject.id].length > 1) {
                    teacherHtml += `<button type="button" class="btn btn-sm btn-outline-secondary mt-2 select-all-teachers"><i class="fas fa-check-double me-1"></i>Select All</button>`;
                }
            } else {
                 teacherHtml = '<p class="text-muted small mb-0">No teachers available for this subject.</p>';
            }

            const teacherCount = isSelected && selectedSubjectTeachers[subject.id] ? selectedSubjectTeachers[subject.id].length : 0;

            const subjectCardHtml = `
                <div class="subject-card mb-1 p-2 border rounded ${isSelected ? 'selected' : ''}" data-subject-id="${subject.id}">
                    <div class="d-flex align-items-center">
                        <input class="form-check-input subject-checkbox me-2" type="checkbox" name="subjects[]" value="${subject.id}" id="subject_${subject.id}" ${isSelected ? 'checked' : ''}>
                        <label class="form-label form-label-sm fw-bold mb-0" for="subject_${subject.id}">
                            <i class="fas fa-book me-2"></i>${subject.name}
                        </label>
                        <span class="badge bg-primary ms-auto" id="teacher_count_${subject.id}">${teacherCount}</span>
                    </div>
                    <div class="teacher-select mt-1 p-2 rounded" style="display:${isSelected ? 'block' : 'none'}; background-color: var(--background-card);">
                        <label class="form-label small">Assign Teacher(s) for this subject:</label>
                        <div class="row g-1">
                            ${teacherHtml}
                        </div>
                    </div>
                </div>
            `;
            subjectOptionsContainer.insertAdjacentHTML('beforeend', subjectCardHtml);
        });
        attachSubjectEventListeners();
    }

    // Attach event listeners for subject/teacher checkboxes and select all buttons
    function attachSubjectEventListeners() {
        subjectOptionsContainer.querySelectorAll('.subject-checkbox').forEach(cb => {
            cb.addEventListener('change', function() {
                const card = this.closest('.subject-card');
                const teacherSel = card.querySelector('.teacher-select');
                if (this.checked) {
                    card.classList.add('selected');
                    teacherSel.style.display = 'block';
                } else {
                    card.classList.remove('selected');
                    teacherSel.style.display = 'none';
                    teacherSel.querySelectorAll('input[type=checkbox]').forEach(tcb => tcb.checked = false);
                    card.querySelector('.badge').textContent = '0';
                }
            });
        });

        subjectOptionsContainer.querySelectorAll('.teacher-select').forEach(sel => {
            sel.querySelectorAll('.teacher-checkbox').forEach(cb => {
                cb.addEventListener('change', function() {
                    const card = sel.closest('.subject-card');
                    const count = sel.querySelectorAll('.teacher-checkbox:checked').length;
                    card.querySelector('.badge').textContent = count;
                });
            });

            sel.querySelectorAll('.select-all-teachers').forEach(btn => {
                btn.addEventListener('click', function() {
                    const teacherCheckboxes = sel.querySelectorAll('.teacher-checkbox');
                    teacherCheckboxes.forEach(cb => { cb.checked = true; });
                    const card = btn.closest('.subject-card');
                    card.querySelector('.badge').textContent = teacherCheckboxes.length;
                });
            });
        });
    }

    // Initial population for add mode
    populateSubjectOptions();

    // Open modal for adding new class
    document.getElementById('addNewClassBtn').addEventListener('click', function() {
        resetForm();
        populateSubjectOptions(); // Re-populate to ensure fresh state
    });

    // Open modal for editing class
    document.querySelectorAll('.edit-class-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); 
            
            const data = this.dataset;
            formAction.value = 'edit';
            classId.value = data.id;
            nameInput.value = data.name;
            descriptionInput.value = data.description;
            capacityInput.value = data.capacity;
            isActiveInput.checked = data.is_active == '1';

            const selectedSubjects = JSON.parse(data.selected_subjects);
            const selectedSubjectTeachers = JSON.parse(data.selected_subject_teachers);
            populateSubjectOptions(selectedSubjects, selectedSubjectTeachers); // Populate with selected data

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Class';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Class';

            classModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('classModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 