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

$page_title = "Student Attendance Management";
require_once 'includes/header.php';

// Get student ID from URL parameter
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    echo '<script>showError("Student ID is required."); window.location.href = "students.php";</script>';
    exit();
}

// Get student information
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, c.name as class_name, acs.name as session_name
    FROM students s 
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN academic_sessions acs ON s.academic_session_id = acs.id
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    echo '<script>showError("Student not found."); window.location.href = "students.php";</script>';
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_attendance':
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $attendance_date = $_POST['attendance_date'];
                $status = $_POST['status'];
                $remarks = trim($_POST['remarks']);
                
                // Check if attendance already exists
                $stmt = $pdo->prepare("SELECT id FROM student_attendance WHERE student_id = ? AND class_id = ? AND subject_id = ? AND date = ?");
                $stmt->execute([$student_id, $class_id, $subject_id, $attendance_date]);
                if ($stmt->fetch()) {
                    $error_message = "Attendance record already exists for this student, class, subject, and date.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    if ($stmt->execute([$student_id, $class_id, $subject_id, $_SESSION['user_id'], $attendance_date, $status, $remarks, $_SESSION['user_id']])) {
                        $success_message = "Attendance record added successfully!";
                    } else {
                        $error_message = "Error adding attendance record.";
                    }
                }
                break;
                
            case 'update_attendance':
                $attendance_id = $_POST['attendance_id'];
                $status = $_POST['status'];
                $remarks = trim($_POST['remarks']);
                
                $stmt = $pdo->prepare("
                    UPDATE student_attendance 
                    SET status = ?, remarks = ?, updated_at = NOW() 
                    WHERE id = ? AND student_id = ?
                ");
                if ($stmt->execute([$status, $remarks, $attendance_id, $student_id])) {
                    $success_message = "Attendance record updated successfully!";
                } else {
                    $error_message = "Error updating attendance record.";
                }
                break;
                
            case 'delete_attendance':
                $attendance_id = $_POST['attendance_id'];
                
                $stmt = $pdo->prepare("DELETE FROM student_attendance WHERE id = ? AND student_id = ?");
                if ($stmt->execute([$attendance_id, $student_id])) {
                    $success_message = "Attendance record deleted successfully!";
                } else {
                    $error_message = "Error deleting attendance record.";
                }
                break;
        }
    }
}

// Get attendance statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
    FROM student_attendance 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$attendance_stats = $stmt->fetch();

// Calculate attendance rate
$total_attendance = $attendance_stats['total_records'];
$present_rate = $total_attendance > 0 ? round(($attendance_stats['present_count'] / $total_attendance) * 100, 1) : 0;

// Helper function to interpolate between two hex colors
function interpolateColor($color1_hex, $color2_hex, $factor) {
    // Remove # if present
    $color1_hex = ltrim($color1_hex, '#');
    $color2_hex = ltrim($color2_hex, '#');

    // Convert hex to RGB components
    $r1 = hexdec(substr($color1_hex, 0, 2));
    $g1 = hexdec(substr($color1_hex, 2, 2));
    $b1 = hexdec(substr($color1_hex, 4, 2));

    $r2 = hexdec(substr($color2_hex, 0, 2));
    $g2 = hexdec(substr($color2_hex, 2, 2));
    $b2 = hexdec(substr($color2_hex, 4, 2));

    // Interpolate each channel
    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);

    // Convert back to hex
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Get primary and secondary colors from header.php scope (defined there)
// Assuming $primary_color and $secondary_color are available from includes/header.php
global $primary_color, $secondary_color; // Ensure these are accessible

$card_gradients = [];
$num_cards = 4;
for ($i = 0; $i < $num_cards; $i++) {
    // Calculate interpolation factors for the start and end of each card's gradient
    $start_factor = $i / ($num_cards - 1); // 0, 1/3, 2/3, 1
    $end_factor = ($i + 1) / $num_cards; // 1/4, 2/4, 3/4, 1
    
    // Interpolate colors
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    // Create linear gradient string for the current card
    $card_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
}

// Get attendance records
$stmt = $pdo->prepare("
    SELECT 
        sa.*,
        c.name as class_name,
        sub.name as subject_name,
        u.first_name, u.last_name
    FROM student_attendance sa
    LEFT JOIN classes c ON sa.class_id = c.id
    LEFT JOIN subjects sub ON sa.subject_id = sub.id
    LEFT JOIN users u ON sa.created_by = u.id
    WHERE sa.student_id = ?
    ORDER BY sa.date DESC, sa.created_at DESC
");
$stmt->execute([$student_id]);
$attendance_records = $stmt->fetchAll();

// Get classes and subjects for the form
$stmt = $pdo->prepare("SELECT id, name FROM classes ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM subjects ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();
?>

<div class="container-fluid">
    <!-- Student Information Header -->
    <div class="row g-3 g-md-4 mb-3 mb-md-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                        <div>
                            <h4 class="mb-2 mb-md-3 fw-bold text-dark">
                                <i class="fas fa-clipboard-check me-2 text-warning"></i>
                                <span class="d-none d-sm-inline">Student Attendance Records</span>
                                <span class="d-sm-none">Attendance Records</span>
                            </h4>
                            <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-3">
                                <p class="mb-1 mb-sm-0">
                                    <i class="fas fa-user me-1 text-primary"></i>
                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                </p>
                                <p class="mb-1 mb-sm-0">
                                    <i class="fas fa-graduation-cap me-1 text-info"></i>
                                    <strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] ?? 'Not Assigned'); ?>
                                </p>
                                <p class="mb-1 mb-sm-0">
                                    <i class="fas fa-calendar me-1 text-success"></i>
                                    <strong>Session:</strong> <?php echo htmlspecialchars($student['session_name'] ?? 'Not Assigned'); ?>
                                </p>
                            </div>
                        </div>
                        <a href="students.php" class="btn btn-secondary btn-lg-md">
                            <i class="fas fa-arrow-left me-1"></i>
                            <span class="d-none d-sm-inline">Back to Students</span>
                            <span class="d-sm-none">Back</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Responsive Attendance Statistics -->
    <div class="row g-2 g-md-3 g-lg-4 mb-3 mb-md-4">
        <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
            <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
                <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                    <div class="text-center text-sm-start mb-2 mb-sm-0">
                        <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $attendance_stats['present_count']; ?></h3>
                        <p class="mb-0 text-white-75 small fs-6">Present</p>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
            <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
                <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                    <div class="text-center text-sm-start mb-2 mb-sm-0">
                        <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $attendance_stats['absent_count']; ?></h3>
                        <p class="mb-0 text-white-75 small fs-6">Absent</p>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-times-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
            <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
                <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                    <div class="text-center text-sm-start mb-2 mb-sm-0">
                        <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $attendance_stats['late_count']; ?></h3>
                        <p class="mb-0 text-white-75 small fs-6">Late</p>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-clock text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
            <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[3]; ?>;">
                <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                    <div class="text-center text-sm-start mb-2 mb-sm-0">
                        <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $present_rate; ?>%</h3>
                        <p class="mb-0 text-white-75 small fs-6">Attendance Rate</p>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-percentage text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Records Table -->
    <div class="row g-3 g-md-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header p-3 p-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-list me-2 text-primary"></i>
                        <span class="d-none d-sm-inline">Attendance Records</span>
                        <span class="d-sm-none">Records</span>
                    </h5>
                    <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#attendanceModal">
                        <i class="fas fa-plus me-1"></i>
                        <span class="d-none d-sm-inline">Add Attendance</span>
                        <span class="d-sm-none">Add</span>
                    </button>
                </div>
                <div class="card-body p-0 p-md-3">
                    <?php if (empty($attendance_records)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Attendance Records</h5>
                            <p class="text-muted">This student has no attendance records yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="px-3">Date</th>
                                        <th class="px-3 d-none d-md-table-cell">Class</th>
                                        <th class="px-3 d-none d-md-table-cell">Subject</th>
                                        <th class="px-3">Status</th>
                                        <th class="px-3 d-none d-lg-table-cell">Remarks</th>
                                        <th class="px-3 d-none d-md-table-cell">Created By</th>
                                        <th class="px-3 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance_records as $record): ?>
                                        <tr>
                                            <td class="px-3">
                                                <div class="d-flex flex-column">
                                                    <strong class="text-primary">
                                                        <?php echo date('M d, Y', strtotime($record['date'])); ?>
                                                    </strong>
                                                    <small class="text-muted d-md-none">
                                                        <?php echo htmlspecialchars($record['class_name'] ?? 'N/A'); ?> - 
                                                        <?php echo htmlspecialchars($record['subject_name'] ?? 'N/A'); ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td class="px-3 d-none d-md-table-cell">
                                                <?php echo htmlspecialchars($record['class_name'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="px-3 d-none d-md-table-cell">
                                                <?php echo htmlspecialchars($record['subject_name'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="px-3">
                                                <?php
                                                $status_colors = [
                                                    'present' => 'success',
                                                    'absent' => 'danger',
                                                    'late' => 'warning',
                                                    'excused' => 'info'
                                                ];
                                                $status_icons = [
                                                    'present' => 'check-circle',
                                                    'absent' => 'times-circle',
                                                    'late' => 'clock',
                                                    'excused' => 'info-circle'
                                                ];
                                                $color = $status_colors[$record['status']] ?? 'secondary';
                                                $icon = $status_icons[$record['status']] ?? 'question-circle';
                                                ?>
                                                <span class="badge bg-<?php echo $color; ?>">
                                                    <i class="fas fa-<?php echo $icon; ?> me-1"></i>
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-3 d-none d-lg-table-cell">
                                                <?php echo htmlspecialchars($record['remarks'] ?? '-'); ?>
                                            </td>
                                            <td class="px-3 d-none d-md-table-cell">
                                                <?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?>
                                            </td>
                                            <td class="px-3">
                                                <div class="d-flex justify-content-center gap-1 flex-wrap">
                                                    <button type="button" class="btn btn-primary btn-sm" 
                                                            onclick="editAttendance(<?php echo $record['id']; ?>, '<?php echo $record['status']; ?>', '<?php echo htmlspecialchars($record['remarks'] ?? ''); ?>')"
                                                            title="Edit Attendance">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-sm" 
                                                            onclick="deleteAttendance(<?php echo $record['id']; ?>)"
                                                            title="Delete Attendance">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Attendance Modal -->
<div class="modal fade" id="attendanceModal" tabindex="-1" aria-labelledby="attendanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="attendanceModalLabel">
                    <span class="d-none d-sm-inline">Add Attendance Record</span>
                    <span class="d-sm-none">Add Record</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="attendanceForm" method="POST">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="attendanceAction" value="add_attendance">
                    <input type="hidden" name="attendance_id" id="attendanceId">
                    
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="class_id" class="form-label fw-bold">Class</label>
                            <select class="form-select" id="class_id" name="class_id" required>
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" <?php echo ($student['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="subject_id" class="form-label fw-bold">Subject</label>
                            <select class="form-select" id="subject_id" name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="attendance_date" class="form-label fw-bold">Date</label>
                            <input type="date" class="form-control" id="attendance_date" name="attendance_date" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="status" class="form-label fw-bold">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Select Status</option>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="excused">Excused</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label for="remarks" class="form-label fw-bold">Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter any additional remarks..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-lg-md" id="submitAttendanceBtn">
                        <span class="d-none d-sm-inline">Save Attendance</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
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

/* Enhanced Text Utilities */
.text-white-75 {
    color: rgba(255, 255, 255, 0.75) !important;
}

.small {
    font-size: 0.875em !important;
}

/* Enhanced Statistics Cards Responsiveness */
.stats-card {
    transition: all 0.3s ease;
    min-height: 120px;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

/* Mobile Statistics Cards - Compact Design */
@media (max-width: 767.98px) {
    .stats-card {
        margin-bottom: 0.75rem !important;
    }
    
    .stats-card .card-body {
        padding: 0.75rem !important;
        min-height: 80px;
    }
    
    .stats-card h3 {
        font-size: 1.25rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .stats-card p {
        font-size: 0.75rem !important;
        margin-bottom: 0 !important;
    }
    
    .stats-card i {
        font-size: 1.5rem !important;
        opacity: 0.6;
    }
    
    /* Reduce spacing between cards on mobile */
    .row.g-2.g-md-3.g-lg-4 {
        margin-bottom: 1rem !important;
    }
    
    /* Make cards more compact on very small screens */
    @media (max-width: 575.98px) {
        .stats-card .card-body {
            padding: 0.5rem !important;
            min-height: 70px;
        }
        
        .stats-card h3 {
            font-size: 1.1rem !important;
        }
        
        .stats-card p {
            font-size: 0.7rem !important;
        }
        
        .stats-card i {
            font-size: 1.25rem !important;
        }
    }
}

/* Tablet Statistics Cards - Medium size */
@media (min-width: 768px) and (max-width: 991.98px) {
    .stats-card .card-body {
        padding: 1rem !important;
    }
    
    .stats-card h3 {
        font-size: 1.5rem !important;
    }
    
    .stats-card p {
        font-size: 0.85rem !important;
    }
    
    .stats-card i {
        font-size: 1.75rem !important;
    }
}

/* Desktop Statistics Cards - Full size */
@media (min-width: 992px) {
    .stats-card .card-body {
        padding: 1.25rem !important;
    }
    
    .stats-card h3 {
        font-size: 1.75rem !important;
    }
    
    .stats-card p {
        font-size: 0.9rem !important;
    }
    
    .stats-card i {
        font-size: 2rem !important;
    }
}

/* Enhanced Table Responsiveness */
@media (max-width: 767.98px) {
    .table-responsive {
        border: none;
    }
    
    .table th, .table td {
        padding: 0.5rem 0.25rem !important;
        font-size: 0.875rem;
    }
    
    .table th {
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
}

/* Enhanced Badge Styling */
.badge {
    font-weight: 500;
    letter-spacing: 0.025em;
}

.badge i {
    font-size: 0.75em;
}

/* Enhanced Button Styling */
.btn-lg-md {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
    font-weight: 500;
}

@media (min-width: 768px) {
    .btn-lg-md {
        padding: 0.75rem 1.5rem;
        font-size: 1rem;
    }
}

/* Enhanced Card Styling */
.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

/* Enhanced Typography */
h4, h5 {
    color: #2c3e50;
    font-weight: 600;
}

.text-primary {
    color: #3498db !important;
}

.text-success {
    color: #27ae60 !important;
}

.text-warning {
    color: #f39c12 !important;
}

.text-danger {
    color: #e74c3c !important;
}

.text-info {
    color: #17a2b8 !important;
}

/* Enhanced Spacing */
.g-3 > * {
    margin-bottom: 1rem;
}

@media (min-width: 768px) {
    .g-3 > * {
        margin-bottom: 1.5rem;
    }
}

/* Enhanced Shadows */
.shadow-sm {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
}

/* Enhanced Form Controls */
.form-control, .form-select {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.form-control:focus, .form-select:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
}

/* Enhanced Modal Styling */
.modal-header.bg-primary {
    background: linear-gradient(135deg, #3498db, #2980b9) !important;
}

.modal-title {
    font-weight: 600;
}

/* Enhanced Loading States */
.btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

/* Enhanced Responsive Text */
@media (max-width: 575.98px) {
    .d-sm-none {
        display: inline !important;
    }
    
    .d-none.d-sm-inline {
        display: none !important;
    }
}
</style>

<script>
// Set default date to today
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('attendance_date').value = today;
});

function editAttendance(id, status, remarks) {
    document.getElementById('attendanceAction').value = 'update_attendance';
    document.getElementById('attendanceId').value = id;
    document.getElementById('status').value = status;
    document.getElementById('remarks').value = remarks;
    
    // Update modal title and button
    document.getElementById('attendanceModalLabel').innerHTML = `
        <span class="d-none d-sm-inline">Edit Attendance Record</span>
        <span class="d-sm-none">Edit Record</span>
    `;
    document.getElementById('submitAttendanceBtn').innerHTML = `
        <span class="d-none d-sm-inline">Update Attendance</span>
        <span class="d-sm-none">Update</span>
    `;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('attendanceModal'));
    modal.show();
}

function deleteAttendance(id) {
    if (confirm('Are you sure you want to delete this attendance record?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_attendance">
            <input type="hidden" name="attendance_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Reset form when modal is closed
document.getElementById('attendanceModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('attendanceForm').reset();
    document.getElementById('attendanceAction').value = 'add_attendance';
    document.getElementById('attendanceId').value = '';
    
    // Reset modal title and button
    document.getElementById('attendanceModalLabel').innerHTML = `
        <span class="d-none d-sm-inline">Add Attendance Record</span>
        <span class="d-sm-none">Add Record</span>
    `;
    document.getElementById('submitAttendanceBtn').innerHTML = `
        <span class="d-none d-sm-inline">Save Attendance</span>
        <span class="d-sm-none">Save</span>
    `;
    
    // Set default date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('attendance_date').value = today;
});
</script>

<?php require_once 'includes/footer.php'; ?> 