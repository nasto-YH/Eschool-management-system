<?php
session_start();
require_once '../config/database.php';

// Check admin session/role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user is admin
$stmt = $pdo->prepare("SELECT ur.name as role_name FROM user_roles ur JOIN user_role_assignments ura ON ur.id = ura.role_id WHERE ura.user_id = ? AND ur.name = 'admin'");
$stmt->execute([$user_id]);
if (!$stmt->fetch()) {
    header('Location: ../index.php');
    exit();
}

// Get exam_id
$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
if (!$exam_id) {
    echo '<div class="alert alert-danger">No exam selected.</div>';
    exit();
}

// Fetch exam details
$exam_stmt = $pdo->prepare("
    SELECT es.*, c.name as class_name, s.name as subject_name, et.name as exam_type_name, acs.name as session_name, t.id as teacher_id, CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sl.name as salle_name, sl.building, sl.floor
    FROM exam_schedules es
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN academic_sessions acs ON es.academic_session_id = acs.id
    JOIN teachers t ON es.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sl ON es.salle_id = sl.id
    WHERE es.id = ?
");
$exam_stmt->execute([$exam_id]);
$exam = $exam_stmt->fetch();
if (!$exam) {
    echo '<div class="alert alert-danger">Exam not found.</div>';
    exit();
}

// Fetch students and grades
$students_stmt = $pdo->prepare("
    SELECT s.id, s.student_id, u.first_name, u.last_name,
           sg.marks_obtained, sg.remarks
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN student_grades sg ON sg.student_id = s.id AND sg.exam_schedule_id = ?
    WHERE s.class_id = ?
    ORDER BY u.first_name, u.last_name
");
$students_stmt->execute([$exam_id, $exam['class_id']]);
$students = $students_stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Grades - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="container mt-4">
    <h2 class="mb-3"><i class="fas fa-file-alt me-2"></i>Exam Grades</h2>
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <strong>Title:</strong> <?php echo htmlspecialchars($exam['title']); ?><br>
                    <strong>Class:</strong> <?php echo htmlspecialchars($exam['class_name']); ?><br>
                    <strong>Subject:</strong> <?php echo htmlspecialchars($exam['subject_name']); ?><br>
                    <strong>Exam Type:</strong> <?php echo htmlspecialchars($exam['exam_type_name']); ?><br>
                    <strong>Session:</strong> <?php echo htmlspecialchars($exam['session_name']); ?><br>
                </div>
                <div class="col-md-6">
                    <strong>Teacher:</strong> <?php echo htmlspecialchars($exam['teacher_name']); ?><br>
                    <strong>Date:</strong> <?php echo date('M j, Y', strtotime($exam['exam_date'])); ?><br>
                    <strong>Time:</strong> <?php echo date('H:i', strtotime($exam['start_time'])); ?> - <?php echo date('H:i', strtotime($exam['end_time'])); ?><br>
                    <strong>Room:</strong> <?php
    echo isset($exam['salle_name']) ? htmlspecialchars($exam['salle_name']) : '<span class="text-muted">--</span>';
    echo ' (';
    echo isset($exam['building']) ? htmlspecialchars($exam['building']) : '<span class="text-muted">--</span>';
    echo ', Floor ';
    echo isset($exam['floor']) ? htmlspecialchars($exam['floor']) : '<span class="text-muted">--</span>';
    echo ')';
?>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header bg-light fw-bold"><i class="fas fa-users me-2"></i>Student Grades</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Marks Obtained</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($students as $i => $student): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><?php echo is_null($student['marks_obtained']) ? '<span class="text-muted">--</span>' : htmlspecialchars($student['marks_obtained'] . ' / ' . $exam['total_marks']); ?></td>
                            <td><?php echo htmlspecialchars($student['remarks']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <a href="exams.php" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back to Exams</a>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
