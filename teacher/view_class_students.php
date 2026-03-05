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
$teacher_id = $teacher ? $teacher['id'] : null;

// Get class_id from URL parameter
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$class_id) {
    header('Location: classes.php');
    exit();
}

// Get class details
$stmt = $conn->prepare('SELECT c.*, s.name as subject_name 
    FROM classes c 
    LEFT JOIN teacher_classes tc ON c.id = tc.class_id 
    LEFT JOIN subjects s ON tc.subject_id = s.id 
    WHERE c.id = ?');
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    header('Location: classes.php');
    exit();
}

// Get students in this class with attendance summary
$stmt = $conn->prepare('
    SELECT 
        s.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone,
        u.profile_picture,
        u.id as user_id,
        COUNT(CASE WHEN a.status = "present" THEN 1 END) as present_count,
        COUNT(CASE WHEN a.status = "absent" THEN 1 END) as absent_count,
        COUNT(CASE WHEN a.status = "late" THEN 1 END) as late_count,
        COUNT(a.id) as total_attendance
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN student_attendance a ON s.id = a.student_id 
    WHERE s.class_id = ? AND s.is_active = 1 
    GROUP BY s.id 
    ORDER BY u.first_name, u.last_name
');
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Class Students';
$active_page = 'classes';



require_once 'includes/header.php';
?>

<!-- Class Header Section -->
<div class="content-card mb-4">
                            <div class="card-header-modern">
                                <div class="header-content">
                                    <div class="header-left">
                <i class="fas fa-users"></i>
                <h3><?php echo htmlspecialchars($class['name']); ?> - Students</h3>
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
                                <div class="row">
                                    <div class="col-md-6">
                <h5><i class="fas fa-info-circle me-2"></i>Class Information</h5>
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between">
                                            <strong>Class Name:</strong>
                        <span><?php echo htmlspecialchars($class['name']); ?></span>
                                        </div>
                    <?php if ($class['subject_name']): ?>
                    <div class="d-flex justify-content-between">
                                            <strong>Subject:</strong>
                        <span><?php echo htmlspecialchars($class['subject_name']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between">
                        <strong>Total Students:</strong>
                        <span class="badge bg-primary"><?php echo count($students); ?></span>
                    </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                <h5><i class="fas fa-chart-bar me-2"></i>Attendance Overview</h5>
                <?php
                $total_present = array_sum(array_column($students, 'present_count'));
                $total_absent = array_sum(array_column($students, 'absent_count'));
                $total_late = array_sum(array_column($students, 'late_count'));
                $total_attendance = array_sum(array_column($students, 'total_attendance'));
                $attendance_rate = $total_attendance > 0 ? round(($total_present / $total_attendance) * 100, 1) : 0;
                ?>
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between">
                        <strong>Present:</strong>
                        <span class="badge bg-success"><?php echo $total_present; ?></span>
                                        </div>
                    <div class="d-flex justify-content-between">
                        <strong>Absent:</strong>
                        <span class="badge bg-danger"><?php echo $total_absent; ?></span>
                                        </div>
                    <div class="d-flex justify-content-between">
                        <strong>Late:</strong>
                        <span class="badge bg-warning"><?php echo $total_late; ?></span>
                                    </div>
                    <div class="d-flex justify-content-between">
                        <strong>Attendance Rate:</strong>
                        <span class="badge bg-info"><?php echo $attendance_rate; ?>%</span>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

<!-- Students List Section -->
                        <div class="content-card">
                            <div class="card-header-modern">
                                <div class="header-content">
                                    <div class="header-left">
                                        <i class="fas fa-user-graduate"></i>
                                        <h3>Students List</h3>
                                    </div>
                                    <div class="header-right">
                                        <span class="badge bg-primary"><?php echo count($students); ?> Students</span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body-modern">
        <?php if (empty($students)): ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h4>No students found</h4>
                <p>There are no students enrolled in this class.</p>
                                </div>
                                <?php else: ?>
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover exam-schedules-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Contact</th>
                            <th>Attendance</th>
                            <th>Performance</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted">ID: <?php echo htmlspecialchars($student['student_id']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <small><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($student['email']); ?></small>
                                        <?php if ($student['phone']): ?>
                                            <small><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($student['phone']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="d-flex justify-content-between">
                                            <small>Present:</small>
                                            <span class="badge bg-success"><?php echo $student['present_count']; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Absent:</small>
                                            <span class="badge bg-danger"><?php echo $student['absent_count']; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Late:</small>
                                            <span class="badge bg-warning"><?php echo $student['late_count']; ?></span>
                                        </div>
                                        <?php if ($student['total_attendance'] > 0): ?>
                                            <?php $student_rate = round(($student['present_count'] / $student['total_attendance']) * 100, 1); ?>
                                            <div class="d-flex justify-content-between">
                                                <small>Rate:</small>
                                                <span class="badge bg-<?php echo $student_rate >= 80 ? 'success' : ($student_rate >= 60 ? 'warning' : 'danger'); ?>">
                                                    <?php echo $student_rate; ?>%
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="d-flex justify-content-between">
                                            <small>Status:</small>
                                            <span class="badge bg-success">Active</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small>Enrolled:</small>
                                            <small class="text-muted"><?php echo date('M Y', strtotime($student['created_at'])); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <a href="student_profile.php?student_id=<?php echo $student['id']; ?>" 
                                           class="exam-action-btn primary" title="View Profile">
                                            <i class="fas fa-eye"></i>
                                            <span>Profile</span>
                                        </a>
                                        <a href="attendance.php?class_id=<?php echo $class_id; ?>&student_id=<?php echo $student['id']; ?>" 
                                           class="exam-action-btn success" title="Take Attendance">
                                            <i class="fas fa-clipboard-check"></i>
                                            <span>Attendance</span>
                                        </a>
                                        <a href="grades.php?class_id=<?php echo $class_id; ?>&student_id=<?php echo $student['id']; ?>" 
                                           class="exam-action-btn warning" title="View Grades">
                                            <i class="fas fa-chart-line"></i>
                                            <span>Grades</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="d-md-none">
                <?php foreach ($students as $student): ?>
                    <?php 
                        $student_rate = 0;
                        if ($student['total_attendance'] > 0) {
                            $student_rate = round(($student['present_count'] / $student['total_attendance']) * 100, 1);
                        }
                    ?>
                    <div class="student-card mb-3">
                        <div class="student-card-header">
                            <div class="student-info">
                                <h5 class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h5>
                                <p class="student-id">ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                            </div>
                            <div class="student-status">
                                <span class="badge bg-success">Active</span>
                            </div>
                        </div>
                        
                        <div class="student-card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-envelope"></i>
                                    <span>Email:</span>
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($student['email']); ?></div>
                            </div>
                            
                            <?php if ($student['phone']): ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-phone"></i>
                                    <span>Phone:</span>
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($student['phone']); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar"></i>
                                    <span>Enrolled:</span>
                                </div>
                                <div class="info-value"><?php echo date('M Y', strtotime($student['created_at'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="attendance-section">
                            <h6 class="section-title">Attendance Summary</h6>
                            <div class="attendance-grid">
                                <div class="attendance-item">
                                    <span class="attendance-label">Present</span>
                                    <span class="badge bg-success"><?php echo $student['present_count']; ?></span>
                                </div>
                                <div class="attendance-item">
                                    <span class="attendance-label">Absent</span>
                                    <span class="badge bg-danger"><?php echo $student['absent_count']; ?></span>
                                </div>
                                <div class="attendance-item">
                                    <span class="attendance-label">Late</span>
                                    <span class="badge bg-warning"><?php echo $student['late_count']; ?></span>
                                </div>
                                <?php if ($student['total_attendance'] > 0): ?>
                                <div class="attendance-item">
                                    <span class="attendance-label">Rate</span>
                                    <span class="badge bg-<?php echo $student_rate >= 80 ? 'success' : ($student_rate >= 60 ? 'warning' : 'danger'); ?>">
                                        <?php echo $student_rate; ?>%
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="student-actions">
                            <a href="student_profile.php?student_id=<?php echo $student['id']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i>
                                <span>Profile</span>
                            </a>
                            <a href="attendance.php?class_id=<?php echo $class_id; ?>&student_id=<?php echo $student['id']; ?>" 
                               class="btn btn-sm btn-outline-success">
                                <i class="fas fa-clipboard-check"></i>
                                <span>Attendance</span>
                            </a>
                            <a href="grades.php?class_id=<?php echo $class_id; ?>&student_id=<?php echo $student['id']; ?>" 
                               class="btn btn-sm btn-outline-warning">
                                <i class="fas fa-chart-line"></i>
                                <span>Grades</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </div>

<style>
/* Mobile Student Card Styles */
.student-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
    overflow: hidden;
    transition: all 0.3s ease;
}

.student-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.student-card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.student-name {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
}

.student-id {
    margin: 5px 0 0 0;
    font-size: 0.8rem;
    color: #6c757d;
}

.student-status .badge {
    font-size: 0.75rem;
    padding: 4px 8px;
}

.student-card-body {
    padding: 15px;
}

.info-row {
    display: flex;
    align-items: center;
    margin-bottom: 12px;
    padding: 8px 0;
    border-bottom: 1px solid #f1f3f4;
}

.info-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.info-label {
    display: flex;
    align-items: center;
    min-width: 80px;
    font-weight: 500;
    color: #495057;
    font-size: 0.85rem;
}

.info-label i {
    margin-right: 8px;
    color: #007bff;
    width: 16px;
    text-align: center;
}

.info-value {
    flex: 1;
    color: #2d3748;
    font-size: 0.9rem;
    word-break: break-word;
}

.attendance-section {
    padding: 15px;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.section-title {
    margin: 0 0 12px 0;
    font-size: 0.9rem;
    font-weight: 600;
    color: #495057;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.attendance-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.attendance-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    background: white;
    border-radius: 6px;
    border: 1px solid #e9ecef;
}

.attendance-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.attendance-item .badge {
    font-size: 0.75rem;
    padding: 3px 6px;
}

.student-actions {
    padding: 15px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    border-top: 1px solid #e9ecef;
    background: #f8f9fa;
}

.student-actions .btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 15px;
    font-size: 0.85rem;
    font-weight: 500;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.student-actions .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .student-card-header {
        padding: 12px;
    }
    
    .student-name {
        font-size: 1rem;
    }
    
    .student-id {
        font-size: 0.75rem;
    }
    
    .student-card-body,
    .attendance-section,
    .student-actions {
        padding: 12px;
    }
    
    .info-row {
        margin-bottom: 10px;
        padding: 6px 0;
    }
    
    .info-label {
        min-width: 70px;
        font-size: 0.8rem;
    }
    
    .info-value {
        font-size: 0.85rem;
    }
    
    .attendance-grid {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    
    .attendance-item {
        padding: 6px 10px;
    }
    
    .attendance-label {
        font-size: 0.75rem;
    }
    
    .student-actions .btn {
        padding: 8px 12px;
        font-size: 0.8rem;
    }
}

/* Ensure table is hidden on mobile */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

/* Ensure cards are hidden on desktop */
@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
