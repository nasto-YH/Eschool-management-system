<?php
// Get student's attendance records
$stmt = $pdo->prepare("
    SELECT sa.*, s.name as subject_name, s.code as subject_code,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           c.name as class_name
    FROM student_attendance sa
    JOIN subjects s ON sa.subject_id = s.id
    JOIN teachers t ON sa.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN classes c ON sa.class_id = c.id
    WHERE sa.student_id = ? AND sa.class_id = ?
    ORDER BY sa.date DESC, sa.created_at DESC
");
$stmt->execute([$student['id'], $student['class_id']]);
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate attendance statistics
$total_sessions = count($attendance_records);
$present_sessions = count(array_filter($attendance_records, function($record) {
    return $record['status'] === 'present';
}));
$absent_sessions = count(array_filter($attendance_records, function($record) {
    return $record['status'] === 'absent';
}));
$late_sessions = count(array_filter($attendance_records, function($record) {
    return $record['status'] === 'late';
}));
$excused_sessions = count(array_filter($attendance_records, function($record) {
    return $record['status'] === 'excused';
}));

$attendance_percentage = $total_sessions > 0 ? ($present_sessions / $total_sessions) * 100 : 0;

// Get attendance by subject
$attendance_by_subject = [];
foreach ($attendance_records as $record) {
    $subject = $record['subject_name'];
    if (!isset($attendance_by_subject[$subject])) {
        $attendance_by_subject[$subject] = [
            'total' => 0,
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'excused' => 0
        ];
    }
    $attendance_by_subject[$subject]['total']++;
    $attendance_by_subject[$subject][$record['status']]++;
}

// Calculate percentage for each subject
foreach ($attendance_by_subject as $subject => &$data) {
    $data['percentage'] = $data['total'] > 0 ? ($data['present'] / $data['total']) * 100 : 0;
}

// Get recent attendance (last 30 days)
$recent_attendance = array_filter($attendance_records, function($record) {
    return strtotime($record['date']) >= strtotime('-30 days');
});

// Filter attendance
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_records = $attendance_records;

if ($filter === 'recent') {
    $filtered_records = $recent_attendance;
} elseif ($filter === 'present') {
    $filtered_records = array_filter($attendance_records, function($record) {
        return $record['status'] === 'present';
    });
} elseif ($filter === 'absent') {
    $filtered_records = array_filter($attendance_records, function($record) {
        return $record['status'] === 'absent';
    });
} elseif ($filter === 'late') {
    $filtered_records = array_filter($attendance_records, function($record) {
        return $record['status'] === 'late';
    });
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Présence</h1>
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

<!-- Attendance Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_sessions; ?></div>
                    <div class="stats-label">Total sessions</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo round($attendance_percentage, 1); ?>%</div>
                    <div class="stats-label">Taux de présence</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $present_sessions; ?></div>
                    <div class="stats-label">Présences</div>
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
                    <div class="stats-number"><?php echo $absent_sessions; ?></div>
                    <div class="stats-label">Absences</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Overview -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Présence par matière
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($attendance_by_subject)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-chart-bar fa-3x mb-3"></i>
                        <p>Aucune donnée de présence disponible</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Matière</th>
                                    <th>Total</th>
                                    <th>Présent</th>
                                    <th>Absent</th>
                                    <th>En retard</th>
                                    <th>Excusé</th>
                                    <th>Taux</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_by_subject as $subject => $data): ?>
                                    <tr>
                                        <td>
                                            <span class="subject-badge <?php echo strtolower($subject); ?>">
                                                <?php echo htmlspecialchars($subject); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $data['total']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?php echo $data['present']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger"><?php echo $data['absent']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning"><?php echo $data['late']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $data['excused']; ?></span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php 
                                                    if ($data['percentage'] >= 90) echo 'success';
                                                    elseif ($data['percentage'] >= 75) echo 'info';
                                                    elseif ($data['percentage'] >= 60) echo 'warning';
                                                    else echo 'danger';
                                                ?>" role="progressbar" 
                                                     style="width: <?php echo $data['percentage']; ?>%"
                                                     aria-valuenow="<?php echo $data['percentage']; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo round($data['percentage'], 1); ?>%
                                                </div>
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
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Répartition
                </h5>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" width="300" height="300"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Présent</span>
                        <span class="badge bg-success"><?php echo $present_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Absent</span>
                        <span class="badge bg-danger"><?php echo $absent_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>En retard</span>
                        <span class="badge bg-warning"><?php echo $late_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Excusé</span>
                        <span class="badge bg-info"><?php echo $excused_sessions; ?></span>
                    </div>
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
                    <a href="?page=attendance&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Toutes (<?php echo $total_sessions; ?>)
                    </a>
                    <a href="?page=attendance&filter=recent" 
                       class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        Récentes (<?php echo count($recent_attendance); ?>)
                    </a>
                    <a href="?page=attendance&filter=present" 
                       class="btn btn-<?php echo $filter === 'present' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-check me-1"></i>
                        Présences (<?php echo $present_sessions; ?>)
                    </a>
                    <a href="?page=attendance&filter=absent" 
                       class="btn btn-<?php echo $filter === 'absent' ? 'danger' : 'outline-danger'; ?>">
                        <i class="fas fa-times me-1"></i>
                        Absences (<?php echo $absent_sessions; ?>)
                    </a>
                    <a href="?page=attendance&filter=late" 
                       class="btn btn-<?php echo $filter === 'late' ? 'info' : 'outline-info'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        Retards (<?php echo $late_sessions; ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Records -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>
            Détail des présences
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($filtered_records)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-calendar-times fa-4x mb-3"></i>
                <h5>Aucune donnée trouvée</h5>
                <p>Il n'y a aucune donnée de présence correspondant aux critères sélectionnés.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Matière</th>
                            <th>Professeur</th>
                            <th>Statut</th>
                            <th>Remarques</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered_records as $record): ?>
                            <tr>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($record['date'])); ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo date('l', strtotime($record['date'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="subject-badge <?php echo strtolower($record['subject_name']); ?>">
                                        <?php echo htmlspecialchars($record['subject_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="fas fa-user text-primary me-1"></i>
                                    <?php echo htmlspecialchars($record['teacher_name']); ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    $status_icon = '';
                                    switch ($record['status']) {
                                        case 'present':
                                            $status_class = 'success';
                                            $status_icon = 'check-circle';
                                            break;
                                        case 'absent':
                                            $status_class = 'danger';
                                            $status_icon = 'times-circle';
                                            break;
                                        case 'late':
                                            $status_class = 'warning';
                                            $status_icon = 'clock';
                                            break;
                                        case 'excused':
                                            $status_class = 'info';
                                            $status_icon = 'info-circle';
                                            break;
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $status_class; ?> attendance-status">
                                        <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                        <?php 
                                        switch ($record['status']) {
                                            case 'present': echo 'Présent'; break;
                                            case 'absent': echo 'Absent'; break;
                                            case 'late': echo 'En retard'; break;
                                            case 'excused': echo 'Excusé'; break;
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($record['remarks']): ?>
                                        <span class="text-muted"><?php echo htmlspecialchars($record['remarks']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#attendanceModal<?php echo $record['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Attendance Detail Modals -->
<?php foreach ($filtered_records as $record): ?>
    <div class="modal fade" id="attendanceModal<?php echo $record['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-check me-2"></i>
                        Détails de présence
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informations générales</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($record['date'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Matière:</strong></td>
                                    <td>
                                        <span class="subject-badge <?php echo strtolower($record['subject_name']); ?>">
                                            <?php echo htmlspecialchars($record['subject_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Professeur:</strong></td>
                                    <td><?php echo htmlspecialchars($record['teacher_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Classe:</strong></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Statut de présence</h6>
                            <div class="text-center">
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                $status_text = '';
                                switch ($record['status']) {
                                    case 'present':
                                        $status_class = 'success';
                                        $status_icon = 'check-circle';
                                        $status_text = 'Présent';
                                        break;
                                    case 'absent':
                                        $status_class = 'danger';
                                        $status_icon = 'times-circle';
                                        $status_text = 'Absent';
                                        break;
                                    case 'late':
                                        $status_class = 'warning';
                                        $status_icon = 'clock';
                                        $status_text = 'En retard';
                                        break;
                                    case 'excused':
                                        $status_class = 'info';
                                        $status_icon = 'info-circle';
                                        $status_text = 'Excusé';
                                        break;
                                }
                                ?>
                                <div class="mb-3">
                                    <i class="fas fa-<?php echo $status_icon; ?> fa-3x text-<?php echo $status_class; ?>"></i>
                                </div>
                                <h5 class="text-<?php echo $status_class; ?>"><?php echo $status_text; ?></h5>
                                <?php if ($record['remarks']): ?>
                                    <div class="mt-3">
                                        <strong>Remarques:</strong>
                                        <p class="text-muted"><?php echo htmlspecialchars($record['remarks']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Chart.js for visualizations -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Attendance distribution chart
const attendanceCtx = document.getElementById('attendanceChart');
if (attendanceCtx) {
    new Chart(attendanceCtx, {
        type: 'doughnut',
        data: {
            labels: ['Présent', 'Absent', 'En retard', 'Excusé'],
            datasets: [{
                data: [
                    <?php echo $present_sessions; ?>,
                    <?php echo $absent_sessions; ?>,
                    <?php echo $late_sessions; ?>,
                    <?php echo $excused_sessions; ?>
                ],
                backgroundColor: ['#28a745', '#dc3545', '#ffc107', '#17a2b8']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}
</script> 