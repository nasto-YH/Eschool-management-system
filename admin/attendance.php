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

$page_title = "Attendance Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $student_id = $_POST['student_id'];
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $attendance_date = $_POST['attendance_date'];
                $status = $_POST['status']; // present, absent, late, excused
                $notes = trim($_POST['notes']);
                
                // Check if attendance already exists for this student, class, subject, and date
                $stmt = $pdo->prepare("
                    SELECT id FROM student_attendance 
                    WHERE student_id = ? AND class_id = ? AND subject_id = ? AND date = ?
                ");
                $stmt->execute([$student_id, $class_id, $subject_id, $attendance_date]);
                
                if ($stmt->fetch()) {
                    $error_message = "Attendance record already exists for this student on this date.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    if ($stmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $attendance_date, $status, $notes, $_SESSION['user_id']])) {
                        $success_message = "Attendance record added successfully!";
                    } else {
                        $error_message = "Error adding attendance record.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $status = $_POST['status'];
                $notes = trim($_POST['notes']);
                
                $stmt = $pdo->prepare("
                    UPDATE student_attendance 
                    SET status = ?, remarks = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                if ($stmt->execute([$status, $notes, $id])) {
                    $success_message = "Attendance record updated successfully!";
                } else {
                    $error_message = "Error updating attendance record.";
                }
                break;
                
            case 'bulk_add':
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $attendance_date = $_POST['attendance_date'];
                $students = $_POST['students'] ?? []; // Array of student_id => status
                
                if ($class_id && $subject_id && $teacher_id && $attendance_date && !empty($students)) {
                    $pdo->beginTransaction();
                    try {
                        // Delete existing attendance records for this class, subject, and date
                        $stmt = $pdo->prepare("
                            DELETE FROM student_attendance 
                            WHERE class_id = ? AND subject_id = ? AND date = ?
                        ");
                        $stmt->execute([$class_id, $subject_id, $attendance_date]);
                        
                        // Insert new attendance records
                        $stmt = $pdo->prepare("
                            INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, created_by, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        
                                                foreach ($students as $student_id => $status) {
                            if ($status !== '') { // Only insert if status is not empty
                                $stmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $attendance_date, $status, $_SESSION['user_id']]);
                        }
                    }
                    
                    $pdo->commit();
                        $success_message = "Bulk attendance records added successfully!";
                } catch (Exception $e) {
                    $pdo->rollBack();
                        $error_message = "Error adding bulk attendance records.";
                    }
                } else {
                    $error_message = "Please fill all required fields.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM student_attendance WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Attendance record deleted successfully!";
    } else {
        $error_message = "Error deleting attendance record.";
    }
}

// Get attendance for editing
$edit_attendance = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM student_attendance WHERE id = ?");
    $stmt->execute([$id]);
    $edit_attendance = $stmt->fetch();
}

// Get all attendance records with details
$stmt = $pdo->prepare("
    SELECT a.*, 
           CONCAT(s.first_name, ' ', s.last_name) as student_name,
           c.name as class_name,
           sub.name as subject_name,
           CONCAT(t.first_name, ' ', t.last_name) as teacher_name
    FROM student_attendance a
    JOIN students st ON a.student_id = st.id
    JOIN users s ON st.user_id = s.id
    JOIN classes c ON a.class_id = c.id
    JOIN subjects sub ON a.subject_id = sub.id
    JOIN teachers te ON a.teacher_id = te.id
    JOIN users t ON te.user_id = t.id
    ORDER BY a.date DESC, s.first_name, s.last_name
");
$stmt->execute();
$attendance_records = $stmt->fetchAll();

// Get data for dropdowns
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.is_active = 1 ORDER BY u.first_name, u.last_name");
$stmt->execute();
$teachers = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT st.id, CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name 
    FROM students st 
    JOIN users u ON st.user_id = u.id
    JOIN classes c ON st.class_id = c.id 
    WHERE st.is_active = 1 
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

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
                <i class="fas fa-calendar-check me-2 text-primary"></i>Attendance Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-success btn-lg-md" data-bs-toggle="modal" data-bs-target="#bulkAttendanceModal">
                    <i class="fas fa-users me-2"></i>
                    <span class="d-none d-sm-inline">Bulk Attendance</span>
                    <span class="d-sm-none">Bulk</span>
        </button>
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#attendanceModal" id="addNewAttendanceBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add Attendance</span>
                    <span class="d-sm-none">Add</span>
        </button>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Attendance Records</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Student</th>
                                <th class="px-3 d-none d-sm-table-cell">Class</th>
                                <th class="px-3 d-none d-md-table-cell">Subject</th>
                                <th class="px-3 d-none d-lg-table-cell">Teacher</th>
                                <th class="px-3 d-none d-sm-table-cell">Date</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 d-none d-md-table-cell">Notes</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($record['student_name']); ?></strong>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($record['class_name']); ?>
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($record['subject_name']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($record['class_name']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($record['teacher_name']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo date('M j, Y', strtotime($record['date'])); ?></td>
                                    <td class="px-3">
                                        <span class="badge badge-<?php echo $record['status']; ?>">
                                            <i class="fas fa-<?php echo $record['status'] == 'present' ? 'check' : ($record['status'] == 'absent' ? 'times' : ($record['status'] == 'late' ? 'clock' : 'exclamation')); ?> me-1"></i>
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($record['remarks']); ?></td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-attendance-btn" 
                                                    data-id="<?php echo $record['id']; ?>"
                                                    data-student_id="<?php echo $record['student_id']; ?>"
                                                    data-class_id="<?php echo $record['class_id']; ?>"
                                                    data-subject_id="<?php echo $record['subject_id']; ?>"
                                                    data-teacher_id="<?php echo $record['teacher_id']; ?>"
                                                    data-attendance_date="<?php echo $record['date']; ?>"
                                                    data-status="<?php echo $record['status']; ?>"
                                                    data-notes="<?php echo htmlspecialchars($record['remarks']); ?>"
                                                    title="Edit Attendance">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="confirmDelete('?delete=<?php echo $record['id']; ?>', 'Are you sure you want to delete this attendance record?')" 
                                                    class="btn btn-danger" title="Delete Attendance">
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

/* Status badge colors */
.badge-present { background-color: #28a745; }
.badge-absent { background-color: #dc3545; }
.badge-late { background-color: #ffc107; color: #212529; }
.badge-excused { background-color: #6c757d; }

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

/* Enhanced Bulk Attendance Modal for Mobile */
@media (max-width: 767.98px) {
    .modal-xl .modal-body .row.g-3 .col-12.col-md-6.col-lg-3 {
        margin-bottom: 0.5rem;
    }
    
    .modal-xl .modal-body .table-responsive {
        font-size: 0.85rem;
    }
    
    .modal-xl .modal-body .table th,
    .modal-xl .modal-body .table td {
        padding: 0.5rem;
    }
}

@media (max-width: 575.98px) {
    .modal-xl .modal-body .row.g-3 .col-12.col-md-6.col-lg-3 {
        margin-bottom: 0.75rem;
    }
    
    .modal-xl .modal-body .table-responsive {
        font-size: 0.8rem;
    }
    
    .modal-xl .modal-body .table th,
    .modal-xl .modal-body .table td {
        padding: 0.375rem;
    }
}

/* Enhanced Textarea for Mobile */
@media (max-width: 767.98px) {
    textarea.form-control-sm {
        font-size: 16px !important;
        min-height: 80px;
    }
}

/* Enhanced Form Switch for Mobile */
@media (max-width: 767.98px) {
    .form-check-label {
        font-size: 0.875rem !important;
    }
    
    .form-check-input {
        transform: scale(1.1);
    }
}

/* Enhanced Status Badges for Mobile */
@media (max-width: 575.98px) {
    .badge-present,
    .badge-absent,
    .badge-late,
    .badge-excused {
        font-size: 0.65rem !important;
        padding: 0.25em 0.5em !important;
    }
    
    .badge i {
        font-size: 0.6rem !important;
    }
}

/* Enhanced Bulk Attendance Table for Mobile */
@media (max-width: 767.98px) {
    #studentsList .table-responsive {
        border-radius: 0.25rem;
        overflow: hidden;
    }
    
    #studentsList .table th {
        font-size: 0.8rem;
        padding: 0.5rem;
    }
    
    #studentsList .table td {
        font-size: 0.85rem;
        padding: 0.5rem;
    }
}

@media (max-width: 575.98px) {
    #studentsList .table th {
        font-size: 0.75rem;
        padding: 0.375rem;
    }
    
    #studentsList .table td {
        font-size: 0.8rem;
        padding: 0.375rem;
    }
    
    #studentsList .form-control-sm {
        font-size: 16px !important;
        padding: 0.375rem 0.5rem !important;
    }
}

/* Enhanced Modal Sizing for Mobile */
@media (max-width: 767.98px) {
    .modal-xl {
        margin: 0.5rem;
    }
    
    .modal-lg {
        margin: 0.5rem;
    }
}

@media (max-width: 575.98px) {
    .modal-xl {
        margin: 0.25rem;
    }
    
    .modal-lg {
        margin: 0.25rem;
    }
}

/* Enhanced Form Field Spacing for Mobile */
@media (max-width: 767.98px) {
    .modal-body .row.g-3 .col-12.col-md-6.col-lg-3 {
        margin-bottom: 0.5rem;
    }
    
    .modal-body .row.g-3 .col-12 {
        margin-bottom: 0.75rem;
    }
}

@media (max-width: 575.98px) {
    .modal-body .row.g-3 .col-12.col-md-6.col-lg-3 {
        margin-bottom: 0.75rem;
    }
    
    .modal-body .row.g-3 .col-12 {
        margin-bottom: 1rem;
    }
}

/* Enhanced Button Spacing for Mobile */
@media (max-width: 575.98px) {
    .modal-footer .btn {
        margin-bottom: 0.25rem;
    }
    
    .modal-footer .btn:last-child {
        margin-bottom: 0;
    }
}

/* Enhanced Table Stripes for Mobile */
@media (max-width: 767.98px) {
    .table-striped > tbody > tr:nth-of-type(odd) > td {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    .table-striped > tbody > tr:nth-of-type(even) > td {
        background-color: rgba(0, 0, 0, 0.01);
    }
}

/* Enhanced Hover Effects for Mobile */
@media (max-width: 767.98px) {
    .table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.03) !important;
    }
}

/* Enhanced Form Validation for Mobile */
@media (max-width: 767.98px) {
    .form-control.is-invalid {
        font-size: 16px !important;
    }
    
    .invalid-feedback {
        font-size: 0.75rem !important;
    }
}

/* Enhanced Select Dropdowns for Mobile */
@media (max-width: 767.98px) {
    select.form-control-sm {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
}

/* Enhanced Date Input for Mobile */
@media (max-width: 767.98px) {
    input[type="date"].form-control-sm {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
}
</style>

<!-- Enhanced Responsive Attendance Modal -->
<div class="modal fade" id="attendanceModal" tabindex="-1" aria-labelledby="attendanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="attendanceModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add Attendance Record</span>
                    <span class="d-sm-none">Add Record</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="attendanceForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="attendanceId">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="student_id" class="form-label form-label-sm fw-bold">Student</label>
                        <select class="form-control form-control-sm" id="student_id" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['class_name'] . ')'); ?>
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
                            <label for="attendance_date" class="form-label form-label-sm fw-bold">Date</label>
                        <input type="date" class="form-control form-control-sm" id="attendance_date" name="attendance_date" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="status" class="form-label form-label-sm fw-bold">Status</label>
                        <select class="form-control form-control-sm" id="status" name="status" required>
                            <option value="">Select Status</option>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="late">Late</option>
                            <option value="excused">Excused</option>
                                            </select>
                                        </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="notes" class="form-label form-label-sm fw-bold">Notes</label>
                            <textarea class="form-control form-control-sm" id="notes" name="notes" 
                                      rows="2" placeholder="Enter notes (optional)"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Save Attendance</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
                                        </div>
                                    </div>
                                </div>

<!-- Enhanced Responsive Bulk Attendance Modal -->
<div class="modal fade" id="bulkAttendanceModal" tabindex="-1" aria-labelledby="bulkAttendanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="bulkAttendanceModalLabel">
                    <i class="fas fa-users me-2"></i>
                    <span class="d-none d-sm-inline">Bulk Attendance</span>
                    <span class="d-sm-none">Bulk</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="bulkAttendanceForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" value="bulk_add">
                    
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label for="bulk_class_id" class="form-label form-label-sm fw-bold">Class</label>
                            <select class="form-control form-control-sm" id="bulk_class_id" name="class_id" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>">
                                        <?php echo htmlspecialchars($class['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <label for="bulk_subject_id" class="form-label form-label-sm fw-bold">Subject</label>
                            <select class="form-control form-control-sm" id="bulk_subject_id" name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </option>
                        <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <label for="bulk_teacher_id" class="form-label form-label-sm fw-bold">Teacher</label>
                            <select class="form-control form-control-sm" id="bulk_teacher_id" name="teacher_id" required>
                                <option value="">Select Teacher</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
            </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <label for="bulk_attendance_date" class="form-label form-label-sm fw-bold">Date</label>
                            <input type="date" class="form-control form-control-sm" id="bulk_attendance_date" name="attendance_date" required>
        </div>
    </div>
    
                    <div id="studentsList" style="display: none;">
                        <h6 class="mb-3 fw-bold">
                            <i class="fas fa-list me-2"></i>
                            <span class="d-none d-sm-inline">Student Attendance</span>
                            <span class="d-sm-none">Students</span>
                        </h6>
                <div class="table-responsive">
                            <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                        <th class="px-3">Student Name</th>
                                        <th class="px-3">Status</th>
                            </tr>
                        </thead>
                                <tbody id="studentsTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-success btn-sm" id="submitBulkBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Save Bulk Attendance</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const attendanceModal = new bootstrap.Modal(document.getElementById('attendanceModal'));
    const bulkAttendanceModal = new bootstrap.Modal(document.getElementById('bulkAttendanceModal'));
    const attendanceForm = document.getElementById('attendanceForm');
    const bulkAttendanceForm = document.getElementById('bulkAttendanceForm');
    const modalTitle = document.getElementById('attendanceModalLabel');
    const formAction = document.getElementById('formAction');
    const attendanceId = document.getElementById('attendanceId');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the attendance form
    function resetAttendanceForm() {
        attendanceForm.reset();
        formAction.value = 'add';
        attendanceId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add Attendance Record</span><span class="d-sm-none">Add Record</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Save Attendance</span><span class="d-sm-none">Save</span>';
    }

    // Open modal for adding new attendance
    document.getElementById('addNewAttendanceBtn').addEventListener('click', function() {
        resetAttendanceForm();
        attendanceModal.show();
    });

    // Open modal for editing attendance
    document.querySelectorAll('.edit-attendance-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetAttendanceForm();
            
            const data = this.dataset;
            formAction.value = 'edit';
            attendanceId.value = data.id;
            document.getElementById('student_id').value = data.student_id;
            document.getElementById('class_id').value = data.class_id;
            document.getElementById('subject_id').value = data.subject_id;
            document.getElementById('teacher_id').value = data.teacher_id;
            document.getElementById('attendance_date').value = data.attendance_date;
            document.getElementById('status').value = data.status;
            document.getElementById('notes').value = data.notes;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Attendance Record</span><span class="d-sm-none">Edit Record</span>';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Attendance</span><span class="d-sm-none">Update</span>';

            attendanceModal.show();
        });
    });

    // Bulk attendance functionality
    const bulkClassSelect = document.getElementById('bulk_class_id');
    const studentsList = document.getElementById('studentsList');
    const studentsTableBody = document.getElementById('studentsTableBody');

    bulkClassSelect.addEventListener('change', function() {
        const classId = this.value;
        if (classId) {
            // Get students data from PHP
            const allStudents = <?php echo json_encode($students); ?>;
            const allClasses = <?php echo json_encode($classes); ?>;
            
            // Find the selected class name
            const selectedClass = allClasses.find(c => c.id == classId);
            
            if (selectedClass) {
                // Filter students by selected class
                const classStudents = allStudents.filter(student => {
                    return student.class_name === selectedClass.name;
                });
                
                if (classStudents.length > 0) {
                    studentsTableBody.innerHTML = '';
                    classStudents.forEach(student => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${student.name}</td>
                            <td>
                                <select class="form-control form-control-sm" name="students[${student.id}]">
                                    <option value="">Select Status</option>
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="late">Late</option>
                                    <option value="excused">Excused</option>
                                </select>
                            </td>
                        `;
                        studentsTableBody.appendChild(row);
                    });
                    studentsList.style.display = 'block';
                } else {
                    studentsList.style.display = 'none';
                }
            } else {
                studentsList.style.display = 'none';
            }
        } else {
            studentsList.style.display = 'none';
        }
    });

    // Clear forms when modals are hidden
    document.getElementById('attendanceModal').addEventListener('hidden.bs.modal', function () {
        resetAttendanceForm();
    });

    document.getElementById('bulkAttendanceModal').addEventListener('hidden.bs.modal', function () {
        bulkAttendanceForm.reset();
        studentsList.style.display = 'none';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 