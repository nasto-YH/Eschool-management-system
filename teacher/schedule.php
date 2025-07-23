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

$page_title = 'My Schedule';
$active_page = 'schedule';

// --- PAGE-SPECIFIC LOGIC ---
// Get teacher's schedule for the current week
// Calculate week start (Monday) and end (Sunday) for current week
$today_date = new DateTime();
$week_start = clone $today_date;
$week_start->modify('monday this week');
$week_end = clone $week_start;
$week_end->modify('sunday this week');

$stmt = $pdo->prepare("
    SELECT DISTINCT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
      AND cs.schedule_date >= ? AND cs.schedule_date <= ?
    ORDER BY cs.schedule_date, ts.start_time
");
$stmt->execute([$teacher['id'], $week_start->format('Y-m-d'), $week_end->format('Y-m-d')]);
$schedule_data = $stmt->fetchAll();

// Organize schedule by day
$schedule_by_day = [];
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
$day_names = [
    'monday' => 'Monday',
    'tuesday' => 'Tuesday', 
    'wednesday' => 'Wednesday',
    'thursday' => 'Thursday',
    'friday' => 'Friday',
    'saturday' => 'Saturday',
    'sunday' => 'Sunday'
];

foreach ($days as $day) {
    $schedule_by_day[$day] = array_filter($schedule_data, function($item) use ($day) {
        return $item['day_of_week'] === $day;
    });
}

// Get today's schedule
$today = strtolower(date('l'));
$today_schedule = $schedule_by_day[$today] ?? [];

// Get upcoming classes (next 7 days)
// Upcoming Classes: next 7 days (excluding today)
$next_7_start = (clone $today_date)->modify('+1 day')->format('Y-m-d');
$next_7_end = (clone $today_date)->modify('+7 days')->format('Y-m-d');

$stmt = $pdo->prepare("
    SELECT DISTINCT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
      AND cs.schedule_date >= ? AND cs.schedule_date <= ?
    ORDER BY cs.schedule_date, ts.start_time
    LIMIT 10
");
$stmt->execute([$teacher['id'], $next_7_start, $next_7_end]);
$upcoming_classes = $stmt->fetchAll();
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

    <!-- Today's Schedule -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-calendar-day me-2"></i>
                        Today's Schedule (<?php echo date('l, F j, Y'); ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($today_schedule)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Classes Today</h5>
                            <p class="text-muted">Enjoy your day off!</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($today_schedule as $class): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card border-success">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title text-success mb-0">
                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                </h6>
                                                <span class="badge bg-success">
                                                    <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                                    <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                                </span>
                                            </div>
                                            <p class="card-text mb-2">
                                                <strong>Subject:</strong> <?php echo htmlspecialchars($class['subject_name']); ?><br>
                                                <strong>Room:</strong> <?php echo htmlspecialchars($class['salle_name']); ?> 
                                                (<?php echo htmlspecialchars($class['building']); ?> - Floor <?php echo htmlspecialchars($class['floor']); ?>)<br>
                                                <strong>Capacity:</strong> <?php echo $class['capacity']; ?> | 
                                                <strong>Type:</strong> <?php echo ucfirst(str_replace('_', ' ', $class['room_type'])); ?><br>
                                                <strong>Code:</strong> <?php echo htmlspecialchars($class['subject_code']); ?>
                                            </p>
                                            <div class="d-grid gap-2">
                                                <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-success btn-sm">
                                                    <i class="fas fa-clipboard-check me-1"></i> Take Attendance
                                                </a>
                                                <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye me-1"></i> View Class
                                                </a>
                                            </div>
                                        </div>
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
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calendar-week me-2"></i>Weekly Schedule</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($schedule_data)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Schedule Found</h5>
                            <p class="text-muted">Your teaching schedule hasn't been set up yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 120px;">Time</th>
                                        <?php foreach ($days as $day): ?>
                                            <th class="text-center <?php echo $day === $today ? 'table-primary' : ''; ?>">
                                                <?php echo $day_names[$day]; ?>
                                                <?php if ($day === $today): ?>
                                                    <br><small class="text-primary">Today</small>
                                                <?php endif; ?>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get unique time slots
                                    $time_slots = [];
                                    foreach ($schedule_data as $item) {
                                        $time_key = $item['start_time'] . '-' . $item['end_time'];
                                        if (!in_array($time_key, $time_slots)) {
                                            $time_slots[] = $time_key;
                                        }
                                    }
                                    sort($time_slots);
                                    ?>
                                    
                                    <?php foreach ($time_slots as $time_slot): ?>
                                        <tr>
                                            <td class="fw-bold">
                                                <?php 
                                                $times = explode('-', $time_slot);
                                                echo date('H:i', strtotime($times[0])) . ' - ' . date('H:i', strtotime($times[1]));
                                                ?>
                                            </td>
                                            <?php foreach ($days as $day): ?>
                                                <td class="text-center">
                                                    <?php
                                                    $day_classes = array_filter($schedule_data, function($item) use ($day, $time_slot) {
                                                        return $item['day_of_week'] === $day && 
                                                               $item['start_time'] . '-' . $item['end_time'] === $time_slot;
                                                    });
                                                    ?>
                                                    <?php if (!empty($day_classes)): ?>
                                                        <?php foreach ($day_classes as $class): ?>
                                                            <div class="schedule-item mb-2 p-2 border rounded" 
                                                                 style="background-color: #e8f5e8; border-color: #28a745 !important;">
                                                                <small class="fw-bold d-block">
                                                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                                                </small>
                                                                <small class="text-muted d-block">
    <?php echo htmlspecialchars($class['subject_name']); ?>
</small>
<small class="text-muted d-block">
    <?php echo date('d-m-Y', strtotime($class['schedule_date'])); ?>
</small>
                                                                <small class="text-muted d-block">
                                                                    <?php echo htmlspecialchars($class['salle_name']); ?> 
                                                                    (<?php echo htmlspecialchars($class['building']); ?> - Floor <?php echo htmlspecialchars($class['floor']); ?>)
                                                                </small>
                                                                <small class="text-muted d-block">
                                                                    Capacity: <?php echo $class['capacity']; ?> | <?php echo ucfirst(str_replace('_', ' ', $class['room_type'])); ?>
                                                                </small>
                                                                <div class="mt-1">
                                                                    <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                                       class="btn btn-sm btn-outline-primary btn-sm">
                                                                        <i class="fas fa-eye"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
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

    <!-- Upcoming Classes -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Upcoming Classes (Next 7 Days)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($upcoming_classes)): ?>
                        <p class="text-muted">No upcoming classes scheduled.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Class</th>
                                        <th>Subject</th>
                                        <th>Room</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upcoming_classes as $class): ?>
                                        <tr>
                                            <td>
                                                <strong>
                                                    <?php echo date('d-m-Y', strtotime($class['schedule_date'])) . ' ' . date('H:i', strtotime($class['start_time'])) . ' - ' . date('H:i', strtotime($class['end_time'])); ?>
                                                </strong>
                                                <?php if ($class['day_of_week'] === $today): ?>
                                                    <br><span class="badge bg-primary">Today</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($class['subject_name']); ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($class['subject_code']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($class['salle_name']); ?></td>
                                            <td>
                                                <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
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
    </div>
</div>

<style>
.schedule-item {
    transition: all 0.3s ease;
}

.schedule-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.table th {
    vertical-align: middle;
    text-align: center;
}

.table td {
    vertical-align: middle;
}
</style>

<?php require_once 'includes/footer.php'; ?> 