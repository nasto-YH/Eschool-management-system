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

$page_title = 'Exams Management';
$active_page = 'exams';

// --- PAGE-SPECIFIC LOGIC ---
// Get teachers exam schedules
$stmt = $pdo->prepare("
    SELECT es.*, et.name as exam_type_name, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, acs.name as session_name
    FROM exam_schedules es
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN salles sl ON es.salle_id = sl.id
    JOIN academic_sessions acs ON es.academic_session_id = acs.id
    WHERE es.teacher_id = :teacher_id
    ORDER BY es.exam_date DESC, es.start_time
");
$stmt->execute(['teacher_id' => $teacher['id']]);
$exam_schedules = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
    </style>
</head>
<body>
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
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='dashboard') echo ' active'; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='classes') echo ' active'; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='schedule') echo ' active'; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='attendance') echo ' active'; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='grades') echo ' active'; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='exams') echo ' active'; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='courses') echo ' active'; ?>" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='chat') echo ' active'; ?>" href="chat.php">
                            <i class="fas fa-comments"></i>
                            Chat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='tickets') echo ' active'; ?>" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='profile') echo ' active'; ?>" href="profile.php">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-alt me-2"></i>Exam Schedules
                    </h5>
                </div>
                <div class="card-body">
<?php
// Exam stats
$total_exams = count($exam_schedules);
$upcoming_exams = count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) >= strtotime(date('Y-m-d')); }));
$past_exams = $total_exams - $upcoming_exams;
$types = count(array_unique(array_column($exam_schedules, 'exam_type_id')));
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center stat-card">
            <div class="card-body">
                <div class="fs-3 fw-bold text-primary"><?php echo $total_exams; ?></div>
                <div class="text-muted">Total Exams</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center stat-card">
            <div class="card-body">
                <div class="fs-3 fw-bold text-success"><?php echo $upcoming_exams; ?></div>
                <div class="text-muted">Upcoming</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center stat-card">
            <div class="card-body">
                <div class="fs-3 fw-bold text-secondary"><?php echo $past_exams; ?></div>
                <div class="text-muted">Past</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center stat-card">
            <div class="card-body">
                <div class="fs-3 fw-bold text-info"><?php echo $types; ?></div>
                <div class="text-muted">Exam Types</div>
            </div>
        </div>
    </div>
</div>
<?php if (empty($exam_schedules)): ?>
    <div class="text-center py-5">
        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">No Exam Schedules</h5>
        <p class="text-muted">You have no scheduled exams assigned to you yet.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
                            <table class="table table-hover align-middle">
    <thead class="table-light">
        <tr>
            <th>Exam Type</th>
            <th>Subject</th>
            <th>Class</th>
            <th>Date &amp; Time</th>
            <th>Room</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($exam_schedules as $exam): ?>
            <?php
                $exam_date = strtotime($exam['exam_date']);
                $now = strtotime(date('Y-m-d'));
                $status = ($exam_date >= $now) ? 'Upcoming' : 'Past';
                $badge = ($status === 'Upcoming') ? 'success' : 'secondary';
                $start = strtotime($exam['start_time']);
                $end = strtotime($exam['end_time']);
                $duration = ($end && $start) ? round(($end - $start) / 60) : '';
            ?>
            <tr>
                <td>
                    <span class="badge bg-primary">
                        <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                    </span>
                </td>
                <td>
                    <strong><?php echo htmlspecialchars($exam['subject_name']); ?></strong>
                    <br>
                    <small class="text-muted"><?php echo htmlspecialchars($exam['subject_code']); ?></small>
                </td>
                <td>
                    <?php echo htmlspecialchars($exam['class_name']); ?>
                </td>
                <td>
                    <span class="fw-bold"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></span><br>
                    <span class="text-muted"><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></span>
                </td>
                <td>
                    <span class="fw-bold"><?php echo htmlspecialchars($exam['salle_name']); ?></span><br>
                    <small class="text-muted">
                        <?php echo htmlspecialchars($exam['building']); ?>, Floor <?php echo htmlspecialchars($exam['floor']); ?><br>
                        Capacity: <?php echo $exam['capacity']; ?> | <?php echo ucfirst(str_replace('_', ' ', $exam['room_type'])); ?> Room
                    </small>
                </td>
                <td>
                    <?php echo $duration ? $duration . ' min' : '-'; ?>
                </td>
                <td>
                    <span class="badge bg-<?php echo $badge; ?>">
                        <?php echo $status; ?>
                    </span>
                </td>
                <td>
                    <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>"
   class="btn btn-sm btn-success" title="Enter grades for this exam">
    <i class="fas fa-pen"></i> Enter Grades
</a>
                </td>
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
    </div>

    <!-- Exam Statistics -->
    <?php if (!empty($exam_schedules)): ?>
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count($exam_schedules); ?></h3>
                        <p>Total Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) >= time(); })); ?></h3>
                        <p>Upcoming Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) < time(); })); ?></h3>
                        <p>Past Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_unique(array_column($exam_schedules, 'exam_type_id'))); ?></h3>
                        <p>Exam Types</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>