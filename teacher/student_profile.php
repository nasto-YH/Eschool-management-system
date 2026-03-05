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

// Get student_id from URL parameter
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    header('Location: classes.php');
    exit();
}

// Get student details with class information
$stmt = $conn->prepare('
    SELECT 
        s.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone,
        u.address,
        u.profile_picture,
        u.id as user_id,
        c.name as class_name,
        c.id as class_id
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE s.id = ? AND s.is_active = 1
');
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: classes.php');
    exit();
}

// Get attendance summary
$stmt = $conn->prepare('
    SELECT 
        COUNT(CASE WHEN status = "present" THEN 1 END) as present_count,
        COUNT(CASE WHEN status = "absent" THEN 1 END) as absent_count,
        COUNT(CASE WHEN status = "late" THEN 1 END) as late_count,
        COUNT(id) as total_attendance
    FROM student_attendance 
    WHERE student_id = ?
');
$stmt->execute([$student_id]);
$attendance = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent grades
$stmt = $conn->prepare('
    SELECT 
        sg.*,
        es.title as exam_title,
        es.exam_date,
        es.total_marks,
        s.name as subject_name
    FROM student_grades sg 
    LEFT JOIN exam_schedules es ON sg.exam_schedule_id = es.id 
    LEFT JOIN subjects s ON es.subject_id = s.id 
    WHERE sg.student_id = ? 
    ORDER BY es.exam_date DESC 
    LIMIT 5
');
$stmt->execute([$student_id]);
$recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent attendance records
$stmt = $conn->prepare('
    SELECT 
        a.*,
        DATE(a.date) as attendance_date
    FROM student_attendance a 
    WHERE a.student_id = ? 
    ORDER BY a.date DESC 
    LIMIT 10
');
$stmt->execute([$student_id]);
$recent_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Student Profile';
$active_page = 'classes';

require_once 'includes/header.php';
?>

<!-- Student Profile Header -->
<div class="content-card mb-4">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-user-graduate"></i>
                <h3>Student Profile</h3>
            </div>
            <div class="header-right">
                <a href="view_class_students.php?class_id=<?php echo $student['class_id']; ?>" class="btn-modern">
                    <i class="fas fa-arrow-left"></i>
                    Back to Class
                </a>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <div class="row">
            <div class="col-lg-3 col-md-12 text-center mb-4 mb-lg-0">
                <div class="student-profile-header">
                    <h4 class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h4>
                    <p class="student-id">Student ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                    <span class="badge bg-success">Active Student</span>
                </div>
            </div>
            <div class="col-lg-9 col-md-12">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <h5 class="info-section-title"><i class="fas fa-info-circle me-2"></i>Personal Information</h5>
                        <div class="info-list">
                            <div class="info-item">
                                <strong>Full Name:</strong>
                                <span><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Email:</strong>
                                <span><?php echo htmlspecialchars($student['email']); ?></span>
                            </div>
                            <?php if ($student['phone']): ?>
                            <div class="info-item">
                                <strong>Phone:</strong>
                                <span><?php echo htmlspecialchars($student['phone']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($student['address']): ?>
                            <div class="info-item">
                                <strong>Address:</strong>
                                <span><?php echo htmlspecialchars($student['address']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="info-item">
                                <strong>Enrolled:</strong>
                                <span><?php echo date('M j, Y', strtotime($student['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <h5 class="info-section-title"><i class="fas fa-graduation-cap me-2"></i>Academic Information</h5>
                        <div class="info-list">
                            <div class="info-item">
                                <strong>Class:</strong>
                                <span><?php echo htmlspecialchars($student['class_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Status:</strong>
                                <span class="badge bg-success">Active</span>
                            </div>
                            <div class="info-item">
                                <strong>Student ID:</strong>
                                <span><?php echo htmlspecialchars($student['student_id']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $attendance['present_count']; ?></div>
                <div class="stats-label">Present Days</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Good attendance</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-times"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $attendance['absent_count']; ?></div>
                <div class="stats-label">Absent Days</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-down"></i>
                    <span>Needs improvement</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $attendance['late_count']; ?></div>
                <div class="stats-label">Late Days</div>
                <div class="stats-trend">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Punctuality issue</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number">
                    <?php 
                    $attendance_rate = $attendance['total_attendance'] > 0 ? 
                        round(($attendance['present_count'] / $attendance['total_attendance']) * 100, 1) : 0;
                    echo $attendance_rate;
                    ?>%
                </div>
                <div class="stats-label">Attendance Rate</div>
                <div class="stats-trend">
                    <i class="fas fa-<?php echo $attendance_rate >= 80 ? 'check' : 'times'; ?>"></i>
                    <span><?php echo $attendance_rate >= 80 ? 'Good' : 'Needs attention'; ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity Tabs -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-chart-line"></i>
                <h3>Recent Activity</h3>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <ul class="nav nav-tabs nav-fill" id="activityTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="grades-tab" data-bs-toggle="tab" data-bs-target="#grades" type="button" role="tab">
                    <i class="fas fa-chart-line me-2"></i><span class="tab-text">Recent Grades</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button" role="tab">
                    <i class="fas fa-calendar-check me-2"></i><span class="tab-text">Attendance History</span>
                </button>
            </li>
        </ul>
        
        <div class="tab-content mt-3" id="activityTabsContent">
            <!-- Recent Grades Tab -->
            <div class="tab-pane fade show active" id="grades" role="tabpanel">
                <?php if (empty($recent_grades)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <h4>No grades recorded yet</h4>
                        <p>Grades will appear here once exams are completed.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Exam</th>
                                    <th>Subject</th>
                                    <th>Marks</th>
                                    <th>Remarks</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_grades as $grade): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($grade['exam_title']); ?></td>
                                        <td><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                        <td>
                                            <span class="">
                                                <?php echo $grade['marks_obtained']; ?>/<?php echo $grade['total_marks'] ?? 'N/A'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($grade['remarks'])): ?>
                                                <span class="text-muted"><?php echo htmlspecialchars($grade['remarks']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($grade['exam_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="d-md-none">
                        <?php foreach ($recent_grades as $grade): ?>
                            <div class="grade-card mb-3">
                                <div class="grade-header">
                                    <h6 class="exam-title"><?php echo htmlspecialchars($grade['exam_title']); ?></h6>
                                    <span class="subject-badge"><?php echo htmlspecialchars($grade['subject_name']); ?></span>
                                </div>
                                <div class="grade-details">
                                    <div class="grade-item">
                                        <span class="grade-label">Marks:</span>
                                        <span class="grade-value"><?php echo $grade['marks_obtained']; ?>/<?php echo $grade['total_marks'] ?? 'N/A'; ?></span>
                                    </div>
                                    <div class="grade-item">
                                        <span class="grade-label">Date:</span>
                                        <span class="grade-value"><?php echo date('M j, Y', strtotime($grade['exam_date'])); ?></span>
                                    </div>
                                    <?php if (!empty($grade['remarks'])): ?>
                                    <div class="grade-item">
                                        <span class="grade-label">Remarks:</span>
                                        <span class="grade-value"><?php echo htmlspecialchars($grade['remarks']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Attendance History Tab -->
            <div class="tab-pane fade" id="attendance" role="tabpanel">
                <?php if (empty($recent_attendance)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-check"></i>
                        <h4>No attendance records yet</h4>
                        <p>Attendance records will appear here once attendance is taken.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_attendance as $record): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($record['attendance_date'])); ?></td>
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
                                        <td><?php echo htmlspecialchars($record['notes'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="d-md-none">
                        <?php foreach ($recent_attendance as $record): ?>
                            <div class="attendance-card mb-3">
                                <div class="attendance-header">
                                    <div class="attendance-date">
                                        <i class="fas fa-calendar"></i>
                                        <span><?php echo date('M j, Y', strtotime($record['attendance_date'])); ?></span>
                                    </div>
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
                                <div class="attendance-details">
                                    <div class="attendance-item">
                                        <span class="attendance-label">Time:</span>
                                        <span class="attendance-value"><?php echo date('H:i', strtotime($record['created_at'])); ?></span>
                                    </div>
                                    <?php if (!empty($record['notes'])): ?>
                                    <div class="attendance-item">
                                        <span class="attendance-label">Notes:</span>
                                        <span class="attendance-value"><?php echo htmlspecialchars($record['notes']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

 

<style>
/* Student Profile Responsive Styles */

/* Profile Header Styles */
.student-profile-header {
    padding: 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
    border: 1px solid #dee2e6;
}

.student-name {
    margin: 0 0 10px 0;
    font-size: 1.5rem;
    font-weight: 600;
    color: #2d3748;
}

.student-id {
    margin: 0 0 15px 0;
    font-size: 0.9rem;
    color: #6c757d;
}

/* Information Section Styles */
.info-section-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #495057;
    margin-bottom: 15px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
}

.info-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #f1f3f4;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item strong {
    color: #495057;
    font-weight: 500;
    min-width: 80px;
}

.info-item span {
    color: #2d3748;
    text-align: right;
    word-break: break-word;
}

/* Tab Styles */
.nav-tabs {
    border-bottom: 2px solid #e9ecef;
}

.nav-tabs .nav-link {
    border: none;
    color: #6c757d;
    font-weight: 500;
    padding: 12px 20px;
    border-radius: 0;
    transition: all 0.3s ease;
}

.nav-tabs .nav-link:hover {
    color: #495057;
    background: #f8f9fa;
    border-color: transparent;
}

.nav-tabs .nav-link.active {
    color: #007bff;
    background: transparent;
    border-bottom: 2px solid #007bff;
}

/* Grade Card Styles */
.grade-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
    overflow: hidden;
    transition: all 0.3s ease;
}

.grade-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.grade-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.exam-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: #2d3748;
}

.subject-badge {
    background: #007bff;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.grade-details {
    padding: 15px;
}

.grade-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f1f3f4;
}

.grade-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.grade-label {
    font-weight: 500;
    color: #495057;
    font-size: 0.85rem;
}

.grade-value {
    color: #2d3748;
    font-size: 0.9rem;
}

/* Attendance Card Styles */
.attendance-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
    overflow: hidden;
    transition: all 0.3s ease;
}

.attendance-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.attendance-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 15px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.attendance-date {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #495057;
    font-weight: 500;
}

.attendance-date i {
    color: #007bff;
}

.attendance-details {
    padding: 15px;
}

.attendance-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f1f3f4;
}

.attendance-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.attendance-label {
    font-weight: 500;
    color: #495057;
    font-size: 0.85rem;
}

.attendance-value {
    color: #2d3748;
    font-size: 0.9rem;
}

/* Empty State Styles */
.empty-state {
    text-align: center;
    padding: 40px 20px;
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
    margin: 0 auto;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .student-profile-header {
        padding: 15px;
    }
    
    .student-name {
        font-size: 1.3rem;
    }
    
    .student-id {
        font-size: 0.85rem;
    }
    
    .info-section-title {
        font-size: 1rem;
        margin-bottom: 12px;
    }
    
    .info-item {
        padding: 8px 0;
        gap: 10px;
    }
    
    .info-item strong {
        min-width: 70px;
        font-size: 0.9rem;
    }
    
    .info-item span {
        font-size: 0.85rem;
    }
    
    .nav-tabs .nav-link {
        padding: 10px 15px;
        font-size: 0.9rem;
    }
    
    .tab-text {
        display: none;
    }
    
    .grade-header,
    .attendance-header {
        padding: 12px;
    }
    
    .exam-title {
        font-size: 0.9rem;
    }
    
    .subject-badge {
        font-size: 0.7rem;
        padding: 3px 6px;
    }
    
    .grade-details,
    .attendance-details {
        padding: 12px;
    }
    
    .grade-item,
    .attendance-item {
        margin-bottom: 8px;
        padding: 6px 0;
    }
    
    .grade-label,
    .attendance-label {
        font-size: 0.8rem;
    }
    
    .grade-value,
    .attendance-value {
        font-size: 0.85rem;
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
}

@media (max-width: 576px) {
    .student-profile-header {
        padding: 12px;
    }
    
    .student-name {
        font-size: 1.2rem;
    }
    
    .student-id {
        font-size: 0.8rem;
    }
    
    .info-section-title {
        font-size: 0.95rem;
        margin-bottom: 10px;
    }
    
    .info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
        padding: 10px 0;
    }
    
    .info-item strong {
        min-width: auto;
        font-size: 0.85rem;
    }
    
    .info-item span {
        text-align: left;
        font-size: 0.9rem;
    }
    
    .nav-tabs .nav-link {
        padding: 8px 12px;
        font-size: 0.85rem;
    }
    
    .grade-header,
    .attendance-header {
        padding: 10px;
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .exam-title {
        font-size: 0.85rem;
    }
    
    .subject-badge {
        font-size: 0.65rem;
        padding: 2px 5px;
    }
    
    .grade-details,
    .attendance-details {
        padding: 10px;
    }
    
    .grade-item,
    .attendance-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
        margin-bottom: 10px;
        padding: 8px 0;
    }
    
    .grade-label,
    .attendance-label {
        font-size: 0.75rem;
    }
    
    .grade-value,
    .attendance-value {
        font-size: 0.8rem;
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
</style>

<?php require_once 'includes/footer.php'; ?> 