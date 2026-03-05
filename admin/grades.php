<?php
$page_title = "Grades Management";
require_once 'includes/header.php';

// One-time update for NULL percentages
try {
    $updateNullPercents = $pdo->prepare("
        UPDATE student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        SET sg.percentage = ROUND((sg.marks_obtained / es.total_marks) * 100, 2)
        WHERE sg.percentage IS NULL 
        AND es.total_marks > 0
        AND sg.marks_obtained IS NOT NULL
    ");
    $updateNullPercents->execute();
} catch (PDOException $e) {
    // Log error but don't break the page
    error_log("Error updating NULL percentages: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_grade':
                $student_id = $_POST['student_id'];
                $exam_schedule_id = $_POST['exam_schedule_id'];
                $marks_obtained = $_POST['marks_obtained'];
                $remarks = trim($_POST['remarks']);
                
                // Check if grade already exists
                $stmt = $pdo->prepare("SELECT id FROM student_grades WHERE student_id = ? AND exam_schedule_id = ?");
                $stmt->execute([$student_id, $exam_schedule_id]);
                if ($stmt->fetch()) {
                    echo '<script>showError("Grade already exists for this student and exam.");</script>';
                } else {
                    // Get total marks from exam schedule
                    $stmt = $pdo->prepare("SELECT total_marks FROM exam_schedules WHERE id = ?");
                    $stmt->execute([$exam_schedule_id]);
                    $total_marks = $stmt->fetch()['total_marks'];
                    
                    // Calculate percentage with proper error handling and rounding
                    $percentage = 0;
                    if ($total_marks > 0) {
                        $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, percentage, remarks, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$student_id, $exam_schedule_id, $marks_obtained, $percentage, $remarks, $_SESSION['user_id']])) {
                        echo '<script>showSuccess("Grade added successfully!");</script>';
                    } else {
                        echo '<script>showError("Error adding grade.");</script>';
                    }
                }
                break;
                
            case 'update_grade':
                $grade_id = $_POST['grade_id'];
                $marks_obtained = $_POST['marks_obtained'];
                $remarks = trim($_POST['remarks']);
                
                // Get total marks from exam schedule
                $stmt = $pdo->prepare("
                    SELECT es.total_marks FROM exam_schedules es 
                    JOIN student_grades sg ON es.id = sg.exam_schedule_id 
                    WHERE sg.id = ?
                ");
                $stmt->execute([$grade_id]);
                $total_marks = $stmt->fetch()['total_marks'];
                
                // Calculate percentage with proper error handling and rounding
                $percentage = 0;
                if ($total_marks > 0) {
                    $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                }
                
                $stmt = $pdo->prepare("
                    UPDATE student_grades 
                    SET marks_obtained = ?, percentage = ?, remarks = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$marks_obtained, $percentage, $remarks, $grade_id])) {
                    echo '<script>showSuccess("Grade updated successfully!");</script>';
                } else {
                    echo '<script>showError("Error updating grade.");</script>';
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM student_grades WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo '<script>showSuccess("Grade deleted successfully!");</script>';
    } else {
        echo '<script>showError("Error deleting grade.");</script>';
    }
}

// Get all grades with details and calculate grade dynamically
$stmt = $pdo->prepare("
    SELECT sg.*, s.id as student_db_id, s.student_id as student_number, 
           CONCAT(u.first_name, ' ', u.last_name) as student_name,
           c.name as class_name, sub.name as subject_name,
           es.id as exam_db_id, es.title as exam_title, es.total_marks, es.exam_date, es.subject_id as exam_subject_id, es.class_id as exam_class_id,
           sg.marks_obtained, sg.percentage,
           et.name as exam_type, acs.name as session_name,
           CONCAT(tu.first_name, ' ', tu.last_name) as teacher_name, sg.remarks,
           COALESCE(gs.grade, 'F') as grade
    FROM student_grades sg
    JOIN students s ON sg.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects sub ON es.subject_id = sub.id
    JOIN exam_types et ON es.exam_type_id = et.id
    LEFT JOIN academic_sessions acs ON es.academic_session_id = acs.id
    LEFT JOIN teachers t ON sg.created_by = t.id
    LEFT JOIN users tu ON t.user_id = tu.id
    LEFT JOIN grade_scales gs ON sg.percentage BETWEEN gs.min_percentage AND gs.max_percentage AND gs.is_active = 1
    ORDER BY es.exam_date DESC, u.first_name, u.last_name
");
$stmt->execute();
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get data for dropdowns
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students_for_dropdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT es.id, es.title, s.name as subject_name, c.name as class_name, es.exam_date
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    LEFT JOIN classes c ON es.class_id = c.id
    ORDER BY es.exam_date DESC
");
$stmt->execute();
$exams_for_dropdown = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
                <i class="fas fa-graduation-cap me-2 text-primary"></i>Grades Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <a href="grade_scales.php" class="btn btn-secondary btn-lg-md">
                    <i class="fas fa-cog me-2"></i>
                    <span class="d-none d-sm-inline">Manage Grade Scales</span>
                    <span class="d-sm-none">Grade Scales</span>
                </a>
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#gradeModal" id="addNewGradeBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Grade</span>
                    <span class="d-sm-none">Add Grade</span>
        </button>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Student Grades</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Student</th>
                                <th class="px-3 d-none d-md-table-cell">Exam</th>
                                <th class="px-3 d-none d-sm-table-cell">Subject</th>
                                <th class="px-3 d-none d-lg-table-cell">Class</th>
                                <th class="px-3">Marks</th>
                                <th class="px-3 d-none d-sm-table-cell">Percentage</th>
                                <th class="px-3 d-none d-md-table-cell">Date</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                                <tr 
                                    data-id="<?php echo $grade['id']; ?>"
                                    data-student_id="<?php echo $grade['student_id']; ?>"
                                    data-exam_schedule_id="<?php echo $grade['exam_schedule_id']; ?>"
                                    data-marks_obtained="<?php echo $grade['marks_obtained']; ?>"
                                    data-remarks="<?php echo htmlspecialchars($grade['remarks']); ?>"
                                >
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($grade['student_name']); ?></strong>
                                        <small class="text-muted"><?php echo $grade['student_number']; ?></small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($grade['exam_title']); ?>
                                            </small>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($grade['subject_name']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($grade['exam_title']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($grade['class_name']); ?></td>
                                    <td class="px-3">
                                        <span class="badge bg-info">
                                            <i class="fas fa-star me-1"></i>
                                            <?php echo $grade['marks_obtained']; ?> / <?php echo $grade['total_marks']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <span class="badge <?php echo $grade['percentage'] >= 50 ? 'bg-success' : 'bg-danger'; ?>">
                                            <i class="fas fa-percentage me-1"></i>
                                            <?php echo is_numeric($grade['percentage']) ? number_format((float)$grade['percentage'], 1) . '%' : 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($grade['exam_date'])); ?></td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-grade-btn" 
                                                data-id="<?php echo $grade['id']; ?>"
                                                data-marks_obtained="<?php echo $grade['marks_obtained']; ?>"
                                                data-remarks="<?php echo htmlspecialchars($grade['remarks']); ?>"
                                                title="Edit Grade">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete('?delete=<?php echo $grade['id']; ?>', 'Are you sure you want to delete this grade?')" 
                                                class="btn btn-danger" title="Delete Grade">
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

/* Enhanced Search Filters for Mobile */
@media (max-width: 767.98px) {
    #student_filter_modal, #exam_filter_modal {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
    
    .form-control-sm.mb-2 {
        margin-bottom: 0.5rem !important;
    }
}

/* Enhanced Dropdown Styling */
@media (max-width: 767.98px) {
    select.form-control-sm {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
}

/* Enhanced Textarea for Mobile */
@media (max-width: 767.98px) {
    textarea.form-control-sm {
        font-size: 16px !important;
        min-height: 80px;
    }
}

/* Enhanced Search Placeholder Text */
@media (max-width: 575.98px) {
    #student_filter_modal::placeholder,
    #exam_filter_modal::placeholder {
        font-size: 14px;
    }
}
</style>

<!-- Enhanced Responsive Grade Modal -->
<div class="modal fade" id="gradeModal" tabindex="-1" aria-labelledby="gradeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="gradeModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Grade</span>
                    <span class="d-sm-none">Add Grade</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="gradeForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add_grade">
                    <input type="hidden" name="grade_id" id="gradeId">
                    
                    <div id="newGradeFields">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="student_id_modal" class="form-label form-label-sm fw-bold">Student</label>
                                <input type="text" id="student_filter_modal" class="form-control form-control-sm mb-2" 
                                       placeholder="Type to search by name, ID, or class..." onkeyup="filterStudentOptions()">
                            <select class="form-control form-control-sm" id="student_id_modal" name="student_id" required>
                                <option value="">Select Student</option>
                                <?php foreach ($students_for_dropdown as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ') - ' . $student['class_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                            <div class="col-12">
                                <label for="exam_schedule_id_modal" class="form-label form-label-sm fw-bold">Exam</label>
                                <input type="text" id="exam_filter_modal" class="form-control form-control-sm mb-2" 
                                       placeholder="Type to search by exam title, subject, class..." onkeyup="filterExamOptions()">
                            <select class="form-control form-control-sm" id="exam_schedule_id_modal" name="exam_schedule_id" required>
                                <option value="">Select Exam</option>
                                <?php foreach ($exams_for_dropdown as $exam): ?>
                                    <option value="<?php echo $exam['id']; ?>">
                                        <?php echo htmlspecialchars($exam['title'] . ' - ' . $exam['subject_name'] . ' (' . $exam['class_name'] . ') - ' . date('M j, Y', strtotime($exam['exam_date']))); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    </div>
                    
                    <div class="row g-3 mt-3">
                        <div class="col-12 col-md-6">
                            <label for="marks_obtained" class="form-label form-label-sm fw-bold">Marks Obtained</label>
                            <input type="number" class="form-control form-control-sm" id="marks_obtained" name="marks_obtained" 
                                   min="0" max="1000" step="0.01" placeholder="Enter marks obtained" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="remarks" class="form-label form-label-sm fw-bold">Remarks</label>
                            <textarea class="form-control form-control-sm" id="remarks" name="remarks" 
                                      rows="3" placeholder="Enter remarks (optional)"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Grade</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// PHP data for dropdown filters
const allStudentsForDropdown = <?php echo json_encode($students_for_dropdown); ?>;
const allExamsForDropdown = <?php echo json_encode($exams_for_dropdown); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const gradeModal = new bootstrap.Modal(document.getElementById('gradeModal'));
    const gradeForm = document.getElementById('gradeForm');
    const modalTitle = document.getElementById('gradeModalLabel');
    const formAction = document.getElementById('formAction');
    const gradeIdInput = document.getElementById('gradeId');
    const newGradeFields = document.getElementById('newGradeFields');
    const studentIdSelect = document.getElementById('student_id_modal');
    const examScheduleIdSelect = document.getElementById('exam_schedule_id_modal');
    const marksObtainedInput = document.getElementById('marks_obtained');
    const remarksTextarea = document.getElementById('remarks');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        gradeForm.reset();
        formAction.value = 'add_grade';
        gradeIdInput.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add New Grade</span><span class="d-sm-none">Add Grade</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Add Grade</span><span class="d-sm-none">Save</span>';
        newGradeFields.style.display = 'block'; // Show fields for new grade
        studentIdSelect.setAttribute('required', 'required');
        examScheduleIdSelect.setAttribute('required', 'required');

        // Re-populate dropdowns from full data (undoes filtering)
        populateStudentDropdown(allStudentsForDropdown);
        populateExamDropdown(allExamsForDropdown);

        // Reset filter inputs
        document.getElementById('student_filter_modal').value = '';
        document.getElementById('exam_filter_modal').value = '';
    }

    // Populate student dropdown
    function populateStudentDropdown(studentsData, selectedStudentId = null) {
        studentIdSelect.innerHTML = '<option value="">Select Student</option>';
        studentsData.forEach(student => {
            const option = document.createElement('option');
            option.value = student.id;
            option.textContent = `${student.name} (${student.student_id}) - ${student.class_name}`;
            if (selectedStudentId && student.id == selectedStudentId) {
                option.selected = true;
            }
            studentIdSelect.appendChild(option);
        });
    }

    // Populate exam dropdown
    function populateExamDropdown(examsData, selectedExamId = null) {
        examScheduleIdSelect.innerHTML = '<option value="">Select Exam</option>';
        examsData.forEach(exam => {
            const option = document.createElement('option');
            option.value = exam.id;
            option.textContent = `${exam.title} - ${exam.subject_name} (${exam.class_name}) - ${new Date(exam.exam_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`;
            if (selectedExamId && exam.id == selectedExamId) {
                option.selected = true;
            }
            examScheduleIdSelect.appendChild(option);
        });
    }

    // Filter student options
    window.filterStudentOptions = function() {
        const filter = document.getElementById('student_filter_modal').value.toLowerCase();
        const filteredStudents = allStudentsForDropdown.filter(student => 
            student.name.toLowerCase().includes(filter) || 
            student.student_id.toLowerCase().includes(filter) ||
            (student.class_name && student.class_name.toLowerCase().includes(filter))
        );
        populateStudentDropdown(filteredStudents);
    };

    // Filter exam options
    window.filterExamOptions = function() {
        const filter = document.getElementById('exam_filter_modal').value.toLowerCase();
        const filteredExams = allExamsForDropdown.filter(exam => 
            exam.title.toLowerCase().includes(filter) || 
            exam.subject_name.toLowerCase().includes(filter) ||
            (exam.class_name && exam.class_name.toLowerCase().includes(filter))
        );
        populateExamDropdown(filteredExams);
    };

    // Open modal for adding new grade
    document.getElementById('addNewGradeBtn').addEventListener('click', function() {
        resetForm();
        gradeModal.show();
    });

    // Open modal for editing grade
    document.querySelectorAll('.edit-grade-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'update_grade';
            gradeIdInput.value = data.id;
            marksObtainedInput.value = data.marks_obtained;
            remarksTextarea.value = data.remarks;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Grade</span><span class="d-sm-none">Edit</span>';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Grade</span><span class="d-sm-none">Update</span>';
            
            newGradeFields.style.display = 'none'; // Hide student/exam selects for edit
            studentIdSelect.removeAttribute('required');
            examScheduleIdSelect.removeAttribute('required');

            gradeModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('gradeModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 