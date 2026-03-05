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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'My Schedule';
$active_page = 'schedule';

// Get current week offset from URL parameter
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;

// Calculate the start of the week based on offset
$current_week_start = date('Y-m-d', strtotime('monday this week' . ($week_offset > 0 ? ' +' . $week_offset . ' weeks' : ($week_offset < 0 ? '-' . abs($week_offset) . ' weeks' : ''))));
$week_start_date = $current_week_start;
$week_end_date = date('Y-m-d', strtotime($week_start_date . ' +6 days'));

// Get all time slots
$stmt = $pdo->prepare("SELECT DISTINCT start_time, end_time FROM time_slots ORDER BY start_time ASC");
$stmt->execute();
$time_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedule for the teacher
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           c.name as class_name,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, sal.capacity, sal.room_type, sal.building, sal.floor,
           ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN classes c ON cs.class_id = c.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.teacher_id = ?
      AND cs.academic_session_id = (SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1)
      AND cs.schedule_date BETWEEN ? AND ?
    ORDER BY ts.day_of_week, ts.start_time ASC
");

$stmt->execute([
    $teacher['id'],
    $week_start_date,
    $week_end_date
]);
$schedule_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize schedule by day and time
$schedule = [];
foreach ($schedule_data as $class) {
    $day = $class['day_of_week'];
    $time = $class['start_time'];
    if (!isset($schedule[$day])) {
        $schedule[$day] = [];
    }
    $schedule[$day][$time] = $class;
}

// Calculate statistics
$total_classes = count($schedule_data);
$total_hours = 0;
$today_classes = [];
$upcoming_classes = [];

foreach ($schedule_data as $class) {
    // Calculate total hours
    $start = strtotime($class['start_time']);
    $end = strtotime($class['end_time']);
    $duration = ($end - $start) / 3600; // Convert to hours
    $total_hours += $duration;
    
    // Get today's classes
    if ($class['schedule_date'] == date('Y-m-d')) {
        $today_classes[] = $class;
    }
    
    // Get upcoming classes (next 7 days)
    if ($class['schedule_date'] >= date('Y-m-d') && $class['schedule_date'] <= date('Y-m-d', strtotime('+7 days'))) {
        $upcoming_classes[] = $class;
    }
}

// Filter schedule data for display
$filtered_schedule_data = array_filter($schedule_data, function($class) {
    return $class['schedule_date'] >= date('Y-m-d');
});

$total_classes = count($filtered_schedule_data);

require_once 'includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-md-3">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-chalkboard"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_classes; ?></div>
                <div class="stats-label">Total Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Scheduled</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo round($total_hours, 1); ?>h</div>
                <div class="stats-label">Total Hours</div>
                <div class="stats-trend">
                    <i class="fas fa-calendar"></i>
                    <span>This Week</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo count($today_classes); ?></div>
                <div class="stats-label">Today's Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-check"></i>
                    <span>Active</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo count($upcoming_classes); ?></div>
                <div class="stats-label">Upcoming Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-right"></i>
                    <span>Next 7 Days</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Classes & Upcoming Classes -->
<div class="row mb-4">
    <!-- Today's Classes -->
    <div class="col-md-6">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-calendar-day"></i>
                        <h3>Today's Classes</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($today_classes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h4>No Classes Today</h4>
                        <p>You have no classes scheduled for today. Enjoy your free time!</p>
                    </div>
                <?php else: ?>
                    <div class="schedule-list">
                        <?php foreach ($today_classes as $class): ?>
                            <div class="schedule-item">
                                <div class="time-slot">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo date('H:i', strtotime($class['start_time'])); ?> - <?php echo date('H:i', strtotime($class['end_time'])); ?></span>
                                </div>
                                <div class="lesson-info">
                                    <h4><?php echo htmlspecialchars($class['subject_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($class['class_name']); ?> • <?php echo htmlspecialchars($class['salle_name']); ?></p>
                                </div>
                                <div class="lesson-status">
                                    <span class="status-badge upcoming">Upcoming</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Classes -->
    <div class="col-md-6">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-calendar-alt"></i>
                        <h3>Upcoming Classes</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($upcoming_classes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-alt"></i>
                        <h4>No Upcoming Classes</h4>
                        <p>No classes scheduled for the next 7 days.</p>
                    </div>
                <?php else: ?>
                    <div class="schedule-list">
                        <?php foreach (array_slice($upcoming_classes, 0, 5) as $class): ?>
                            <div class="schedule-item">
                                <div class="time-slot">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M j', strtotime($class['schedule_date'])); ?> • <?php echo date('H:i', strtotime($class['start_time'])); ?></span>
                                </div>
                                <div class="lesson-info">
                                    <h4><?php echo htmlspecialchars($class['subject_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($class['class_name']); ?> • <?php echo htmlspecialchars($class['salle_name']); ?></p>
                                </div>
                                <div class="lesson-status">
                                    <span class="status-badge upcoming">Scheduled</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Weekly Schedule -->
<div class="row">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-calendar-week"></i>
                        <h3>Weekly Schedule</h3>
                    </div>
                    <div class="header-right">
                        <div class="btn-group" role="group">
                            <a href="?week=<?php echo $week_offset - 1; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                            <span class="btn btn-sm btn-outline-secondary">
                                Week of <?php echo date('M j', strtotime($week_start_date)); ?> - <?php echo date('M j', strtotime($week_end_date)); ?>
                            </span>
                            <a href="?week=<?php echo $week_offset + 1; ?>" class="btn btn-sm btn-outline-primary">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Monday</th>
                                <th>Tuesday</th>
                                <th>Wednesday</th>
                                <th>Thursday</th>
                                <th>Friday</th>
                                <th>Saturday</th>
                                <th>Sunday</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($time_slots as $time_slot): ?>
                                <tr>
                                    <td class="text-muted fw-bold">
                                        <?php echo date('H:i', strtotime($time_slot['start_time'])); ?> - <?php echo date('H:i', strtotime($time_slot['end_time'])); ?>
                                    </td>
                                    <?php
                                    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                                    foreach ($days as $day):
                                        $class = $schedule[$day][$time_slot['start_time']] ?? null;
                                    ?>
                                        <td>
                                            <?php if ($class): ?>
                                                <div class="schedule-cell">
                                                    <div class="subject-name"><?php echo htmlspecialchars($class['subject_name']); ?></div>
                                                    <div class="class-name"><?php echo htmlspecialchars($class['class_name']); ?></div>
                                                    <div class="room-info"><?php echo htmlspecialchars($class['salle_name']); ?></div>
                                                </div>
                                            <?php else: ?>
                                                <div class="empty-cell">-</div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 