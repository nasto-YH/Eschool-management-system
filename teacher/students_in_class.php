<?php
session_start();
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    echo '<div class="alert alert-danger">Unauthorized.</div>';
    exit;
}

$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
if (!$class_id) {
    echo '<div class="alert alert-warning">No class selected.</div>';
    exit;
}

$db = getDB();
$students = $db->fetchAll('
    SELECT s.id, s.student_id, u.first_name, u.last_name, u.email
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
', [$class_id]);

if (!$students) {
    echo '<div class="alert alert-info">No students found in this class.</div>';
    exit;
}
?>
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>#</th>
            <th>Student ID</th>
            <th>Name</th>
            <th>Email</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($students as $i => $student): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                <td><?php echo htmlspecialchars($student['email']); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table> 