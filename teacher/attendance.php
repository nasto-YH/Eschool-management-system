<?php
session_start();
require_once '../config/database.php';

// Redirect if not logged in or not a teacher
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$db = getDB();
$teacher = $db->fetch("SELECT id FROM teachers WHERE user_id = ?", [$_SESSION['user_id']]);
$teacher_id = $teacher ? $teacher['id'] : null;

// Get current weekday and time
$weekday = strtolower(date('l'));
$now = date('H:i:s');

// Find the current lesson for this teacher
$current_lesson = $db->fetch("
    SELECT cs.class_id, cs.subject_id, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND ts.start_time <= ? AND ts.end_time >= ?
    LIMIT 1
", [$teacher_id, $weekday, $now, $now]);

if (!$current_lesson) {
    echo '<div class="alert alert-info">No current lesson found for you at this time.</div>';
    exit;
}

$class_id = $current_lesson['class_id'];
$subject_id = $current_lesson['subject_id'];
$class = ['name' => $current_lesson['class_name']];
$subjects = [['id' => $subject_id, 'name' => $current_lesson['subject_name']]];
$selected_subject = $subject_id;

// Get students in class
$students = $db->fetchAll("
    SELECT s.id, s.student_id, u.first_name, u.last_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
", [$class_id]);

// Handle attendance submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    foreach ($_POST['attendance'] as $student_id => $status) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $db->query("
            INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ", [$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $remarks, $_SESSION['user_id']]);
    }
    $success = 'Attendance saved successfully!';
}

// Get today's attendance if exists
$today = date('Y-m-d');
$existing = [];
$rows = $db->fetchAll("SELECT student_id, status, remarks FROM student_attendance WHERE class_id = ? AND teacher_id = ? AND subject_id = ? AND date = ?", [$class_id, $teacher_id, $subject_id, $today]);
foreach ($rows as $row) {
    $existing[$row['student_id']] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - <?php echo htmlspecialchars($class['name']); ?></title>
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
            <a class="nav-link active" href="#"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
            <a class="nav-link" href="grades.php"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
            <a class="nav-link" href="tickets.php"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
            <a class="nav-link" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
            <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
            <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
            <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </nav>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Attendance - <?php echo htmlspecialchars($class['name'] . ' - ' . $current_lesson['subject_name']); ?></h1>
        </div>
        <?php if ($success): ?>
            <div class="alert alert-success"> <?php echo $success; ?> </div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <form method="post" class="card shadow-sm p-4">
            <div class="mb-3">
                <label class="form-label"><strong>Current Lesson:</strong></label>
                <div><?php echo htmlspecialchars($class['name']); ?> - <?php echo htmlspecialchars($current_lesson['subject_name']); ?> (<?php echo $current_lesson['start_time'] . ' - ' . $current_lesson['end_time']; ?>)</div>
            </div>
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                        <td>
                            <select name="attendance[<?php echo $sid; ?>]" class="form-select" required>
                                <?php $cur = $existing[$sid]['status'] ?? ''; ?>
                                <option value="present" <?php if ($cur==='present') echo 'selected'; ?>>Present</option>
                                <option value="absent" <?php if ($cur==='absent') echo 'selected'; ?>>Absent</option>
                                <option value="late" <?php if ($cur==='late') echo 'selected'; ?>>Late</option>
                                <option value="excused" <?php if ($cur==='excused') echo 'selected'; ?>>Excused</option>
                            </select>
                        </td>
                        <td>
                            <input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control" value="<?php echo htmlspecialchars($existing[$sid]['remarks'] ?? ''); ?>">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-primary">Save Attendance</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 