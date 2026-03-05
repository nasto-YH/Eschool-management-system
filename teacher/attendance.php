<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check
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
$teacher_id = $teacher ? $teacher['id'] : null;

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

// Get current weekday and time
$weekday = strtolower(date('l'));
$now = date('H:i:s');
$today = date('Y-m-d');

// Get teacher's schedule for today
$stmt = $pdo->prepare("
    SELECT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, 
           ts.start_time, ts.end_time, sl.name as room_name, sl.building, sl.floor,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND cs.schedule_date = ?
    ORDER BY ts.start_time
");
$stmt->execute([$teacher_id, $today]);
$todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Find the current lesson for this teacher
$stmt = $pdo->prepare(
    "SELECT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, 
           ts.start_time, ts.end_time, sl.name as room_name, sl.building, sl.floor,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND ts.start_time <= ? AND ts.end_time >= ?
    LIMIT 1"
);
$stmt->execute([$teacher_id, $weekday, $now, $now]);
$current_lesson = $stmt->fetch(PDO::FETCH_ASSOC);

// Get attendance statistics for the teacher
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
    FROM student_attendance 
    WHERE teacher_id = ? AND date = ?
");
$stmt->execute([$teacher_id, $today]);
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get weekly attendance summary
$week_start = date('Y-m-d', strtotime('monday this week'));
$week_end = date('Y-m-d', strtotime('sunday this week'));
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_count
    FROM student_attendance 
    WHERE teacher_id = ? AND date BETWEEN ? AND ?
");
$stmt->execute([$teacher_id, $week_start, $week_end]);
$week_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// If no current lesson, show overview page
if (!$current_lesson) {
    $page_title = 'Attendance Overview';
    $active_page = 'attendance';
    require_once 'includes/header.php';
    ?>

                <!-- Statistics Cards Row -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                            <div class="stats-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['present_count'] ?? 0; ?></div>
                                <div class="stats-label">Present Today</div>
                                <div class="stats-trend">
                                    <i class="fas fa-arrow-up"></i>
                                    <span>On Time</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
                            <div class="stats-icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['absent_count'] ?? 0; ?></div>
                                <div class="stats-label">Absent Today</div>
                                <div class="stats-trend">
                                    <i class="fas fa-arrow-down"></i>
                                    <span>Missing</span>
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
                                <div class="stats-number"><?php echo $today_stats['late_count'] ?? 0; ?></div>
                                <div class="stats-label">Late Today</div>
                                <div class="stats-trend">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span>Delayed</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
                            <div class="stats-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number"><?php echo $today_stats['excused_count'] ?? 0; ?></div>
                                <div class="stats-label">Excused Today</div>
                                <div class="stats-trend">
                                    <i class="fas fa-file-alt"></i>
                                    <span>Documented</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule Overview -->
    <div class="row mb-4">
                    <div class="col-12">
            <div class="content-card">
                <div class="card-header-modern">
                    <div class="header-content">
                        <div class="header-left">
                            <i class="fas fa-calendar-day"></i>
                            <h3>Today's Schedule</h3>
                            </div>
                        <div class="header-right">
                            <a href="schedule.php" class="btn-modern">
                                <i class="fas fa-external-link-alt"></i>
                                View Full Schedule
                            </a>
                                        </div>
                    </div>
                </div>
                <div class="card-body-modern">
                    <?php if (empty($todays_schedule)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h4>No Classes Today</h4>
                            <p>You have no classes scheduled for today. Enjoy your day!</p>
                                    </div>
                                <?php else: ?>
                        <div class="schedule-list">
                                                <?php foreach ($todays_schedule as $lesson): ?>
                                                    <?php 
                                                        $lesson_time = date('H:i', strtotime($lesson['start_time'])) . ' - ' . date('H:i', strtotime($lesson['end_time']));
                                                        $is_current = ($lesson['start_time'] <= $now && $lesson['end_time'] >= $now);
                                                        $is_past = ($lesson['end_time'] < $now);
                                                        $is_future = ($lesson['start_time'] > $now);
                                                    ?>
                                <div class="schedule-item <?php echo $is_current ? 'current' : ''; ?>">
                                    <div class="time-slot">
                                        <i class="fas fa-clock"></i>
                                        <span><?php echo $lesson_time; ?></span>
                                                            <?php if ($is_current): ?>
                                            <span class="status-badge current">Current</span>
                                                            <?php endif; ?>
                                    </div>
                                    <div class="lesson-info">
                                        <h4><?php echo htmlspecialchars($lesson['subject_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($lesson['class_name']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt"></i>
                                                            <?php echo htmlspecialchars($lesson['room_name']); ?>
                                                            </small>
                                    </div>
                                    <div class="lesson-status">
                                                            <?php if ($is_current): ?>
                                            <span class="status-badge current">In Progress</span>
                                                            <?php elseif ($is_past): ?>
                                            <span class="status-badge completed">Completed</span>
                                                            <?php else: ?>
                                            <span class="status-badge upcoming">Upcoming</span>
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

                <!-- Attendance Statistics -->
    <div class="row">
                    <!-- Today's Statistics -->
        <div class="col-lg-6 mb-4">
            <div class="content-card">
                <div class="card-header-modern">
                    <div class="header-content">
                        <div class="header-left">
                            <i class="fas fa-calendar-day"></i>
                            <h3>Today's Summary</h3>
                            </div>
                                            </div>
                                            </div>
                <div class="card-body-modern">
                    <?php if ($today_stats && $today_stats['total_records'] > 0): ?>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="h4 text-success mb-1"><?php echo $today_stats['present_count']; ?></div>
                                <small class="text-muted">Present</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-danger mb-1"><?php echo $today_stats['absent_count']; ?></div>
                                <small class="text-muted">Absent</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-warning mb-1"><?php echo $today_stats['late_count']; ?></div>
                                <small class="text-muted">Late</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-info mb-1"><?php echo $today_stats['excused_count']; ?></div>
                                <small class="text-muted">Excused</small>
                                            </div>
                                            </div>
                        <div class="mt-3">
                            <?php 
                            $total = $today_stats['total_records'];
                            $present_rate = $total > 0 ? ($today_stats['present_count'] / $total) * 100 : 0;
                            ?>
                            <div class="progress">
                                <div class="progress-bar bg-success" style="width: <?php echo $present_rate; ?>%"></div>
                                        </div>
                            <small class="text-muted">Attendance Rate: <?php echo round($present_rate, 1); ?>%</small>
                                    </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-pie"></i>
                            <h4>No attendance data</h4>
                            <p>Start taking attendance to see statistics</p>
                                </div>
                    <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Weekly Statistics -->
        <div class="col-lg-6 mb-4">
            <div class="content-card">
                <div class="card-header-modern">
                    <div class="header-content">
                        <div class="header-left">
                            <i class="fas fa-calendar-week"></i>
                            <h3>This Week's Summary</h3>
                            </div>
                                            </div>
                                            </div>
                <div class="card-body-modern">
                    <?php if ($week_stats && $week_stats['total_records'] > 0): ?>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="h4 text-success mb-1"><?php echo $week_stats['present_count']; ?></div>
                                <small class="text-muted">Present</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-danger mb-1"><?php echo $week_stats['absent_count']; ?></div>
                                <small class="text-muted">Absent</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-warning mb-1"><?php echo $week_stats['late_count']; ?></div>
                                <small class="text-muted">Late</small>
                                    </div>
                                    <div class="col-6 mb-3">
                                <div class="h4 text-info mb-1"><?php echo $week_stats['excused_count']; ?></div>
                                <small class="text-muted">Excused</small>
                                            </div>
                                            </div>
                        <div class="mt-3">
                            <?php 
                            $total = $week_stats['total_records'];
                            $present_rate = $total > 0 ? ($week_stats['present_count'] / $total) * 100 : 0;
                            ?>
                            <div class="progress">
                                <div class="progress-bar bg-success" style="width: <?php echo $present_rate; ?>%"></div>
                                        </div>
                            <small class="text-muted">Weekly Attendance Rate: <?php echo round($present_rate, 1); ?>%</small>
                                    </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-pie"></i>
                            <h4>No weekly data</h4>
                            <p>Weekly statistics will appear here</p>
                                </div>
                    <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

    <?php require_once 'includes/footer.php'; ?>
    <?php exit; ?>
<?php } ?>

<?php
// If we have a current lesson, show attendance form
$class_id = $current_lesson['class_id'];
$subject_id = $current_lesson['subject_id'];
$class = ['name' => $current_lesson['class_name']];
$subjects = [['id' => $subject_id, 'name' => $current_lesson['subject_name']]];
$selected_subject = $subject_id;

// Get students in class
$stmt = $pdo->prepare(
    "SELECT s.id, s.student_id, u.first_name, u.last_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name"
);
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle attendance submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    foreach ($_POST['attendance'] as $student_id => $status) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $stmt = $pdo->prepare("
            INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $remarks, $_SESSION['user_id']]);
    }
    $success = 'Attendance saved successfully!';
}

// Get today's attendance if exists
$today = date('Y-m-d');
$existing = [];
$stmt = $pdo->prepare("SELECT student_id, status, remarks FROM student_attendance WHERE class_id = ? AND teacher_id = ? AND subject_id = ? AND date = ?");
$stmt->execute([$class_id, $teacher_id, $subject_id, $today]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    $existing[$row['student_id']] = $row;
}

$page_title = 'Take Attendance';
$active_page = 'attendance';
require_once 'includes/header.php';
?>

<!-- Current Lesson Info -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                            <i class="fas fa-chalkboard"></i>
                        <h3>Current Lesson</h3>
            </div>
                    <div class="header-right">
                        <div class="text-end">
                            <div class="h5 mb-1"><?php echo date('H:i', strtotime($current_lesson['start_time'])); ?> - <?php echo date('H:i', strtotime($current_lesson['end_time'])); ?></div>
                            <small class="text-muted"><?php echo count($students); ?> students</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                    <div class="row">
                        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                            <div class="detail-item">
                                <i class="fas fa-chalkboard"></i>
                                <div>
                                    <strong>Class:</strong><br>
                                    <span class="text-primary"><?php echo htmlspecialchars($class['name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                            <div class="detail-item">
                                <i class="fas fa-book"></i>
                                <div>
                                    <strong>Subject:</strong><br>
                                    <span class="text-success"><?php echo htmlspecialchars($current_lesson['subject_name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                            <div class="detail-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <div>
                                    <strong>Room:</strong><br>
                                    <span class="text-info"><?php echo htmlspecialchars($current_lesson['room_name']); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <div>
                                    <strong>Time Remaining:</strong><br>
                                    <span class="text-warning" id="timeRemaining">Calculating...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php elseif ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-bolt"></i>
                        <h3>Quick Actions</h3>
                        </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="quick-actions">
                    <div class="row">
                        <div class="col-6 col-md-3 mb-2">
                            <button type="button" class="action-btn primary w-100" onclick="markAllPresent()">
                                <i class="fas fa-check-circle"></i>
                                <span class="action-text">Mark All Present</span>
                            </button>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <button type="button" class="action-btn warning w-100" onclick="markAllAbsent()">
                                <i class="fas fa-times-circle"></i>
                                <span class="action-text">Mark All Absent</span>
                            </button>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <button type="button" class="action-btn info w-100" onclick="markAllLate()">
                                <i class="fas fa-clock"></i>
                                <span class="action-text">Mark All Late</span>
                            </button>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <button type="button" class="action-btn success w-100" onclick="clearAll()">
                                <i class="fas fa-undo"></i>
                                <span class="action-text">Clear All</span>
                            </button>
                        </div>
                    </div>
                </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Form -->
<form method="post" class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-clipboard-check"></i>
                <h3>Student Attendance</h3>
            </div>
            <div class="header-right">
                        <div class="text-muted">
                            <small>Last updated: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span></small>
                        </div>
                    </div>
                </div>
    </div>
    <div class="card-body-modern">
                    <!-- Desktop Table View -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th style="width: 120px;">Student ID</th>
                                    <th>Name</th>
                                    <th style="width: 150px;">Status</th>
                                    <th style="width: 200px;">Remarks</th>
                                    <th style="width: 100px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                    <tr class="attendance-row" data-student-id="<?php echo $sid; ?>">
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?php echo $i + 1; ?></span>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($student['student_id']); ?></code>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <i class="fas fa-user-circle fa-2x text-muted"></i>
                                                </div>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <select name="attendance[<?php echo $sid; ?>]" class="form-select form-select-sm attendance-select" required onchange="updateRowStatus(this)">
                                                <?php $cur = $existing[$sid]['status'] ?? ''; ?>
                                                <option value="" <?php if ($cur==='') echo 'selected'; ?>>- Select -</option>
                                                <option value="present" <?php if ($cur==='present') echo 'selected'; ?>>
                                                    ✅ Present
                                                </option>
                                                <option value="absent" <?php if ($cur==='absent') echo 'selected'; ?>>
                                                    ❌ Absent
                                                </option>
                                                <option value="late" <?php if ($cur==='late') echo 'selected'; ?>>
                                                    ⏰ Late
                                                </option>
                                                <option value="excused" <?php if ($cur==='excused') echo 'selected'; ?>>
                                                    📝 Excused
                                                </option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control form-control-sm" 
                                                   placeholder="Add remarks..." 
                                                   value="<?php echo htmlspecialchars($existing[$sid]['remarks'] ?? ''); ?>">
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-success btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'present')" title="Mark Present">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'absent')" title="Mark Absent">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="markStudent(<?php echo $sid; ?>, 'late')" title="Mark Late">
                                                    <i class="fas fa-clock"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="d-md-none">
                        <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                            <div class="student-attendance-card mb-3" data-student-id="<?php echo $sid; ?>">
                                <div class="card-header">
                                    <div class="student-info">
                                        <div class="student-number">
                                            <span class="badge bg-secondary"><?php echo $i + 1; ?></span>
                                        </div>
                                        <div class="student-details">
                                            <h6 class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                            <code class="student-id"><?php echo htmlspecialchars($student['student_id']); ?></code>
                                        </div>
                                    </div>
                                    <div class="avatar-sm">
                                        <i class="fas fa-user-circle fa-2x text-muted"></i>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <div class="status-section mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-user-check me-2"></i>Attendance Status
                                        </label>
                                        <select name="attendance[<?php echo $sid; ?>]" class="form-select attendance-select" required onchange="updateCardStatus(this)">
                                            <?php $cur = $existing[$sid]['status'] ?? ''; ?>
                                            <option value="" <?php if ($cur==='') echo 'selected'; ?>>- Select Status -</option>
                                            <option value="present" <?php if ($cur==='present') echo 'selected'; ?>>
                                                ✅ Present
                                            </option>
                                            <option value="absent" <?php if ($cur==='absent') echo 'selected'; ?>>
                                                ❌ Absent
                                            </option>
                                            <option value="late" <?php if ($cur==='late') echo 'selected'; ?>>
                                                ⏰ Late
                                            </option>
                                            <option value="excused" <?php if ($cur==='excused') echo 'selected'; ?>>
                                                📝 Excused
                                            </option>
                                        </select>
                                    </div>
                                    
                                    <div class="remarks-section mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-sticky-note me-2"></i>Remarks (Optional)
                                        </label>
                                        <input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control" 
                                               placeholder="Add any remarks..." 
                                               value="<?php echo htmlspecialchars($existing[$sid]['remarks'] ?? ''); ?>">
                                    </div>
                                    
                                    <div class="quick-actions-mobile">
                                        <div class="row">
                                            <div class="col-4">
                                                <button type="button" class="btn btn-outline-success btn-sm w-100" onclick="markStudent(<?php echo $sid; ?>, 'present')" title="Mark Present">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </div>
                                            <div class="col-4">
                                                <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="markStudent(<?php echo $sid; ?>, 'absent')" title="Mark Absent">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            <div class="col-4">
                                                <button type="button" class="btn btn-outline-warning btn-sm w-100" onclick="markStudent(<?php echo $sid; ?>, 'late')" title="Mark Late">
                                                    <i class="fas fa-clock"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted">Total Students: <strong><?php echo count($students); ?></strong></span>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-secondary me-2" onclick="previewAttendance()">
                                <i class="fas fa-eye me-1"></i> Preview
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Attendance
                            </button>
                        </div>
                    </div>
                </div>
            </form>
    
    <script>
        // Time remaining calculator
        function updateTimeRemaining() {
            const endTime = new Date('<?php echo date('Y-m-d'); ?> <?php echo $current_lesson['end_time']; ?>');
            const now = new Date();
            const diff = endTime - now;
            
            if (diff > 0) {
                const hours = Math.floor(diff / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                
                document.getElementById('timeRemaining').innerHTML = 
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            } else {
                document.getElementById('timeRemaining').innerHTML = 'Time Expired';
            }
        }
        
        // Update time every second
        setInterval(updateTimeRemaining, 1000);
        updateTimeRemaining();
        
        // Update last update time
        function updateLastUpdate() {
            const now = new Date();
            document.getElementById('lastUpdate').textContent = now.toLocaleTimeString();
        }
        setInterval(updateLastUpdate, 1000);

        // Quick action functions
        function markAllPresent() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'present';
                updateRowStatus(select);
            });
        }
        
        function markAllAbsent() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'absent';
                updateRowStatus(select);
            });
        }
        
        function markAllLate() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'late';
                updateRowStatus(select);
            });
        }
        
        function clearAll() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = '';
                updateRowStatus(select);
            });
        }
        
        // Mark individual student
        function markStudent(studentId, status) {
            const select = document.querySelector(`select[name="attendance[${studentId}]"]`);
            select.value = status;
            updateRowStatus(select);
        }
        
        // Update row status styling
        function updateRowStatus(select) {
            const row = select.closest('.attendance-row');
            row.className = 'attendance-row';
            
            switch(select.value) {
                case 'present':
                    row.classList.add('table-success');
                    break;
                case 'absent':
                    row.classList.add('table-danger');
                    break;
                case 'late':
                    row.classList.add('table-warning');
                    break;
                case 'excused':
                    row.classList.add('table-info');
                    break;
            }
        }
        
        // Preview attendance
        function previewAttendance() {
            let present = 0, absent = 0, late = 0, excused = 0, unmarked = 0;
            
            document.querySelectorAll('.attendance-select').forEach(select => {
                switch(select.value) {
                    case 'present': present++; break;
                    case 'absent': absent++; break;
                    case 'late': late++; break;
                    case 'excused': excused++; break;
                    default: unmarked++; break;
                }
            });
            
            const total = present + absent + late + excused + unmarked;
            const message = `Attendance Preview:\n` +
                          `✅ Present: ${present}\n` +
                          `❌ Absent: ${absent}\n` +
                          `⏰ Late: ${late}\n` +
                          `📝 Excused: ${excused}\n` +
                          `❓ Unmarked: ${unmarked}\n` +
                          `📊 Total: ${total}`;
            
            alert(message);
        }
        
        // Initialize row statuses
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                updateRowStatus(select);
            });
        });
    </script>

<?php require_once 'includes/footer.php'; ?>
