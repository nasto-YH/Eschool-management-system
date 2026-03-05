<?php
// Get exam schedules for the student's class
$stmt = $pdo->prepare("
    SELECT es.*, s.name as subject_name, s.code as subject_code,
           et.name as exam_type, sal.name as salle_name,
           acss.name as subsession_name
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN salles sal ON es.salle_id = sal.id
    JOIN academic_subsessions acss ON es.academic_subsession_id = acss.id
    WHERE es.class_id = ? AND es.academic_session_id = ?
    ORDER BY es.exam_date ASC, es.start_time ASC
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's grades for these exams
$stmt = $pdo->prepare("
    SELECT sg.*, es.title as exam_title
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    WHERE sg.student_id = ? AND es.class_id = ? AND es.academic_session_id = ?
");
$stmt->execute([$student['id'], $student['class_id'], $student['academic_session_id']]);
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize grades by exam_id for easy lookup
$grades_by_exam = [];
foreach ($grades as $grade) {
    $grades_by_exam[$grade['exam_schedule_id']] = $grade;
}

// Filter exams
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_exams = $exams;

if ($filter === 'upcoming') {
    $filtered_exams = array_filter($exams, function($exam) {
        return strtotime($exam['exam_date']) >= time();
    });
} elseif ($filter === 'past') {
    $filtered_exams = array_filter($exams, function($exam) {
        return strtotime($exam['exam_date']) < time();
    });
} elseif ($filter === 'today') {
    $filtered_exams = array_filter($exams, function($exam) {
        return $exam['exam_date'] === date('Y-m-d');
    });
}

// Get exam statistics
$total_exams = count($exams);
$upcoming_exams = count(array_filter($exams, function($exam) {
    return strtotime($exam['exam_date']) >= time();
}));
$completed_exams = count(array_filter($exams, function($exam) {
    return strtotime($exam['exam_date']) < time();
}));
$today_exams = count(array_filter($exams, function($exam) {
    return $exam['exam_date'] === date('Y-m-d');
}));
?>

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_exams; ?></div>
                <div class="stats-label">Total Exams</div>
                <div class="stats-trend">
                    <i class="fas fa-list"></i>
                    <span>Scheduled</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-plus"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $upcoming_exams; ?></div>
                <div class="stats-label">Upcoming</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Pending</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $completed_exams; ?></div>
                <div class="stats-label">Completed</div>
                <div class="stats-trend">
                    <i class="fas fa-check"></i>
                    <span>Done</span>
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
                <div class="stats-number"><?php echo $today_exams; ?></div>
                <div class="stats-label">Today</div>
                <div class="stats-trend">
                    <i class="fas fa-clock"></i>
                    <span>Active</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-filter"></i>
                        <h3>Filter Exams</h3>
                    </div>
                    <div class="header-right">
                        <!-- Desktop Actions -->
                        <div class="d-none d-md-block">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn-modern btn-sm btn-print">
                                    <i class="fas fa-print"></i>
                                    Print
                                </button>
                                <button type="button" class="btn-modern btn-sm btn-export">
                                    <i class="fas fa-download"></i>
                                    Export
                                </button>
                            </div>
                        </div>
                        
                        <!-- Mobile Actions -->
                        <div class="d-md-none">
                            <div class="dropdown">
                                <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="printExams()">
                                        <i class="fas fa-print me-2"></i>Print
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="exportExams()">
                                        <i class="fas fa-download me-2"></i>Export
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Filter Buttons -->
                <div class="d-none d-md-block">
                    <div class="btn-group" role="group">
                        <a href="?page=exams&filter=all" 
                           class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-list me-1"></i>
                            All (<?php echo $total_exams; ?>)
                        </a>
                        <a href="?page=exams&filter=upcoming" 
                           class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?>">
                            <i class="fas fa-calendar-plus me-1"></i>
                            Upcoming (<?php echo $upcoming_exams; ?>)
                        </a>
                        <a href="?page=exams&filter=past" 
                           class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?>">
                            <i class="fas fa-history me-1"></i>
                            Completed (<?php echo $completed_exams; ?>)
                        </a>
                        <a href="?page=exams&filter=today" 
                           class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?>">
                            <i class="fas fa-calendar-day me-1"></i>
                            Today (<?php echo $today_exams; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Mobile Filter Buttons -->
                <div class="d-md-none">
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="?page=exams&filter=all" 
                               class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> w-100">
                                <i class="fas fa-list me-1"></i>
                                All (<?php echo $total_exams; ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=exams&filter=upcoming" 
                               class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?> w-100">
                                <i class="fas fa-calendar-plus me-1"></i>
                                Upcoming (<?php echo $upcoming_exams; ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=exams&filter=past" 
                               class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?> w-100">
                                <i class="fas fa-history me-1"></i>
                                Completed (<?php echo $completed_exams; ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=exams&filter=today" 
                               class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?> w-100">
                                <i class="fas fa-calendar-day me-1"></i>
                                Today (<?php echo $today_exams; ?>)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Exams List -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-calendar-alt"></i>
                <h3>Exam Schedule</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-primary"><?php echo count($filtered_exams); ?> exams</span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (empty($filtered_exams)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h4>No Exams Found</h4>
                <p>There are no exams matching the selected criteria.</p>
            </div>
        <?php else: ?>
            <!-- Desktop Table View -->
            <div class="d-none d-lg-block">
                <div class="table-responsive">
                    <table class="table table-hover datatable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Subject</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Room</th>
                                <th>Grade</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filtered_exams as $exam): ?>
                                <?php 
                                $exam_date = strtotime($exam['exam_date']);
                                $is_past = $exam_date < time();
                                $is_today = $exam['exam_date'] === date('Y-m-d');
                                $grade = $grades_by_exam[$exam['id']] ?? null;
                                ?>
                                <tr class="<?php echo $is_today ? 'table-warning' : ''; ?>">
                                    <td>
                                        <strong><?php echo date('d/m/Y', $exam_date); ?></strong>
                                        <?php if ($is_today): ?>
                                            <br><span class="badge bg-warning">Today</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo date('H:i', strtotime($exam['start_time'])); ?></strong><br>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($exam['end_time'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="subject-badge <?php echo strtolower($exam['subject_name']); ?>">
                                            <?php echo htmlspecialchars($exam['subject_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($exam['title']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($exam['subsession_name']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($exam['exam_type']); ?></span>
                                    </td>
                                    <td>
                                        <i class="fas fa-map-marker-alt text-success me-1"></i>
                                        <?php echo htmlspecialchars($exam['salle_name']); ?>
                                    </td>
                                    <td>
                                        <?php if ($grade): ?>
                                            <div class="d-flex align-items-center">
                                                <strong><?php echo $grade['marks_obtained']; ?>/<?php echo $exam['total_marks']; ?></strong>
                                                <?php if (isset($grade['grade']) && $grade['grade']): ?>
                                                    <span class="badge bg-secondary ms-1"><?php echo $grade['grade']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo round($grade['percentage'] ?? ($grade['marks_obtained'] / $exam['total_marks'] * 100), 1); ?>%
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_past): ?>
                                            <span class="badge bg-success">Completed</span>
                                        <?php else: ?>
                                            <?php 
                                            $days_left = ($exam_date - time()) / (60 * 60 * 24);
                                            if ($days_left == 0) {
                                                echo '<span class="badge bg-warning">Today</span>';
                                            } elseif ($days_left == 1) {
                                                echo '<span class="badge bg-info">Tomorrow</span>';
                                            } elseif ($days_left <= 7) {
                                                echo '<span class="badge bg-primary">' . round($days_left) . ' days</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">' . round($days_left) . ' days</span>';
                                            }
                                            ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    data-bs-toggle="modal" data-bs-target="#examModal<?php echo $exam['id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (!$is_past): ?>
                                                <button type="button" class="btn btn-outline-success" 
                                                        onclick="addToCalendar('<?php echo $exam['title']; ?>', '<?php echo $exam['exam_date']; ?>', '<?php echo $exam['start_time']; ?>')">
                                                    <i class="fas fa-calendar-plus"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Card View -->
            <div class="d-lg-none">
                <div class="mobile-exam-list">
                    <?php foreach ($filtered_exams as $exam): ?>
                        <?php 
                        $exam_date = strtotime($exam['exam_date']);
                        $is_past = $exam_date < time();
                        $is_today = $exam['exam_date'] === date('Y-m-d');
                        $grade = $grades_by_exam[$exam['id']] ?? null;
                        ?>
                        <div class="mobile-exam-card <?php echo $is_today ? 'today-exam' : ''; ?>">
                            <div class="exam-header">
                                <div class="exam-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('d/m/Y', $exam_date); ?></span>
                                    <?php if ($is_today): ?>
                                        <span class="badge bg-warning ms-2">Today</span>
                                    <?php endif; ?>
                                </div>
                                <div class="exam-time">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="exam-content">
                                <div class="exam-subject">
                                    <span class="subject-badge <?php echo strtolower($exam['subject_name']); ?>">
                                        <?php echo htmlspecialchars($exam['subject_name']); ?>
                                    </span>
                                </div>
                                
                                <h6 class="exam-title"><?php echo htmlspecialchars($exam['title']); ?></h6>
                                
                                <div class="exam-details">
                                    <div class="detail-item">
                                        <i class="fas fa-tag text-primary"></i>
                                        <span><?php echo htmlspecialchars($exam['exam_type']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-map-marker-alt text-success"></i>
                                        <span><?php echo htmlspecialchars($exam['salle_name']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-calendar-week text-info"></i>
                                        <span><?php echo htmlspecialchars($exam['subsession_name']); ?></span>
                                    </div>
                                </div>
                                
                                <?php if ($grade): ?>
                                    <div class="exam-grade">
                                        <div class="grade-score">
                                            <strong><?php echo $grade['marks_obtained']; ?>/<?php echo $exam['total_marks']; ?></strong>
                                            <?php if (isset($grade['grade']) && $grade['grade']): ?>
                                                <span class="badge bg-secondary ms-2"><?php echo $grade['grade']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="grade-percentage">
                                            <?php 
                                            $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $exam['total_marks'] * 100);
                                            ?>
                                            <span class="badge bg-<?php 
                                                if ($percentage >= 80) echo 'success';
                                                elseif ($percentage >= 60) echo 'info';
                                                elseif ($percentage >= 40) echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo round($percentage, 1); ?>%
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="exam-status">
                                    <?php if ($is_past): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <?php 
                                        $days_left = ($exam_date - time()) / (60 * 60 * 24);
                                        if ($days_left == 0) {
                                            echo '<span class="badge bg-warning">Today</span>';
                                        } elseif ($days_left == 1) {
                                            echo '<span class="badge bg-info">Tomorrow</span>';
                                        } elseif ($days_left <= 7) {
                                            echo '<span class="badge bg-primary">' . round($days_left) . ' days</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">' . round($days_left) . ' days</span>';
                                        }
                                        ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="exam-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" data-bs-target="#examModal<?php echo $exam['id']; ?>">
                                    <i class="fas fa-eye me-1"></i>
                                    Details
                                </button>
                                <?php if (!$is_past): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success" 
                                            onclick="addToCalendar('<?php echo $exam['title']; ?>', '<?php echo $exam['exam_date']; ?>', '<?php echo $exam['start_time']; ?>')">
                                        <i class="fas fa-calendar-plus me-1"></i>
                                        Calendar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Exam Details Modals -->
<?php foreach ($filtered_exams as $exam): ?>
    <div class="modal fade" id="examModal<?php echo $exam['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-file-alt me-2"></i>
                        Exam Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>General Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Title:</strong></td>
                                    <td><?php echo htmlspecialchars($exam['title']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Subject:</strong></td>
                                    <td>
                                        <span class="subject-badge <?php echo strtolower($exam['subject_name']); ?>">
                                            <?php echo htmlspecialchars($exam['subject_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($exam['exam_type']); ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Session:</strong></td>
                                    <td><?php echo htmlspecialchars($exam['subsession_name']); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Practical Details</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Time:</strong></td>
                                    <td><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Room:</strong></td>
                                    <td><i class="fas fa-map-marker-alt text-success me-1"></i><?php echo htmlspecialchars($exam['salle_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Duration:</strong></td>
                                    <td>
                                        <?php 
                                        $duration = (strtotime($exam['end_time']) - strtotime($exam['start_time'])) / 60;
                                        echo $duration . ' minutes';
                                        ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6>Notes et évaluation</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Note maximale:</strong></td>
                                    <td><?php echo $exam['total_marks']; ?> points</td>
                                </tr>
                                <tr>
                                    <td><strong>Note de passage:</strong></td>
                                    <td><?php echo $exam['passing_marks']; ?> points</td>
                                </tr>
                                <?php if ($grade): ?>
                                    <tr>
                                        <td><strong>Votre note:</strong></td>
                                        <td>
                                            <strong class="text-success"><?php echo $grade['marks_obtained']; ?>/<?php echo $exam['total_marks']; ?></strong>
                                            <?php if (isset($grade['grade']) && $grade['grade']): ?>
                                                <span class="badge bg-secondary ms-1"><?php echo $grade['grade']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Pourcentage:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $exam['total_marks'] * 100);
                                                if ($percentage >= 80) echo 'success';
                                                elseif ($percentage >= 60) echo 'info';
                                                elseif ($percentage >= 40) echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo round($percentage, 1); ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    
                    <?php if ($exam['instructions']): ?>
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Instructions</h6>
                                <div class="alert alert-info">
                                    <?php echo nl2br(htmlspecialchars($exam['instructions'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <?php if (!$is_past): ?>
                        <button type="button" class="btn btn-success" 
                                onclick="addToCalendar('<?php echo $exam['title']; ?>', '<?php echo $exam['exam_date']; ?>', '<?php echo $exam['start_time']; ?>')">
                            <i class="fas fa-calendar-plus me-1"></i>
                            Add to Calendar
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<style>
/* Mobile Exam Cards */
.mobile-exam-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.mobile-exam-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.mobile-exam-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.mobile-exam-card.today-exam {
    border-left: 4px solid #ffc107;
    background: linear-gradient(to right, rgba(255, 193, 7, 0.05), white);
}

.exam-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f3f4;
}

.exam-date, .exam-time {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.9rem;
    color: #6c757d;
}

.exam-date i, .exam-time i {
    color: #007bff;
    width: 16px;
    text-align: center;
}

.exam-content {
    margin-bottom: 16px;
}

.exam-subject {
    margin-bottom: 8px;
}

.exam-title {
    margin: 0 0 12px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    line-height: 1.4;
}

.exam-details {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 12px;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    color: #6c757d;
}

.detail-item i {
    width: 16px;
    text-align: center;
}

.exam-grade {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding: 8px 12px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
}

.grade-score {
    font-size: 0.9rem;
    color: #495057;
}

.grade-percentage {
    font-size: 0.85rem;
}

.exam-status {
    margin-bottom: 16px;
    text-align: center;
}

.exam-actions {
    display: flex;
    gap: 8px;
    justify-content: center;
}

.exam-actions .btn {
    flex: 1;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 0.85rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .mobile-exam-card {
        padding: 14px;
    }
    
    .exam-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .exam-title {
        font-size: 1rem;
    }
    
    .exam-details {
        gap: 6px;
    }
    
    .detail-item {
        font-size: 0.8rem;
    }
    
    .exam-actions .btn {
        padding: 6px 10px;
        font-size: 0.8rem;
    }
}

@media (max-width: 576px) {
    .mobile-exam-card {
        padding: 12px;
    }
    
    .exam-title {
        font-size: 0.95rem;
    }
    
    .exam-details {
        gap: 5px;
    }
    
    .detail-item {
        font-size: 0.75rem;
    }
    
    .exam-actions {
        flex-direction: column;
    }
    
    .exam-actions .btn {
        width: 100%;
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
</style>

<script>
function addToCalendar(title, date, time) {
    // Create calendar event data
    const eventData = {
        title: title,
        start: date + 'T' + time,
        end: date + 'T' + time,
        description: 'Examen: ' + title
    };
    
    // For demo purposes, show a notification
    Swal.fire({
        title: 'Ajouté au calendrier',
        text: 'L\'examen a été ajouté à votre calendrier',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    });
    
    // In a real implementation, you would integrate with Google Calendar, Outlook, etc.
    console.log('Calendar event:', eventData);
}

function printExams() {
    window.print();
}

function exportExams() {
    // For demo purposes, show a notification
    Swal.fire({
        title: 'Export Started',
        text: 'Exporting exam data...',
        icon: 'info',
        timer: 2000,
        showConfirmButton: false
    });
    
    // In a real implementation, you would generate and download a file
    console.log('Exporting exams...');
}
</script> 