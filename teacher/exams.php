<?php
$page_title = 'Exams Management';
require_once 'includes/header.php';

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
    JOIN teacher_classes tc ON es.class_id = tc.class_id AND es.subject_id = tc.subject_id
    WHERE tc.teacher_id = ? AND acs.is_active = 1
    ORDER BY es.exam_date DESC, es.start_time
");
$stmt->execute([$teacher['id']]);
$exam_schedules = $stmt->fetchAll();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-alt me-2"></i>Exam Schedules
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($exam_schedules)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Exam Schedules</h5>
                            <p class="text-muted">No exam schedules have been created for your classes yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Exam Type</th>
                                        <th>Class</th>
                                        <th>Subject</th>
                                        <th>Date & Time</th>
                                        <th>Room Details</th>
                                        <th>Duration</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($exam_schedules as $exam): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo htmlspecialchars($exam['exam_type_name']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($exam['class_name']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($exam['subject_name']); ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($exam['subject_code']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($exam['start_time'])); ?> - 
                                                    <?php echo date('H:i', strtotime($exam['end_time'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($exam['salle_name']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($exam['building']); ?> - Floor <?php echo htmlspecialchars($exam['floor']); ?>
                                                    <br>
                                                    Capacity: <?php echo $exam['capacity']; ?> | Type: <?php echo ucfirst(str_replace('_', ' ', $exam['room_type'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php 
                                                $start = strtotime($exam['start_time']);
                                                $end = strtotime($exam['end_time']);
                                                $duration = round(($end - $start) / 60);
                                                echo $duration . ' min';
                                                ?>
                                            </td>
                                            <td>
                                                <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="Manage Grades">
                                                    <i class="fas fa-chart-line"></i>
                                                </a>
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
    </div>

    <!-- Exam Statistics -->
    <?php if (!empty($exam_schedules)): ?>
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count($exam_schedules); ?></h3>
                        <p>Total Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) >= time(); })); ?></h3>
                        <p>Upcoming Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_filter($exam_schedules, function($e) { return strtotime($e['exam_date']) < time(); })); ?></h3>
                        <p>Past Exams</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h3><?php echo count(array_unique(array_column($exam_schedules, 'exam_type_id'))); ?></h3>
                        <p>Exam Types</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?> 