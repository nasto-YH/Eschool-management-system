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

// Get class for editing
$edit_class = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$id]);
    $edit_class = $stmt->fetch();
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
// عند التعديل: جلب المواد والمعلمين المرتبطين مسبقًا
$selected_subjects = [];
$selected_subject_teachers = [];
if ($edit_class) {
    $stmt = $pdo->prepare("SELECT subject_id FROM class_subjects WHERE class_id = ?");
    $stmt->execute([$edit_class['id']]);
    $selected_subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($selected_subjects as $sid) {
        $stmt2 = $pdo->prepare("SELECT teacher_id FROM teacher_classes WHERE class_id = ? AND subject_id = ?");
        $stmt2->execute([$edit_class['id'], $sid]);
        $selected_subject_teachers[$sid] = $stmt2->fetchAll(PDO::FETCH_COLUMN);
    }
}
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
                    <?php echo $edit_class ? 'Edit Class' : 'Add New Class'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_class ? 'edit' : 'add'; ?>">
                    <?php if ($edit_class): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_class['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Class Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_class ? htmlspecialchars($edit_class['name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_class ? htmlspecialchars($edit_class['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" 
                               value="<?php echo $edit_class ? $edit_class['capacity'] : 30; ?>" 
                               min="1" max="100" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_class && $edit_class['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Class
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Assign Subjects & Teachers</label>
                        <div class="subject-selection-container">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control" id="subject_search" placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container" id="subject_options">
                                <?php foreach ($subjects as $subject): ?>
                                <div class="subject-card mb-3 p-3 border rounded <?php echo in_array($subject['id'], $selected_subjects) ? 'selected' : ''; ?>" data-subject-id="<?php echo $subject['id']; ?>">
                                    <div class="d-flex align-items-center">
                                        <input class="form-check-input subject-checkbox me-2" type="checkbox" name="subjects[]" value="<?php echo $subject['id']; ?>" id="subject_<?php echo $subject['id']; ?>" <?php echo in_array($subject['id'], $selected_subjects) ? 'checked' : ''; ?>>
                                        <label class="form-label fw-bold mb-0" for="subject_<?php echo $subject['id']; ?>">
                                            <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($subject['name']); ?>
                                        </label>
                                        <span class="badge bg-primary ms-auto" id="teacher_count_<?php echo $subject['id']; ?>">
                                            <?php echo isset($selected_subject_teachers[$subject['id']]) ? count($selected_subject_teachers[$subject['id']]) : 0; ?>
                                        </span>
                                    </div>
                                    <div class="teacher-select mt-2" style="display:<?php echo in_array($subject['id'], $selected_subjects) ? 'block' : 'none'; ?>;">
                                        <label class="form-label small">Assign Teacher(s) for this subject:</label>
                                        <div class="row g-2">
                                        <?php foreach ($subject_teachers[$subject['id']] as $teacher): ?>
                                            <div class="col-6">
                                                <div class="form-check">
                                                    <input class="form-check-input teacher-checkbox" type="checkbox" name="subject_teachers[<?php echo $subject['id']; ?>][]" value="<?php echo $teacher['id']; ?>" id="teacher_<?php echo $subject['id'].'_'.$teacher['id']; ?>" <?php echo (isset($selected_subject_teachers[$subject['id']]) && in_array($teacher['id'], $selected_subject_teachers[$subject['id']])) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="teacher_<?php echo $subject['id'].'_'.$teacher['id']; ?>">
                                                        <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($teacher['name']); ?>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        </div>
                                        <?php if (count($subject_teachers[$subject['id']]) > 1): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2 select-all-teachers">Select All</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <small class="form-text text-muted">Search and select subjects, then assign teachers for each subject.</small>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_class ? 'Update Class' : 'Add Class'; ?>
                        </button>
                        <?php if ($edit_class): ?>
                            <a href="classes.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Classes List</h5>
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($class['name']); ?></td>
                                    <td><?php echo htmlspecialchars($class['description']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $class['student_count']; ?></span>
                                    </td>
                                    <td><?php echo $class['capacity']; ?></td>
                                    <td>
                                        <?php if ($class['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="class_subjects.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Subjects">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <a href="class_schedule.php?class_id=<?php echo $class['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning" title="View Schedule">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $class['id']; ?>', 'Are you sure you want to delete this class? This will also affect students assigned to this class.')" 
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

<style>
.subject-card { border: 1px solid #e0e0e0; border-radius: 8px; background: #fafbfc; transition: box-shadow 0.2s; }
.subject-card.selected { box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-color: #007bff; }
.teacher-select { background: #f5f7fa; border-radius: 6px; padding: 8px 12px; margin-top: 8px; }
.subject-card .badge { font-size: 0.9em; }
.subject-card .form-label { cursor: pointer; }
</style>
<script>
const subjectSearch = document.getElementById('subject_search');
const subjectOptions = document.getElementById('subject_options');
subjectSearch.addEventListener('input', function() {
    const val = this.value.toLowerCase();
    subjectOptions.querySelectorAll('.subject-card').forEach(opt => {
        const label = opt.querySelector('label').textContent.toLowerCase();
        opt.style.display = label.includes(val) ? '' : 'none';
    });
});
subjectOptions.querySelectorAll('.subject-checkbox').forEach(cb => {
    cb.addEventListener('change', function() {
        const card = this.closest('.subject-card');
        const teacherSel = card.querySelector('.teacher-select');
        if (this.checked) {
            card.classList.add('selected');
            teacherSel.style.display = 'block';
        } else {
            card.classList.remove('selected');
            teacherSel.style.display = 'none';
            // إزالة اختيار المعلمين إذا ألغيت المادة
            teacherSel.querySelectorAll('input[type=checkbox]').forEach(tcb => tcb.checked = false);
            card.querySelector('.badge').textContent = '0';
        }
    });
});
// تحديث عدد المعلمين المختارين
subjectOptions.querySelectorAll('.teacher-select').forEach(sel => {
    sel.querySelectorAll('.teacher-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            const card = sel.closest('.subject-card');
            const count = sel.querySelectorAll('.teacher-checkbox:checked').length;
            card.querySelector('.badge').textContent = count;
        });
    });
});
// زر تحديد الكل للمعلمين
subjectOptions.querySelectorAll('.select-all-teachers').forEach(btn => {
    btn.addEventListener('click', function() {
        const sel = btn.closest('.teacher-select');
        sel.querySelectorAll('.teacher-checkbox').forEach(cb => { cb.checked = true; });
        const card = btn.closest('.subject-card');
        card.querySelector('.badge').textContent = sel.querySelectorAll('.teacher-checkbox').length;
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 