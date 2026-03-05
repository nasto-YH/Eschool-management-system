<?php
$page_title = "Exams Management";
require_once 'includes/header.php';

// Handle exam types operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['exam_type_action'])) {
    switch ($_POST['exam_type_action']) {
        case 'add_type':
            $name = trim($_POST['type_name']);
            if ($name) {
                $stmt = $pdo->prepare("INSERT INTO exam_types (name) VALUES (?)");
                if ($stmt->execute([$name])) {
                    $success_message = "Exam type added successfully!";
                } else {
                    $error_message = "Error adding exam type.";
                }
            }
            break;
            
        case 'edit_type':
            $id = intval($_POST['type_id']);
            $name = trim($_POST['type_name']);
            if ($id && $name) {
                $stmt = $pdo->prepare("UPDATE exam_types SET name = ? WHERE id = ?");
                if ($stmt->execute([$name, $id])) {
                    $success_message = "Exam type updated successfully!";
                } else {
                    $error_message = "Error updating exam type.";
                }
            }
            break;
            
        case 'delete_type':
            $id = intval($_POST['type_id']);
            if ($id) {
                // Check if exam type is being used
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM exam_schedules WHERE exam_type_id = ?");
                $stmt->execute([$id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Cannot delete exam type - it is being used by existing exams.";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM exam_types WHERE id = ?");
                    if ($stmt->execute([$id])) {
                        $success_message = "Exam type deleted successfully!";
                    } else {
                        $error_message = "Error deleting exam type.";
                    }
                }
            }
            break;
    }
}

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
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-calendar-alt me-2 text-primary"></i>Exams Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-secondary btn-lg-md" data-bs-toggle="modal" data-bs-target="#examTypesModal">
                    <i class="fas fa-tags me-2"></i>
                    <span class="d-none d-sm-inline">Manage Exam Types</span>
                    <span class="d-sm-none">Exam Types</span>
        </button>
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#examModal" id="addNewExamBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Schedule New Exam</span>
                    <span class="d-sm-none">Schedule Exam</span>
        </button>
    </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Exam Schedule</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Title</th>
                                <th class="px-3 d-none d-sm-table-cell">Subject</th>
                                <th class="px-3 d-none d-md-table-cell">Class</th>
                                <th class="px-3 d-none d-sm-table-cell">Type</th>
                                <th class="px-3 d-none d-md-table-cell">Date</th>
                                <th class="px-3 d-none d-lg-table-cell">Time</th>
                                <th class="px-3 d-none d-lg-table-cell">Room</th>
                                <th class="px-3 d-none d-sm-table-cell">Marks</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exams as $exam): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($exam['title']); ?></strong>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($exam['subject_name']); ?>
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($exam['class_name']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($exam['subject_name']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($exam['class_name']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <span class="badge bg-info">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo $exam['start_time'] . ' - ' . $exam['end_time']; ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($exam['salle_name']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <span class="badge bg-warning">
                                            <i class="fas fa-star me-1"></i>
                                            <?php echo $exam['total_marks']; ?> (<?php echo $exam['passing_marks']; ?> pass)
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-exam-btn" 
                                                    data-id="<?php echo $exam['id']; ?>"
                                                    data-title="<?php echo htmlspecialchars($exam['title']); ?>"
                                                    data-subject_id="<?php echo $exam['subject_id']; ?>"
                                                    data-teacher_id="<?php echo $exam['teacher_id']; ?>"
                                                    data-class_id="<?php echo $exam['class_id']; ?>"
                                                    data-salle_id="<?php echo $exam['salle_id']; ?>"
                                                    data-exam_type_id="<?php echo $exam['exam_type_id']; ?>"
                                                    data-academic_session_id="<?php echo $exam['academic_session_id']; ?>"
                                                    data-academic_subsession_id="<?php echo $exam['academic_subsession_id']; ?>"
                                                    data-exam_date="<?php echo $exam['exam_date']; ?>"
                                                    data-start_time="<?php echo $exam['start_time']; ?>"
                                                    data-end_time="<?php echo $exam['end_time']; ?>"
                                                    data-total_marks="<?php echo $exam['total_marks']; ?>"
                                                    data-passing_marks="<?php echo htmlspecialchars($exam['passing_marks']); ?>"
                                                    data-instructions="<?php echo htmlspecialchars($exam['instructions']); ?>"
                                                    title="Edit Exam">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="exam_grades.php?exam_id=<?php echo $exam['id']; ?>" 
                                               class="btn btn-success" title="Manage Grades">
                                                <i class="fas fa-chart-line"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $exam['id']; ?>', 'Are you sure you want to delete this exam? This will also delete all associated grades.')" 
                                                    class="btn btn-danger" title="Delete Exam">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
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

<!-- Enhanced Responsive CSS for Mobile Experience -->
<style>
/* Mobile-First Responsive Utilities */
.fs-4 { font-size: 1.5rem !important; }
.fs-md-3 { font-size: 1.75rem !important; }
.fs-lg-2 { font-size: 2rem !important; }
.fs-6 { font-size: 0.875rem !important; }

/* Enhanced Table Responsiveness */
.table-responsive {
    border-radius: 0.375rem;
    overflow: hidden;
}

.table th, .table td {
    vertical-align: middle;
    border-top: none;
}

.table thead th {
    background-color: var(--background-light);
    border-bottom: 2px solid var(--border-color);
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.9rem;
}

.table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

/* Mobile Table Optimizations */
@media (max-width: 767.98px) {
    .table th, .table td {
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
    }
    
    .table thead th {
        font-size: 0.8rem;
        padding: 0.5rem;
    }
    
    /* Hide less important columns on mobile */
    .d-none.d-md-table-cell {
        display: none !important;
    }
    
    /* Show mobile-friendly content */
    .d-md-none {
        display: block !important;
    }
    
    /* Better mobile spacing */
    .card-header, .card-body {
        padding: 1rem !important;
    }
}

/* Extra Small Mobile Table Optimizations */
@media (max-width: 575.98px) {
    .d-none.d-sm-table-cell {
        display: none !important;
    }
    
    .d-sm-none {
        display: block !important;
    }
}

/* Large Mobile Table Optimizations */
@media (max-width: 991.98px) {
    .d-none.d-lg-table-cell {
        display: none !important;
    }
}

/* Enhanced Button Responsiveness */
.btn {
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Badge Responsiveness */
.badge {
    font-size: 0.7rem;
    padding: 0.35em 0.65em;
}

@media (max-width: 575.98px) {
    .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
}

/* Modal Responsiveness */
@media (max-width: 575.98px) {
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-body, .modal-footer {
        padding: 1rem !important;
    }
    
    .form-control-sm {
        font-size: 16px; /* Prevent zoom on iOS */
    }
}

/* Enhanced Card Styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    transition: all 0.2s ease;
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.card-header {
    background-color: var(--background-card);
    border-bottom: 1px solid var(--border-color);
    font-weight: 600;
}

/* Enhanced Typography */
.text-primary {
    color: var(--primary-color) !important;
}

.fw-bold {
    font-weight: 600 !important;
}

/* Responsive Spacing */
.g-3.g-md-4 {
    --bs-gutter-x: 1rem;
    --bs-gutter-y: 1rem;
}

@media (min-width: 768px) {
    .g-3.g-md-4 {
        --bs-gutter-x: 1.5rem;
        --bs-gutter-y: 1.5rem;
    }
}

/* Enhanced Shadows */
.shadow-sm {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
}

/* Responsive Padding */
.p-3.p-md-4 {
    padding: 1rem !important;
}

@media (min-width: 768px) {
    .p-3.p-md-4 {
        padding: 1.5rem !important;
    }
}

.p-0.p-md-3 {
    padding: 0 !important;
}

@media (min-width: 768px) {
    .p-0.p-md-3 {
        padding: 1rem !important;
    }
}

/* Enhanced Mobile Experience */
@media (max-width: 767.98px) {
    .card-header h5, .card-header h6 {
        font-size: 1rem !important;
    }
    
    .btn-sm {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
    
    .form-control-sm {
        font-size: 16px !important;
    }
    
    .modal-dialog {
        margin: 0.25rem;
    }
    
    /* Mobile form layout */
    .row.g-3 .col-12.col-md-6 {
        margin-bottom: 0.5rem;
    }
}

/* Enhanced Button Sizing */
.btn-lg-md { 
    padding: 0.75rem 1.5rem !important; 
    font-size: 1rem !important; 
}

@media (max-width: 575.98px) {
    .btn-lg-md {
        padding: 0.5rem 1rem !important;
        font-size: 0.875rem !important;
    }
}

/* Enhanced Form Layout for Mobile */
@media (max-width: 767.98px) {
    .modal-body .row.g-3 {
        margin-bottom: 0;
    }
    
    .modal-body .col-12.col-md-6 {
        margin-bottom: 0.5rem;
    }
}

/* Enhanced Action Buttons for Mobile */
@media (max-width: 575.98px) {
    .d-flex.justify-content-center.gap-1.flex-wrap {
        gap: 0.25rem !important;
    }
    
    .btn {
        padding: 0.375rem 0.5rem !important;
        font-size: 0.8rem !important;
    }
    
    .btn i {
        font-size: 0.8rem !important;
    }
}

/* Enhanced Exam Types Modal for Mobile */
@media (max-width: 767.98px) {
    .modal-body .row.g-3 .col-12.col-md-4,
    .modal-body .row.g-3 .col-12.col-md-8 {
        margin-bottom: 1rem;
    }
    
    .modal-body .card {
        margin-bottom: 0;
    }
}

/* Enhanced Table Content for Mobile */
@media (max-width: 767.98px) {
    .table td .d-flex.flex-column small {
        margin-top: 0.25rem;
        font-size: 0.75rem;
    }
    
    .table td .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
}

/* Enhanced Modal Headers for Mobile */
@media (max-width: 575.98px) {
    .modal-header h5, .modal-header h6 {
        font-size: 1rem !important;
    }
    
    .modal-header .btn-close {
        font-size: 0.8rem;
    }
}

/* Enhanced Form Controls for Mobile */
@media (max-width: 767.98px) {
    .form-control-sm {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
    
    .form-label-sm {
        font-size: 0.875rem !important;
        margin-bottom: 0.5rem !important;
    }
}

/* Enhanced Button Groups for Mobile */
@media (max-width: 575.98px) {
    .d-flex.flex-column.flex-sm-row.gap-2 {
        gap: 0.5rem !important;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 0.25rem;
    }
    
    @media (min-width: 576px) {
        .btn {
            width: auto;
            margin-bottom: 0;
        }
    }
}
</style>

<!-- Enhanced Responsive Exam Modal -->
<div class="modal fade" id="examModal" tabindex="-1" aria-labelledby="examModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="examModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Schedule New Exam</span>
                    <span class="d-sm-none">Schedule Exam</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="examForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="examId">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="title" class="form-label form-label-sm fw-bold">Exam Title</label>
                            <input type="text" class="form-control form-control-sm" id="title" name="title" 
                                   placeholder="Enter exam title" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="subject_id" class="form-label form-label-sm fw-bold">Subject</label>
                        <select class="form-control form-control-sm" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="teacher_id" class="form-label form-label-sm fw-bold">Teacher</label>
                        <select class="form-control form-control-sm" id="teacher_id" name="teacher_id" required>
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="class_id" class="form-label form-label-sm fw-bold">Class</label>
                        <select class="form-control form-control-sm" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="salle_id" class="form-label form-label-sm fw-bold">Room</label>
                        <select class="form-control form-control-sm" id="salle_id" name="salle_id" required>
                                <option value="">Select Room</option>
                            <?php foreach ($salles as $salle): ?>
                                <option value="<?php echo $salle['id']; ?>">
                                    <?php echo htmlspecialchars($salle['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="exam_type_id" class="form-label form-label-sm fw-bold">Exam Type</label>
                        <select class="form-control form-control-sm" id="exam_type_id" name="exam_type_id" required>
                            <option value="">Select Exam Type</option>
                            <?php foreach ($exam_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>">
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="academic_session_id" class="form-label form-label-sm fw-bold">Academic Session</label>
                        <select class="form-control form-control-sm" id="academic_session_id" name="academic_session_id" required>
                            <option value="">Select Session</option>
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>">
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="academic_subsession_id" class="form-label form-label-sm fw-bold">Academic Sub-session</label>
                        <select class="form-control form-control-sm" id="academic_subsession_id" name="academic_subsession_id" required>
                            <option value="">Select Sub-session</option>
                            <?php foreach ($academic_subsessions as $subsession): ?>
                                <option value="<?php echo $subsession['id']; ?>">
                                    <?php echo htmlspecialchars($subsession['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="exam_date" class="form-label form-label-sm fw-bold">Exam Date</label>
                        <input type="date" class="form-control form-control-sm" id="exam_date" name="exam_date" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="start_time" class="form-label form-label-sm fw-bold">Start Time</label>
                                <input type="time" class="form-control form-control-sm" id="start_time" name="start_time" required>
                            </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="end_time" class="form-label form-label-sm fw-bold">End Time</label>
                                <input type="time" class="form-control form-control-sm" id="end_time" name="end_time" required>
                            </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="total_marks" class="form-label form-label-sm fw-bold">Total Marks</label>
                            <input type="number" class="form-control form-control-sm" id="total_marks" name="total_marks" 
                                   min="1" max="1000" step="0.01" placeholder="Enter total marks" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="passing_marks" class="form-label form-label-sm fw-bold">Passing Marks</label>
                            <input type="number" class="form-control form-control-sm" id="passing_marks" name="passing_marks" 
                                   min="1" max="1000" step="0.01" placeholder="Enter passing marks" required>
                    </div>
                    
                        <div class="col-12">
                            <label for="instructions" class="form-label form-label-sm fw-bold">Instructions</label>
                            <textarea class="form-control form-control-sm" id="instructions" name="instructions" 
                                      rows="3" placeholder="Enter exam instructions"></textarea>
                    </div>
                </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Schedule Exam</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
<!-- Enhanced Responsive Exam Types Modal -->
<div class="modal fade" id="examTypesModal" tabindex="-1" aria-labelledby="examTypesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold" id="examTypesModalLabel">
                    <i class="fas fa-tags me-2"></i>
                    <span class="d-none d-sm-inline">Manage Exam Types</span>
                    <span class="d-sm-none">Exam Types</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-header p-3 p-md-4">
                                <h6 class="mb-0 fw-bold" id="examTypeFormTitle">
                                    <i class="fas fa-plus me-2"></i>
                                    <span class="d-none d-sm-inline">Add New Exam Type</span>
                                    <span class="d-sm-none">Add Type</span>
                                </h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <form method="POST" id="examTypeForm">
                                    <input type="hidden" name="exam_type_action" id="examTypeAction" value="add_type">
                                    <input type="hidden" name="type_id" id="examTypeId">
                                    
                                    <div class="mb-3">
                                        <label for="type_name" class="form-label form-label-sm fw-bold">Exam Type Name</label>
                                        <input type="text" class="form-control form-control-sm" id="type_name" name="type_name" 
                                               placeholder="Enter exam type name" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-sm w-100" id="examTypeSubmitBtn">
                                        <i class="fas fa-save me-2"></i>
                                        <span class="d-none d-sm-inline">Add Exam Type</span>
                                        <span class="d-sm-none">Add</span>
                                    </button>
                                    
                                    <button type="button" class="btn btn-secondary btn-sm w-100 mt-2" id="examTypeCancelBtn" style="display: none;">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="card shadow-sm">
                            <div class="card-header p-3 p-md-4">
                                <h6 class="mb-0 fw-bold">
                                    <i class="fas fa-list me-2"></i>
                                    <span class="d-none d-sm-inline">All Exam Types</span>
                                    <span class="d-sm-none">Exam Types</span>
                                </h6>
            </div>
                            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                                <th class="px-3">#</th>
                                                <th class="px-3">Name</th>
                                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                                            <?php foreach ($exam_types as $i => $type): ?>
                                                <tr>
                                                    <td class="px-3"><?php echo $i + 1; ?></td>
                                                    <td class="px-3">
                                                        <strong class="text-primary"><?php echo htmlspecialchars($type['name']); ?></strong>
                                                    </td>
                                                    <td class="px-3">
                                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                                            <button class="btn btn-primary edit-exam-type-btn" 
                                                                    data-id="<?php echo $type['id']; ?>"
                                                                    data-name="<?php echo htmlspecialchars($type['name']); ?>"
                                                                    title="Edit Exam Type">
                                            <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button onclick="confirmDeleteExamType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name']); ?>')" 
                                                                    class="btn btn-danger" 
                                                                    title="Delete Exam Type">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                                        </div>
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
            </div>
        </div>
    </div>
</div>

<script>
// PHP variables for initial data
const allSubjects = <?php echo json_encode($subjects); ?>;
const allTeachers = <?php echo json_encode($teachers); ?>;
const allClasses = <?php echo json_encode($classes); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const examModal = new bootstrap.Modal(document.getElementById('examModal'));
    const examForm = document.getElementById('examForm');
    const modalTitle = document.getElementById('examModalLabel');
    const formAction = document.getElementById('formAction');
    const examIdInput = document.getElementById('examId');
    const titleInput = document.querySelector('#examModal #title');
    const subjectIdSelect = document.querySelector('#examModal #subject_id');
    const teacherIdSelect = document.querySelector('#examModal #teacher_id');
    const classIdSelect = document.querySelector('#examModal #class_id');
    const salleIdSelect = document.querySelector('#examModal #salle_id');
    const examTypeIdSelect = document.querySelector('#examModal #exam_type_id');
    const academicSessionIdSelect = document.querySelector('#examModal #academic_session_id');
    const academicSubsessionIdSelect = document.querySelector('#examModal #academic_subsession_id');
    const examDateInput = document.querySelector('#examModal #exam_date');
    const startTimeInput = document.querySelector('#examModal #start_time');
    const endTimeInput = document.querySelector('#examModal #end_time');
    const totalMarksInput = document.querySelector('#examModal #total_marks');
    const passingMarksInput = document.querySelector('#examModal #passing_marks');
    const instructionsTextarea = document.querySelector('#examModal #instructions');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        examForm.reset();
        formAction.value = 'add';
        examIdInput.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Schedule New Exam</span><span class="d-sm-none">Schedule Exam</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Schedule Exam</span><span class="d-sm-none">Save</span>';
        // Reset dependent dropdowns to initial state
        populateTeachersDropdown([]); // Initialize teacher dropdown as empty and disabled
        populateClassesDropdown([]);   // Initialize class dropdown as empty and disabled
    }

    // Populate teachers dropdown based on selected subject
    function populateTeachersDropdown(teachersData, selectedTeacherId = null) {
        teacherIdSelect.innerHTML = '<option value="">Select Teacher</option>';
        teachersData.forEach(teacher => {
            const option = document.createElement('option');
            option.value = teacher.id;
            option.textContent = teacher.name;
            if (selectedTeacherId && teacher.id == selectedTeacherId) {
                option.selected = true;
            }
            teacherIdSelect.appendChild(option);
        });
        // Enable or disable based on content
        teacherIdSelect.disabled = teachersData.length === 0;
    }

    // Populate classes dropdown based on selected subject and teacher
    function populateClassesDropdown(classesData, selectedClassId = null) {
        classIdSelect.innerHTML = '<option value="">Select Class</option>';
        classesData.forEach(cls => {
            const option = document.createElement('option');
            option.value = cls.id;
            option.textContent = cls.name;
            if (selectedClassId && cls.id == selectedClassId) {
                option.selected = true;
            }
            classIdSelect.appendChild(option);
        });
        // Enable or disable based on content
        classIdSelect.disabled = classesData.length === 0;
    }

    // Event listener for Subject select changes (in modal)
    subjectIdSelect.addEventListener('change', function() {
        const subjectId = this.value;
        if (subjectId) {
            fetch('api/schedule_actions.php?action=get_teachers_by_subject&subject_id=' + encodeURIComponent(subjectId))
            .then(response => response.json())
            .then(data => {
                if (data.success && Array.isArray(data.teachers)) {
                        populateTeachersDropdown(data.teachers);
                        populateClassesDropdown([]); // Clear classes when subject changes
                } else {
                        populateTeachersDropdown([]);
                        populateClassesDropdown([]);
                }
            })
            .catch(() => {
                    showError('Error loading teachers.');
                    populateTeachersDropdown([]);
                    populateClassesDropdown([]);
            });
        } else {
            populateTeachersDropdown([]);
            populateClassesDropdown([]);
        }
    });

    // Event listener for Teacher select changes (in modal)
    teacherIdSelect.addEventListener('change', function() {
        const teacherId = this.value;
        const subjectId = subjectIdSelect.value;
        if (teacherId && subjectId) {
            fetch('api/schedule_actions.php?action=get_classes_by_teacher&teacher_id=' + encodeURIComponent(teacherId) + '&subject_id=' + encodeURIComponent(subjectId))
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.classes)) {
                        populateClassesDropdown(data.classes);
                    } else {
                        populateClassesDropdown([]);
                    }
                })
                .catch(() => {
                    showError('Error loading classes.');
                    populateClassesDropdown([]);
                });
        } else {
            populateClassesDropdown([]);
        }
    });

    // Open modal for adding new exam
    document.getElementById('addNewExamBtn').addEventListener('click', function() {
        resetForm();
        examModal.show();
    });

    // Open modal for editing exam
    document.querySelectorAll('.edit-exam-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            examIdInput.value = data.id;
            titleInput.value = data.title;
            subjectIdSelect.value = data.subject_id;
            salleIdSelect.value = data.salle_id;
            examTypeIdSelect.value = data.exam_type_id;
            academicSessionIdSelect.value = data.academic_session_id;
            academicSubsessionIdSelect.value = data.academic_subsession_id;
            examDateInput.value = data.exam_date;
            startTimeInput.value = data.start_time;
            endTimeInput.value = data.end_time;
            totalMarksInput.value = data.total_marks;
            passingMarksInput.value = data.passing_marks;
            instructionsTextarea.value = data.instructions;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Exam</span><span class="d-sm-none">Edit</span>';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Exam</span><span class="d-sm-none">Update</span>';

            // For dependent dropdowns in edit mode:
            // 1. Fetch teachers for the pre-selected subject
            if (data.subject_id) {
                fetch('api/schedule_actions.php?action=get_teachers_by_subject&subject_id=' + encodeURIComponent(data.subject_id))
                    .then(response => response.json())
                    .then(result => {
                        if (result.success && Array.isArray(result.teachers)) {
                            populateTeachersDropdown(result.teachers, data.teacher_id);
                        } else {
                            populateTeachersDropdown([]);
                        }
                        // 2. Then fetch classes for the pre-selected teacher and subject
                        if (data.teacher_id && data.subject_id) {
                            fetch('api/schedule_actions.php?action=get_classes_by_teacher&teacher_id=' + encodeURIComponent(data.teacher_id) + '&subject_id=' + encodeURIComponent(data.subject_id))
                                .then(response => response.json())
                                .then(result_classes => {
                                    if (result_classes.success && Array.isArray(result_classes.classes)) {
                                        populateClassesDropdown(result_classes.classes, data.class_id);
                                    } else {
                                        populateClassesDropdown([]);
                                    }
                                })
                                .catch(() => showError('Error loading classes for edit.'));
                        }
                    })
                    .catch(() => showError('Error loading teachers for edit.'));
            }

            examModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('examModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });

    // Exam Types Management
    const examTypesModal = new bootstrap.Modal(document.getElementById('examTypesModal'));
    const examTypeForm = document.getElementById('examTypeForm');
    const examTypeFormTitle = document.getElementById('examTypeFormTitle');
    const examTypeAction = document.getElementById('examTypeAction');
    const examTypeId = document.getElementById('examTypeId');
    const typeNameInput = document.getElementById('type_name');
    const examTypeSubmitBtn = document.getElementById('examTypeSubmitBtn');
    const examTypeCancelBtn = document.getElementById('examTypeCancelBtn');

    // Function to reset exam type form
    function resetExamTypeForm() {
        examTypeForm.reset();
        examTypeAction.value = 'add_type';
        examTypeId.value = '';
        examTypeFormTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add New Exam Type</span><span class="d-sm-none">Add Type</span>';
        examTypeSubmitBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Add Exam Type</span><span class="d-sm-none">Add</span>';
        examTypeCancelBtn.style.display = 'none';
    }

    // Edit exam type button event listeners
    document.querySelectorAll('.edit-exam-type-btn').forEach(button => {
        button.addEventListener('click', function() {
            const data = this.dataset;
            examTypeAction.value = 'edit_type';
            examTypeId.value = data.id;
            typeNameInput.value = data.name;
            examTypeFormTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Exam Type</span><span class="d-sm-none">Edit</span>';
            examTypeSubmitBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Exam Type</span><span class="d-sm-none">Update</span>';
            examTypeCancelBtn.style.display = 'block';
        });
    });

    // Cancel button for exam type form
    examTypeCancelBtn.addEventListener('click', function() {
        resetExamTypeForm();
    });

    // Clear exam type form when modal is hidden
    document.getElementById('examTypesModal').addEventListener('hidden.bs.modal', function () {
        resetExamTypeForm();
    });
});

// Function to confirm exam type deletion
function confirmDeleteExamType(typeId, typeName) {
    Swal.fire({
        title: 'Delete Exam Type?',
        text: `Are you sure you want to delete "${typeName}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: 'var(--primary-color)',
        cancelButtonColor: 'var(--text-muted)',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="exam_type_action" value="delete_type">
                <input type="hidden" name="type_id" value="${typeId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?> 