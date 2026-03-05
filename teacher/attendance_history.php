<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

// Get class_id from URL parameter
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$class_id) {
    header('Location: classes.php');
    exit();
}

// Verify teacher has access to this class
$stmt = $conn->prepare('SELECT tc.*, c.name as class_name FROM teacher_classes tc JOIN classes c ON tc.class_id = c.id WHERE tc.teacher_id = ? AND tc.class_id = ?');
$stmt->execute([$teacher['id'], $class_id]);
$class_access = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class_access) {
    header('Location: classes.php');
    exit();
}

// Handle attendance update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_attendance'])) {
    $attendance_id = (int)$_POST['attendance_id'];
    $new_status = $_POST['new_status'];
    $notes = $_POST['notes'] ?? '';
    
    // Verify this attendance record belongs to this teacher's class
    $stmt = $conn->prepare('
        SELECT sa.* FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        WHERE sa.id = ? AND s.class_id = ? AND sa.teacher_id = ?
    ');
    $stmt->execute([$attendance_id, $class_id, $teacher['id']]);
    $attendance_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($attendance_record) {
        $stmt = $conn->prepare('UPDATE student_attendance SET status = ?, notes = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$new_status, $notes, $attendance_id]);
        
        $success_message = "Attendance updated successfully!";
    } else {
        $error_message = "Invalid attendance record.";
    }
}

// Get available dates for this class
$stmt = $conn->prepare('
    SELECT DISTINCT DATE(sa.date) as attendance_date, COUNT(*) as total_records
    FROM student_attendance sa 
    JOIN students s ON sa.student_id = s.id 
    WHERE s.class_id = ? AND sa.teacher_id = ?
    GROUP BY DATE(sa.date)
    ORDER BY attendance_date DESC
    LIMIT 30
');
$stmt->execute([$class_id, $teacher['id']]);
$available_dates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected date (default to today if not specified)
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get attendance records for selected date
$stmt = $conn->prepare('
    SELECT 
        sa.*,
        s.student_id as student_number,
        u.first_name,
        u.last_name,
        u.email
    FROM student_attendance sa 
    JOIN students s ON sa.student_id = s.id 
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND sa.teacher_id = ? AND DATE(sa.date) = ?
    ORDER BY u.first_name, u.last_name
');
$stmt->execute([$class_id, $teacher['id'], $selected_date]);
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Attendance History';
$active_page = 'classes';

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="content-card mb-4">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-history"></i>
                <h3>Attendance History - <?php echo htmlspecialchars($class_access['class_name']); ?></h3>
            </div>
            <div class="header-right">
                <a href="classes.php" class="btn-modern">
                    <i class="fas fa-arrow-left"></i>
                    Back to Classes
                </a>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Date Selection -->
        <div class="row mb-4">
            <div class="col-lg-6 col-md-12 mb-3 mb-lg-0">
                <label for="dateSelect" class="form-label"><strong>Select Date:</strong></label>
                <select id="dateSelect" class="form-select" onchange="window.location.href='?class_id=<?php echo $class_id; ?>&date=' + this.value">
                    <?php foreach ($available_dates as $date): ?>
                        <option value="<?php echo $date['attendance_date']; ?>" 
                                <?php echo $date['attendance_date'] == $selected_date ? 'selected' : ''; ?>>
                            <?php echo date('M j, Y', strtotime($date['attendance_date'])); ?> 
                            (<?php echo $date['total_records']; ?> records)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-6 col-md-12">
                <div class="d-flex justify-content-lg-end justify-content-start align-items-end h-100">
                    <a href="attendance.php?class_id=<?php echo $class_id; ?>" class="btn-modern w-100 w-lg-auto">
                        <i class="fas fa-plus"></i>
                        <span class="btn-text">Take New Attendance</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Attendance Records Table -->
        <?php if (empty($attendance_records)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h4>No attendance records found</h4>
                <p>No attendance records found for <?php echo date('M j, Y', strtotime($selected_date)); ?>.</p>
                <a href="attendance.php?class_id=<?php echo $class_id; ?>" class="btn-modern">
                    <i class="fas fa-clipboard-check"></i>
                    Take Attendance
                </a>
            </div>
        <?php else: ?>
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Status</th>
                            <th>Time</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendance_records as $record): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($record['email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($record['student_number']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        switch($record['status']) {
                                            case 'present': echo 'success'; break;
                                            case 'absent': echo 'danger'; break;
                                            case 'late': echo 'warning'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('H:i', strtotime($record['created_at'])); ?></td>
                                <td>
                                    <?php if (!empty($record['notes'])): ?>
                                        <span class="text-muted"><?php echo htmlspecialchars($record['notes']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editAttendance(<?php echo $record['id']; ?>, '<?php echo $record['status']; ?>', '<?php echo htmlspecialchars($record['notes'] ?? ''); ?>')">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="d-md-none">
                <?php foreach ($attendance_records as $record): ?>
                    <div class="attendance-record-card mb-3">
                        <div class="record-header">
                            <div class="student-info">
                                <h6 class="student-name"><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></h6>
                                <p class="student-email"><?php echo htmlspecialchars($record['email']); ?></p>
                                <span class="student-id">ID: <?php echo htmlspecialchars($record['student_number']); ?></span>
                            </div>
                            <div class="status-section">
                                <span class="badge bg-<?php 
                                    switch($record['status']) {
                                        case 'present': echo 'success'; break;
                                        case 'absent': echo 'danger'; break;
                                        case 'late': echo 'warning'; break;
                                        default: echo 'secondary';
                                    }
                                ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="record-details">
                            <div class="detail-item">
                                <span class="detail-label">
                                    <i class="fas fa-clock"></i>
                                    <span>Time:</span>
                                </span>
                                <span class="detail-value"><?php echo date('H:i', strtotime($record['created_at'])); ?></span>
                            </div>
                            
                            <?php if (!empty($record['notes'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">
                                    <i class="fas fa-sticky-note"></i>
                                    <span>Notes:</span>
                                </span>
                                <span class="detail-value"><?php echo htmlspecialchars($record['notes']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="record-actions">
                            <button class="btn btn-sm btn-outline-primary w-100" 
                                    onclick="editAttendance(<?php echo $record['id']; ?>, '<?php echo $record['status']; ?>', '<?php echo htmlspecialchars($record['notes'] ?? ''); ?>')">
                                <i class="fas fa-edit"></i>
                                <span>Edit Attendance</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Attendance Modal -->
<div class="modal fade" id="editAttendanceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i><span class="modal-title-text">Edit Attendance</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="attendance_id" id="attendanceId">
                    <input type="hidden" name="update_attendance" value="1">
                    
                    <div class="mb-3">
                        <label for="newStatus" class="form-label">
                            <i class="fas fa-user-check me-2"></i><span>Status</span>
                        </label>
                        <select class="form-select" id="newStatus" name="new_status" required>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="late">Late</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">
                            <i class="fas fa-sticky-note me-2"></i><span>Notes (Optional)</span>
                        </label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Add any notes about this attendance record..."></textarea>
                    </div>
                </div>
                <div class="modal-footer flex-column flex-sm-row">
                    <button type="button" class="btn btn-secondary w-100 w-sm-auto mb-2 mb-sm-0" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                        <i class="fas fa-save me-2"></i><span>Update Attendance</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Attendance History Responsive Styles */

/* Date Selection Styles */
.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Button Styles */
.btn-modern {
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-modern:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.2);
}

.btn-modern i {
    font-size: 0.9rem;
}

/* Attendance Record Card Styles */
.attendance-record-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    border: 1px solid #e9ecef;
    overflow: hidden;
    transition: all 0.3s ease;
}

.attendance-record-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}

.record-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 16px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
}

.student-info {
    flex: 1;
}

.student-name {
    margin: 0 0 5px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    line-height: 1.3;
}

.student-email {
    margin: 0 0 8px 0;
    font-size: 0.85rem;
    color: #6c757d;
    line-height: 1.2;
}

.student-id {
    font-size: 0.8rem;
    color: #495057;
    font-weight: 500;
    background: #e9ecef;
    padding: 3px 8px;
    border-radius: 12px;
    display: inline-block;
}

.status-section {
    flex-shrink: 0;
}

.status-section .badge {
    font-size: 0.8rem;
    padding: 6px 10px;
    border-radius: 20px;
    font-weight: 500;
}

.record-details {
    padding: 16px;
    background: #f8f9fa;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding: 8px 0;
}

.detail-item:last-child {
    margin-bottom: 0;
}

.detail-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #495057;
    font-weight: 500;
    font-size: 0.85rem;
}

.detail-label i {
    color: #007bff;
    width: 16px;
    text-align: center;
}

.detail-value {
    color: #2d3748;
    font-size: 0.9rem;
    font-weight: 500;
}

.record-actions {
    padding: 16px;
    background: white;
}

.record-actions .btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.record-actions .btn:hover {
    transform: translateY(-1px);
}

/* Empty State Styles */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    background: white;
    border-radius: 12px;
    border: 2px dashed #dee2e6;
}

.empty-state i {
    font-size: 3rem;
    color: #6c757d;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h4 {
    color: #495057;
    margin-bottom: 15px;
    font-weight: 600;
}

.empty-state p {
    color: #6c757d;
    font-size: 0.95rem;
    line-height: 1.6;
    max-width: 400px;
    margin: 0 auto 20px auto;
}

/* Modal Styles */
.modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}

.modal-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    border-radius: 12px 12px 0 0;
}

.modal-title {
    color: #2d3748;
    font-weight: 600;
}

.modal-body {
    padding: 24px;
}

.modal-footer {
    border-top: 1px solid #e9ecef;
    padding: 20px 24px;
    gap: 10px;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .form-select {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .btn-modern {
        padding: 8px 16px;
        font-size: 0.9rem;
    }
    
    .btn-text {
        display: none;
    }
    
    .record-header {
        padding: 14px;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    
    .student-name {
        font-size: 1rem;
    }
    
    .student-email {
        font-size: 0.8rem;
    }
    
    .student-id {
        font-size: 0.75rem;
        padding: 2px 6px;
    }
    
    .record-details {
        padding: 14px;
    }
    
    .detail-item {
        margin-bottom: 10px;
        padding: 6px 0;
    }
    
    .detail-label {
        font-size: 0.8rem;
    }
    
    .detail-value {
        font-size: 0.85rem;
    }
    
    .record-actions {
        padding: 14px;
    }
    
    .empty-state {
        padding: 30px 15px;
    }
    
    .empty-state i {
        font-size: 2.5rem;
        margin-bottom: 15px;
    }
    
    .empty-state h4 {
        font-size: 1.1rem;
        margin-bottom: 10px;
    }
    
    .empty-state p {
        font-size: 0.9rem;
        max-width: 100%;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 16px 20px;
    }
    
    .modal-title-text {
        display: none;
    }
}

@media (max-width: 576px) {
    .form-select {
        padding: 6px 10px;
        font-size: 0.85rem;
    }
    
    .btn-modern {
        padding: 6px 12px;
        font-size: 0.85rem;
    }
    
    .record-header {
        padding: 12px;
    }
    
    .student-name {
        font-size: 0.95rem;
    }
    
    .student-email {
        font-size: 0.75rem;
    }
    
    .student-id {
        font-size: 0.7rem;
        padding: 2px 5px;
    }
    
    .status-section .badge {
        font-size: 0.75rem;
        padding: 4px 8px;
    }
    
    .record-details {
        padding: 12px;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
        margin-bottom: 12px;
        padding: 8px 0;
    }
    
    .detail-label {
        font-size: 0.75rem;
    }
    
    .detail-value {
        font-size: 0.8rem;
        margin-left: 24px;
    }
    
    .record-actions {
        padding: 12px;
    }
    
    .empty-state {
        padding: 25px 12px;
    }
    
    .empty-state i {
        font-size: 2rem;
        margin-bottom: 12px;
    }
    
    .empty-state h4 {
        font-size: 1rem;
        margin-bottom: 8px;
    }
    
    .empty-state p {
        font-size: 0.85rem;
    }
    
    .modal-body {
        padding: 16px;
    }
    
    .modal-footer {
        padding: 12px 16px;
    }
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Table hover effects for desktop */
@media (min-width: 768px) {
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
        transform: scale(1.01);
        transition: all 0.2s ease;
    }
}
</style>

<script>
function editAttendance(attendanceId, currentStatus, currentNotes) {
    document.getElementById('attendanceId').value = attendanceId;
    document.getElementById('newStatus').value = currentStatus;
    document.getElementById('notes').value = currentNotes;
    
    var modal = new bootstrap.Modal(document.getElementById('editAttendanceModal'));
    modal.show();
}
</script>

<?php require_once 'includes/footer.php'; ?> 