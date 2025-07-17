<?php
// Get current week offset from URL parameter
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;

// Calculate the start of the week based on offset
$current_week_start = date('Y-m-d', strtotime('monday this week' . ($week_offset > 0 ? ' +' . $week_offset . ' weeks' : ($week_offset < 0 ? '-' . abs($week_offset) . ' weeks' : ''))));

// Get all time slots
$stmt = $pdo->prepare("SELECT DISTINCT start_time, end_time FROM time_slots ORDER BY start_time ASC");
$stmt->execute();
$time_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedule for the student's class
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.class_id = ? AND cs.academic_session_id = ?
    ORDER BY ts.start_time ASC, FIELD(ts.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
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

$days = ['monday' => 'Lundi', 'tuesday' => 'Mardi', 'wednesday' => 'Mercredi', 
         'thursday' => 'Jeudi', 'friday' => 'Vendredi', 'saturday' => 'Samedi', 'sunday' => 'Dimanche'];

// Calculate dates for each day of the week
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($current_week_start . ' +' . $i . ' days'));
    $day_name = strtolower(date('l', strtotime($date)));
    $week_dates[$day_name] = $date;
}

// Check if current week is being viewed
$is_current_week = $week_offset == 0;
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Emploi de temps</h1>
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

<!-- Schedule Information -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title">
                    <i class="fas fa-info-circle me-2"></i>
                    Informations
                </h6>
                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">Classe</small>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($student['class_name']); ?></strong></p>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Session</small>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($student['session_name']); ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title">
                    <i class="fas fa-calendar-check me-2"></i>
                    <?php echo $is_current_week ? 'Cette semaine' : 'Semaine sélectionnée'; ?>
                </h6>
                <p class="mb-1">
                    <strong><?php echo date('d/m/Y', strtotime($current_week_start)); ?> - <?php echo date('d/m/Y', strtotime($current_week_start . ' +6 days')); ?></strong>
                </p>
                <small class="text-muted">
                    <?php 
                    $today = strtolower(date('l'));
                    $today_fr = $days[$today] ?? 'Aujourd\'hui';
                    echo $is_current_week ? $today_fr : 'Semaine ' . ($week_offset > 0 ? '+' . $week_offset : $week_offset);
                    ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Weekly Schedule Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-calendar-alt me-2"></i>
            Emploi de temps hebdomadaire
        </h5>
        <div class="btn-group">
            <a href="?page=schedule&week=<?php echo $week_offset -1?>" class="btn btn-sm btn-primary text-white">
                <i class="fas fa-chevron-left"></i> Semaine précédente
            </a>
            <a href="?page=schedule&week=0" class="btn btn-sm btn-secondary text-white">
                <i class="fas fa-calendar-day"></i> Cette semaine
            </a>
            <a href="?page=schedule&week=<?php echo $week_offset +1?>" class="btn btn-sm btn-primary text-white">
                Semaine suivante <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered schedule-table table-sm">
                <thead>
                    <tr>
                        <th style="width: 80px; font-size: 0.9rem;">Heure</th>
                        <?php foreach ($days as $day_key => $day_name): ?>
                            <th class="<?php echo strtolower(date('l')) === $day_key && $is_current_week ? 'table-primary' : ''; ?>" style="font-size: 0.9rem;">
                                <div><?php echo $day_name; ?></div>
                                <small class="text-muted"><?php echo date('d/m', strtotime($week_dates[$day_key])); ?></small>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($time_slots as $time_slot): ?>
                        <tr>
                            <td class="text-center" style="background-color: #f8f9fa; font-size: 0.85rem;">
                                <strong><?php echo date('H:i', strtotime($time_slot['start_time'])); ?></strong><br>
                                <small class="text-muted"><?php echo date('H:i', strtotime($time_slot['end_time'])); ?></small>
                            </td>
                            <?php foreach ($days as $day_key => $day_name): ?>
                                <td class="text-center" style="height: 70px; vertical-align: middle; font-size: 0.8rem;">
                                    <?php 
                                    if (isset($schedule[$day_key][$time_slot['start_time']])) {
                                        $class = $schedule[$day_key][$time_slot['start_time']];
                                        ?>
                                        <div class="schedule-item p-1 rounded" 
                                             style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                            <div class="subject-name mb-1">
                                                <strong><?php echo htmlspecialchars($class['subject_name']); ?></strong>
                                            </div>
                                            <div class="teacher-name small mb-1">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($class['teacher_name']); ?>
                                            </div>
                                            <div class="salle-name small">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo htmlspecialchars($class['salle_name']); ?>
                                            </div>
                                        </div>
                                    <?php } else { ?>
                                        <span class="text-muted">-</span>
                                    <?php } ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Schedule Summary -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>
                    Résumé des matières
                </h5>
            </div>
            <div class="card-body">
                <?php
                $subjects_summary = [];
                foreach ($schedule_data as $class) {
                    $subject = $class['subject_name'];
                    if (!isset($subjects_summary[$subject])) {
                        $subjects_summary[$subject] = [
                            'teacher' => $class['teacher_name'],
                            'hours' => 0,
                            'salles' => []
                        ];
                    }
                    $subjects_summary[$subject]['hours']++;
                    if (!in_array($class['salle_name'], $subjects_summary[$subject]['salles'])) {
                        $subjects_summary[$subject]['salles'][] = $class['salle_name'];
                    }
                }
                ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th>Professeur</th>
                                <th>Heures</th>
                                <th>Salles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects_summary as $subject => $info): ?>
                                <tr>
                                    <td>
                                        <span class="subject-badge <?php echo strtolower($subject); ?>">
                                            <?php echo htmlspecialchars($subject); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($info['teacher']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $info['hours']; ?>h</span>
                                    </td>
                                    <td>
                                        <?php foreach ($info['salles'] as $salle): ?>
                                            <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($salle); ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Répartition par jour
                </h5>
            </div>
            <div class="card-body">
                <?php
                $daily_summary = [];
                foreach ($days as $day_key => $day_name) {
                    $daily_summary[$day_name] = 0;
                }
                
                foreach ($schedule_data as $class) {
                    $day_name = $days[$class['day_of_week']];
                    $daily_summary[$day_name]++;
                }
                ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jour</th>
                                <th>Nombre de cours</th>
                                <th>Progression</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_summary as $day => $count): ?>
                                <tr>
                                    <td><strong><?php echo $day; ?></strong></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $count; ?></span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <?php 
                                            $max_courses = max($daily_summary);
                                            $percentage = $max_courses > 0 ? ($count / $max_courses) * 100 : 0;
                                            ?>
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $percentage; ?>%"
                                                 aria-valuenow="<?php echo $count; ?>" 
                                                 aria-valuemin="0" aria-valuemax="<?php echo $max_courses; ?>">
                                                <?php echo $count; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Legend -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-info-circle me-2"></i>
            Légende
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>Matières</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="subject-badge subject-math">Mathématiques</span>
                    <span class="subject-badge subject-physics">Physique</span>
                    <span class="subject-badge subject-chemistry">Chimie</span>
                    <span class="subject-badge subject-biology">Biologie</span>
                    <span class="subject-badge subject-english">Anglais</span>
                    <span class="subject-badge subject-history">Histoire</span>
                </div>
            </div>
            <div class="col-md-6">
                <h6>Informations</h6>
                <ul class="list-unstyled">
                    <li><i class="fas fa-user text-primary me-2"></i>Nom du professeur</li>
                    <li><i class="fas fa-map-marker-alt text-success me-2"></i>Numéro de salle</li>
                    <li><i class="fas fa-clock text-info me-2"></i>Heures de cours</li>
                    <li><i class="fas fa-calendar-day text-warning me-2"></i>Jour actuel (surbrillance)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.schedule-item {
    transition: all 0.3s ease;
    cursor: pointer;
}

.schedule-item:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.schedule-table th {
    text-align: center;
    vertical-align: middle;
    font-weight: 600;
}

.schedule-table td {
    padding: 8px;
    border: 1px solid #dee2e6;
}

@media print {
    .btn-toolbar, .card-header {
        display: none !important;
    }
    
    .schedule-table {
        font-size: 12px;
    }
    
    .schedule-item {
        background: #f8f9fa !important;
        color: #000 !important;
        border: 1px solid #dee2e6;
    }
}
</style> 