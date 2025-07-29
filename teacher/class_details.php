<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check (from profile.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();
$page_title = 'Class Details';
$active_page = 'classes';

// Get class and subject IDs from URL
$class_id = $_GET['class_id'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$class_id || !$subject_id) {
    echo '<div class="alert alert-danger">Invalid class or subject ID.</div>';
    require_once 'includes/footer.php';
    exit();
}

// Verify teacher has access to this class
$stmt = $pdo->prepare("
    SELECT tc.*, c.name as class_name, c.description as class_description, c.capacity,
           s.name as subject_name, s.code as subject_code,
           acs.name as session_name
    FROM teacher_classes tc
    JOIN classes c ON tc.class_id = c.id
    JOIN subjects s ON tc.subject_id = s.id
    JOIN academic_sessions acs ON tc.academic_session_id = acs.id
    WHERE tc.teacher_id = ? AND tc.class_id = ? AND tc.subject_id = ? AND acs.is_active = 1
");
$stmt->execute([$teacher['id'], $class_id, $subject_id]);
$class_info = $stmt->fetch();

if (!$class_info) {
    echo '<div class="alert alert-danger">You don\'t have access to this class.</div>';
    require_once 'includes/footer.php';
    exit();
}

// Get students in this class
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone,
           COUNT(sa.id) as attendance_count,
           COUNT(CASE WHEN sa.status = 'present' THEN 1 END) as present_count,
           COUNT(CASE WHEN sa.status = 'absent' THEN 1 END) as absent_count,
           COUNT(CASE WHEN sa.status = 'late' THEN 1 END) as late_count
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN student_attendance sa ON s.id = sa.student_id 
        AND sa.class_id = ? AND sa.subject_id = ?
    WHERE s.class_id = ? AND s.is_active = 1
    GROUP BY s.id
    ORDER BY u.last_name, u.first_name
");
$stmt->execute([$class_id, $subject_id, $class_id]);
$students = $stmt->fetchAll();

// Get recent attendance records
$stmt = $pdo->prepare("
    SELECT sa.*, u.first_name, u.last_name
    FROM student_attendance sa
    JOIN students s ON sa.student_id = s.id
    JOIN users u ON s.user_id = u.id
    WHERE sa.class_id = ? AND sa.subject_id = ?
    ORDER BY sa.date DESC, sa.created_at DESC
    LIMIT 10
");
$stmt->execute([$class_id, $subject_id]);
$recent_attendance = $stmt->fetchAll();

// Get recent grades
$stmt = $pdo->prepare("
    SELECT sg.*, u.first_name, u.last_name, et.name as exam_type
    FROM student_grades sg
    JOIN students s ON sg.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.class_id = ? AND es.subject_id = ?
    ORDER BY sg.created_at DESC
    LIMIT 10
");
$stmt->execute([$class_id, $subject_id]);
$recent_grades = $stmt->fetchAll();
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white mb-0">
                        <i class="fas fa-chalkboard-teacher me-2"></i>
                        Scratch E-School
                    </h4>
                    <small class="text-white-50">Teacher Panel</small>
                    <p class="text-white-50 mt-2">Welcome, <?php echo htmlspecialchars($teacher['first_name']); ?></p>
                </div>
                <ul class="nav flex-column">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='dashboard') echo ' active'; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Academic Management -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Academic</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='classes') echo ' active'; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='schedule') echo ' active'; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            <span>Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='attendance') echo ' active'; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    
                    <!-- Assessment -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Assessment</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='grades') echo ' active'; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Grades</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='exams') echo ' active'; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            <span>Exams</span>
                        </a>
                    </li>
                    
                    <!-- Resources -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Resources</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='courses') echo ' active'; ?>" href="courses.php">
                            <i class="fas fa-book"></i>
                            <span>Course Materials</span>
                        </a>
                    </li>
                    
                    <!-- Communication -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Communication</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='parent_chat') echo ' active'; ?>" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            <span>Parent Chat</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='tickets') echo ' active'; ?>" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Support Tickets</span>
                        </a>
                    </li>
                    
                    <!-- Account -->
                    <li class="nav-item mt-3">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-white-50">
                            <span>Account</span>
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='profile') echo ' active'; ?>" href="profile.php">
                            <i class="fas fa-user-cog"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="pt-3 pb-2 mb-3">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="text-muted"><?php echo date('l, F j, Y'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- PAGE CONTENT STARTS HERE -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0">
                                <i class="fas fa-chalkboard me-2"></i>
                                <?php echo htmlspecialchars($class_info['class_name']); ?>
                            </h4>
                            <p class="mb-0"><?php echo htmlspecialchars($class_info['subject_name']); ?> (<?php echo htmlspecialchars($class_info['subject_code']); ?>)</p>
                        </div>
                        <div class="text-end">
                            <p class="mb-0">Session: <?php echo htmlspecialchars($class_info['session_name']); ?></p>
                            <p class="mb-0">Students: <?php echo count($students); ?>/<?php echo $class_info['capacity']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($class_info['class_description']): ?>
                        <p class="mb-0"><strong>Description:</strong> <?php echo htmlspecialchars($class_info['class_description']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Students List -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Students (<?php echo count($students); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($students)): ?>
                        <p class="text-muted">No students enrolled in this class.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover datatable">
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Attendance</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                                            <td>
                                                <?php if ($student['attendance_count'] > 0): ?>
                                                    <span class="badge bg-success"><?php echo $student['present_count']; ?> Present</span>
                                                    <span class="badge bg-danger"><?php echo $student['absent_count']; ?> Absent</span>
                                                    <span class="badge bg-warning"><?php echo $student['late_count']; ?> Late</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No Records</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="student_profile.php?student_id=<?php echo $student['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="attendance.php?class_id=<?php echo $class_id; ?>&subject_id=<?php echo $subject_id; ?>&student_id=<?php echo $student['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-clipboard-check"></i>
                                                </a>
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

        <!-- Quick Actions & Recent Activity -->
        <div class="col-md-4">
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="attendance.php?class_id=<?php echo $class_id; ?>&subject_id=<?php echo $subject_id; ?>" 
                           class="btn btn-success">
                            <i class="fas fa-clipboard-check me-2"></i>Take Attendance
                        </a>
                        <a href="grades.php?class_id=<?php echo $class_id; ?>&subject_id=<?php echo $subject_id; ?>" 
                           class="btn btn-info">
                            <i class="fas fa-chart-line me-2"></i>Manage Grades
                        </a>
                        <a href="courses.php?class_id=<?php echo $class_id; ?>&subject_id=<?php echo $subject_id; ?>" 
                           class="btn btn-warning">
                            <i class="fas fa-book me-2"></i>Course Materials
                        </a>
                                                                <a href="parent_chat.php?class_id=<?php echo $class_id; ?>" 
                           class="btn btn-primary">
                            <i class="fas fa-comments me-2"></i>Class Chat
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Attendance -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Attendance</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_attendance)): ?>
                        <p class="text-muted small">No recent attendance records.</p>
                    <?php else: ?>
                        <?php foreach ($recent_attendance as $attendance): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <small class="fw-bold"><?php echo htmlspecialchars($attendance['first_name'] . ' ' . $attendance['last_name']); ?></small>
                                    <br>
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($attendance['date'])); ?></small>
                                </div>
                                <span class="badge bg-<?php echo $attendance['status'] == 'present' ? 'success' : ($attendance['status'] == 'absent' ? 'danger' : 'warning'); ?>">
                                    <?php echo ucfirst($attendance['status']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Grades -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Recent Grades</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_grades)): ?>
                        <p class="text-muted small">No recent grade records.</p>
                    <?php else: ?>
                        <?php foreach ($recent_grades as $grade): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <small class="fw-bold"><?php echo htmlspecialchars($grade['first_name'] . ' ' . $grade['last_name']); ?></small>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($grade['exam_type']); ?></small>
                                </div>
                                <span class="badge bg-info"><?php echo $grade['score']; ?>%</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</main>
    </div>
</div>
<style>
    .sidebar {
        min-height: 100vh;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    }
    .sidebar .nav-link {
        color: rgba(255,255,255,0.8);
        padding: 0.75rem 1rem;
        border-radius: 0.375rem;
        margin: 0.125rem 0.5rem;
        transition: all 0.3s ease;
    }
    .sidebar .nav-link:hover,
    .sidebar .nav-link.active {
        color: white;
        background-color: rgba(255,255,255,0.1);
        transform: translateX(5px);
    }
            .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .sidebar-heading {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        .sidebar .nav-link {
            border-radius: 8px;
            margin: 2px 8px;
            padding: 12px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            transform: translateX(8px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #fff;
            font-weight: 600;
        }
        .sidebar .nav-link span {
            font-size: 0.9rem;
        }
    .main-content {
        background-color: #f8f9fa;
        min-height: 100vh;
    }
</style>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>