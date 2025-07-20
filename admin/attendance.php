<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
// Always deny student and parent
if (in_array($_SESSION['role'] ?? '', ['student', 'parent'])) {
    header('Location: ../login.php');
    exit();
}

$current_file = basename(__FILE__);
$stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN (SELECT role_id FROM user_role_assignments WHERE user_id = ?)");
$stmt->execute([$_SESSION['user_id']]);
$allowed_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($current_file, $allowed_links) && ($_SESSION['role'] ?? '') !== 'admin' && ($_SESSION['role'] ?? '') !== 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = "Attendance Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'mark_attendance':
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $date = $_POST['date'];
                $attendance_data = $_POST['attendance'];
                
                try {
                    $pdo->beginTransaction();
                    
                    foreach ($attendance_data as $student_id => $data) {
                        $status = $data['status'];
                        $remarks = trim($data['remarks'] ?? '');
                        
                        // Check if attendance already exists
                        $stmt = $pdo->prepare("
                            SELECT id FROM student_attendance 
                            WHERE student_id = ? AND class_id = ? AND subject_id = ? AND date = ?
                        ");
                        $stmt->execute([$student_id, $class_id, $subject_id, $date]);
                        
                        if ($stmt->fetch()) {
                            // Update existing attendance
                            $stmt = $pdo->prepare("
                                UPDATE student_attendance 
                                SET status = ?, remarks = ?, updated_at = CURRENT_TIMESTAMP 
                                WHERE student_id = ? AND class_id = ? AND subject_id = ? AND date = ?
                            ");
                            $stmt->execute([$status, $remarks, $student_id, $class_id, $subject_id, $date]);
                        } else {
                            // Insert new attendance
                            $stmt = $pdo->prepare("
                                INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $remarks, $_SESSION['user_id']]);
                        }
                    }
                    
                    $pdo->commit();
                    $success_message = "Attendance marked successfully!";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error_message = "Error marking attendance: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get filter parameters
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_date = $_GET['date'] ?? date('Y-m-d');

// Get data for filters
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$current_teacher = $stmt->fetch();

// Get students for selected class
$students = [];
if ($selected_class) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.student_id, CONCAT(u.first_name, ' ', u.last_name) as name
        FROM students s 
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$selected_class]);
    $students = $stmt->fetchAll();
}

// Get existing attendance for selected date, class, and subject
$existing_attendance = [];
if ($selected_class && $selected_subject && $selected_date) {
    $stmt = $pdo->prepare("
        SELECT student_id, status, remarks
        FROM student_attendance 
        WHERE class_id = ? AND subject_id = ? AND date = ?
    ");
    $stmt->execute([$selected_class, $selected_subject, $selected_date]);
    $existing_attendance = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Get attendance summary
$stmt = $pdo->prepare("
    SELECT sa.student_id, CONCAT(u.first_name, ' ', u.last_name) as student_name,
           c.name as class_name, s.name as subject_name, sa.date, sa.status,
           COUNT(CASE WHEN sa.status = 'present' THEN 1 END) as present_count,
           COUNT(CASE WHEN sa.status = 'absent' THEN 1 END) as absent_count,
           COUNT(CASE WHEN sa.status = 'late' THEN 1 END) as late_count,
           COUNT(CASE WHEN sa.status = 'excused' THEN 1 END) as excused_count,
           COUNT(*) as total_sessions
    FROM student_attendance sa
    JOIN students st ON sa.student_id = st.id
    JOIN users u ON st.user_id = u.id
    JOIN classes c ON sa.class_id = c.id
    JOIN subjects s ON sa.subject_id = s.id
    WHERE sa.created_by = ?
    GROUP BY sa.student_id, sa.class_id, sa.subject_id
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$_SESSION['user_id']]);
$attendance_summary = $stmt->fetchAll();
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Mark Attendance</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="mb-3">
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id" onchange="this.form.submit()">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo $selected_class == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-control" id="subject_id" name="subject_id" onchange="this.form.submit()">
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" 
                                        <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" 
                               value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                    </div>
                </form>
                
                <?php if ($selected_class && $selected_subject && $students): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="mark_attendance">
                        <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                        <input type="hidden" name="subject_id" value="<?php echo $selected_subject; ?>">
                        <input type="hidden" name="teacher_id" value="<?php echo $current_teacher['id']; ?>">
                        <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                        
                        <h6 class="text-primary">Students</h6>
                        <?php foreach ($students as $student): ?>
                            <div class="card mb-2">
                                <div class="card-body p-2">
                                    <div class="row align-items-center">
                                        <div class="col-6">
                                            <small class="text-muted"><?php echo $student['student_id']; ?></small><br>
                                            <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                        </div>
                                        <div class="col-4">
                                            <select class="form-control form-control-sm" 
                                                    name="attendance[<?php echo $student['id']; ?>][status]">
                                                <option value="present" <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'present') ? 'selected' : ''; ?>>Present</option>
                                                <option value="absent" <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'absent') ? 'selected' : ''; ?>>Absent</option>
                                                <option value="late" <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'late') ? 'selected' : ''; ?>>Late</option>
                                                <option value="excused" <?php echo (isset($existing_attendance[$student['id']]) && $existing_attendance[$student['id']]['status'] == 'excused') ? 'selected' : ''; ?>>Excused</option>
                                            </select>
                                        </div>
                                        <div class="col-2">
                                            <input type="text" class="form-control form-control-sm" 
                                                   name="attendance[<?php echo $student['id']; ?>][remarks]" 
                                                   placeholder="Remarks"
                                                   value="<?php echo isset($existing_attendance[$student['id']]) ? htmlspecialchars($existing_attendance[$student['id']]['remarks']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                Mark Attendance
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Attendance Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Late</th>
                                <th>Excused</th>
                                <th>Total</th>
                                <th>Attendance %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_summary as $summary): ?>
                                <?php 
                                $total_sessions = $summary['total_sessions'];
                                $present_sessions = $summary['present_count'] + $summary['late_count'];
                                $attendance_percentage = $total_sessions > 0 ? ($present_sessions / $total_sessions) * 100 : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($summary['student_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($summary['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($summary['subject_name']); ?></td>
                                    <td>
                                        <span class="badge bg-success"><?php echo $summary['present_count']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo $summary['absent_count']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning"><?php echo $summary['late_count']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $summary['excused_count']; ?></span>
                                    </td>
                                    <td><?php echo $total_sessions; ?></td>
                                    <td>
                                        <span class="badge <?php echo $attendance_percentage >= 80 ? 'bg-success' : ($attendance_percentage >= 60 ? 'bg-warning' : 'bg-danger'); ?>">
                                            <?php echo number_format($attendance_percentage, 1); ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 