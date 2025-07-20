<?php
$page_title = 'My Schedule';
require_once 'includes/header.php';

// Get teacher's schedule for the current week
$stmt = $pdo->prepare("
    SELECT cs.*, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
    ORDER BY FIELD(ts.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), ts.start_time
");
$stmt->execute([$teacher['id']]);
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
$stmt = $pdo->prepare("
    SELECT cs.*, c.name as class_name, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ? AND acs.is_active = 1
    AND (ts.day_of_week = ? OR ts.day_of_week IN (
        SELECT LOWER(DAYNAME(DATE_ADD(CURDATE(), INTERVAL n DAY)))
        FROM (
            SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
        ) numbers
    ))
    ORDER BY FIELD(ts.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'), ts.start_time
    LIMIT 10
");
$stmt->execute([$teacher['id'], $today]);
$upcoming_classes = $stmt->fetchAll();
?>

<div class="container-fluid">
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
                                        <th>Day</th>
                                        <th>Time</th>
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
                                                <strong><?php echo $day_names[$class['day_of_week']]; ?></strong>
                                                <?php if ($class['day_of_week'] === $today): ?>
                                                    <br><span class="badge bg-primary">Today</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                                <?php echo date('H:i', strtotime($class['end_time'])); ?>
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