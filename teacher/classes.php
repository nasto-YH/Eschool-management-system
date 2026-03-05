<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Get teacher info
$stmt = $pdo->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

// Get unread messages count
$unread_messages = 0;
if ($teacher_id) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$classes = [];
$class_stats = [];
$total_students = 0;
$total_subjects = 0;

if ($teacher_id) {
    // Fetch classes assigned to this teacher with enhanced data
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, c.description, c.capacity, c.created_at,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.is_active = 1) as student_count,
               GROUP_CONCAT(DISTINCT sub.name SEPARATOR ', ') as subjects,
               GROUP_CONCAT(DISTINCT sub.id SEPARATOR ',') as subject_ids,
               COUNT(DISTINCT sub.id) as subject_count
        FROM teacher_classes tc
        JOIN classes c ON tc.class_id = c.id
        JOIN subjects sub ON tc.subject_id = sub.id
        WHERE tc.teacher_id = ?
        GROUP BY c.id
        ORDER BY c.name
    ");
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate overall statistics
    foreach ($classes as $class) {
        $total_students += $class['student_count'];
        $total_subjects += $class['subject_count'];
    }
    
    // Get today's schedule for these classes
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT cs.class_id, COUNT(*) as today_lessons
        FROM class_schedules cs
        WHERE cs.teacher_id = ? AND cs.schedule_date = ?
        GROUP BY cs.class_id
    ");
    $stmt->execute([$teacher_id, $today]);
    $today_schedule = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get attendance statistics for today
    $stmt = $pdo->prepare("
        SELECT sa.class_id, 
               COUNT(*) as total_attendance,
               SUM(CASE WHEN sa.status = 'present' THEN 1 ELSE 0 END) as present_count,
               SUM(CASE WHEN sa.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
               SUM(CASE WHEN sa.status = 'late' THEN 1 ELSE 0 END) as late_count
        FROM student_attendance sa
        WHERE sa.teacher_id = ? AND sa.date = ?
        GROUP BY sa.class_id
    ");
    $stmt->execute([$teacher_id, $today]);
    $attendance_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get recent activity (last 7 days)
    $week_ago = date('Y-m-d', strtotime('-7 days'));
    $stmt = $pdo->prepare("
        SELECT sa.class_id, COUNT(*) as recent_activity
        FROM student_attendance sa
        WHERE sa.teacher_id = ? AND sa.date >= ?
        GROUP BY sa.class_id
    ");
    $stmt->execute([$teacher_id, $week_ago]);
    $recent_activity = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

$page_title = 'My Classes';
require_once 'includes/header.php';
?>

            <!-- Statistics Cards Row -->
            <div class="row mt-4">
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($classes); ?></div>
                            <div class="stats-label">Total Classes</div>
                            <div class="stats-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>Assigned</span>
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
                            <div class="stats-number"><?php echo $total_students; ?></div>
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
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo $total_subjects; ?></div>
                            <div class="stats-label">Total Subjects</div>
                            <div class="stats-trend">
                                <i class="fas fa-graduation-cap"></i>
                                <span>Teaching</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo array_sum($today_schedule); ?></div>
                            <div class="stats-label">Today's Lessons</div>
                            <div class="stats-trend">
                                <i class="fas fa-clock"></i>
                                <span>Scheduled</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($classes): ?>
                <div class="row">
                    <?php foreach ($classes as $class): ?>
                        <?php 
                            $class_id = $class['id'];
                            $today_lessons = $today_schedule[$class_id] ?? 0;
                            $attendance_data = $attendance_stats[$class_id] ?? null;
                            $recent_activity_count = $recent_activity[$class_id] ?? 0;
                            $occupancy_rate = $class['capacity'] > 0 ? round(($class['student_count'] / $class['capacity']) * 100) : 0;
                        ?>
                        <div class="col-xl-6 col-lg-12 col-md-6 mb-4">
                            <div class="content-card">
                                <div class="card-header-modern">
                                    <div class="header-content">
                                        <div class="header-left">
                                            <i class="fas fa-chalkboard"></i>
                                            <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                                        </div>
                                        <div class="header-right">
                                            <span class="student-count"><?php echo $class['student_count']; ?>/<?php echo $class['capacity']; ?> Students</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body-modern">
                                    <!-- Class Description -->
                        <div class="class-details">
                            <p class="class-description"><?php echo htmlspecialchars($class['description'] ?? 'No description available.'); ?></p>
                            
                            <!-- Class Meta Information -->
                            <div class="class-meta">
                                <div class="meta-item">
                                    <i class="fas fa-book"></i>
                                    <span><?php echo $class['subjects']; ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Created: <?php echo date('M j, Y', strtotime($class['created_at'])); ?></span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo $today_lessons; ?> lessons today</span>
                                </div>
                            </div>

                            <!-- Occupancy Progress -->
                            <div class="progress-container">
                                <div class="progress-label">
                                    <span>Class Occupancy</span>
                                    <span><?php echo $occupancy_rate; ?>%</span>
                                        </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" style="width: <?php echo $occupancy_rate; ?>%"></div>
                                        </div>
                                    </div>

                            <!-- Attendance Overview (if data available) -->
                                                    <?php if ($attendance_data): ?>
                                <div class="progress-container">
                                    <div class="progress-label">
                                        <span>Today's Attendance</span>
                                        <span><?php echo $attendance_data['present_count']; ?>/<?php echo $attendance_data['total_attendance']; ?></span>
                                                        </div>
                                    <div class="progress">
                                        <?php 
                                            $attendance_rate = $attendance_data['total_attendance'] > 0 ? 
                                                round(($attendance_data['present_count'] / $attendance_data['total_attendance']) * 100) : 0;
                                        ?>
                                        <div class="progress-bar bg-primary" style="width: <?php echo $attendance_rate; ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Recent Activity -->
                            <div class="meta-item">
                                <i class="fas fa-chart-line"></i>
                                <span><?php echo $recent_activity_count; ?> activities this week</span>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="action-buttons">
                            <a href="view_class_students.php?class_id=<?php echo $class['id']; ?>" class="btn-action" style="background: <?php echo $card_gradients[0]; ?>; color: white;">
                                <i class="fas fa-users me-2"></i>
                                View Students
                            </a>
                            <a href="attendance.php?class_id=<?php echo $class['id']; ?>" class="btn-action" style="background: <?php echo $card_gradients[1]; ?>; color: white;">
                                <i class="fas fa-clipboard-check me-2"></i>
                                Take Attendance
                            </a>
                            <a href="attendance_history.php?class_id=<?php echo $class['id']; ?>" class="btn-action" style="background: <?php echo $card_gradients[2]; ?>; color: white;">
                                <i class="fas fa-history me-2"></i>
                                Attendance History
                            </a>
                            <a href="schedule.php?class_id=<?php echo $class['id']; ?>" class="btn-action" style="background: <?php echo $card_gradients[3]; ?>; color: white;">
                                <i class="fas fa-calendar-alt me-2"></i>
                                View Schedule
                            </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-12">
                        <div class="content-card">
                <div class="card-body-modern text-center">
                            <div class="empty-state">
                                    <i class="fas fa-chalkboard"></i>
                        <h4>No Classes Assigned</h4>
                        <p>You haven't been assigned to any classes yet. Contact your administrator to get started.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

<style>
.student-count {
    color: #6c757d;
    font-size: 0.875rem;
    font-weight: 400;
}

/* Base styles for better mobile experience */
.class-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin: 15px 0;
}

.meta-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-size: 0.875rem;
}

.meta-item i {
    margin-right: 8px;
    color: #007bff;
    width: 16px;
    text-align: center;
}

.progress-container {
    margin: 15px 0;
}

.progress-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    font-size: 0.875rem;
    font-weight: 500;
}

.action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    text-decoration: none;
    color: white;
}

.class-description {
    color: #6c757d;
    line-height: 1.6;
    margin-bottom: 15px;
}

.content-card {
    height: 100%;
    transition: all 0.3s ease;
}

.content-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.card-body-modern {
    padding: 20px;
}

.progress {
    height: 8px;
    border-radius: 4px;
    background-color: #e9ecef;
    overflow: hidden;
    margin-bottom: 5px;
}

.progress-bar {
    height: 100%;
    border-radius: 4px;
    transition: width 0.6s ease;
}

.empty-state {
    padding: 40px 20px;
    text-align: center;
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

/* Responsive improvements for mobile */
@media (max-width: 768px) {
    .stats-card {
        height: auto;
        min-height: 120px;
        padding: 15px;
    }
    
    .stats-icon {
        width: 40px;
        height: 40px;
        font-size: 16px;
        margin-right: 12px;
    }
    
    .stats-number {
        font-size: 24px;
    }
    
    .stats-label {
        font-size: 12px;
    }
    
    .stats-trend {
        font-size: 10px;
    }
    
    .class-meta {
        flex-direction: column;
        gap: 8px;
    }
    
    .meta-item {
        width: 100%;
        justify-content: flex-start;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 8px;
    }
    
    .btn-action {
        width: 100%;
        text-align: center;
        padding: 10px 15px;
    }
    
    .progress-container {
        margin-bottom: 15px;
    }
    
    .progress-label {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .class-description {
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    .meta-item i {
        margin-right: 8px;
        min-width: 16px;
    }
    
    .meta-item span {
        font-size: 0.85rem;
    }
    
    .progress {
        height: 6px;
    }
    
    .progress-label {
        font-size: 0.8rem;
    }
}

/* Medium screen optimizations */
@media (max-width: 992px) and (min-width: 769px) {
    .stats-card {
        height: 130px;
        padding: 18px;
    }
    
    .stats-icon {
        width: 45px;
        height: 45px;
        font-size: 18px;
    }
    
    .stats-number {
        font-size: 26px;
    }
    
    .class-meta {
        gap: 12px;
    }
    
    .action-buttons {
        gap: 8px;
    }
    
    .btn-action {
        padding: 9px 14px;
        font-size: 0.85rem;
    }
    
    .card-body-modern {
        padding: 18px;
    }
}

@media (max-width: 576px) {
    .stats-card {
        padding: 12px;
        min-height: 100px;
    }
    
    .stats-icon {
        width: 35px;
        height: 35px;
        font-size: 14px;
        margin-right: 10px;
    }
    
    .stats-number {
        font-size: 20px;
    }
    
    .stats-label {
        font-size: 11px;
    }
    

    
    .student-count {
        font-size: 0.8rem;
    }
    
    .class-meta {
        gap: 10px;
    }
    
    .meta-item {
        font-size: 0.8rem;
    }
    
    .meta-item i {
        margin-right: 6px;
        min-width: 14px;
    }
    
    .progress-container {
        margin: 12px 0;
    }
    
    .progress-label {
        font-size: 0.75rem;
    }
    
    .progress {
        height: 5px;
    }
    
    .btn-action {
        padding: 8px 12px;
        font-size: 0.8rem;
    }
    
    .class-description {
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
    
    .card-body-modern {
        padding: 12px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 