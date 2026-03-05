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

// Define card gradients for consistent styling
$card_gradients = [
    'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
    'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
    'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
    'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)'
];

require_once 'includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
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
    <div class="col-xl-3 col-md-6 col-6 mb-4">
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
    <div class="col-xl-3 col-md-6 col-6 mb-4">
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
    <div class="col-xl-3 col-md-6 col-6 mb-4">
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
    <div class="col-lg-6 col-md-12 mb-4 mb-lg-0">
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
                                    <?php 
                                    // Set correct timezone (adjust this to your local timezone)
                                    date_default_timezone_set('Europe/Paris'); // Change this to your timezone
                                    
                                    // Get current time as timestamp
                                    $now = time();
                                    $current_hour = date('H', $now);
                                    $current_minute = date('i', $now);
                                    $current_time_minutes = ($current_hour * 60) + $current_minute;
                                    
                                    // Debug: Show server timezone and current time
                                    echo "<!-- Debug: Server timezone: " . date_default_timezone_get() . ", Current server time: " . date('Y-m-d H:i:s', $now) . " -->";
                                    
                                    // Convert lesson times to minutes for comparison
                                    $lesson_start_parts = explode(':', $class['start_time']);
                                    $lesson_start_minutes = ($lesson_start_parts[0] * 60) + $lesson_start_parts[1];
                                    
                                    $lesson_end_parts = explode(':', $class['end_time']);
                                    $lesson_end_minutes = ($lesson_end_parts[0] * 60) + $lesson_end_parts[1];
                                    
                                    // Debug: Show current values (remove this after testing)
                                    echo "<!-- Debug: Current: {$current_hour}:{$current_minute} ({$current_time_minutes}m), Start: {$class['start_time']} ({$lesson_start_minutes}m), End: {$class['end_time']} ({$lesson_end_minutes}m) -->";
                                    echo "<!-- Debug: Raw DB values - start_time: '{$class['start_time']}', end_time: '{$class['end_time']}' -->";
                                    
                                    if ($current_time_minutes < $lesson_start_minutes) {
                                        $minutes_until = $lesson_start_minutes - $current_time_minutes;
                                        if ($minutes_until < 60) {
                                            echo '<span class="status-badge upcoming">Starts in ' . $minutes_until . 'm</span>';
                                        } else {
                                            $hours_until = round($minutes_until / 60, 1);
                                            echo '<span class="status-badge upcoming">Starts in ' . $hours_until . 'h</span>';
                                        }
                                    } elseif ($current_time_minutes >= $lesson_start_minutes && $current_time_minutes <= $lesson_end_minutes) {
                                        $minutes_left = $lesson_end_minutes - $current_time_minutes;
                                        echo '<span class="status-badge current">In Progress (' . $minutes_left . 'm left)</span>';
                                    } else {
                                        echo '<span class="status-badge completed">Completed</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Classes -->
    <div class="col-lg-6 col-md-12">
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
                                    <?php 
                                    $class_date = $class['schedule_date'];
                                    $today = date('Y-m-d');
                                    $tomorrow = date('Y-m-d', strtotime('+1 day'));
                                    
                                    if ($class_date == $today) {
                                        echo '<span class="status-badge today">Today</span>';
                                    } elseif ($class_date == $tomorrow) {
                                        echo '<span class="status-badge tomorrow">Tomorrow</span>';
                                    } else {
                                        $days_until = (strtotime($class_date) - strtotime($today)) / (60 * 60 * 24);
                                        if ($days_until <= 3) {
                                            echo '<span class="status-badge soon">Soon</span>';
                                        } else {
                                            echo '<span class="status-badge scheduled">Scheduled</span>';
                                        }
                                    }
                                    ?>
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
                        <!-- Desktop Navigation -->
                        <div class="d-none d-md-block">
                            <div class="btn-group" role="group">
                                <a href="?week=<?php echo $week_offset - 1; ?>" class="btn btn-sm schedule-nav-btn" style="background: transparent; color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>; border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                                <a href="?week=0" class="btn btn-sm schedule-nav-btn" style="background: transparent; color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>; border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;">
                                    <i class="fas fa-calendar-day"></i> Current Week
                                </a>
                                <span class="btn btn-sm btn-outline-secondary">
                                    Week of <?php echo date('M j', strtotime($week_start_date)); ?> - <?php echo date('M j', strtotime($week_end_date)); ?>
                                </span>
                                <a href="?week=<?php echo $week_offset + 1; ?>" class="btn btn-sm schedule-nav-btn" style="background: transparent; color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>; border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                        
                        <!-- Mobile Navigation -->
                        <div class="d-md-none">
                            <div class="mobile-nav-controls">
                                <div class="week-display mb-2">
                                    <span class="text-muted small">
                                        Week of <?php echo date('M j', strtotime($week_start_date)); ?> - <?php echo date('M j', strtotime($week_end_date)); ?>
                                    </span>
                                </div>
                                <div class="mobile-nav-buttons">
                                    <a href="?week=<?php echo $week_offset - 1; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                    <a href="?week=0" class="btn btn-sm btn-primary">
                                        <i class="fas fa-calendar-day"></i>
                                    </a>
                                    <a href="?week=<?php echo $week_offset + 1; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Timetable View -->
                <div class="d-none d-lg-block">
                    <div class="schedule-container">
                        <!-- Subjects Sidebar -->
                        <div class="subjects-sidebar">
                            <h4><i class="fas fa-book me-2"></i>Subjects</h4>
                            <div id="subjects_list">
                                <!-- Subjects will be populated by JavaScript -->
                            </div>
                        </div>
                        
                        <!-- Timetable -->
                        <div class="timetable-container">
                            <div class="timetable-grid" id="timetable_grid">
                                <!-- Grid will be rendered by JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Schedule View -->
                <div class="d-lg-none">
                    <div class="mobile-schedule-view">
                        <!-- Day Tabs -->
                        <ul class="nav nav-pills nav-fill mb-3" id="dayTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="monday-tab" data-bs-toggle="pill" data-bs-target="#monday" type="button" role="tab">
                                    <span class="day-short">Mon</span>
                                    <span class="day-full d-none d-sm-inline">Monday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tuesday-tab" data-bs-toggle="pill" data-bs-target="#tuesday" type="button" role="tab">
                                    <span class="day-short">Tue</span>
                                    <span class="day-full d-none d-sm-inline">Tuesday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="wednesday-tab" data-bs-toggle="pill" data-bs-target="#wednesday" type="button" role="tab">
                                    <span class="day-short">Wed</span>
                                    <span class="day-full d-none d-sm-inline">Wednesday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="thursday-tab" data-bs-toggle="pill" data-bs-target="#thursday" type="button" role="tab">
                                    <span class="day-short">Thu</span>
                                    <span class="day-full d-none d-sm-inline">Thursday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="friday-tab" data-bs-toggle="pill" data-bs-target="#friday" type="button" role="tab">
                                    <span class="day-short">Fri</span>
                                    <span class="day-full d-none d-sm-inline">Friday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="saturday-tab" data-bs-toggle="pill" data-bs-target="#saturday" type="button" role="tab">
                                    <span class="day-short">Sat</span>
                                    <span class="day-full d-none d-sm-inline">Saturday</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="sunday-tab" data-bs-toggle="pill" data-bs-target="#sunday" type="button" role="tab">
                                    <span class="day-short">Sun</span>
                                    <span class="day-full d-none d-sm-inline">Sunday</span>
                                </button>
                            </li>
                        </ul>
                        
                        <!-- Day Content -->
                        <div class="tab-content" id="dayTabsContent">
                            <?php
                            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                            $dayLabels = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            
                            foreach ($days as $index => $day):
                                $dayClasses = array_filter($schedule_data, function($class) use ($day) {
                                    return $class['day_of_week'] === $day;
                                });
                                
                                // Sort by start time
                                usort($dayClasses, function($a, $b) {
                                    return strtotime($a['start_time']) - strtotime($b['start_time']);
                                });
                            ?>
                            <div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>" id="<?php echo $day; ?>" role="tabpanel">
                                <?php if (empty($dayClasses)): ?>
                                    <div class="empty-day-state">
                                        <i class="fas fa-calendar-times"></i>
                                        <h5>No Classes</h5>
                                        <p>No classes scheduled for <?php echo $dayLabels[$index]; ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="mobile-class-list">
                                        <?php foreach ($dayClasses as $class): ?>
                                            <div class="mobile-class-card" 
                                                 data-subject="<?php echo htmlspecialchars($class['subject_name']); ?>"
                                                 data-teacher="<?php echo htmlspecialchars($class['teacher_name']); ?>"
                                                 data-salle="<?php echo htmlspecialchars($class['salle_name']); ?>"
                                                 data-start="<?php echo $class['start_time']; ?>"
                                                 data-end="<?php echo $class['end_time']; ?>"
                                                 data-day="<?php echo $dayLabels[$index]; ?>">
                                                <div class="class-time">
                                                    <i class="fas fa-clock"></i>
                                                    <span><?php echo date('H:i', strtotime($class['start_time'])); ?> - <?php echo date('H:i', strtotime($class['end_time'])); ?></span>
                                                </div>
                                                <div class="class-info">
                                                    <h6 class="class-subject"><?php echo htmlspecialchars($class['subject_name']); ?></h6>
                                                    <p class="class-details">
                                                        <i class="fas fa-chalkboard"></i>
                                                        <?php echo htmlspecialchars($class['class_name']); ?>
                                                    </p>
                                                    <p class="class-room">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                        <?php echo htmlspecialchars($class['salle_name']); ?>
                                                    </p>
                                                </div>
                                                <div class="class-actions">
                                                    <button type="button" class="btn btn-sm btn-outline-primary view-class-btn">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modern Modal for class details -->
<div class="modal fade" id="classDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="modal-header bg-gradient-primary text-white p-4">
                <div>
                    <h5 class="modal-title fw-bold mb-1" id="modalSubjectName"></h5>
                    <div class="d-flex align-items-center text-white-50 small">
                        <i class="fas fa-clock me-2"></i>
                        <span id="modalTime"></span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-soft-primary rounded p-3 me-3">
                        <i class="fas fa-chalkboard-teacher fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Teacher</h6>
                        <p class="mb-0 fw-bold" id="modalTeacherName"></p>
                    </div>
                </div>
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-soft-success rounded p-3 me-3">
                        <i class="fas fa-door-open fa-2x text-success"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Room</h6>
                        <p class="mb-0 fw-bold" id="modalSalleName"></p>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <div class="bg-soft-info rounded p-3 me-3">
                        <i class="fas fa-calendar-day fa-2x text-info"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Day</h6>
                        <p class="mb-0 fw-bold" id="modalDay"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Schedule Page Responsive Styles */

/* Mobile Navigation Controls */
.mobile-nav-controls {
    text-align: center;
}

.week-display {
    font-size: 0.9rem;
}

.mobile-nav-buttons {
    display: flex;
    gap: 8px;
    justify-content: center;
}

.mobile-nav-buttons .btn {
    min-width: 40px;
    padding: 6px 12px;
}

/* Mobile Schedule View */
.mobile-schedule-view {
    padding: 0;
}

/* Day Tabs */
.nav-pills {
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #e9ecef;
}

.nav-pills .nav-link {
    border-radius: 0;
    border: none;
    padding: 8px 4px;
    font-size: 0.8rem;
    font-weight: 500;
    color: #6c757d;
    background: #f8f9fa;
    transition: all 0.3s ease;
}

.nav-pills .nav-link:hover {
    background: #e9ecef;
    color: #495057;
}

.nav-pills .nav-link.active {
    background: #007bff;
    color: white;
}

.day-short {
    display: inline;
}

.day-full {
    display: none;
}

/* Mobile Class Cards */
.mobile-class-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.mobile-class-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    cursor: pointer;
}

.mobile-class-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.class-time {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    padding: 8px 12px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
    font-weight: 600;
    color: #495057;
}

.class-time i {
    color: #007bff;
}

.class-info {
    margin-bottom: 16px;
}

.class-subject {
    margin: 0 0 8px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
}

.class-details, .class-room {
    margin: 0 0 6px 0;
    font-size: 0.9rem;
    color: #6c757d;
    display: flex;
    align-items: center;
    gap: 8px;
}

.class-details i, .class-room i {
    width: 16px;
    color: #007bff;
    text-align: center;
}

.class-actions {
    display: flex;
    justify-content: flex-end;
}

.view-class-btn {
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 0.85rem;
}

/* Empty Day State */
.empty-day-state {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.empty-day-state i {
    font-size: 2.5rem;
    margin-bottom: 16px;
    opacity: 0.5;
}

.empty-day-state h5 {
    margin-bottom: 8px;
    font-weight: 600;
}

.empty-day-state p {
    margin: 0;
    font-size: 0.9rem;
}

/* Schedule Items */
.schedule-item {
    background: white;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 12px;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.schedule-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.time-slot {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    color: #007bff;
    font-weight: 600;
}

.lesson-info h4 {
    margin: 0 0 8px 0;
    font-size: 1.1rem;
    color: #2d3748;
}

.lesson-info p {
    margin: 0 0 8px 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.status-badge.upcoming {
    background: #e3f2fd;
    color: #1976d2;
}

.status-badge.current {
    background: #fff3e0;
    color: #f57c00;
}

.status-badge.completed {
    background: #e8f5e8;
    color: #388e3c;
}

.status-badge.today {
    background: #e8f5e8;
    color: #388e3c;
    font-weight: 600;
}

.status-badge.tomorrow {
    background: #e3f2fd;
    color: #1976d2;
    font-weight: 600;
}

.status-badge.soon {
    background: #fff3e0;
    color: #f57c00;
    font-weight: 600;
}

.status-badge.scheduled {
    background: #f3e5f5;
    color: #7b1fa2;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .nav-pills .nav-link {
        padding: 6px 2px;
        font-size: 0.75rem;
    }
    
    .day-full {
        display: none !important;
    }
    
    .day-short {
        display: inline !important;
    }
    
    .mobile-class-card {
        padding: 14px;
    }
    
    .class-time {
        padding: 6px 10px;
        font-size: 0.9rem;
    }
    
    .class-subject {
        font-size: 1rem;
    }
    
    .class-details, .class-room {
        font-size: 0.85rem;
    }
    
    .empty-day-state {
        padding: 30px 15px;
    }
    
    .empty-day-state i {
        font-size: 2rem;
        margin-bottom: 12px;
    }
    
    .empty-day-state h5 {
        font-size: 1rem;
    }
    
    .empty-day-state p {
        font-size: 0.85rem;
    }
    
    .schedule-item {
        padding: 14px;
    }
    
    .lesson-info h4 {
        font-size: 1rem;
    }
    
    .lesson-info p {
        font-size: 0.85rem;
    }
}

@media (max-width: 576px) {
    .nav-pills .nav-link {
        padding: 4px 1px;
        font-size: 0.7rem;
    }
    
    .mobile-class-card {
        padding: 12px;
    }
    
    .class-time {
        padding: 5px 8px;
        font-size: 0.85rem;
    }
    
    .class-subject {
        font-size: 0.95rem;
    }
    
    .class-details, .class-room {
        font-size: 0.8rem;
    }
    
    .empty-day-state {
        padding: 25px 12px;
    }
    
    .empty-day-state i {
        font-size: 1.8rem;
        margin-bottom: 10px;
    }
    
    .empty-day-state h5 {
        font-size: 0.95rem;
    }
    
    .empty-day-state p {
        font-size: 0.8rem;
    }
    
    .schedule-item {
        padding: 12px;
    }
    
    .lesson-info h4 {
        font-size: 0.95rem;
    }
    
    .lesson-info p {
        font-size: 0.8rem;
    }
}

/* Ensure proper display on different screen sizes */
@media (max-width: 991px) {
    .d-none.d-lg-block {
        display: none !important;
    }
}

@media (min-width: 992px) {
    .d-lg-none {
        display: none !important;
    }
}

/* Existing timetable styles for desktop */
.schedule-container {
    display: flex;
    gap: 20px;
}

.subjects-sidebar {
    width: 250px;
    flex-shrink: 0;
}

.timetable-container {
    flex: 1;
    overflow-x: auto;
}

.timetable-grid {
    display: grid;
    grid-template-columns: 80px repeat(7, 1fr);
    gap: 1px;
    background: #e9ecef;
    border: 1px solid #dee2e6;
}

.timetable-header {
    background: #f8f9fa;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    border-bottom: 1px solid #dee2e6;
}

.timetable-time {
    background: #f8f9fa;
    padding: 8px;
    text-align: center;
    font-weight: 500;
    border-right: 1px solid #dee2e6;
}

.timetable-cell {
    background: white;
    min-height: 60px;
    position: relative;
    border-right: 1px solid #dee2e6;
}

.schedule-block {
    position: absolute;
    left: 2px;
    right: 2px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    padding: 8px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    overflow: hidden;
}

.schedule-block:hover {
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.subject-item {
    padding: 12px;
    border-bottom: 1px solid #e9ecef;
    cursor: pointer;
    transition: background 0.3s ease;
}

.subject-item:hover {
    background: #f8f9fa;
}

.subject-item:last-child {
    border-bottom: none;
}
</style>

<script>
// Render the timetable grid with dynamic time slots
(function() {
    // Get schedule data from PHP
    const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    const dayLabels = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const scheduleData = <?php echo json_encode($schedule_data); ?>;
    const timetableGrid = document.getElementById('timetable_grid');
    const subjectsList = document.getElementById('subjects_list');
    
    // Extract unique subjects for the sidebar
    const subjects = {};
    scheduleData.forEach(item => {
        if (!subjects[item.subject_id]) {
            subjects[item.subject_id] = {
                name: item.subject_name,
                code: item.subject_code,
                teacher: item.teacher_name,
                count: 0
            };
        }
        subjects[item.subject_id].count++;
    });
    
    // Populate subjects sidebar
    Object.entries(subjects).forEach(([id, subject]) => {
        const subjectEl = document.createElement('div');
        subjectEl.className = 'subject-item';
        subjectEl.innerHTML = `
            <div class="fw-bold">${subject.name}</div>
            <div class="text-muted small">${subject.teacher} • ${subject.count} session${subject.count > 1 ? 's' : ''}</div>
        `;
        subjectsList.appendChild(subjectEl);
    });
    
    // Create time slots from 08:00 to 19:00 with 30-minute intervals
    const timeSlots = [];
    for (let hour = 8; hour < 20; hour++) {
        // Full hour
        timeSlots.push({
            time: `${String(hour).padStart(2, '0')}:00:00`,
            isHalfHour: false
        });
        // Half hour (except for 19:30)
        if (hour < 19) {
            timeSlots.push({
                time: `${String(hour).padStart(2, '0')}:30:00`,
                isHalfHour: true
            });
        }
    }
    
    // Helper function to convert time string to minutes since midnight
    function timeToMinutes(timeStr) {
        const [hours, minutes] = timeStr.split(':').map(Number);
        return hours * 60 + minutes;
    }
    
    // Helper function to format time for display
    function formatTime(timeStr) {
        return timeStr.substring(0, 5);
    }
    
    // Create header row with day names
    const headerRow = document.createElement('div');
    headerRow.className = 'timetable-header timetable-header-th-0';
    headerRow.textContent = 'Time';
    timetableGrid.appendChild(headerRow);
    
    days.forEach((day, index) => {
        const dayHeader = document.createElement('div');
        dayHeader.className = `timetable-header timetable-header-th-${index + 1}`;
        const dayName = day.charAt(0).toUpperCase() + day.slice(1);
        dayHeader.textContent = dayName;
        timetableGrid.appendChild(dayHeader);
    });
    
    // Create time slots and cells
    timeSlots.forEach((slot, index) => {
        // Skip half-hour rows for better readability (we'll use them for positioning only)
        if (slot.isHalfHour) return;
        
        // Time column
        const timeCell = document.createElement('div');
        timeCell.className = 'timetable-time';
        timeCell.textContent = formatTime(slot.time);
        
        // Span 2 rows (for the hour block)
        timeCell.style.gridRow = `span 2`;
        timetableGrid.appendChild(timeCell);
        
        // Create cells for each day
        days.forEach(day => {
            const cell = document.createElement('div');
            cell.className = 'timetable-cell';
            cell.style.gridRow = `span 2`; // Span 2 rows for the hour block
            
            // Find classes for this day and time slot
            const currentTime = timeToMinutes(slot.time);
            const classesForSlot = scheduleData.filter(cls => {
                if (cls.day_of_week !== day) return false;
                
                const startTime = timeToMinutes(cls.start_time);
                const endTime = timeToMinutes(cls.end_time);
                
                // Check if this time slot is within the class time
                return currentTime >= startTime && currentTime < endTime;
            });
            
            // If we have classes at this time, create blocks
            const PIXELS_PER_MINUTE = 1; // 1 hour = 60min = 120px

            classesForSlot.forEach(cls => {
                const startTime = timeToMinutes(cls.start_time);
                const endTime = timeToMinutes(cls.end_time);
                const duration = endTime - startTime;

                // Only create block at the start time
                if (currentTime === startTime) {
                    const block = document.createElement('div');
                    block.className = 'schedule-block';

                    // Calculate height based on duration
                    const height = duration * PIXELS_PER_MINUTE;
                    block.style.height = `${height}px`;
                    block.style.top = '2px';
                    block.style.bottom = 'auto';

                    // Handle overlapping classes
                    const overlappingClasses = classesForSlot.length;
                    if (overlappingClasses > 1) {
                        const index = classesForSlot.indexOf(cls);
                        const widthPercent = 100 / overlappingClasses;
                        block.style.left = `${index * widthPercent}%`;
                        block.style.width = `${widthPercent}%`;
                    }

                    // Store class data for modal
                    block.dataset.subject = cls.subject_name;
                    block.dataset.teacher = cls.teacher_name;
                    block.dataset.salle = cls.salle_name;
                    block.dataset.startTime = cls.start_time;
                    block.dataset.endTime = cls.end_time;
                    block.dataset.day = day.charAt(0).toUpperCase() + day.slice(1);

                    // Block content
                    block.innerHTML = `
                        <div class="subject-name">${cls.subject_name}</div>
                        <div class="room-info">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>${cls.salle_name}</span>
                        </div>
                        <div class="view-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                    `;

                    // Add click event for modal
                    block.addEventListener('click', function () {
                        const modal = new bootstrap.Modal(document.getElementById('classDetailsModal'));
                        document.getElementById('modalSubjectName').textContent = this.dataset.subject;
                        document.getElementById('modalTeacherName').textContent = this.dataset.teacher;
                        document.getElementById('modalSalleName').textContent = this.dataset.salle;
                        document.getElementById('modalTime').textContent =
                            `${formatTime(this.dataset.startTime)} - ${formatTime(this.dataset.endTime)}`;
                        document.getElementById('modalDay').textContent = this.dataset.day;
                        modal.show();
                    });

                    cell.appendChild(block);
                }
            });
            
            timetableGrid.appendChild(cell);
        });
    });
    
    // Add a final time marker
    const finalTimeCell = document.createElement('div');
    finalTimeCell.className = 'timetable-time';
    finalTimeCell.textContent = '19:00';
    finalTimeCell.style.gridRow = 'span 1';
    timetableGrid.appendChild(finalTimeCell);
    
    // Add empty cells for the last row
    for (let i = 0; i < 7; i++) {
        const cell = document.createElement('div');
        cell.className = 'timetable-cell';
        cell.style.gridRow = 'span 1';
        timetableGrid.appendChild(cell);
    }
})();

// Mobile class card functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add click events to mobile class cards
    const mobileClassCards = document.querySelectorAll('.mobile-class-card');
    
    mobileClassCards.forEach(card => {
        card.addEventListener('click', function() {
            const subject = this.dataset.subject;
            const teacher = this.dataset.teacher;
            const salle = this.dataset.salle;
            const start = this.dataset.start;
            const end = this.dataset.end;
            const day = this.dataset.day;
            
            // Populate modal
            document.getElementById('modalSubjectName').textContent = subject;
            document.getElementById('modalTeacherName').textContent = teacher;
            document.getElementById('modalSalleName').textContent = salle;
            document.getElementById('modalTime').textContent = 
                `${start.substring(0, 5)} - ${end.substring(0, 5)}`;
            document.getElementById('modalDay').textContent = day;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('classDetailsModal'));
            modal.show();
        });
    });
    
    // Add click events to view buttons
    const viewButtons = document.querySelectorAll('.view-class-btn');
    
    viewButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation(); // Prevent card click event
            const card = this.closest('.mobile-class-card');
            const subject = card.dataset.subject;
            const teacher = card.dataset.teacher;
            const salle = card.dataset.salle;
            const start = card.dataset.start;
            const end = card.dataset.end;
            const day = card.dataset.day;
            
            // Populate modal
            document.getElementById('modalSubjectName').textContent = subject;
            document.getElementById('modalTeacherName').textContent = teacher;
            document.getElementById('modalSalleName').textContent = salle;
            document.getElementById('modalTime').textContent = 
                `${start.substring(0, 5)} - ${end.substring(0, 5)}`;
            document.getElementById('modalDay').textContent = day;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('classDetailsModal'));
            modal.show();
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 