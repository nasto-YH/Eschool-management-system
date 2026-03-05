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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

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

// Calculate exam statistics
$total_exams = count($exam_schedules);
$upcoming_exams = count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) >= strtotime(date('Y-m-d')); }));
$past_exams = $total_exams - $upcoming_exams;
$types = count(array_unique(array_column($exam_schedules, 'exam_type_id')));

require_once 'includes/header.php';
?>

<!-- Statistics Cards Row -->
<div class="row">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_exams; ?></div>
                <div class="stats-label">Total Exams</div>
                <div class="stats-trend">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Scheduled</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $upcoming_exams; ?></div>
                <div class="stats-label">Upcoming</div>
                <div class="stats-trend">
                    <i class="fas fa-clock"></i>
                    <span>Future</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-history"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $past_exams; ?></div>
                <div class="stats-label">Past</div>
                <div class="stats-trend">
                    <i class="fas fa-check-circle"></i>
                    <span>Completed</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $types; ?></div>
                <div class="stats-label">Exam Types</div>
                <div class="stats-trend">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Exam Schedules Section -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-file-alt"></i>
                <h3>Exam Schedules</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-secondary">
                    <?php echo $total_exams; ?> exams
                </span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (empty($exam_schedules)): ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <h4>No Exam Schedules</h4>
                <p>You have no scheduled exams assigned to you yet.</p>
            </div>
        <?php else: ?>
            <!-- Desktop Table View -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover exam-schedules-table">
                    <thead>
                        <tr>
                            <th>Exam Type</th>
                            <th>Subject</th>
                            <th>Class</th>
                            <th>Date & Time</th>
                            <th>Room</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exam_schedules as $exam): ?>
                            <?php
                                $exam_date = strtotime($exam['exam_date']);
                                $now = strtotime(date('Y-m-d'));
                                $status = ($exam_date >= $now) ? 'Upcoming' : 'Past';
                                $badge_class = ($status === 'Upcoming') ? 'success' : 'secondary';
                                $start = strtotime($exam['start_time']);
                                $end = strtotime($exam['end_time']);
                                $duration = ($end && $start) ? round(($end - $start) / 60) : '';
                            ?>
                            <tr>
                                <td>
                                    <span class="exam-type-badge">
                                        <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="subject-info">
                                        <div class="subject-name"><?php echo htmlspecialchars($exam['subject_name']); ?></div>
                                        <div class="subject-code"><?php echo htmlspecialchars($exam['subject_code']); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="class-name"><?php echo htmlspecialchars($exam['class_name']); ?></div>
                                </td>
                                <td>
                                    <div class="exam-datetime">
                                        <div class="exam-date"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></div>
                                        <div class="exam-time"><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="room-info">
                                        <div class="room-name"><?php echo htmlspecialchars($exam['salle_name']); ?></div>
                                        <div class="room-details">
                                            <?php echo htmlspecialchars($exam['building']); ?>, Floor <?php echo htmlspecialchars($exam['floor']); ?><br>
                                            Capacity: <?php echo $exam['capacity']; ?> | <?php echo ucfirst(str_replace('_', ' ', $exam['room_type'])); ?> Room
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="duration">
                                        <?php echo $duration ? $duration . ' min' : '-'; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>"
                                       class="exam-action-btn primary" title="Enter grades for this exam">
                                        <i class="fas fa-pen"></i>
                                        <span>Enter Grades</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="d-md-none">
                <?php foreach ($exam_schedules as $exam): ?>
                    <?php
                        $exam_date = strtotime($exam['exam_date']);
                        $now = strtotime(date('Y-m-d'));
                        $status = ($exam_date >= $now) ? 'Upcoming' : 'Past';
                        $badge_class = ($status === 'Upcoming') ? 'success' : 'secondary';
                        $start = strtotime($exam['start_time']);
                        $end = strtotime($exam['end_time']);
                        $duration = ($end && $start) ? round(($end - $start) / 60) : '';
                    ?>
                    <div class="exam-schedule-card mb-3">
                        <div class="card-header">
                            <div class="exam-type-section">
                                <span class="exam-type-badge-mobile">
                                    <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                                </span>
                                <span class="status-badge-mobile <?php echo $badge_class; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="exam-main-info">
                                <div class="subject-section mb-3">
                                    <h6 class="section-title">
                                        <i class="fas fa-book me-2"></i>Subject
                                    </h6>
                                    <div class="subject-name-mobile"><?php echo htmlspecialchars($exam['subject_name']); ?></div>
                                    <div class="subject-code-mobile"><?php echo htmlspecialchars($exam['subject_code']); ?></div>
                                </div>
                                
                                <div class="class-section mb-3">
                                    <h6 class="section-title">
                                        <i class="fas fa-chalkboard me-2"></i>Class
                                    </h6>
                                    <div class="class-name-mobile"><?php echo htmlspecialchars($exam['class_name']); ?></div>
                                </div>
                                
                                <div class="datetime-section mb-3">
                                    <h6 class="section-title">
                                        <i class="fas fa-calendar me-2"></i>Date & Time
                                    </h6>
                                    <div class="exam-date-mobile"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></div>
                                    <div class="exam-time-mobile"><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></div>
                                </div>
                                
                                <div class="room-section mb-3">
                                    <h6 class="section-title">
                                        <i class="fas fa-map-marker-alt me-2"></i>Room
                                    </h6>
                                    <div class="room-name-mobile"><?php echo htmlspecialchars($exam['salle_name']); ?></div>
                                    <div class="room-details-mobile">
                                        <?php echo htmlspecialchars($exam['building']); ?>, Floor <?php echo htmlspecialchars($exam['floor']); ?><br>
                                        Capacity: <?php echo $exam['capacity']; ?> | <?php echo ucfirst(str_replace('_', ' ', $exam['room_type'])); ?> Room
                                    </div>
                                </div>
                                
                                <div class="duration-section">
                                    <h6 class="section-title">
                                        <i class="fas fa-clock me-2"></i>Duration
                                    </h6>
                                    <div class="duration-mobile"><?php echo $duration ? $duration . ' min' : '-'; ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>"
                               class="exam-action-btn-mobile primary" title="Enter grades for this exam">
                                <i class="fas fa-pen me-2"></i>
                                <span>Enter Grades</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Exams Page Responsive Styles */

/* Exam Schedule Card Styles */
.exam-schedule-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: all 0.3s ease;
}

.exam-schedule-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.exam-schedule-card .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 16px;
    border-bottom: 1px solid #dee2e6;
}

.exam-type-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.exam-type-badge-mobile {
    background: #007bff;
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.status-badge-mobile {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.status-badge-mobile.success {
    background: #d4edda;
    color: #155724;
}

.status-badge-mobile.secondary {
    background: #e2e3e5;
    color: #383d41;
}

.exam-schedule-card .card-body {
    padding: 16px;
}

.exam-main-info {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.section-title {
    margin: 0 0 8px 0;
    font-size: 0.9rem;
    font-weight: 600;
    color: #6c757d;
    display: flex;
    align-items: center;
    gap: 8px;
}

.section-title i {
    color: #007bff;
    width: 16px;
    text-align: center;
}

.subject-name-mobile {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 4px;
}

.subject-code-mobile {
    font-size: 0.85rem;
    color: #6c757d;
    font-weight: 500;
}

.class-name-mobile {
    font-size: 1rem;
    font-weight: 600;
    color: #2d3748;
}

.exam-date-mobile {
    font-size: 1rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 4px;
}

.exam-time-mobile {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: 500;
}

.room-name-mobile {
    font-size: 1rem;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 4px;
}

.room-details-mobile {
    font-size: 0.85rem;
    color: #6c757d;
    line-height: 1.4;
}

.duration-mobile {
    font-size: 1rem;
    font-weight: 600;
    color: #2d3748;
}

.exam-schedule-card .card-footer {
    padding: 16px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

.exam-action-btn-mobile {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

.exam-action-btn-mobile.primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.exam-action-btn-mobile.primary:hover {
    background: #0056b3;
    border-color: #0056b3;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

/* Existing Table Styles */
.exam-schedules-table th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    padding: 12px 8px;
    font-weight: 600;
    color: #495057;
}

.exam-schedules-table td {
    padding: 12px 8px;
    vertical-align: middle;
}

.exam-type-badge {
    background: #007bff;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.subject-name {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 2px;
}

.subject-code {
    font-size: 0.8rem;
    color: #6c757d;
}

.class-name {
    font-weight: 600;
    color: #2d3748;
}

.exam-date {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 2px;
}

.exam-time {
    font-size: 0.85rem;
    color: #6c757d;
}

.room-name {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 2px;
}

.room-details {
    font-size: 0.8rem;
    color: #6c757d;
    line-height: 1.3;
}

.duration {
    font-weight: 600;
    color: #2d3748;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
}

.status-badge.success {
    background: #d4edda;
    color: #155724;
}

.status-badge.secondary {
    background: #e2e3e5;
    color: #383d41;
}

.exam-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

.exam-action-btn.primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.exam-action-btn.primary:hover {
    background: #0056b3;
    border-color: #0056b3;
    color: white;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .exam-schedule-card .card-header {
        padding: 14px;
    }
    
    .exam-type-badge-mobile {
        padding: 5px 10px;
        font-size: 0.85rem;
    }
    
    .status-badge-mobile {
        padding: 3px 6px;
        font-size: 0.7rem;
    }
    
    .exam-schedule-card .card-body {
        padding: 14px;
    }
    
    .section-title {
        font-size: 0.85rem;
        margin-bottom: 6px;
    }
    
    .subject-name-mobile {
        font-size: 1rem;
    }
    
    .subject-code-mobile {
        font-size: 0.8rem;
    }
    
    .class-name-mobile {
        font-size: 0.95rem;
    }
    
    .exam-date-mobile {
        font-size: 0.95rem;
    }
    
    .exam-time-mobile {
        font-size: 0.85rem;
    }
    
    .room-name-mobile {
        font-size: 0.95rem;
    }
    
    .room-details-mobile {
        font-size: 0.8rem;
    }
    
    .duration-mobile {
        font-size: 0.95rem;
    }
    
    .exam-schedule-card .card-footer {
        padding: 14px;
    }
    
    .exam-action-btn-mobile {
        padding: 10px 14px;
        font-size: 0.9rem;
    }
}

@media (max-width: 576px) {
    .exam-schedule-card .card-header {
        padding: 12px;
    }
    
    .exam-type-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .exam-type-badge-mobile {
        padding: 4px 8px;
        font-size: 0.8rem;
    }
    
    .status-badge-mobile {
        padding: 2px 5px;
        font-size: 0.65rem;
    }
    
    .exam-schedule-card .card-body {
        padding: 12px;
    }
    
    .exam-main-info {
        gap: 12px;
    }
    
    .section-title {
        font-size: 0.8rem;
        margin-bottom: 5px;
    }
    
    .subject-name-mobile {
        font-size: 0.95rem;
    }
    
    .subject-code-mobile {
        font-size: 0.75rem;
    }
    
    .class-name-mobile {
        font-size: 0.9rem;
    }
    
    .exam-date-mobile {
        font-size: 0.9rem;
    }
    
    .exam-time-mobile {
        font-size: 0.8rem;
    }
    
    .room-name-mobile {
        font-size: 0.9rem;
    }
    
    .room-details-mobile {
        font-size: 0.75rem;
    }
    
    .duration-mobile {
        font-size: 0.9rem;
    }
    
    .exam-schedule-card .card-footer {
        padding: 12px;
    }
    
    .exam-action-btn-mobile {
        padding: 8px 12px;
        font-size: 0.85rem;
    }
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Empty State Styles */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 16px;
    opacity: 0.5;
}

.empty-state h4 {
    margin-bottom: 8px;
    font-weight: 600;
}

.empty-state p {
    margin: 0;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .empty-state {
        padding: 30px 15px;
    }
    
    .empty-state i {
        font-size: 2rem;
        margin-bottom: 12px;
    }
    
    .empty-state h4 {
        font-size: 1rem;
    }
    
    .empty-state p {
        font-size: 0.85rem;
    }
}

@media (max-width: 576px) {
    .empty-state {
        padding: 25px 12px;
    }
    
    .empty-state i {
        font-size: 1.8rem;
        margin-bottom: 10px;
    }
    
    .empty-state h4 {
        font-size: 0.95rem;
    }
    
    .empty-state p {
        font-size: 0.8rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>