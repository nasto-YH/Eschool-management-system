<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$db = getDB();
$teacher = $db->fetch("SELECT id FROM teachers WHERE user_id = ?", [$_SESSION['user_id']]);
$teacher_id = $teacher ? $teacher['id'] : null;

// Fetch classes and subjects assigned to this teacher
$teacher_classes = $db->fetchAll("
    SELECT c.id as class_id, c.name as class_name, s.id as subject_id, s.name as subject_name
    FROM teacher_classes tc
    JOIN classes c ON tc.class_id = c.id
    JOIN subjects s ON tc.subject_id = s.id
    WHERE tc.teacher_id = ?
    ORDER BY c.name, s.name
", [$teacher_id]);

// Group by class for dropdown
$class_options = [];
$subject_options = [];
foreach ($teacher_classes as $row) {
    $class_options[$row['class_id']] = $row['class_name'];
    $subject_options[$row['class_id']][$row['subject_id']] = $row['subject_name'];
}

// Fetch exam types
$exam_types = $db->fetchAll("SELECT id, name FROM exam_types ORDER BY name");

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch students if all selected
$students = [];
$grades = [];
if ($class_id && $subject_id && $exam_type_id) {
    $students = $db->fetchAll("
        SELECT s.id, s.student_id, u.first_name, u.last_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ", [$class_id]);
    // Fetch existing grades for this exam
    $grades_rows = $db->fetchAll("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        WHERE es.class_id = ? AND es.subject_id = ? AND es.exam_type_id = ?
    ", [$class_id, $subject_id, $exam_type_id]);
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}

// Handle grade submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grades']) && $class_id && $subject_id && $exam_type_id) {
    // Find or create exam_schedule
    $exam_schedule = $db->fetch("SELECT id FROM exam_schedules WHERE class_id = ? AND subject_id = ? AND exam_type_id = ?", [$class_id, $subject_id, $exam_type_id]);
    // Get academic_subsession_id (first available for session 1)
    $subsession = $db->fetch("SELECT id FROM academic_subsessions WHERE session_id = 1 LIMIT 1");
    $academic_subsession_id = $subsession ? $subsession['id'] : 1;
    if (!$exam_schedule) {
        $db->query("INSERT INTO exam_schedules (title, subject_id, class_id, exam_type_id, academic_session_id, academic_subsession_id, exam_date, start_time, end_time, total_marks, passing_marks) VALUES (?, ?, ?, ?, 1, ?, CURDATE(), '00:00:00', '00:00:00', 100, 50)", [
            $exam_types[array_search($exam_type_id, array_column($exam_types, 'id'))]['name'],
            $subject_id, $class_id, $exam_type_id, $academic_subsession_id
        ]);
        $exam_schedule_id = $db->lastInsertId();
    } else {
        $exam_schedule_id = $exam_schedule['id'];
    }
    foreach ($_POST['grades'] as $student_id => $mark) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $db->query("
            INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, remarks, created_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ", [$student_id, $exam_schedule_id, $mark, $remarks, $teacher_id]);
    }
    $success = 'Grades saved successfully!';
    // Refresh grades
    $grades_rows = $db->fetchAll("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        WHERE sg.exam_schedule_id = ?
    ", [$exam_schedule_id]);
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grades - Teacher Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 240px; background: #343a40; color: #fff; padding-top: 60px; z-index: 1000; }
        .sidebar .nav-link { color: #fff; font-size: 1.1rem; padding: 15px 25px; border-radius: 0 30px 30px 0; margin-bottom: 5px; transition: background 0.2s; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #495057; color: #ffc107; }
        .sidebar .sidebar-header { position: absolute; top: 0; left: 0; width: 100%; height: 60px; background: #23272b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; font-weight: bold; border-bottom: 1px solid #444; }
        .main-content { margin-left: 240px; padding: 40px 30px; }
        @media (max-width: 991.98px) { .sidebar { width: 100%; height: auto; position: relative; padding-top: 0; } .main-content { margin-left: 0; padding: 20px 10px; } }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="sidebar-header">
            <i class="fas fa-chalkboard-teacher me-2"></i> Teacher Panel
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a class="nav-link" href="classes.php"><i class="fas fa-users me-2"></i> Classes</a>
            <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
            <a class="nav-link active" href="#"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
            <a class="nav-link" href="tickets.php"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
            <a class="nav-link" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
            <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
            <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
            <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </nav>
    </div>
    <div class="main-content">
        <h1 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Grades</h1>
        <form method="get" class="row g-3 mb-4">
            <div class="col-md-4">
                <label for="class_id" class="form-label">Class</label>
                <select name="class_id" id="class_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Class</option>
                    <?php foreach ($class_options as $cid => $cname): ?>
                        <option value="<?php echo $cid; ?>" <?php if ($class_id == $cid) echo 'selected'; ?>><?php echo htmlspecialchars($cname); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="subject_id" class="form-label">Subject</label>
                <select name="subject_id" id="subject_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Subject</option>
                    <?php if ($class_id && isset($subject_options[$class_id])): ?>
                        <?php foreach ($subject_options[$class_id] as $sid => $sname): ?>
                            <option value="<?php echo $sid; ?>" <?php if ($subject_id == $sid) echo 'selected'; ?>><?php echo htmlspecialchars($sname); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="exam_type_id" class="form-label">Exam Type</label>
                <select name="exam_type_id" id="exam_type_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Exam Type</option>
                    <?php foreach ($exam_types as $et): ?>
                        <option value="<?php echo $et['id']; ?>" <?php if ($exam_type_id == $et['id']) echo 'selected'; ?>><?php echo htmlspecialchars($et['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
        <?php if ($class_id && $subject_id && $exam_type_id): ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <form method="post" class="card shadow-sm p-4">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><input type="number" name="grades[<?php echo $sid; ?>]" class="form-control" min="0" max="100" value="<?php echo isset($grades[$sid]) ? (float)$grades[$sid]['marks_obtained'] : ''; ?>" required></td>
                            <td><input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control" value="<?php echo isset($grades[$sid]) ? htmlspecialchars($grades[$sid]['remarks']) : ''; ?>"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button type="submit" class="btn btn-primary">Save Grades</button>
            </form>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 