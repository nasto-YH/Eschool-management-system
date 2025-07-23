<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Get teacher info
$stmt = $pdo->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

$classes = [];
if ($teacher_id) {
    // Fetch classes assigned to this teacher with student count and subjects
    $stmt = $pdo->prepare("
        SELECT c.id, c.name, c.description, c.capacity,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.is_active = 1) as student_count,
               GROUP_CONCAT(DISTINCT sub.name SEPARATOR ', ') as subjects
        FROM teacher_classes tc
        JOIN classes c ON tc.class_id = c.id
        JOIN subjects sub ON tc.subject_id = sub.id
        WHERE tc.teacher_id = ?
        GROUP BY c.id
        ORDER BY c.name
    ");
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$page_title = 'My Classes';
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
        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        .btn {
            border-radius: 0.375rem;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75em;
        }
        .stats-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .stats-card p {
            margin-bottom: 0;
            opacity: 0.9;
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
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="chat.php">
                            <i class="fas fa-comments"></i>
                            Chat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            Parent Chat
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
            <div class="pt-3 pb-2 mb-3">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="text-muted"><?php echo date('l, F j, Y'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- PAGE CONTENT STARTS HERE -->
            <?php if ($classes): ?>
                <div class="row">
                    <?php foreach ($classes as $class): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title mb-2"><?php echo htmlspecialchars($class['name']); ?></h5>
                                    <p class="mb-1"><strong>Description:</strong> <?php echo htmlspecialchars($class['description']); ?></p>
                                    <p class="mb-1"><strong>Capacity:</strong> <?php echo (int)$class['capacity']; ?></p>
                                    <p class="mb-1"><strong>Students:</strong> <?php echo (int)$class['student_count']; ?></p>
                                    <p class="mb-1"><strong>Subjects:</strong> <?php echo htmlspecialchars($class['subjects']); ?></p>
                                    <?php
                                    // Fetch subject IDs for this class/teacher
                                    $stmtSubjects = $pdo->prepare("SELECT sub.id, sub.name FROM teacher_classes tc JOIN subjects sub ON tc.subject_id = sub.id WHERE tc.teacher_id = ? AND tc.class_id = ?");
$stmtSubjects->execute([$teacher_id, $class['id']]);
$subjectRows = $stmtSubjects->fetchAll();
                                    ?>
                                    <?php foreach ($subjectRows as $sub): ?>
                                        <a href="attendance_history.php?class_id=<?php echo $class['id']; ?>&subject_id=<?php echo $sub['id']; ?>" class="btn btn-sm btn-outline-secondary mb-1">
                                            <i class="fas fa-history"></i> Attendance History (<?php echo htmlspecialchars($sub['name']); ?>)
                                        </a>
                                    <?php endforeach; ?>
                                    <div class="mt-3 d-flex gap-2 flex-wrap">
                                        <button class="btn btn-sm btn-outline-primary view-students-btn"
                                            data-class-id="<?php echo $class['id']; ?>" data-class-name="<?php echo htmlspecialchars($class['name']); ?>"
                                            data-bs-toggle="modal" data-bs-target="#studentsModal">
                                            <i class="fas fa-users"></i> View Students
                                        </button>
                                        <a href="grades.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-graduation-cap"></i> Grades
                                        </a>
                                        <a href="parent_chat.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-comments"></i> Message
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Students Modal -->
                <div class="modal fade" id="studentsModal" tabindex="-1" aria-labelledby="studentsModalLabel" aria-hidden="true">
                  <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="studentsModalLabel">Students in Class</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <div id="studentsList">Loading...</div>
                      </div>
                    </div>
                  </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No classes assigned to you yet.</div>
            <?php endif; ?>
        </main>
    </div>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.querySelectorAll('.view-students-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const classId = this.getAttribute('data-class-id');
            const className = this.getAttribute('data-class-name');
            document.getElementById('studentsModalLabel').textContent = 'Students in ' + className;
            document.getElementById('studentsList').innerHTML = 'Loading...';
            fetch('students_in_class.php?class_id=' + classId)
                .then(res => res.text())
                .then(html => {
                    document.getElementById('studentsList').innerHTML = html;
                })
                .catch(() => {
                    document.getElementById('studentsList').innerHTML = '<div class="text-danger">Failed to load students.</div>';
                });
        });
    });
    </script>
</body>
</html> 