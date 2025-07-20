<?php
session_start();
require_once '../config/database.php';

// Only allow access for logged-in users with custom roles (not admin, super_admin, teacher, student, parent)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$system_roles = ['admin', 'super_admin', 'teacher', 'student', 'parent'];
if (in_array($_SESSION['role'], $system_roles)) {
    header('Location: index.php');
    exit();
}

// Get user roles and IDs
$stmt = $pdo->prepare("
    SELECT ur.id, ur.name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user_roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
$user_role_ids = array_column($user_roles, 'id');

// Get allowed nav links for this user
$nav_links = [];
if (!empty($user_role_ids)) {
    $in = str_repeat('?,', count($user_role_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN ($in)");
    $stmt->execute($user_role_ids);
    $nav_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Map nav_link to label and icon
$all_nav_links = [
    'index.php' => ['Dashboard', 'fas fa-tachometer-alt'],
    'academic_sessions.php' => ['Academic Sessions', 'fas fa-calendar-alt'],
    'classes.php' => ['Classes', 'fas fa-chalkboard'],
    'salles.php' => ['Salles', 'fas fa-door-open'],
    'subjects.php' => ['Subjects', 'fas fa-book'],
    'teachers.php' => ['Teachers', 'fas fa-user-tie'],
    'students.php' => ['Students', 'fas fa-user-graduate'],
    'schedules.php' => ['Schedules', 'fas fa-clock'],
    'exams.php' => ['Exams', 'fas fa-file-alt'],
    'grades.php' => ['Grades', 'fas fa-chart-line'],
    'attendance.php' => ['Attendance', 'fas fa-clipboard-check'],
    'payments.php' => ['Payments', 'fas fa-credit-card'],
    'events.php' => ['Events', 'fas fa-calendar'],
    'tickets.php' => ['Tickets', 'fas fa-ticket-alt'],
    'settings.php' => ['Settings', 'fas fa-cog'],
    'profile.php' => ['Profile', 'fas fa-user'],
];

$page_title = 'Custom Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Scratch E-School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
                        <i class="fas fa-user me-2"></i>
                        Custom Dashboard
                    </h4>
                    <small class="text-white-50">Welcome, <?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></small>
                </div>
                <ul class="nav flex-column">
                    <?php foreach ($all_nav_links as $file => [$label, $icon]):
                        if (!in_array($file, $nav_links)) continue;
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == $file ? 'active' : ''; ?>" href="<?= htmlspecialchars($file) ?>">
                            <i class="<?= $icon ?>"></i>
                            <?= htmlspecialchars($label) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>
        <!-- Main content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="p-4">
                <h2 class="mb-4">Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?>!</h2>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Here you can access all the pages and features assigned to your role.
                </div>
                <div class="row">
                    <?php foreach ($all_nav_links as $file => [$label, $icon]):
                        if (!in_array($file, $nav_links)) continue;
                    ?>
                    <div class="col-md-4 mb-4">
                        <a href="<?= htmlspecialchars($file) ?>" class="card h-100 text-decoration-none text-dark shadow-sm">
                            <div class="card-body text-center">
                                <i class="<?= $icon ?> fa-2x mb-3"></i>
                                <h5 class="card-title mb-2"><?= htmlspecialchars($label) ?></h5>
                                <span class="badge bg-primary">Allowed</span>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 