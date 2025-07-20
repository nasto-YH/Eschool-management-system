<?php
session_start();
require_once '../config/database.php';
$conn = getConnection();

// Check if teacher is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// Get teacher id
$stmt = $conn->prepare('SELECT id FROM teachers WHERE user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$teacher) {
    die('Teacher not found.');
}
$teacher_id = $teacher['id'];

// Get all parent users for students in teacher's classes
$parents = $conn->query('
    SELECT DISTINCT u.id AS parent_user_id, u.first_name, u.last_name, u.email, s.student_id, su.first_name AS student_first, su.last_name AS student_last
    FROM teacher_classes tc
    JOIN students s ON tc.class_id = s.class_id
    JOIN parent_student_relationships psr ON psr.student_id = s.id
    JOIN users u ON psr.parent_user_id = u.id
    JOIN users su ON s.user_id = su.id
    WHERE tc.teacher_id = ' . intval($teacher_id) . '
    ORDER BY u.last_name, u.first_name
')->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Chat - Teacher</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { min-height: 100vh; background: #f8f9fa; }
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
        <a class="nav-link" href="grades.php"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
        <a class="nav-link" href="tickets.php"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
        <a class="nav-link active" href="#"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
        <!-- <a class="nav-link" href="messages.php"><i class="fas fa-comments me-2"></i> Messages</a> -->
        <!-- <a class="nav-link" href="profile.php"><i class="fas fa-user me-2"></i> Profile</a> -->
        <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>
<div class="main-content">
    <h2 class="mb-4"><i class="fas fa-user-friends"></i> Parent Chat</h2>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Parent Name</th>
                            <th>Email</th>
                            <th>Student</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($parents): foreach ($parents as $parent): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($parent['first_name'] . ' ' . $parent['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($parent['email']); ?></td>
                            <td><?php echo htmlspecialchars($parent['student_first'] . ' ' . $parent['student_last']); ?></td>
                            <td>
                                <a href="parent_chat_window.php?parent_id=<?php echo $parent['parent_user_id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-comments"></i> Start Chat
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" class="text-center">No parents found for your students.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 