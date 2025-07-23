<?php
// test_db_indexes.php
require_once 'config/database.php';

$pdo = getConnection();

$errors = [];
$schedule_data = [];
try {
    $sql = "SELECT cs.id, cs.teacher_id, cs.class_id, c.name as class_name, cs.subject_id, s.name as subject_name, s.code as subject_code,
           sl.name as salle_name, sl.capacity, sl.room_type, sl.building, sl.floor, ts.start_time, ts.end_time, ts.day_of_week,
           cs.schedule_date, acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN salles sl ON cs.salle_id = sl.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    ORDER BY cs.teacher_id, ts.day_of_week, ts.start_time";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $schedule_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DB Indexes Test Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <h1 class="mb-4">Database Indexes & Unique Keys Test</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <strong>Error:</strong> <?php echo implode('<br>', $errors); ?>
        </div>
    <?php endif; ?>
        <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <strong>Schedule Data</strong>
        </div>
        <div class="card-body">
            <?php if ($errors): ?>
                <div class="alert alert-danger mb-3">
                    <strong>Error:</strong> <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Teacher ID</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Room</th>
                        <th>Day</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Day & Time</th>
                        <th>Session</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($schedule_data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                            <td><?php echo htmlspecialchars($row['teacher_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['subject_name']); ?> (<?php echo htmlspecialchars($row['subject_code']); ?>)</td>
                            <td><?php echo htmlspecialchars($row['salle_name']); ?> (<?php echo htmlspecialchars($row['building']) . ' - Floor ' . htmlspecialchars($row['floor']); ?>)</td>
                            <td><?php echo htmlspecialchars(ucfirst($row['day_of_week'])); ?></td>
                            <td><?php echo htmlspecialchars($row['start_time']); ?></td>
                            <td><?php echo htmlspecialchars($row['end_time']); ?></td>
                            <td><strong>
    <?php
        // Always use the real schedule_date field
        echo date('d-m-Y', strtotime($row['schedule_date'])) . ' ' . date('H:i', strtotime($row['start_time'])) . ' - ' . date('H:i', strtotime($row['end_time']));
    ?>
</strong></td>
                            <td><?php echo htmlspecialchars($row['session_name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
