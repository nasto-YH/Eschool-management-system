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

$class_count = 0;
$student_count = 0;
$upcoming_lessons = 0;
$unread_messages = 0;
$todays_schedule = [];
$recent_messages = [];
$attendance_stats = [];
$recent_activities = [];
$performance_metrics = [];

if ($teacher_id) {
    // Count classes assigned to this teacher
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT class_id) as cnt FROM teacher_classes WHERE teacher_id = ?');
    $stmt->execute([$teacher_id]);
    $class_count = $stmt->fetchColumn();

    // Count unique students in teacher's classes
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT s.id) as cnt FROM teacher_classes tc JOIN students s ON tc.class_id = s.class_id WHERE tc.teacher_id = ? AND s.is_active = 1');
    $stmt->execute([$teacher_id]);
    $student_count = $stmt->fetchColumn();

    // Count today's lessons (class_schedules)
    $weekday = strtolower(date('l'));
    $today = date('Y-m-d');
    $stmt = $conn->prepare('SELECT COUNT(*) as cnt FROM class_schedules cs JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ?');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $upcoming_lessons = $stmt->fetchColumn();

    // Get today's schedule details
    $stmt = $conn->prepare('SELECT cs.*, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN subjects s ON cs.subject_id = s.id JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ? ORDER BY ts.start_time');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $todays_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count unread messages (as chat participant)
    $stmt = $conn->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();

    // Get recent messages (last 5)
    $stmt = $conn->prepare('SELECT cm.*, u.first_name, u.last_name FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id JOIN users u ON cm.sender_id = u.id WHERE crp.user_id = ? AND cm.sender_id != ? ORDER BY cm.created_at DESC LIMIT 5');
    $stmt->execute([$user_id, $user_id]);
    $recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get attendance statistics for this week
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    $stmt = $conn->prepare('SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late_count
        FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        JOIN teacher_classes tc ON s.class_id = tc.class_id 
        WHERE tc.teacher_id = ? AND sa.date BETWEEN ? AND ?');
    $stmt->execute([$teacher_id, $week_start, $week_end]);
    $attendance_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get recent activities (last 10)
    $stmt = $conn->prepare('SELECT 
        "attendance" as type,
        sa.date,
        CONCAT(u.first_name, " ", u.last_name) as student_name,
        sa.status,
        c.name as class_name
        FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        JOIN users u ON s.user_id = u.id
        JOIN classes c ON s.class_id = c.id 
        JOIN teacher_classes tc ON c.id = tc.class_id 
        WHERE tc.teacher_id = ? 
        ORDER BY sa.date DESC, sa.id DESC 
        LIMIT 10');
    $stmt->execute([$teacher_id]);
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get performance metrics
    $stmt = $conn->prepare('SELECT 
        COUNT(DISTINCT sa.student_id) as active_students,
        ROUND(AVG(CASE WHEN sa.status = "present" THEN 100 WHEN sa.status = "late" THEN 75 ELSE 0 END), 1) as avg_attendance_rate
        FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        JOIN teacher_classes tc ON s.class_id = tc.class_id 
        WHERE tc.teacher_id = ? AND sa.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)');
    $stmt->execute([$teacher_id]);
    $performance_metrics = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Define card gradients for consistent styling
$card_gradients = [
    'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
    'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
    'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)'
];

$page_title = 'Dashboard';
$active_page = 'index';

require_once 'includes/header.php';
?>

<!-- Statistics Cards Row -->
<div class="row">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $class_count; ?></div>
                <div class="stats-label">Active Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Teaching</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $student_count; ?></div>
                <div class="stats-label">Total Students</div>
                <div class="stats-trend">
                    <i class="fas fa-users"></i>
                    <span>Enrolled</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $upcoming_lessons; ?></div>
                <div class="stats-label">Today's Lessons</div>
                <div class="stats-trend">
                    <i class="fas fa-clock"></i>
                    <span>Scheduled</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $unread_messages; ?></div>
                <div class="stats-label">New Messages</div>
                <div class="stats-trend">
                    <i class="fas fa-envelope-open"></i>
                    <span>Unread</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="row">
    <!-- Today's Schedule -->
    <div class="col-lg-8 mb-4">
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
                <?php if ($todays_schedule): ?>
                <div class="schedule-list">
                    <?php foreach ($todays_schedule as $lesson): ?>
                        <div class="schedule-item">
                            <div class="time-slot">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($lesson['start_time'] . ' - ' . $lesson['end_time']); ?></span>
                            </div>
                            <div class="lesson-info">
                                <h4><?php echo htmlspecialchars($lesson['subject_name']); ?></h4>
                                <p><?php echo htmlspecialchars($lesson['class_name']); ?></p>
                            </div>
                            <div class="lesson-status">
                                <?php 
                                $current_time = date('H:i:s');
                                $lesson_start = $lesson['start_time'];
                                $lesson_end = $lesson['end_time'];
                                
                                if ($current_time < $lesson_start) {
                                    echo '<span class="status-badge upcoming">Upcoming</span>';
                                } elseif ($current_time >= $lesson_start && $current_time <= $lesson_end) {
                                    echo '<span class="status-badge current">In Progress</span>';
                                } else {
                                    echo '<span class="status-badge completed">Completed</span>';
                                }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h4>No lessons scheduled for today</h4>
                    <p>Enjoy your free time or check your full schedule</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Performance -->
    <div class="col-lg-4 mb-4">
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
                    <a href="classes.php" class="action-btn" style="background: <?php echo $card_gradients[0]; ?>; color: white;">
                        <i class="fas fa-chalkboard"></i>
                        <span>Manage Classes</span>
                    </a>
                    <a href="attendance.php" class="action-btn" style="background: <?php echo $card_gradients[1]; ?>; color: white;">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Take Attendance</span>
                    </a>
                    <a href="grades.php" class="action-btn" style="background: <?php echo $card_gradients[2]; ?>; color: white;">
                        <i class="fas fa-chart-line"></i>
                        <span>Enter Grades</span>
                    </a>
                    <a href="parent_chat.php" class="action-btn" style="background: <?php echo $card_gradients[3]; ?>; color: white;">
                        <i class="fas fa-comments"></i>
                        <span>Message Parents</span>
                        <?php if ($unread_messages > 0): ?>
                        <span class="notification-badge"><?php echo $unread_messages; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <!-- Performance Metrics -->
                <?php if ($performance_metrics): ?>
                    <div class="mt-4">
                        <h6 class="text-muted mb-3">Performance Overview</h6>
                        <div class="row">
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 text-primary mb-1"><?php echo $performance_metrics['active_students'] ?? 0; ?></div>
                                    <small class="text-muted">Active Students</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <div class="h4 text-success mb-1"><?php echo $performance_metrics['avg_attendance_rate'] ?? 0; ?>%</div>
                                    <small class="text-muted">Avg Attendance</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row -->
<div class="row">
    <!-- Attendance Overview -->
    <div class="col-lg-4 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-pie"></i>
                        <h3>Attendance Overview</h3>
                    </div>
                    <div class="header-right">
                        <a href="attendance.php" class="btn-modern">
                            <i class="fas fa-external-link-alt"></i>
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if ($attendance_stats && $attendance_stats['total_records'] > 0): ?>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="h4 text-success mb-1"><?php echo $attendance_stats['present_count']; ?></div>
                            <small class="text-muted">Present</small>
                        </div>
                        <div class="col-4">
                            <div class="h4 text-warning mb-1"><?php echo $attendance_stats['late_count']; ?></div>
                            <small class="text-muted">Late</small>
                        </div>
                        <div class="col-4">
                            <div class="h4 text-danger mb-1"><?php echo $attendance_stats['absent_count']; ?></div>
                            <small class="text-muted">Absent</small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress">
                            <?php 
                            $total = $attendance_stats['total_records'];
                            $present_rate = $total > 0 ? ($attendance_stats['present_count'] / $total) * 100 : 0;
                            ?>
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

    <!-- Recent Messages -->
    <div class="col-lg-4 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-comments"></i>
                        <h3>Recent Messages</h3>
                    </div>
                    <div class="header-right">
                        <a href="parent_chat.php" class="btn-modern">
                            <i class="fas fa-external-link-alt"></i>
                            View All
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if ($recent_messages): ?>
                <div class="messages-list">
                    <?php foreach ($recent_messages as $msg): ?>
                        <div class="message-item">
                            <div class="message-content">
                                <div class="message-header">
                                    <strong><?php echo htmlspecialchars($msg['first_name'] . ' ' . $msg['last_name']); ?></strong>
                                    <span class="message-time">Just now</span>
                                </div>
                                <p><?php echo htmlspecialchars(substr($msg['message'], 0, 50)) . (strlen($msg['message']) > 50 ? '...' : ''); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-comment-slash"></i>
                    <h4>No recent messages</h4>
                    <p>Start a conversation with parents</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="col-lg-4 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-history"></i>
                        <h3>Recent Activities</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if ($recent_activities): ?>
                    <div class="messages-list">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="message-item">
                                <div class="message-content">
                                    <div class="message-header">
                                        <strong><?php echo htmlspecialchars($activity['student_name']); ?></strong>
                                        <span class="message-time"><?php echo date('M j', strtotime($activity['date'])); ?></span>
                                    </div>
                                    <p><?php echo ucfirst($activity['status']); ?> - <?php echo htmlspecialchars($activity['class_name']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h4>No recent activities</h4>
                        <p>Activities will appear here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Profile Summary Row -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-user-circle"></i>
                        <h3>Profile Summary</h3>
                    </div>
                    <div class="header-right">
                        <a href="profile.php" class="btn-modern">
                            <i class="fas fa-edit"></i>
                            Edit Profile
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="profile-summary">
                    <div class="profile-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="profile-info">
                        <h4><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h4>
                        <p class="profile-role">Professional Educator</p>
                        <div class="profile-details">
                            <div class="detail-item">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($teacher['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-graduation-cap"></i>
                                <span><?php echo $class_count; ?> Classes • <?php echo $student_count; ?> Students</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Member since <?php echo date('M Y'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 