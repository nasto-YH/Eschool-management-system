<?php
$page_title = "Exams Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = trim($_POST['title']);
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $class_id = $_POST['class_id'];
                $salle_id = $_POST['salle_id'];
                $exam_type_id = $_POST['exam_type_id'];
                $academic_session_id = $_POST['academic_session_id'];
                $academic_subsession_id = $_POST['academic_subsession_id'];
                $exam_date = $_POST['exam_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $total_marks = $_POST['total_marks'];
                $passing_marks = $_POST['passing_marks'];
                $instructions = trim($_POST['instructions']);
                
                $stmt = $pdo->prepare("
                    INSERT INTO exam_schedules (title, subject_id, teacher_id, class_id, salle_id, exam_type_id, academic_session_id, academic_subsession_id, exam_date, start_time, end_time, total_marks, passing_marks, instructions) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$title, $subject_id, $teacher_id, $class_id, $salle_id, $exam_type_id, $academic_session_id, $academic_subsession_id, $exam_date, $start_time, $end_time, $total_marks, $passing_marks, $instructions])) {
                    $success_message = "Exam scheduled successfully!";
                } else {
                    $error_message = "Error scheduling exam.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $title = trim($_POST['title']);
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $class_id = $_POST['class_id'];
                $salle_id = $_POST['salle_id'];
                $exam_type_id = $_POST['exam_type_id'];
                $academic_session_id = $_POST['academic_session_id'];
                $academic_subsession_id = $_POST['academic_subsession_id'];
                $exam_date = $_POST['exam_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $total_marks = $_POST['total_marks'];
                $passing_marks = $_POST['passing_marks'];
                $instructions = trim($_POST['instructions']);
                
                $stmt = $pdo->prepare("
                    UPDATE exam_schedules 
                    SET title = ?, subject_id = ?, teacher_id = ?, class_id = ?, salle_id = ?, exam_type_id = ?, academic_session_id = ?, academic_subsession_id = ?, exam_date = ?, start_time = ?, end_time = ?, total_marks = ?, passing_marks = ?, instructions = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$title, $subject_id, $teacher_id, $class_id, $salle_id, $exam_type_id, $academic_session_id, $academic_subsession_id, $exam_date, $start_time, $end_time, $total_marks, $passing_marks, $instructions, $id])) {
                    $success_message = "Exam updated successfully!";
                } else {
                    $error_message = "Error updating exam.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM exam_schedules WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Exam deleted successfully!";
    } else {
        $error_message = "Error deleting exam.";
    }
}

// Get exam for editing
$edit_exam = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM exam_schedules WHERE id = ?");
    $stmt->execute([$id]);
    $edit_exam = $stmt->fetch();
}

// Get all exams with details
$stmt = $pdo->prepare("
    SELECT es.*, s.name as subject_name, c.name as class_name, 
           sal.name as salle_name, et.name as exam_type_name,
           acs.name as session_name, acss.name as subsession_name,
           t.id as teacher_id, CONCAT(u.first_name, ' ', u.last_name) as teacher_name
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN classes c ON es.class_id = c.id
    JOIN salles sal ON es.salle_id = sal.id
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN academic_sessions acs ON es.academic_session_id = acs.id
    JOIN academic_subsessions acss ON es.academic_subsession_id = acss.id
    JOIN teachers t ON es.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    ORDER BY es.exam_date DESC, es.start_time
");
$stmt->execute();
$exams = $stmt->fetchAll();

// Get data for dropdowns
$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();

$classes = [];

$stmt = $pdo->prepare("SELECT id, name FROM salles WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$salles = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM exam_types ORDER BY name");
$stmt->execute();
$exam_types = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$academic_sessions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM academic_subsessions ORDER BY start_date DESC");
$stmt->execute();
$academic_subsessions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.is_active = 1 ORDER BY u.first_name, u.last_name");
$stmt->execute();
$teachers = $stmt->fetchAll();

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

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Exams Management</h2>
    <a href="exam_types.php" class="btn btn-outline-info">
        <i class="fas fa-cog"></i> Manage Types
    </a>
</div>
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_exam ? 'Edit Exam' : 'Schedule New Exam'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_exam ? 'edit' : 'add'; ?>">
                    <?php if ($edit_exam): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_exam['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Exam Title</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo $edit_exam ? htmlspecialchars($edit_exam['title']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-control" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['subject_id'] == $subject['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="teacher_id" class="form-label">Teacher</label>
                        <select class="form-control" id="teacher_id" name="teacher_id" required>
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>" <?php echo ($edit_exam && isset($edit_exam['teacher_id']) && $edit_exam['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="salle_id" class="form-label">Salle</label>
                        <select class="form-control" id="salle_id" name="salle_id" required>
                            <option value="">Select Salle</option>
                            <?php foreach ($salles as $salle): ?>
                                <option value="<?php echo $salle['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['salle_id'] == $salle['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($salle['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exam_type_id" class="form-label">Exam Type</label>
                        <select class="form-control" id="exam_type_id" name="exam_type_id" required>
                            <option value="">Select Exam Type</option>
                            <?php foreach ($exam_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['exam_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="academic_session_id" class="form-label">Academic Session</label>
                        <select class="form-control" id="academic_session_id" name="academic_session_id" required>
                            <option value="">Select Session</option>
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['academic_session_id'] == $session['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="academic_subsession_id" class="form-label">Academic Sub-session</label>
                        <select class="form-control" id="academic_subsession_id" name="academic_subsession_id" required>
                            <option value="">Select Sub-session</option>
                            <?php foreach ($academic_subsessions as $subsession): ?>
                                <option value="<?php echo $subsession['id']; ?>" 
                                        <?php echo ($edit_exam && $edit_exam['academic_subsession_id'] == $subsession['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subsession['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exam_date" class="form-label">Exam Date</label>
                        <input type="date" class="form-control" id="exam_date" name="exam_date" 
                               value="<?php echo $edit_exam ? $edit_exam['exam_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="time" class="form-control" id="start_time" name="start_time" 
                                       value="<?php echo $edit_exam ? $edit_exam['start_time'] : ''; ?>" 
                                       required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="time" class="form-control" id="end_time" name="end_time" 
                                       value="<?php echo $edit_exam ? $edit_exam['end_time'] : ''; ?>" 
                                       required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="total_marks" class="form-label">Total Marks</label>
                                <input type="number" class="form-control" id="total_marks" name="total_marks" 
                                       value="<?php echo $edit_exam ? $edit_exam['total_marks'] : '20'; ?>" 
                                       min="1" max="1000" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="passing_marks" class="form-label">Passing Marks</label>
                                <input type="number" class="form-control" id="passing_marks" name="passing_marks" 
                                       value="<?php echo $edit_exam ? $edit_exam['passing_marks'] : '1ث0'; ?>" 
                                       min="1" max="1000" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instructions" class="form-label">Instructions</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="3"><?php echo $edit_exam ? htmlspecialchars($edit_exam['instructions']) : ''; ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_exam ? 'Update Exam' : 'Schedule Exam'; ?>
                        </button>
                        <?php if ($edit_exam): ?>
                            <a href="exams.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Exam Schedule</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Subject</th>
                                <th>Class</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Salle</th>
                                <th>Marks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exams as $exam): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($exam['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($exam['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($exam['class_name']); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></td>
                                    <td><?php echo $exam['start_time'] . ' - ' . $exam['end_time']; ?></td>
                                    <td><?php echo htmlspecialchars($exam['salle_name']); ?></td>
                                    <td><?php echo $exam['total_marks']; ?> (<?php echo $exam['passing_marks']; ?> pass)</td>
                                    <td>
                                        <a href="?edit=<?php echo $exam['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="exam_grades.php?exam_id=<?php echo $exam['id']; ?>" 
                                           class="btn btn-sm btn-outline-success" title="Manage Grades">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $exam['id']; ?>', 'Are you sure you want to delete this exam? This will also delete all associated grades.')" 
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
    const subjectSelect = document.getElementById('subject_id');
    const teacherSelect = document.getElementById('teacher_id');
    const classSelect = document.getElementById('class_id');

    // Helper to enable/disable
    function setEnabled(select, enabled) {
        select.disabled = !enabled;
    }

    // Fetch teachers for selected subject
    function fetchTeachers() {
        const subjectId = subjectSelect.value;
        teacherSelect.innerHTML = '<option value="">Loading...</option>';
        setEnabled(teacherSelect, false);
        setEnabled(classSelect, false);
        classSelect.innerHTML = '<option value="">Select Class</option>';
        if (subjectId) {
            fetch('api/schedule_actions.php?action=get_teachers_by_subject&subject_id=' + encodeURIComponent(subjectId), {
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
                if (data.success && Array.isArray(data.teachers)) {
                    data.teachers.forEach(function(teacher) {
                        const option = document.createElement('option');
                        option.value = teacher.id;
                        option.textContent = teacher.name;
                        teacherSelect.appendChild(option);
                    });
                    setEnabled(teacherSelect, true);
                } else {
                    teacherSelect.innerHTML = '<option value="">No teachers for this subject</option>';
                }
            })
            .catch(() => {
                teacherSelect.innerHTML = '<option value="">Error loading teachers</option>';
            });
        } else {
            teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
        }
    }

    // Fetch classes for selected teacher and subject
    function fetchClasses() {
        const teacherId = teacherSelect.value;
        const subjectId = subjectSelect.value;
        classSelect.innerHTML = '<option value="">Loading...</option>';
        setEnabled(classSelect, false);
        if (teacherId && subjectId) {
            let url = 'api/schedule_actions.php?action=get_classes_by_teacher&teacher_id=' + encodeURIComponent(teacherId);
            if(subjectId) url += '&subject_id=' + encodeURIComponent(subjectId);
            fetch(url, { credentials: 'same-origin' })
                .then(response => response.json())
                .then(data => {
                    classSelect.innerHTML = '<option value="">Select Class</option>';
                    if (data.success && Array.isArray(data.classes)) {
                        data.classes.forEach(function(cls) {
                            const option = document.createElement('option');
                            option.value = cls.id;
                            option.textContent = cls.name;
                            classSelect.appendChild(option);
                        });
                        setEnabled(classSelect, true);
                    } else {
                        classSelect.innerHTML = '<option value="">No classes found</option>';
                    }
                })
                .catch(() => {
                    classSelect.innerHTML = '<option value="">Error loading classes</option>';
                });
        } else {
            classSelect.innerHTML = '<option value="">Select Class</option>';
        }
    }

    // Initial state: disable teacher and class selects
    setEnabled(teacherSelect, false);
    setEnabled(classSelect, false);

    // Event listeners
    subjectSelect.addEventListener('change', function() {
        fetchTeachers();
    });
    teacherSelect.addEventListener('change', function() {
        fetchClasses();
    });

    // If editing, pre-populate and enable as needed
    if (subjectSelect.value) {
        fetchTeachers();
        // If editing and teacher is set, enable teacher select and fetch classes
        if (teacherSelect.value) {
            setEnabled(teacherSelect, true);
            fetchClasses();
            // If editing and class is set, enable class select
            if (classSelect.value) {
                setEnabled(classSelect, true);
            }
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 