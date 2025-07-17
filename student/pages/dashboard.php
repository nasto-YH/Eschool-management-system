<?php
// Get student statistics
$student_id = $student['id'];

// Get total subjects
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT cs.subject_id) as total_subjects
    FROM class_schedules cs
    WHERE cs.class_id = ?
");
$stmt->execute([$student['class_id']]);
$total_subjects = $stmt->fetch(PDO::FETCH_ASSOC)['total_subjects'];

// Get total exams
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_exams
    FROM exam_schedules es
    WHERE es.class_id = ? AND es.academic_session_id = ?
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
$total_exams = $stmt->fetch(PDO::FETCH_ASSOC)['total_exams'];

// Get attendance percentage
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_sessions,
        COUNT(CASE WHEN status = 'present' THEN 1 END) as present_sessions
    FROM student_attendance sa
    WHERE sa.student_id = ? AND sa.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$stmt->execute([$student_id]);
$attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);
$attendance_percentage = $attendance_data['total_sessions'] > 0 ? 
    round(($attendance_data['present_sessions'] / $attendance_data['total_sessions']) * 100, 1) : 0;

// Get average grade
$stmt = $pdo->prepare("
    SELECT AVG(sg.percentage) as average_grade
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    WHERE sg.student_id = ? AND es.academic_session_id = ?
");
$stmt->execute([$student_id, $student['academic_session_id']]);
$average_grade = $stmt->fetch(PDO::FETCH_ASSOC)['average_grade'] ?? 0;

// Get upcoming exams
$stmt = $pdo->prepare("
    SELECT es.*, s.name as subject_name, et.name as exam_type
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.class_id = ? AND es.exam_date >= CURDATE()
    ORDER BY es.exam_date ASC
    LIMIT 5
");
$stmt->execute([$student['class_id']]);
$upcoming_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent grades
$stmt = $pdo->prepare("
    SELECT sg.*, es.title as exam_title, s.name as subject_name, es.exam_date
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects s ON es.subject_id = s.id
    WHERE sg.student_id = ?
    ORDER BY sg.created_at DESC
    LIMIT 5
");
$stmt->execute([$student_id]);
$recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's schedule
$today = strtolower(date('l'));
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, 
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, ts.start_time, ts.end_time
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.class_id = ? AND ts.day_of_week = ? AND cs.academic_session_id = ?
    ORDER BY ts.start_time ASC
");
$stmt->execute([$student['class_id'], $today, $student['academic_session_id']]);
$today_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tableau de bord</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <span class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-clock me-1"></i>
                <span class="current-time"><?php echo date('H:i:s'); ?></span>
            </span>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_subjects; ?></div>
                    <div class="stats-label">Matières</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-book"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_exams; ?></div>
                    <div class="stats-label">Examens</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $attendance_percentage; ?>%</div>
                    <div class="stats-label">Présence (30j)</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo round($average_grade, 1); ?>%</div>
                    <div class="stats-label">Moyenne</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Today's Schedule -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-day me-2"></i>
                    Emploi du temps d'aujourd'hui
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($today_schedule)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                        <p>Aucun cours aujourd'hui</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Heure</th>
                                    <th>Matière</th>
                                    <th>Professeur</th>
                                    <th>Salle</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($today_schedule as $class): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo date('H:i', strtotime($class['start_time'])); ?></strong><br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($class['end_time'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="subject-badge <?php echo strtolower($class['subject_name']); ?>">
                                                <?php echo htmlspecialchars($class['subject_name']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($class['teacher_name']); ?></td>
                                        <td><?php echo htmlspecialchars($class['salle_name']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Prochains examens
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming_exams)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-calendar-check fa-3x mb-3"></i>
                        <p>Aucun examen prévu</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($upcoming_exams as $exam): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($exam['title']); ?></h6>
                                <p class="mb-1 text-muted">
                                    <i class="fas fa-book me-1"></i>
                                    <?php echo htmlspecialchars($exam['subject_name']); ?>
                                </p>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($exam['exam_date'] . ' ' . $exam['start_time'])); ?>
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($exam['exam_type']); ?></span>
                                <br>
                                <small class="text-muted">
                                    <?php 
                                    $days_left = (strtotime($exam['exam_date']) - time()) / (60 * 60 * 24);
                                    if ($days_left == 0) {
                                        echo "Aujourd'hui";
                                    } elseif ($days_left == 1) {
                                        echo "Demain";
                                    } else {
                                        echo round($days_left) . " jours";
                                    }
                                    ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Grades and Quick Actions -->
<div class="row">
    <!-- Recent Grades -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    Notes récentes
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_grades)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-chart-bar fa-3x mb-3"></i>
                        <p>Aucune note disponible</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Matière</th>
                                    <th>Examen</th>
                                    <th>Note</th>
                                    <th>Pourcentage</th>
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
                                        <td><?php echo htmlspecialchars($grade['exam_title']); ?></td>
                                        <td>
                                            <strong><?php echo $grade['marks_obtained']; ?></strong>
                                            <?php if ($grade['grade']): ?>
                                                <span class="badge bg-secondary ms-1"><?php echo $grade['grade']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / 100 * 100);
                                                if ($percentage >= 80) echo 'success';
                                                elseif ($percentage >= 60) echo 'info';
                                                elseif ($percentage >= 40) echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo round($percentage, 1); ?>%
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($grade['exam_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    Actions rapides
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="?page=schedule" class="btn btn-outline-primary">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Voir l'emploi du temps
                    </a>
                    <a href="?page=grades" class="btn btn-outline-success">
                        <i class="fas fa-chart-line me-2"></i>
                        Consulter mes notes
                    </a>
                    <a href="?page=courses" class="btn btn-outline-info">
                        <i class="fas fa-book me-2"></i>
                        Accéder aux cours
                    </a>
                    <a href="?page=attendance" class="btn btn-outline-warning">
                        <i class="fas fa-clipboard-check me-2"></i>
                        Vérifier ma présence
                    </a>
                    <a href="?page=payments" class="btn btn-outline-secondary">
                        <i class="fas fa-credit-card me-2"></i>
                        Mes paiements
                    </a>
                </div>
            </div>
        </div>
    </div>
</div> 