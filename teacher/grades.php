<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check (from profile.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();
$teacher_id = $teacher ? $teacher['id'] : null;

$page_title = 'Grades';
$active_page = 'grades';

// --- PAGE-SPECIFIC LOGIC ---
// Fetch classes and subjects assigned to this teacher
$teacher_classes = $pdo->prepare("
    SELECT c.id as class_id, c.name as class_name, s.id as subject_id, s.name as subject_name
    FROM teacher_classes tc
    JOIN classes c ON tc.class_id = c.id
    JOIN subjects s ON tc.subject_id = s.id
    WHERE tc.teacher_id = ?
    ORDER BY c.name, s.name
");
$teacher_classes->execute([$teacher['id']]);
$teacher_classes = $teacher_classes->fetchAll();

// Group by class for dropdown
$class_options = [];
$subject_options = [];
foreach ($teacher_classes as $row) {
    $class_options[$row['class_id']] = $row['class_name'];
    $subject_options[$row['class_id']][$row['subject_id']] = $row['subject_name'];
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch only exam types that the teacher has scheduled exams for (with current filters)
$exam_types = [];
if ($class_id && $subject_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ? AND es.class_id = ? AND es.subject_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id'], $class_id, $subject_id]);
    $exam_types = $stmt->fetchAll();
} else {
    // Optionally, show all types the teacher has for any class/subject if not filtered
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id']]);
    $exam_types = $stmt->fetchAll();
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch students if all selected
$students = [];
$grades = [];
if ($class_id && $subject_id && $exam_type_id) {
    $students_stmt = $pdo->prepare("
        SELECT s.id, s.student_id, u.first_name, u.last_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $students_stmt->execute([$class_id]);
    $students = $students_stmt->fetchAll();
    // Fetch existing grades for this exam
    $grades_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        WHERE es.class_id = ? AND es.subject_id = ? AND es.exam_type_id = ?
    ");
    $grades_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $grades_rows = $grades_stmt->fetchAll();
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}

// Handle grade submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grades']) && $class_id && $subject_id && $exam_type_id) {
    // Find or create exam_schedule
    $exam_schedule_stmt = $pdo->prepare("SELECT id FROM exam_schedules WHERE class_id = ? AND subject_id = ? AND exam_type_id = ?");
    $exam_schedule_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $exam_schedule = $exam_schedule_stmt->fetch();
    // Get academic_subsession_id (first available for session 1)
    $subsession_stmt = $pdo->prepare("SELECT id FROM academic_subsessions WHERE session_id = 1 LIMIT 1");
    $subsession_stmt->execute();
    $subsession = $subsession_stmt->fetch();
    $academic_subsession_id = $subsession ? $subsession['id'] : 1;
    if (!$exam_schedule) {
        $insert_exam_stmt = $pdo->prepare("INSERT INTO exam_schedules (title, subject_id, class_id, exam_type_id, academic_session_id, academic_subsession_id, exam_date, start_time, end_time, total_marks, passing_marks) VALUES (?, ?, ?, ?, 1, ?, CURDATE(), '00:00:00', '00:00:00', 100, 50)");
        $insert_exam_stmt->execute([
            $exam_types[array_search($exam_type_id, array_column($exam_types, 'id'))]['name'],
            $subject_id, $class_id, $exam_type_id, $academic_subsession_id
        ]);
        $exam_schedule_id = $pdo->lastInsertId();
    } else {
        $exam_schedule_id = $exam_schedule['id'];
    }
    foreach ($_POST['grades'] as $student_id => $mark) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $insert_grade_stmt = $pdo->prepare("
            INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, remarks, created_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ");
        $insert_grade_stmt->execute([$student_id, $exam_schedule_id, $mark, $remarks, $teacher_id]);
    }
    $success = 'Grades saved successfully!';
    // Refresh grades
    $grades_refresh_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        WHERE sg.exam_schedule_id = ?
    ");
    $grades_refresh_stmt->execute([$exam_schedule_id]);
    $grades_rows = $grades_refresh_stmt->fetchAll();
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
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.125rem 0.5rem;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white mb-0">
                        <i class="fas fa-chalkboard-teacher me-2"></i>
                        Scratch E-School
                    </h4>
                    <small class="text-white-50">Teacher Panel</small>
                    <p class="text-white-50 mt-2">Welcome, <?php echo htmlspecialchars($teacher['first_name']); ?></p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='dashboard') echo ' active'; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='classes') echo ' active'; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='schedule') echo ' active'; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='attendance') echo ' active'; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='grades') echo ' active'; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='exams') echo ' active'; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='courses') echo ' active'; ?>" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='chat') echo ' active'; ?>" href="chat.php">
                            <i class="fas fa-comments"></i>
                            Chat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='tickets') echo ' active'; ?>" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='profile') echo ' active'; ?>" href="profile.php">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
        <h1 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Grades</h1>
        <form method="get" class="row g-3 mb-4">
    <!-- Keep filters as before -->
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
        <?php
// جلب كل الامتحانات الخاصة بالمعلم مع الفلترة (حسب اختيار الصف/المادة/النوع)
$exam_query = "SELECT es.*, c.name as class_name, s.name as subject_name, et.name as exam_type_name
    FROM exam_schedules es
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.teacher_id = ?";
$params = [$teacher['id']];
if ($class_id) { $exam_query .= " AND es.class_id = ?"; $params[] = $class_id; }
if ($subject_id) { $exam_query .= " AND es.subject_id = ?"; $params[] = $subject_id; }
if ($exam_type_id) { $exam_query .= " AND es.exam_type_id = ?"; $params[] = $exam_type_id; }
$exam_query .= " ORDER BY es.exam_date DESC, es.start_time DESC";
$exam_stmt = $pdo->prepare($exam_query);
$exam_stmt->execute($params);
$teacher_exams = $exam_stmt->fetchAll();
$selected_exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
?>

<div class="card mb-4">
    <div class="card-header bg-light fw-bold">My Exams</div>
    <div class="card-body p-0">
        <?php if (empty($teacher_exams)): ?>
            <div class="alert alert-info m-3">No exams found for your filters.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($teacher_exams as $exam): ?>
                    <tr<?php if ($selected_exam_id == $exam['id']) echo ' class="table-primary"'; ?>>
                        <td><strong><?php echo htmlspecialchars($exam['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($exam['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($exam['subject_name']); ?></td>
                        <td><span class="badge bg-info"><?php echo htmlspecialchars($exam['exam_type_name']); ?></span></td>
                        <td><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></td>
                        <td>
                            <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-outline-success<?php if ($selected_exam_id == $exam['id']) echo ' disabled'; ?>">
                                <i class="fas fa-pen"></i> Enter Grades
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

<?php if ($selected_exam_id): ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <form method="post" class="card shadow-sm p-4">
        <h5 class="mb-3"><i class="fas fa-users me-2"></i>Enter Grades for Selected Exam</h5>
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