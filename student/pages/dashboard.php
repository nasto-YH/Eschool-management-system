<?php
// Get student's dashboard statistics
$student_id = $student['id'];

// Get attendance statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_sessions,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_sessions,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_sessions,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_sessions
    FROM student_attendance 
    WHERE student_id = ? AND class_id = ?
");
$stmt->execute([$student_id, $student['class_id']]);
$attendance_stats = $stmt->fetch(PDO::FETCH_ASSOC);

$attendance_percentage = $attendance_stats['total_sessions'] > 0 
    ? round(($attendance_stats['present_sessions'] / $attendance_stats['total_sessions']) * 100, 1) 
    : 0;

// Get recent grades - using the correct table structure
$stmt = $pdo->prepare("
    SELECT sg.*, s.name as subject_name, et.name as exam_type, sg.marks_obtained as grade
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE sg.student_id = ?
    ORDER BY sg.created_at DESC
    LIMIT 5
");
$stmt->execute([$student_id]);
$recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming exams
$stmt = $pdo->prepare("
    SELECT es.*, s.name as subject_name, s.code as subject_code, et.name as exam_type
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.class_id = ? AND es.exam_date >= CURDATE()
    ORDER BY es.exam_date ASC
    LIMIT 5
");
$stmt->execute([$student['class_id']]);
$upcoming_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's schedule - using the correct table structure
$today = date('l');
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           ts.start_time, ts.end_time
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.class_id = ? AND cs.schedule_date = CURDATE()
    ORDER BY ts.start_time ASC
");
$stmt->execute([$student['class_id']]);
$today_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent events
$stmt = $pdo->prepare("
    SELECT * FROM events 
    WHERE event_date >= CURDATE() 
    ORDER BY event_date ASC 
    LIMIT 3
");
$stmt->execute();
$recent_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread messages count
$stmt = $pdo->prepare("
    SELECT COUNT(*) as unread_count
    FROM chat_messages cm
    JOIN chat_room_participants crp ON cm.room_id = crp.room_id
    WHERE crp.user_id = ? AND cm.sender_id != ? AND cm.is_read = 0
");
$stmt->execute([$user_id, $user_id]);
$unread_messages = $stmt->fetch(PDO::FETCH_ASSOC);

// Get payment status
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_payments,
        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_payments,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_payments,
        SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_payments
    FROM student_payments 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$payment_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get course materials count - using the correct table name
$stmt = $pdo->prepare("
    SELECT COUNT(*) as materials_count
    FROM courses c
    WHERE c.class_id = ?
");
$stmt->execute([$student['class_id']]);
$materials_count = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-body-modern">
                <div class="row align-items-center">
                    <div class="col-lg-8 col-md-7 col-12 mb-3 mb-md-0">
                        <h2 class="mb-2">
                            <i class="fas fa-sun text-warning me-2"></i>
                            Welcome back, <?php echo htmlspecialchars($student['first_name']); ?>!
                        </h2>
                        <p class="text-muted mb-0">
                            Today is <?php echo date('l, F j, Y'); ?> • 
                            <span class="text-primary"><?php echo count($today_schedule); ?> classes today</span>
                        </p>
                    </div>
                    <div class="col-lg-4 col-md-5 col-12">
                        <div class="d-flex flex-column flex-md-row align-items-center justify-content-md-end gap-3">
                            <div class="text-center mb-2 mb-md-0">
                                <div class="h4 mb-0 text-primary"><?php echo $unread_messages['unread_count']; ?></div>
                                <small class="text-muted">Messages</small>
                            </div>
                            <a href="index.php?page=chat" class="btn btn-primary w-100 w-md-auto">
                                <i class="fas fa-comments me-2"></i>
                                View Chat
                            </a>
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
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $attendance_percentage; ?>%</div>
                <div class="stats-label">Attendance Rate</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Good Standing</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $materials_count['materials_count']; ?></div>
                <div class="stats-label">Course Materials</div>
                <div class="stats-trend">
                    <i class="fas fa-download"></i>
                    <span>Available</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo count($upcoming_exams); ?></div>
                <div class="stats-label">Upcoming Exams</div>
                <div class="stats-trend">
                    <i class="fas fa-calendar"></i>
                    <span>Next: <?php echo count($upcoming_exams) > 0 ? date('M j', strtotime($upcoming_exams[0]['exam_date'])) : 'None'; ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-credit-card"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $payment_stats['paid_payments']; ?>/<?php echo $payment_stats['total_payments']; ?></div>
                <div class="stats-label">Payments</div>
                <div class="stats-trend">
                    <i class="fas fa-check"></i>
                    <span><?php echo $payment_stats['total_payments'] > 0 ? round(($payment_stats['paid_payments'] / $payment_stats['total_payments']) * 100) : 0; ?>% Complete</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Schedule & Quick Actions -->
<div class="row mb-4">
    <div class="col-lg-8 col-12 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-clock"></i>
                        <h3>Today's Schedule</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-primary"><?php echo count($today_schedule); ?> classes</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($today_schedule)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h4>No Classes Today</h4>
                        <p>Enjoy your free time! Check your weekly schedule for upcoming classes.</p>
                        <a href="index.php?page=schedule" class="btn btn-primary">
                            <i class="fas fa-calendar me-2"></i>
                            View Full Schedule
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Desktop Schedule View -->
                    <div class="d-none d-lg-block">
                        <div class="schedule-list">
                            <?php foreach ($today_schedule as $class): ?>
                                <div class="schedule-item">
                                    <div class="time-slot">
                                        <i class="fas fa-clock"></i>
                                        <span>
                                            <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                            <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                        </span>
                                    </div>
                                    <div class="lesson-info">
                                        <h4><?php echo htmlspecialchars($class['subject_name']); ?></h4>
                                        <p>
                                            <i class="fas fa-user text-primary me-1"></i>
                                            <?php echo htmlspecialchars($class['teacher_name']); ?>
                                        </p>
                                    </div>
                                    <div class="lesson-status">
                                        <span class="status-badge upcoming">Upcoming</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Mobile Schedule View -->
                    <div class="d-lg-none">
                        <div class="mobile-schedule-list">
                            <?php foreach ($today_schedule as $class): ?>
                                <div class="mobile-schedule-item">
                                    <div class="schedule-time">
                                        <i class="fas fa-clock text-primary"></i>
                                        <span class="time-text">
                                            <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                            <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                        </span>
                                    </div>
                                    <div class="schedule-content">
                                        <h6 class="subject-name"><?php echo htmlspecialchars($class['subject_name']); ?></h6>
                                        <p class="teacher-name">
                                            <i class="fas fa-user text-primary me-1"></i>
                                            <?php echo htmlspecialchars($class['teacher_name']); ?>
                                        </p>
                                    </div>
                                    <div class="schedule-status">
                                        <span class="badge bg-info">Upcoming</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-12 mb-4">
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
                    <a href="index.php?page=attendance" class="action-btn primary">
                        <i class="fas fa-clipboard-check"></i>
                        <span>View Attendance</span>
                    </a>
                    <a href="index.php?page=grades" class="action-btn success">
                        <i class="fas fa-chart-line"></i>
                        <span>Check Grades</span>
                    </a>
                    <a href="index.php?page=courses" class="action-btn warning">
                        <i class="fas fa-download"></i>
                        <span>Download Materials</span>
                    </a>
                    <a href="index.php?page=payments" class="action-btn info">
                        <i class="fas fa-credit-card"></i>
                        <span>View Payments</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities & Upcoming Events -->
<div class="row mb-4">
    <div class="col-lg-6 col-12 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-line"></i>
                        <h3>Recent Grades</h3>
                    </div>
                    <div class="header-right">
                        <a href="index.php?page=grades" class="btn-modern btn-sm">
                            <i class="fas fa-external-link-alt"></i>
                            View All
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($recent_grades)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <h4>No Recent Grades</h4>
                        <p>Your exam results will appear here once they're available.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Grades Table -->
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Exam</th>
                                        <th>Grade</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_grades as $grade): ?>
                                        <tr>
                                            <td>
                                                <span class="subject-badge <?php echo strtolower($grade['subject_name']); ?>">
                                                    <?php echo htmlspecialchars($grade['subject_name']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($grade['exam_type']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    if ($grade['grade'] >= 90) echo 'success';
                                                    elseif ($grade['grade'] >= 80) echo 'info';
                                                    elseif ($grade['grade'] >= 70) echo 'warning';
                                                    else echo 'danger';
                                                ?>">
                                                    <?php echo $grade['grade']; ?>%
                                                </span>
                                            </td>
                                            <td><?php echo date('M j', strtotime($grade['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Mobile Grades Cards -->
                    <div class="d-lg-none">
                        <div class="mobile-grades-list">
                            <?php foreach ($recent_grades as $grade): ?>
                                <div class="mobile-grade-item">
                                    <div class="grade-header">
                                        <span class="subject-badge <?php echo strtolower($grade['subject_name']); ?>">
                                            <?php echo htmlspecialchars($grade['subject_name']); ?>
                                        </span>
                                        <span class="grade-badge badge bg-<?php 
                                            if ($grade['grade'] >= 90) echo 'success';
                                            elseif ($grade['grade'] >= 80) echo 'info';
                                            elseif ($grade['grade'] >= 70) echo 'warning';
                                            else echo 'danger';
                                        ?>">
                                            <?php echo $grade['grade']; ?>%
                                        </span>
                                    </div>
                                    <div class="grade-details">
                                        <div class="exam-type">
                                            <i class="fas fa-file-alt text-muted me-1"></i>
                                            <?php echo htmlspecialchars($grade['exam_type']); ?>
                                        </div>
                                        <div class="exam-date">
                                            <i class="fas fa-calendar text-muted me-1"></i>
                                            <?php echo date('M j', strtotime($grade['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 col-12 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-calendar-alt"></i>
                        <h3>Upcoming Events</h3>
                    </div>
                    <div class="header-right">
                        <a href="index.php?page=events" class="btn-modern btn-sm">
                            <i class="fas fa-external-link-alt"></i>
                            View All
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($recent_events)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-alt"></i>
                        <h4>No Upcoming Events</h4>
                        <p>Check back later for school events and activities.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Events List -->
                    <div class="d-none d-lg-block">
                        <div class="messages-list">
                            <?php foreach ($recent_events as $event): ?>
                                <div class="message-item">
                                    <div class="message-content">
                                        <div class="message-header">
                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                            <span class="message-time">
                                                <?php echo date('M j', strtotime($event['event_date'])); ?>
                                            </span>
                                        </div>
                                        <p><?php echo htmlspecialchars(substr($event['description'], 0, 100)) . (strlen($event['description']) > 100 ? '...' : ''); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Mobile Events Cards -->
                    <div class="d-lg-none">
                        <div class="mobile-events-list">
                            <?php foreach ($recent_events as $event): ?>
                                <div class="mobile-event-item">
                                    <div class="event-header">
                                        <h6 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h6>
                                        <span class="event-date">
                                            <?php echo date('M j', strtotime($event['event_date'])); ?>
                                        </span>
                                    </div>
                                    <p class="event-description">
                                        <?php echo htmlspecialchars(substr($event['description'], 0, 80)) . (strlen($event['description']) > 80 ? '...' : ''); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Exams -->
<?php if (!empty($upcoming_exams)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-file-alt"></i>
                        <h3>Upcoming Exams</h3>
                    </div>
                    <div class="header-right">
                        <a href="index.php?page=exams" class="btn-modern btn-sm">
                            <i class="fas fa-external-link-alt"></i>
                            View All Exams
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Exams Table -->
                <div class="d-none d-lg-block">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Exam Title</th>
                                    <th>Date</th>
                                    <th>Duration</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_exams as $exam): ?>
                                    <tr>
                                        <td>
                                            <span class="subject-badge <?php echo strtolower($exam['subject_name']); ?>">
                                                <?php echo htmlspecialchars($exam['subject_name']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($exam['exam_title'] ?? 'N/A'); ?></strong>
                                            <?php if (isset($exam['description']) && $exam['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($exam['description'], 0, 50)) . (strlen($exam['description']) > 50 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></strong><br>
                                            <small class="text-muted"><?php echo date('l', strtotime($exam['exam_date'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo $exam['duration'] ?? 'N/A'; ?> minutes
                                            </span>
                                        </td>
                                        <td>
                                            <a href="index.php?page=exams" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mobile Exams Cards -->
                <div class="d-lg-none">
                    <div class="mobile-exams-list">
                        <?php foreach ($upcoming_exams as $exam): ?>
                            <div class="mobile-exam-item">
                                <div class="exam-header">
                                    <span class="subject-badge <?php echo strtolower($exam['subject_name']); ?>">
                                        <?php echo htmlspecialchars($exam['subject_name']); ?>
                                    </span>
                                    <span class="exam-date">
                                        <?php echo date('M j', strtotime($exam['exam_date'])); ?>
                                    </span>
                                </div>
                                <div class="exam-content">
                                    <h6 class="exam-title"><?php echo htmlspecialchars($exam['exam_title'] ?? 'N/A'); ?></h6>
                                    <?php if (isset($exam['description']) && $exam['description']): ?>
                                        <p class="exam-description">
                                            <?php echo htmlspecialchars(substr($exam['description'], 0, 60)) . (strlen($exam['description']) > 60 ? '...' : ''); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="exam-footer">
                                    <span class="badge bg-info">
                                        <?php echo $exam['duration'] ?? 'N/A'; ?> min
                                    </span>
                                    <a href="index.php?page=exams" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i>
                                        View
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Academic Progress Summary -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-trophy"></i>
                        <h3>Academic Progress</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-success">Good Standing</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Progress View -->
                <div class="d-none d-lg-block">
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <div class="h2 text-primary mb-1"><?php echo $attendance_percentage; ?>%</div>
                            <div class="text-muted">Attendance Rate</div>
                            <div class="progress mt-2" style="height: 6px;">
                                <div class="progress-bar bg-<?php 
                                    if ($attendance_percentage >= 90) echo 'success';
                                    elseif ($attendance_percentage >= 75) echo 'info';
                                    elseif ($attendance_percentage >= 60) echo 'warning';
                                    else echo 'danger';
                                ?>" style="width: <?php echo $attendance_percentage; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 text-center mb-3">
                            <div class="h2 text-success mb-1"><?php echo $materials_count['materials_count']; ?></div>
                            <div class="text-muted">Materials Available</div>
                            <a href="index.php?page=courses" class="btn btn-sm btn-outline-success mt-2">
                                <i class="fas fa-download me-1"></i>
                                Access
                            </a>
                        </div>
                        
                        <div class="col-md-3 text-center mb-3">
                            <div class="h2 text-info mb-1"><?php echo count($upcoming_exams); ?></div>
                            <div class="text-muted">Upcoming Exams</div>
                            <a href="index.php?page=exams" class="btn btn-sm btn-outline-info mt-2">
                                <i class="fas fa-calendar me-1"></i>
                                Schedule
                            </a>
                        </div>
                        
                        <div class="col-md-3 text-center mb-3">
                            <div class="h2 text-warning mb-1"><?php echo $payment_stats['total_payments'] > 0 ? round(($payment_stats['paid_payments'] / $payment_stats['total_payments']) * 100) : 0; ?>%</div>
                            <div class="text-muted">Payment Status</div>
                            <a href="index.php?page=payments" class="btn btn-sm btn-outline-warning mt-2">
                                <i class="fas fa-credit-card me-1"></i>
                                Details
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Mobile Progress View -->
                <div class="d-lg-none">
                    <div class="mobile-progress-list">
                        <div class="mobile-progress-item">
                            <div class="progress-icon text-primary">
                                <i class="fas fa-chart-line fa-2x"></i>
                            </div>
                            <div class="progress-content">
                                <div class="progress-number"><?php echo $attendance_percentage; ?>%</div>
                                <div class="progress-label">Attendance Rate</div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar bg-<?php 
                                        if ($attendance_percentage >= 90) echo 'success';
                                        elseif ($attendance_percentage >= 75) echo 'info';
                                        elseif ($attendance_percentage >= 60) echo 'warning';
                                        else echo 'danger';
                                    ?>" style="width: <?php echo $attendance_percentage; ?>%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mobile-progress-item">
                            <div class="progress-icon text-success">
                                <i class="fas fa-book fa-2x"></i>
                            </div>
                            <div class="progress-content">
                                <div class="progress-number"><?php echo $materials_count['materials_count']; ?></div>
                                <div class="progress-label">Materials Available</div>
                                <a href="index.php?page=courses" class="btn btn-sm btn-outline-success mt-2">
                                    <i class="fas fa-download me-1"></i>
                                    Access
                                </a>
                            </div>
                        </div>

                        <div class="mobile-progress-item">
                            <div class="progress-icon text-info">
                                <i class="fas fa-file-alt fa-2x"></i>
                            </div>
                            <div class="progress-content">
                                <div class="progress-number"><?php echo count($upcoming_exams); ?></div>
                                <div class="progress-label">Upcoming Exams</div>
                                <a href="index.php?page=exams" class="btn btn-sm btn-outline-info mt-2">
                                    <i class="fas fa-calendar me-1"></i>
                                    Schedule
                                </a>
                            </div>
                        </div>

                        <div class="mobile-progress-item">
                            <div class="progress-icon text-warning">
                                <i class="fas fa-credit-card fa-2x"></i>
                            </div>
                            <div class="progress-content">
                                <div class="progress-number"><?php echo $payment_stats['total_payments'] > 0 ? round(($payment_stats['paid_payments'] / $payment_stats['total_payments']) * 100) : 0; ?>%</div>
                                <div class="progress-label">Payment Status</div>
                                <a href="index.php?page=payments" class="btn btn-sm btn-outline-warning mt-2">
                                    <i class="fas fa-credit-card me-1"></i>
                                    Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Links Footer -->
<div class="row">
    <div class="col-12">
        <div class="content-card">
            <div class="card-body-modern text-center">
                <h5 class="mb-3">Need Help?</h5>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="index.php?page=chat" class="btn btn-outline-primary">
                        <i class="fas fa-comments me-2"></i>
                        Contact Teachers
                    </a>
                    <a href="index.php?page=profile" class="btn btn-outline-info">
                        <i class="fas fa-user-edit me-2"></i>
                        Update Profile
                    </a>
                    <a href="index.php?page=schedule" class="btn btn-outline-success">
                        <i class="fas fa-calendar me-2"></i>
                        View Schedule
                    </a>
                    <a href="index.php?page=events" class="btn btn-outline-warning">
                        <i class="fas fa-calendar-alt me-2"></i>
                        School Events
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Mobile Schedule Styles */
.mobile-schedule-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-schedule-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.schedule-time {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 80px;
}

.schedule-time i {
    font-size: 1.2rem;
    margin-bottom: 0.25rem;
}

.time-text {
    font-size: 0.8rem;
    font-weight: 600;
    color: #495057;
    text-align: center;
}

.schedule-content {
    flex: 1;
    min-width: 0;
}

.subject-name {
    margin: 0 0 0.5rem 0;
    font-weight: 600;
    color: #495057;
}

.teacher-name {
    margin: 0;
    font-size: 0.9rem;
    color: #6c757d;
}

.schedule-status .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

/* Mobile Grades Styles */
.mobile-grades-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-grade-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
}

.grade-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
}

.grade-badge {
    font-size: 0.8rem;
    padding: 0.25rem 0.5rem;
}

.grade-details {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.exam-type, .exam-date {
    font-size: 0.85rem;
    color: #6c757d;
}

/* Mobile Events Styles */
.mobile-events-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-event-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
}

.event-title {
    margin: 0;
    font-weight: 600;
    color: #495057;
}

.event-date {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.event-description {
    margin: 0;
    font-size: 0.9rem;
    color: #6c757d;
    line-height: 1.4;
}

/* Mobile Exams Styles */
.mobile-exams-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-exam-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
}

.exam-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
}

.exam-date {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.exam-content {
    margin-bottom: 1rem;
}

.exam-title {
    margin: 0 0 0.5rem 0;
    font-weight: 600;
    color: #495057;
}

.exam-description {
    margin: 0;
    font-size: 0.85rem;
    color: #6c757d;
    line-height: 1.4;
}

.exam-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.exam-footer .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

/* Mobile Progress Styles */
.mobile-progress-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.mobile-progress-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
}

.progress-icon {
    flex-shrink: 0;
}

.progress-content {
    flex: 1;
    min-width: 0;
}

.progress-number {
    font-size: 1.5rem;
    font-weight: 700;
    color: #495057;
    margin-bottom: 0.25rem;
}

.progress-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 0.5rem;
}

.progress-bar-container {
    width: 100%;
    height: 6px;
    background: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    transition: width 0.3s ease;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .content-card {
        margin-bottom: 1.5rem;
    }
    
    .quick-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
    }
    
    .action-btn {
        padding: 0.75rem;
        font-size: 0.9rem;
    }
    
    .btn-modern {
        width: 100%;
        margin-bottom: 0.5rem;
    }
}

@media (max-width: 576px) {
    .mobile-schedule-item,
    .mobile-grade-item,
    .mobile-event-item,
    .mobile-exam-item,
    .mobile-progress-item {
        padding: 0.75rem;
    }
    
    .schedule-time {
        min-width: 70px;
    }
    
    .time-text {
        font-size: 0.75rem;
    }
    
    .quick-actions {
        grid-template-columns: 1fr;
    }
    
    .progress-number {
        font-size: 1.25rem;
    }
    
    .progress-icon i {
        font-size: 1.5rem !important;
    }
}

/* Mobile-first button sizing */
@media (max-width: 768px) {
    .w-md-auto {
        width: 100% !important;
    }
}

@media (min-width: 769px) {
    .w-md-auto {
        width: auto !important;
    }
}
</style>
