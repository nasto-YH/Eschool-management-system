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

// Debug: Check what fields are available (remove this in production)
if (!empty($grades)) {
    error_log("Available fields in grades: " . implode(', ', array_keys($grades[0])));
    error_log("Sample grade data: " . json_encode($grades[0]));
}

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
                    <span>Graded</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo round($overall_percentage, 1); ?>%</div>
                <div class="stats-label">Overall Average</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Performance</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-star"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_marks_obtained; ?>/<?php echo $total_possible_marks; ?></div>
                <div class="stats-label">Points Earned</div>
                <div class="stats-trend">
                    <i class="fas fa-trophy"></i>
                    <span>Total</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo count($subject_averages); ?></div>
                <div class="stats-label">Subjects</div>
                <div class="stats-trend">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Enrolled</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Overview -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Performance by Subject</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-primary"><?php echo count($subject_averages); ?> subjects</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($subject_averages)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-bar"></i>
                        <h4>No Grades Available</h4>
                        <p>No grades have been recorded yet.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Exams</th>
                                        <th>Average</th>
                                        <th>Percentage</th>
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
                    </div>

                    <!-- Mobile Subject Cards -->
                    <div class="d-lg-none">
                        <div class="mobile-subject-list">
                            <?php foreach ($subject_averages as $subject => $data): ?>
                                <div class="mobile-subject-card">
                                    <div class="subject-header">
                                        <div class="subject-name">
                                            <span class="subject-badge <?php echo strtolower($subject); ?>">
                                                <?php echo htmlspecialchars($subject); ?>
                                            </span>
                                        </div>
                                        <div class="subject-stats">
                                            <span class="badge bg-info"><?php echo $data['exams_count']; ?> exams</span>
                                        </div>
                                    </div>
                                    
                                    <div class="subject-content">
                                        <div class="subject-metrics">
                                            <div class="metric-item">
                                                <span class="metric-label">Average:</span>
                                                <span class="metric-value">
                                                    <strong><?php echo round($data['average'], 1); ?>/<?php echo round($data['total_marks'] / $data['exams_count'], 1); ?></strong>
                                                </span>
                                            </div>
                                            <div class="metric-item">
                                                <span class="metric-label">Percentage:</span>
                                                <span class="metric-value">
                                                    <span class="badge bg-<?php 
                                                        if ($data['percentage'] >= 80) echo 'success';
                                                        elseif ($data['percentage'] >= 60) echo 'info';
                                                        elseif ($data['percentage'] >= 40) echo 'warning';
                                                        else echo 'danger';
                                                    ?>">
                                                        <?php echo round($data['percentage'], 1); ?>%
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="subject-performance">
                                            <div class="performance-label">Performance</div>
                                            <div class="progress" style="height: 16px;">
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
    
    <div class="col-lg-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-pie"></i>
                        <h3>Grade Distribution</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <canvas id="gradeChart" width="300" height="300"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Excellent (90-100%)</span>
                        <span class="badge bg-success"><?php echo $grade_distribution['excellent']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Good (80-89%)</span>
                        <span class="badge bg-info"><?php echo $grade_distribution['good']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Average (70-79%)</span>
                        <span class="badge bg-warning"><?php echo $grade_distribution['average']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Below Average (60-69%)</span>
                        <span class="badge bg-secondary"><?php echo $grade_distribution['below_average']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Poor (<60%)</span>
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
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-filter"></i>
                        <h3>Filter Grades</h3>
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
                                    <li><a class="dropdown-item" href="#" onclick="printGrades()">
                                        <i class="fas fa-print me-2"></i>Print
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="exportGrades()">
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
                        <a href="?page=grades&filter=all" 
                           class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-list me-1"></i>
                            All Grades (<?php echo count($grades); ?>)
                        </a>
                        <a href="?page=grades&filter=recent" 
                           class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                            <i class="fas fa-clock me-1"></i>
                            Recent (<?php echo min(10, count($grades)); ?>)
                        </a>
                        <a href="?page=grades&filter=excellent" 
                           class="btn btn-<?php echo $filter === 'excellent' ? 'warning' : 'outline-warning'; ?>">
                            <i class="fas fa-star me-1"></i>
                            Excellent (<?php echo $grade_distribution['excellent'] + $grade_distribution['good']; ?>)
                        </a>
                        <a href="?page=grades&filter=needs_improvement" 
                           class="btn btn-<?php echo $filter === 'needs_improvement' ? 'danger' : 'outline-danger'; ?>">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Needs Improvement (<?php echo $grade_distribution['poor']; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Mobile Filter Buttons -->
                <div class="d-md-none">
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="?page=grades&filter=all" 
                               class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> w-100">
                                <i class="fas fa-list me-1"></i>
                                All (<?php echo count($grades); ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=grades&filter=recent" 
                               class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?> w-100">
                                <i class="fas fa-clock me-1"></i>
                                Recent (<?php echo min(10, count($grades)); ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=grades&filter=excellent" 
                               class="btn btn-<?php echo $filter === 'excellent' ? 'warning' : 'outline-warning'; ?> w-100">
                                <i class="fas fa-star me-1"></i>
                                Excellent (<?php echo $grade_distribution['excellent'] + $grade_distribution['good']; ?>)
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=grades&filter=needs_improvement" 
                               class="btn btn-<?php echo $filter === 'needs_improvement' ? 'danger' : 'outline-danger'; ?> w-100">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                Needs Help (<?php echo $grade_distribution['poor']; ?>)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grades List -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-list"></i>
                <h3>Grade Details</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-primary"><?php echo count($filtered_grades); ?> grades</span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (empty($filtered_grades)): ?>
            <div class="empty-state">
                <i class="fas fa-chart-bar"></i>
                <h4>No Grades Found</h4>
                <p>There are no grades matching the selected criteria.</p>
            </div>
        <?php else: ?>
            <!-- Desktop Table View -->
            <div class="d-none d-lg-block">
                <div class="table-responsive">
                    <table class="table table-hover datatable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Subject</th>
                                <th>Exam</th>
                                <th>Type</th>
                                <th>Score</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filtered_grades as $grade): ?>
                                <?php 
                                // Safely calculate percentage with proper error handling
                                $percentage = 0;
                                if (isset($grade['percentage']) && is_numeric($grade['percentage'])) {
                                    $percentage = $grade['percentage'];
                                } elseif (isset($grade['marks_obtained']) && isset($grade['total_marks']) && 
                                         is_numeric($grade['marks_obtained']) && is_numeric($grade['total_marks']) && 
                                         $grade['total_marks'] > 0) {
                                    $percentage = ($grade['marks_obtained'] / $grade['total_marks']) * 100;
                                }
                                
                                $performance_class = '';
                                if ($percentage >= 80) $performance_class = 'excellent';
                                elseif ($percentage >= 60) $performance_class = 'good';
                                elseif ($percentage >= 40) $performance_class = 'average';
                                else $performance_class = 'poor';
                                ?>
                                <tr class="grade-card grade-<?php echo $performance_class; ?>">
                                    <td>
                                        <strong><?php echo isset($grade['exam_date']) ? date('d/m/Y', strtotime($grade['exam_date'])) : 'N/A'; ?></strong><br>
                                        <small class="text-muted"><?php echo isset($grade['subsession_name']) ? htmlspecialchars($grade['subsession_name']) : 'N/A'; ?></small>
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
                                            <strong><?php echo isset($grade['marks_obtained']) ? $grade['marks_obtained'] : 'N/A'; ?>/<?php echo isset($grade['total_marks']) ? $grade['total_marks'] : 'N/A'; ?></strong>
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
                                        <?php if (isset($grade['grade']) && $grade['grade']): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($grade['grade']); ?></span>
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
            </div>

            <!-- Mobile Grade Cards -->
            <div class="d-lg-none">
                <div class="mobile-grade-list">
                    <?php foreach ($filtered_grades as $grade): ?>
                        <?php 
                        // Safely calculate percentage with proper error handling
                        $percentage = 0;
                        if (isset($grade['percentage']) && is_numeric($grade['percentage'])) {
                            $percentage = $grade['percentage'];
                        } elseif (isset($grade['marks_obtained']) && isset($grade['total_marks']) && 
                                 is_numeric($grade['marks_obtained']) && is_numeric($grade['total_marks']) && 
                                 $grade['total_marks'] > 0) {
                            $percentage = ($grade['marks_obtained'] / $grade['total_marks']) * 100;
                        }
                        
                        $performance_class = '';
                        if ($percentage >= 80) $performance_class = 'excellent';
                        elseif ($percentage >= 60) $performance_class = 'good';
                        elseif ($percentage >= 40) $performance_class = 'average';
                        else $performance_class = 'poor';
                        ?>
                        <div class="mobile-grade-card grade-<?php echo $performance_class; ?>">
                            <div class="grade-header">
                                <div class="grade-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo isset($grade['exam_date']) ? date('d/m/Y', strtotime($grade['exam_date'])) : 'N/A'; ?></span>
                                </div>
                                <div class="grade-session">
                                    <i class="fas fa-calendar-week"></i>
                                    <span><?php echo isset($grade['subsession_name']) ? htmlspecialchars($grade['subsession_name']) : 'N/A'; ?></span>
                                </div>
                            </div>
                            
                            <div class="grade-content">
                                <div class="grade-subject">
                                    <span class="subject-badge <?php echo strtolower($grade['subject_name']); ?>">
                                        <?php echo htmlspecialchars($grade['subject_name']); ?>
                                    </span>
                                </div>
                                
                                <h6 class="grade-title"><?php echo htmlspecialchars($grade['exam_title']); ?></h6>
                                
                                <div class="grade-details">
                                    <div class="detail-item">
                                        <i class="fas fa-tag text-primary"></i>
                                        <span><?php echo htmlspecialchars($grade['exam_type']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-star text-warning"></i>
                                        <span><?php echo isset($grade['marks_obtained']) ? $grade['marks_obtained'] : 'N/A'; ?>/<?php echo isset($grade['total_marks']) ? $grade['total_marks'] : 'N/A'; ?></span>
                                    </div>
                                </div>
                                
                                <div class="grade-performance">
                                    <div class="performance-score">
                                        <span class="badge bg-<?php 
                                            if ($percentage >= 80) echo 'success';
                                            elseif ($percentage >= 60) echo 'info';
                                            elseif ($percentage >= 40) echo 'warning';
                                            else echo 'danger';
                                        ?>">
                                            <?php echo round($percentage, 1); ?>%
                                        </span>
                                    </div>
                                    <?php if (isset($grade['grade']) && $grade['grade']): ?>
                                        <div class="grade-letter">
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($grade['grade']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="grade-progress">
                                    <div class="progress" style="height: 12px;">
                                        <div class="progress-bar bg-<?php 
                                            if ($percentage >= 80) echo 'success';
                                            elseif ($percentage >= 60) echo 'info';
                                            elseif ($percentage >= 40) echo 'warning';
                                            else echo 'danger';
                                        ?>" role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%"
                                             aria-valuenow="<?php echo $percentage; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Performance Trend -->
<?php if (!empty($recent_percentages)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-line"></i>
                        <h3>Recent Performance Trend</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-info">Last 5 exams</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <canvas id="performanceChart" height="100"></canvas>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
/* Mobile Subject Cards */
.mobile-subject-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.mobile-subject-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.mobile-subject-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.subject-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f3f4;
}

.subject-name {
    flex: 1;
}

.subject-stats {
    text-align: right;
}

.subject-content {
    margin-bottom: 12px;
}

.subject-metrics {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 12px;
}

.metric-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.9rem;
}

.metric-label {
    color: #6c757d;
    font-weight: 500;
}

.metric-value {
    font-weight: 600;
    color: #2d3748;
}

.subject-performance {
    margin-bottom: 8px;
}

.performance-label {
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 6px;
    font-weight: 500;
}

/* Mobile Grade Cards */
.mobile-grade-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.mobile-grade-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.mobile-grade-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.mobile-grade-card.grade-excellent {
    border-left: 4px solid #28a745;
    background: linear-gradient(to right, rgba(40, 167, 69, 0.05), white);
}

.mobile-grade-card.grade-good {
    border-left: 4px solid #17a2b8;
    background: linear-gradient(to right, rgba(23, 162, 184, 0.05), white);
}

.mobile-grade-card.grade-average {
    border-left: 4px solid #ffc107;
    background: linear-gradient(to right, rgba(255, 193, 7, 0.05), white);
}

.mobile-grade-card.grade-poor {
    border-left: 4px solid #dc3545;
    background: linear-gradient(to right, rgba(220, 53, 69, 0.05), white);
}

.grade-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f3f4;
}

.grade-date, .grade-session {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.85rem;
    color: #6c757d;
}

.grade-date i, .grade-session i {
    color: #007bff;
    width: 16px;
    text-align: center;
}

.grade-content {
    margin-bottom: 12px;
}

.grade-subject {
    margin-bottom: 8px;
}

.grade-title {
    margin: 0 0 12px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
    line-height: 1.4;
}

.grade-details {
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

.grade-performance {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding: 8px 12px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
}

.performance-score {
    font-size: 0.9rem;
    font-weight: 600;
}

.grade-letter {
    font-size: 0.85rem;
}

.grade-progress {
    margin-bottom: 8px;
}

.grade-progress .progress {
    border-radius: 6px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .mobile-subject-card, .mobile-grade-card {
        padding: 14px;
    }
    
    .subject-header, .grade-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .grade-title {
        font-size: 1rem;
    }
    
    .grade-details {
        gap: 6px;
    }
    
    .detail-item {
        font-size: 0.8rem;
    }
    
    .metric-item {
        font-size: 0.85rem;
    }
}

@media (max-width: 576px) {
    .mobile-subject-card, .mobile-grade-card {
        padding: 12px;
    }
    
    .grade-title {
        font-size: 0.95rem;
    }
    
    .grade-details {
        gap: 5px;
    }
    
    .detail-item {
        font-size: 0.75rem;
    }
    
    .metric-item {
        font-size: 0.8rem;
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

<!-- Chart.js for visualizations -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Grade distribution chart
const gradeCtx = document.getElementById('gradeChart');
if (gradeCtx) {
    new Chart(gradeCtx, {
        type: 'doughnut',
        data: {
            labels: ['Excellent', 'Good', 'Average', 'Below Average', 'Poor'],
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

function printGrades() {
    window.print();
}

function exportGrades() {
    // For demo purposes, show a notification
    Swal.fire({
        title: 'Export Started',
        text: 'Exporting grade data...',
        icon: 'info',
        timer: 2000,
        showConfirmButton: false
    });
    
    // In a real implementation, you would generate and download a file
    console.log('Exporting grades...');
}
</script> 