<?php
// Get student's grades
$stmt = $pdo->prepare("
    SELECT sg.*, es.title as exam_title, es.exam_date, es.total_marks,
           s.name as subject_name, s.code as subject_code,
           et.name as exam_type, acss.name as subsession_name
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN academic_subsessions acss ON es.academic_subsession_id = acss.id
    WHERE sg.student_id = ? AND es.academic_session_id = ?
    ORDER BY es.exam_date DESC, sg.created_at DESC
");
$stmt->execute([$student['id'], $student['academic_session_id']]);
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_exams = count($grades);
$total_marks_obtained = array_sum(array_column($grades, 'marks_obtained'));
$total_possible_marks = array_sum(array_column($grades, 'total_marks'));
$overall_percentage = $total_possible_marks > 0 ? ($total_marks_obtained / $total_possible_marks) * 100 : 0;

// Calculate average by subject
$subject_averages = [];
foreach ($grades as $grade) {
    $subject = $grade['subject_name'];
    if (!isset($subject_averages[$subject])) {
        $subject_averages[$subject] = [
            'total_marks' => 0,
            'obtained_marks' => 0,
            'exams_count' => 0
        ];
    }
    $subject_averages[$subject]['total_marks'] += $grade['total_marks'];
    $subject_averages[$subject]['obtained_marks'] += $grade['marks_obtained'];
    $subject_averages[$subject]['exams_count']++;
}

// Calculate percentage for each subject
foreach ($subject_averages as $subject => &$data) {
    $data['percentage'] = $data['total_marks'] > 0 ? ($data['obtained_marks'] / $data['total_marks']) * 100 : 0;
    $data['average'] = $data['exams_count'] > 0 ? $data['obtained_marks'] / $data['exams_count'] : 0;
}

// Get grade distribution
$grade_distribution = [
    'excellent' => 0, // 90-100%
    'good' => 0,      // 80-89%
    'average' => 0,   // 70-79%
    'below_average' => 0, // 60-69%
    'poor' => 0       // <60%
];

foreach ($grades as $grade) {
    $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $grade['total_marks'] * 100);
    if ($percentage >= 90) $grade_distribution['excellent']++;
    elseif ($percentage >= 80) $grade_distribution['good']++;
    elseif ($percentage >= 70) $grade_distribution['average']++;
    elseif ($percentage >= 60) $grade_distribution['below_average']++;
    else $grade_distribution['poor']++;
}

// Get recent performance trend (last 5 exams)
$recent_grades = array_slice($grades, 0, 5);
$recent_percentages = array_map(function($grade) {
    return $grade['percentage'] ?? ($grade['marks_obtained'] / $grade['total_marks'] * 100);
}, $recent_grades);

// Filter grades
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_grades = $grades;

if ($filter === 'recent') {
    $filtered_grades = array_slice($grades, 0, 10);
} elseif ($filter === 'excellent') {
    $filtered_grades = array_filter($grades, function($grade) {
        $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $grade['total_marks'] * 100);
        return $percentage >= 80;
    });
} elseif ($filter === 'needs_improvement') {
    $filtered_grades = array_filter($grades, function($grade) {
        $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $grade['total_marks'] * 100);
        return $percentage < 60;
    });
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Notes et résultats</h1>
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

<!-- Grade Statistics -->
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
                    <div class="stats-number"><?php echo round($overall_percentage, 1); ?>%</div>
                    <div class="stats-label">Moyenne générale</div>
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
                    <div class="stats-number"><?php echo $total_marks_obtained; ?>/<?php echo $total_possible_marks; ?></div>
                    <div class="stats-label">Points obtenus</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo count($subject_averages); ?></div>
                    <div class="stats-label">Matières</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-book"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Overview -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Performance par matière
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($subject_averages)): ?>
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
                                    <th>Examens</th>
                                    <th>Moyenne</th>
                                    <th>Pourcentage</th>
                                    <th>Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subject_averages as $subject => $data): ?>
                                    <tr>
                                        <td>
                                            <span class="subject-badge <?php echo strtolower($subject); ?>">
                                                <?php echo htmlspecialchars($subject); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $data['exams_count']; ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo round($data['average'], 1); ?>/<?php echo round($data['total_marks'] / $data['exams_count'], 1); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                if ($data['percentage'] >= 80) echo 'success';
                                                elseif ($data['percentage'] >= 60) echo 'info';
                                                elseif ($data['percentage'] >= 40) echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo round($data['percentage'], 1); ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php 
                                                    if ($data['percentage'] >= 80) echo 'success';
                                                    elseif ($data['percentage'] >= 60) echo 'info';
                                                    elseif ($data['percentage'] >= 40) echo 'warning';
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
                    Répartition des notes
                </h5>
            </div>
            <div class="card-body">
                <canvas id="gradeChart" width="300" height="300"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Excellent (90-100%)</span>
                        <span class="badge bg-success"><?php echo $grade_distribution['excellent']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Bon (80-89%)</span>
                        <span class="badge bg-info"><?php echo $grade_distribution['good']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Moyen (70-79%)</span>
                        <span class="badge bg-warning"><?php echo $grade_distribution['average']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>En dessous (60-69%)</span>
                        <span class="badge bg-secondary"><?php echo $grade_distribution['below_average']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Faible (<60%)</span>
                        <span class="badge bg-danger"><?php echo $grade_distribution['poor']; ?></span>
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
                    <a href="?page=grades&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Toutes les notes (<?php echo count($grades); ?>)
                    </a>
                    <a href="?page=grades&filter=recent" 
                       class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        Récentes (<?php echo min(10, count($grades)); ?>)
                    </a>
                    <a href="?page=grades&filter=excellent" 
                       class="btn btn-<?php echo $filter === 'excellent' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-star me-1"></i>
                        Excellentes (<?php echo $grade_distribution['excellent'] + $grade_distribution['good']; ?>)
                    </a>
                    <a href="?page=grades&filter=needs_improvement" 
                       class="btn btn-<?php echo $filter === 'needs_improvement' ? 'danger' : 'outline-danger'; ?>">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        À améliorer (<?php echo $grade_distribution['poor']; ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grades List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>
            Détail des notes
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($filtered_grades)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-chart-bar fa-4x mb-3"></i>
                <h5>Aucune note trouvée</h5>
                <p>Il n'y a aucune note correspondant aux critères sélectionnés.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Matière</th>
                            <th>Examen</th>
                            <th>Type</th>
                            <th>Note</th>
                            <th>Pourcentage</th>
                            <th>Grade</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered_grades as $grade): ?>
                            <?php 
                            $percentage = $grade['percentage'] ?? ($grade['marks_obtained'] / $grade['total_marks'] * 100);
                            $performance_class = '';
                            if ($percentage >= 80) $performance_class = 'excellent';
                            elseif ($percentage >= 60) $performance_class = 'good';
                            elseif ($percentage >= 40) $performance_class = 'average';
                            else $performance_class = 'poor';
                            ?>
                            <tr class="grade-card grade-<?php echo $performance_class; ?>">
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($grade['exam_date'])); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($grade['subsession_name']); ?></small>
                                </td>
                                <td>
                                    <span class="subject-badge <?php echo strtolower($grade['subject_name']); ?>">
                                        <?php echo htmlspecialchars($grade['subject_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($grade['exam_title']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($grade['exam_type']); ?></span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <strong><?php echo $grade['marks_obtained']; ?>/<?php echo $grade['total_marks']; ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        if ($percentage >= 80) echo 'success';
                                        elseif ($percentage >= 60) echo 'info';
                                        elseif ($percentage >= 40) echo 'warning';
                                        else echo 'danger';
                                    ?>">
                                        <?php echo round($percentage, 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php if ($grade['grade']): ?>
                                        <span class="badge bg-secondary"><?php echo $grade['grade']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-<?php 
                                            if ($percentage >= 80) echo 'success';
                                            elseif ($percentage >= 60) echo 'info';
                                            elseif ($percentage >= 40) echo 'warning';
                                            else echo 'danger';
                                        ?>" role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%"
                                             aria-valuenow="<?php echo $percentage; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            <?php echo round($percentage, 1); ?>%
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

<!-- Performance Trend -->
<?php if (!empty($recent_percentages)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    Évolution récente (5 derniers examens)
                </h5>
            </div>
            <div class="card-body">
                <canvas id="performanceChart" height="100"></canvas>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Chart.js for visualizations -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Grade distribution chart
const gradeCtx = document.getElementById('gradeChart');
if (gradeCtx) {
    new Chart(gradeCtx, {
        type: 'doughnut',
        data: {
            labels: ['Excellent', 'Bon', 'Moyen', 'En dessous', 'Faible'],
            datasets: [{
                data: [
                    <?php echo $grade_distribution['excellent']; ?>,
                    <?php echo $grade_distribution['good']; ?>,
                    <?php echo $grade_distribution['average']; ?>,
                    <?php echo $grade_distribution['below_average']; ?>,
                    <?php echo $grade_distribution['poor']; ?>
                ],
                backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#6c757d', '#dc3545']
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

// Performance trend chart
const performanceCtx = document.getElementById('performanceChart');
if (performanceCtx) {
    new Chart(performanceCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_map(function($grade) { return date('d/m', strtotime($grade['exam_date'])); }, $recent_grades)); ?>,
            datasets: [{
                label: 'Performance (%)',
                data: <?php echo json_encode($recent_percentages); ?>,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
}
</script> 