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

$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
if (!$class_id || !$subject_id || !$teacher_id) {
    die('<div class="alert alert-danger">Invalid class, subject, or teacher.</div>');
}

// Check if this class/subject is assigned to the teacher
$assigned = $db->fetch("SELECT 1 FROM teacher_classes WHERE teacher_id = ? AND class_id = ? AND subject_id = ?", [$teacher_id, $class_id, $subject_id]);
if (!$assigned) {
    die('<div class="alert alert-danger">You are not assigned to this class/subject.</div>');
}

// Get class and subject info
$class = $db->fetch("SELECT * FROM classes WHERE id = ?", [$class_id]);
$subject = $db->fetch("SELECT * FROM subjects WHERE id = ?", [$subject_id]);

// Get students in class
$students = $db->fetchAll("
    SELECT s.id, s.student_id, u.first_name, u.last_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
", [$class_id]);

// Get last 14 days
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $days[] = date('Y-m-d', strtotime("-$i days"));
}

// Handle save
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    foreach ($_POST['attendance'] as $date => $student_att) {
        foreach ($student_att as $student_id => $status) {
            $remarks = trim($_POST['remarks'][$date][$student_id] ?? '');
            $db->query("
                INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
            ", [$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $remarks, $_SESSION['user_id']]);
        }
    }
    $success = 'Attendance history updated!';
}

// Fetch attendance data for all students and days
$attendance_data = [];
$rows = $db->fetchAll("SELECT student_id, date, status, remarks FROM student_attendance WHERE class_id = ? AND subject_id = ? AND teacher_id = ? AND date >= ? AND date <= ?", [$class_id, $subject_id, $teacher_id, $days[0], $days[count($days)-1]]);
foreach ($rows as $row) {
    $attendance_data[$row['student_id']][$row['date']] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - <?php echo htmlspecialchars($class['name'] . ' - ' . $subject['name']); ?></title>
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
        th.rotate { writing-mode: vertical-lr; transform: rotate(180deg); font-size: 0.9rem; }
        td.attendance-cell { min-width: 120px; }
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
            <h1 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Attendance History - <?php echo htmlspecialchars($class['name'] . ' - ' . $subject['name']); ?></h1>
            <a href="classes.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Classes</a>
        </div>
        <?php if ($success): ?>
            <div class="alert alert-success"> <?php echo $success; ?> </div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <form method="post" class="card shadow-sm p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <?php foreach ($days as $day): ?>
                                <th class="rotate text-center"><?php echo $day; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong><br><small><?php echo htmlspecialchars($student['student_id']); ?></small></td>
                                <?php foreach ($days as $day): $cell = $attendance_data[$student['id']][$day] ?? null; ?>
                                    <td class="attendance-cell">
                                        <select name="attendance[<?php echo $day; ?>][<?php echo $student['id']; ?>]" class="form-select form-select-sm mb-1">
                                            <?php $cur = $cell['status'] ?? ''; ?>
                                            <option value="" <?php if ($cur==='') echo 'selected'; ?>>-</option>
                                            <option value="present" <?php if ($cur==='present') echo 'selected'; ?>>Present</option>
                                            <option value="absent" <?php if ($cur==='absent') echo 'selected'; ?>>Absent</option>
                                            <option value="late" <?php if ($cur==='late') echo 'selected'; ?>>Late</option>
                                            <option value="excused" <?php if ($cur==='excused') echo 'selected'; ?>>Excused</option>
                                        </select>
                                        <input type="text" name="remarks[<?php echo $day; ?>][<?php echo $student['id']; ?>]" class="form-control form-control-sm" placeholder="Remarks" value="<?php echo htmlspecialchars($cell['remarks'] ?? ''); ?>">
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 