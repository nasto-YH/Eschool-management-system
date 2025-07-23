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

$page_title = 'Course Materials';
$active_page = 'courses';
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


<div class="container-fluid">
    <div class="row">
        <div class="col-12>
            <div class="card>
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-book me-2"></i>Course Materials
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center py-5">
                        <i class="fas fa-book fa-3ext-muted mb-3"></i>
                        <h5 class="text-muted>Course Materials Management</h5>
                        <p class="text-muted">This page will allow teachers to upload and manage course materials for their classes.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>