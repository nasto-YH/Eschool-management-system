<?php
session_start();
require_once '../config/database.php';

// Redirect if not logged in or not a teacher
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../login.php');
    exit();
}

$db = getDB();
// Get teacher id
$teacher = $db->fetch("SELECT id FROM teachers WHERE user_id = ?", [$_SESSION['user_id']]);
$teacher_id = $teacher ? $teacher['id'] : null;

$classes = [];
if ($teacher_id) {
    // Fetch classes assigned to this teacher with student count and subjects
    $classes = $db->fetchAll("
        SELECT c.id, c.name, c.description, c.capacity,
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.is_active = 1) as student_count,
               GROUP_CONCAT(DISTINCT sub.name SEPARATOR ', ') as subjects
        FROM teacher_classes tc
        JOIN classes c ON tc.class_id = c.id
        JOIN subjects sub ON tc.subject_id = sub.id
        WHERE tc.teacher_id = ?
        GROUP BY c.id
        ORDER BY c.name
    ", [$teacher_id]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes - Teacher Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 240px;
            background: #343a40;
            color: #fff;
            padding-top: 60px;
            z-index: 1000;
        }
        .sidebar .nav-link { color: #fff; font-size: 1.1rem; padding: 15px 25px; border-radius: 0 30px 30px 0; margin-bottom: 5px; transition: background 0.2s; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #495057; color: #ffc107; }
        .sidebar .sidebar-header { position: absolute; top: 0; left: 0; width: 100%; height: 60px; background: #23272b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; font-weight: bold; border-bottom: 1px solid #444; }
        .main-content { margin-left: 240px; padding: 40px 30px; }
        @media (max-width: 991.98px) {
            .sidebar { width: 100%; height: auto; position: relative; padding-top: 0; }
            .main-content { margin-left: 0; padding: 20px 10px; }
        }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="sidebar-header">
            <i class="fas fa-chalkboard-teacher me-2"></i> Teacher Panel
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a class="nav-link active" href="#"><i class="fas fa-users me-2"></i> Classes</a>
            <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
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
            <h1 class="mb-0"><i class="fas fa-users me-2"></i>My Classes</h1>
            <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Dashboard</a>
        </div>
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
                                $subjectRows = $db->fetchAll("SELECT sub.id, sub.name FROM teacher_classes tc JOIN subjects sub ON tc.subject_id = sub.id WHERE tc.teacher_id = ? AND tc.class_id = ?", [$teacher_id, $class['id']]);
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