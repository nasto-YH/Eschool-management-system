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

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_sessions; ?></div>
                <div class="stats-label">Total Sessions</div>
                <div class="stats-trend">
                    <i class="fas fa-list"></i>
                    <span>Recorded</span>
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
                <div class="stats-number"><?php echo round($attendance_percentage, 1); ?>%</div>
                <div class="stats-label">Attendance Rate</div>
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
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $present_sessions; ?></div>
                <div class="stats-label">Present</div>
                <div class="stats-trend">
                    <i class="fas fa-check"></i>
                    <span>Attended</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $absent_sessions; ?></div>
                <div class="stats-label">Absent</div>
                <div class="stats-trend">
                    <i class="fas fa-exclamation"></i>
                    <span>Missed</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Overview -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Attendance by Subject</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-primary"><?php echo count($attendance_by_subject); ?> subjects</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <?php if (empty($attendance_by_subject)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-bar"></i>
                        <h4>No Attendance Data</h4>
                        <p>No attendance records are available yet.</p>
                    </div>
                <?php else: ?>
                    <!-- Desktop Table View -->
                    <div class="d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Total</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Excused</th>
                                        <th>Rate</th>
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
                    </div>

                    <!-- Mobile Subject Cards -->
                    <div class="d-lg-none">
                        <div class="mobile-subject-list">
                            <?php foreach ($attendance_by_subject as $subject => $data): ?>
                                <div class="mobile-subject-card">
                                    <div class="subject-header">
                                        <div class="subject-name">
                                            <span class="subject-badge <?php echo strtolower($subject); ?>">
                                                <?php echo htmlspecialchars($subject); ?>
                                            </span>
                                        </div>
                                        <div class="subject-rate">
                                            <span class="badge bg-<?php 
                                                if ($data['percentage'] >= 90) echo 'success';
                                                elseif ($data['percentage'] >= 75) echo 'info';
                                                elseif ($data['percentage'] >= 60) echo 'warning';
                                                else echo 'danger';
                                            ?>">
                                                <?php echo round($data['percentage'], 1); ?>%
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="subject-stats">
                                        <div class="stat-item">
                                            <span class="stat-label">Total</span>
                                            <span class="stat-value"><?php echo $data['total']; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">Present</span>
                                            <span class="stat-value present"><?php echo $data['present']; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">Absent</span>
                                            <span class="stat-value absent"><?php echo $data['absent']; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">Late</span>
                                            <span class="stat-value late"><?php echo $data['late']; ?></span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-label">Excused</span>
                                            <span class="stat-value excused"><?php echo $data['excused']; ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="subject-progress">
                                        <div class="progress" style="height: 12px;">
                                            <div class="progress-bar bg-<?php 
                                                if ($data['percentage'] >= 90) echo 'success';
                                                elseif ($data['percentage'] >= 75) echo 'info';
                                                elseif ($data['percentage'] >= 60) echo 'warning';
                                                else echo 'danger';
                                            ?>" role="progressbar" 
                                                 style="width: <?php echo $data['percentage']; ?>%"
                                                 aria-valuenow="<?php echo $data['percentage']; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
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
                        <h3>Distribution</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <canvas id="attendanceChart" width="300" height="300"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Present</span>
                        <span class="badge bg-success"><?php echo $present_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Absent</span>
                        <span class="badge bg-danger"><?php echo $absent_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Late</span>
                        <span class="badge bg-warning"><?php echo $late_sessions; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Excused</span>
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
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-filter"></i>
                        <h3>Filter Attendance</h3>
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
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                    Actions
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="printAttendance()">
                                        <i class="fas fa-print me-2"></i>Print
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="exportAttendance()">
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
                        <a href="?page=attendance&filter=all" 
                           class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-list me-1"></i>
                            All (<?php echo $total_sessions; ?>)
                        </a>
                        <a href="?page=attendance&filter=recent" 
                           class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                            <i class="fas fa-clock me-1"></i>
                            Recent (<?php echo count($recent_attendance); ?>)
                        </a>
                        <a href="?page=attendance&filter=present" 
                           class="btn btn-<?php echo $filter === 'present' ? 'warning' : 'outline-warning'; ?>">
                            <i class="fas fa-check me-1"></i>
                            Present (<?php echo $present_sessions; ?>)
                        </a>
                        <a href="?page=attendance&filter=absent" 
                           class="btn btn-<?php echo $filter === 'absent' ? 'danger' : 'outline-danger'; ?>">
                            <i class="fas fa-times me-1"></i>
                            Absent (<?php echo $absent_sessions; ?>)
                        </a>
                        <a href="?page=attendance&filter=late" 
                           class="btn btn-<?php echo $filter === 'late' ? 'info' : 'outline-info'; ?>">
                            <i class="fas fa-clock me-1"></i>
                            Late (<?php echo $late_sessions; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Mobile Filter Buttons -->
                <div class="d-md-none">
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="?page=attendance&filter=all" 
                               class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> w-100">
                                <i class="fas fa-list me-1"></i>
                                All
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=attendance&filter=recent" 
                               class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?> w-100">
                                <i class="fas fa-clock me-1"></i>
                                Recent
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=attendance&filter=present" 
                               class="btn btn-<?php echo $filter === 'present' ? 'warning' : 'outline-warning'; ?> w-100">
                                <i class="fas fa-check me-1"></i>
                                Present
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=attendance&filter=absent" 
                               class="btn btn-<?php echo $filter === 'absent' ? 'danger' : 'outline-danger'; ?> w-100">
                                <i class="fas fa-times me-1"></i>
                                Absent
                            </a>
                        </div>
                        <div class="col-12">
                            <a href="?page=attendance&filter=late" 
                               class="btn btn-<?php echo $filter === 'late' ? 'info' : 'outline-info'; ?> w-100">
                                <i class="fas fa-clock me-1"></i>
                                Late
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Records -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-list"></i>
                <h3>Attendance Details</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-primary"><?php echo count($filtered_records); ?> records</span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (empty($filtered_records)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h4>No Data Found</h4>
                <p>There are no attendance records matching the selected criteria.</p>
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
                                <th>Teacher</th>
                                <th>Status</th>
                                <th>Remarks</th>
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
                                                case 'present': echo 'Present'; break;
                                                case 'absent': echo 'Absent'; break;
                                                case 'late': echo 'Late'; break;
                                                case 'excused': echo 'Excused'; break;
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
            </div>

            <!-- Mobile Attendance Cards -->
            <div class="d-lg-none">
                <div class="mobile-attendance-list">
                    <?php foreach ($filtered_records as $record): ?>
                        <?php
                        $status_class = '';
                        $status_icon = '';
                        $status_text = '';
                        switch ($record['status']) {
                            case 'present':
                                $status_class = 'success';
                                $status_icon = 'check-circle';
                                $status_text = 'Present';
                                break;
                            case 'absent':
                                $status_class = 'danger';
                                $status_icon = 'times-circle';
                                $status_text = 'Absent';
                                break;
                            case 'late':
                                $status_class = 'warning';
                                $status_icon = 'clock';
                                $status_text = 'Late';
                                break;
                            case 'excused':
                                $status_class = 'info';
                                $status_icon = 'info-circle';
                                $status_text = 'Excused';
                                break;
                        }
                        ?>
                        <div class="mobile-attendance-card">
                            <div class="attendance-header">
                                <div class="attendance-date">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('d/m/Y', strtotime($record['date'])); ?></span>
                                    <small class="text-muted d-block"><?php echo date('l', strtotime($record['date'])); ?></small>
                                </div>
                                <div class="attendance-status">
                                    <span class="badge bg-<?php echo $status_class; ?>">
                                        <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="attendance-content">
                                <div class="attendance-subject">
                                    <span class="subject-badge <?php echo strtolower($record['subject_name']); ?>">
                                        <?php echo htmlspecialchars($record['subject_name']); ?>
                                    </span>
                                </div>
                                
                                <div class="attendance-details">
                                    <div class="detail-item">
                                        <i class="fas fa-user text-primary"></i>
                                        <span><?php echo htmlspecialchars($record['teacher_name']); ?></span>
                                    </div>
                                    <?php if ($record['remarks']): ?>
                                        <div class="detail-item">
                                            <i class="fas fa-comment text-info"></i>
                                            <span><?php echo htmlspecialchars($record['remarks']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="attendance-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" data-bs-target="#attendanceModal<?php echo $record['id']; ?>">
                                    <i class="fas fa-eye me-1"></i>
                                    Details
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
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
                        Attendance Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>General Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($record['date'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Subject:</strong></td>
                                    <td>
                                        <span class="subject-badge <?php echo strtolower($record['subject_name']); ?>">
                                            <?php echo htmlspecialchars($record['subject_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Teacher:</strong></td>
                                    <td><?php echo htmlspecialchars($record['teacher_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Class:</strong></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Attendance Status</h6>
                            <div class="text-center">
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                $status_text = '';
                                switch ($record['status']) {
                                    case 'present':
                                        $status_class = 'success';
                                        $status_icon = 'check-circle';
                                        $status_text = 'Present';
                                        break;
                                    case 'absent':
                                        $status_class = 'danger';
                                        $status_icon = 'times-circle';
                                        $status_text = 'Absent';
                                        break;
                                    case 'late':
                                        $status_class = 'warning';
                                        $status_icon = 'clock';
                                        $status_text = 'Late';
                                        break;
                                    case 'excused':
                                        $status_class = 'info';
                                        $status_icon = 'info-circle';
                                        $status_text = 'Excused';
                                        break;
                                }
                                ?>
                                <div class="mb-3">
                                    <i class="fas fa-<?php echo $status_icon; ?> fa-3x text-<?php echo $status_class; ?>"></i>
                                </div>
                                <h5 class="text-<?php echo $status_class; ?>"><?php echo $status_text; ?></h5>
                                <?php if ($record['remarks']): ?>
                                    <div class="mt-3">
                                        <strong>Remarks:</strong>
                                        <p class="text-muted"><?php echo htmlspecialchars($record['remarks']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
            labels: ['Present', 'Absent', 'Late', 'Excused'],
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

// Mobile action functions
function printAttendance() {
    window.print();
}

function exportAttendance() {
    // Implement export functionality
    showSuccess('Export functionality will be implemented soon!');
}
</script>

<style>
/* Mobile Subject Cards */
.mobile-subject-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-subject-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.subject-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.subject-name .subject-badge {
    font-size: 0.9rem;
    padding: 0.5rem 0.75rem;
}

.subject-rate .badge {
    font-size: 0.8rem;
    padding: 0.4rem 0.6rem;
}

.subject-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.stat-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
}

.stat-value {
    font-weight: 600;
    font-size: 0.9rem;
}

.stat-value.present { color: #28a745; }
.stat-value.absent { color: #dc3545; }
.stat-value.late { color: #ffc107; }
.stat-value.excused { color: #17a2b8; }

.subject-progress {
    margin-top: 0.5rem;
}

/* Mobile Attendance Cards */
.mobile-attendance-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-attendance-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.attendance-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.attendance-date {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.attendance-date i {
    color: #6c757d;
    margin-right: 0.5rem;
}

.attendance-date span {
    font-weight: 600;
    font-size: 0.95rem;
}

.attendance-date small {
    font-size: 0.8rem;
}

.attendance-status .badge {
    font-size: 0.8rem;
    padding: 0.4rem 0.6rem;
}

.attendance-content {
    margin-bottom: 1rem;
}

.attendance-subject {
    margin-bottom: 0.75rem;
}

.attendance-subject .subject-badge {
    font-size: 0.9rem;
    padding: 0.5rem 0.75rem;
}

.attendance-details {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
}

.detail-item i {
    width: 16px;
    text-align: center;
}

.attendance-actions {
    display: flex;
    justify-content: flex-end;
}

.attendance-actions .btn {
    font-size: 0.8rem;
    padding: 0.4rem 0.75rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .content-card {
        margin-bottom: 1.5rem;
    }
    
    .btn-group {
        flex-wrap: wrap;
    }
    
    .btn-group .btn {
        margin-bottom: 0.5rem;
    }
}

@media (max-width: 576px) {
    .mobile-subject-card,
    .mobile-attendance-card {
        padding: 0.75rem;
    }
    
    .subject-stats {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .attendance-header {
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .attendance-status {
        align-self: flex-end;
    }
}
</style> 