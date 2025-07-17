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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Planning examen</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-print">
                <i class="fas fa-print me-1"></i>
                Imprimer
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-export">
                <i class="fas fa-download me-1"></i>
                Exporter
            </button>
        </div>
    </div>
</div>

<!-- Exam Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_exams; ?></div>
                    <div class="stats-label">Total examens</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $upcoming_exams; ?></div>
                    <div class="stats-label">À venir</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar-plus"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $completed_exams; ?></div>
                    <div class="stats-label">Terminés</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $today_exams; ?></div>
                    <div class="stats-label">Aujourd'hui</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?page=exams&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Tous (<?php echo $total_exams; ?>)
                    </a>
                    <a href="?page=exams&filter=upcoming" 
                       class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-calendar-plus me-1"></i>
                        À venir (<?php echo $upcoming_exams; ?>)
                    </a>
                    <a href="?page=exams&filter=past" 
                       class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-history me-1"></i>
                        Terminés (<?php echo $completed_exams; ?>)
                    </a>
                    <a href="?page=exams&filter=today" 
                       class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?>">
                        <i class="fas fa-calendar-day me-1"></i>
                        Aujourd'hui (<?php echo $today_exams; ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Exams List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-calendar-alt me-2"></i>
            Liste des examens
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($filtered_exams)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-calendar-times fa-4x mb-3"></i>
                <h5>Aucun examen trouvé</h5>
                <p>Il n'y a aucun examen correspondant aux critères sélectionnés.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Heure</th>
                            <th>Matière</th>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Salle</th>
                            <th>Note</th>
                            <th>Statut</th>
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
                                        <br><span class="badge bg-warning">Aujourd'hui</span>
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
                                            <?php if ($grade['grade']): ?>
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
                                        <span class="badge bg-success">Terminé</span>
                                    <?php else: ?>
                                        <?php 
                                        $days_left = ($exam_date - time()) / (60 * 60 * 24);
                                        if ($days_left == 0) {
                                            echo '<span class="badge bg-warning">Aujourd\'hui</span>';
                                        } elseif ($days_left == 1) {
                                            echo '<span class="badge bg-info">Demain</span>';
                                        } elseif ($days_left <= 7) {
                                            echo '<span class="badge bg-primary">' . round($days_left) . ' jours</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">' . round($days_left) . ' jours</span>';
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
                        Détails de l'examen
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informations générales</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Titre:</strong></td>
                                    <td><?php echo htmlspecialchars($exam['title']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Matière:</strong></td>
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
                                    <td><strong>Sous-session:</strong></td>
                                    <td><?php echo htmlspecialchars($exam['subsession_name']); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Détails pratiques</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($exam['exam_date'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Heure:</strong></td>
                                    <td><?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Salle:</strong></td>
                                    <td><i class="fas fa-map-marker-alt text-success me-1"></i><?php echo htmlspecialchars($exam['salle_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Durée:</strong></td>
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
                                            <?php if ($grade['grade']): ?>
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <?php if (!$is_past): ?>
                        <button type="button" class="btn btn-success" 
                                onclick="addToCalendar('<?php echo $exam['title']; ?>', '<?php echo $exam['exam_date']; ?>', '<?php echo $exam['start_time']; ?>')">
                            <i class="fas fa-calendar-plus me-1"></i>
                            Ajouter au calendrier
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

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
</script> 