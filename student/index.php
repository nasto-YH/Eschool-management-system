<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has student role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || (($_SESSION['role'] !== 'student') && ($_SESSION['role'] !== 'parent'))) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student information
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           c.name as class_name, acs.name as session_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    JOIN academic_sessions acs ON s.academic_session_id = acs.id
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: ../logout.php');
    exit();
}

// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$allowed_pages = ['dashboard', 'schedule', 'exams', 'grades', 'courses', 'attendance', 'payments', 'events', 'profile', 'chat'];
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - Scratch E-School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <style>
        /* Dashboard Specific Styles */
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
            border-radius: 0.5rem 0.5rem 0 0 !important;
        }
        
        .bg-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%) !important;
        }
        
        .bg-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
        }
        
        .bg-info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;
        }
        
        .bg-secondary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }
        
        .btn {
            border-radius: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .btn-outline-primary {
            border-color: #667eea;
            color: #667eea;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
        }
        
        .btn-outline-success {
            border-color: #11998e;
            color: #11998e;
        }
        
        .btn-outline-success:hover {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border-color: transparent;
        }
        
        .btn-outline-warning {
            border-color: #f093fb;
            color: #f093fb;
        }
        
        .btn-outline-warning:hover {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border-color: transparent;
        }
        
        .btn-outline-info {
            border-color: #4facfe;
            color: #4facfe;
        }
        
        .btn-outline-info:hover {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-color: transparent;
        }
        
        .progress {
            height: 12px;
            border-radius: 20px;
            background: rgba(102, 126, 234, 0.1);
            overflow: hidden;
        }
        
        .progress-bar {
            border-radius: 20px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            position: relative;
        }
        
        .progress-bar.bg-primary {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%) !important;
        }
        
        .progress-bar.bg-success {
            background: linear-gradient(90deg, #11998e 0%, #38ef7d 100%) !important;
        }
        
        .progress-bar.bg-warning {
            background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%) !important;
        }
        
        .progress-bar.bg-info {
            background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%) !important;
        }
        
        .badge {
            border-radius: 20px;
            padding: 8px 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .list-group-item {
            transition: all 0.3s ease;
        }
        
        .list-group-item:hover {
            background-color: rgba(102, 126, 234, 0.05);
            transform: translateX(5px);
        }
        
        /* Stats Cards Animation */
        .card {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }
        
        /* Main Content Background */
        main {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        /* Enhanced Typography */
        h1, h2, h3, h4, h5, h6 {
            font-weight: 600;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        /* Floating Animation for Icons */
        .fa-lg {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-graduation-cap me-2"></i>
                Scratch E-School
            </a>
            <!-- Student Info in Header -->
            <div class="navbar-nav mx-auto">
                <span class="navbar-text text-white">
                    <i class="fas fa-user me-2"></i>
                    <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                    <span class="ms-3">|</span>
                    <span class="ms-3">ID: <?php echo htmlspecialchars($student['student_id']); ?></span>
                    <span class="ms-3">|</span>
                    <span class="ms-3">Classe: <?php echo htmlspecialchars($student['class_name']); ?></span>
                    <span class="ms-3">|</span>
                    <span class="ms-3">Session: <?php echo htmlspecialchars($student['session_name']); ?></span>
                </span>
            </div>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-cog me-1"></i>
                        Menu
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="?page=profile"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-5">
                    <!-- Navigation Menu -->
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'dashboard' ? 'active' : ''; ?>" href="?page=dashboard">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'schedule' ? 'active' : ''; ?>" href="?page=schedule">
                                <i class="fas fa-calendar-alt me-2"></i>
                                Emploi de temps
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'exams' ? 'active' : ''; ?>" href="?page=exams">
                                <i class="fas fa-file-alt me-2"></i>
                                Planning examen
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'grades' ? 'active' : ''; ?>" href="?page=grades">
                                <i class="fas fa-chart-line me-2"></i>
                                Notes et résultats
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'courses' ? 'active' : ''; ?>" href="?page=courses">
                                <i class="fas fa-book me-2"></i>
                                Cours
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'attendance' ? 'active' : ''; ?>" href="?page=attendance">
                                <i class="fas fa-clipboard-check me-2"></i>
                                Présence
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'payments' ? 'active' : ''; ?>" href="?page=payments">
                                <i class="fas fa-credit-card me-2"></i>
                                Paiements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'events' ? 'active' : ''; ?>" href="?page=events">
                                <i class="fas fa-calendar me-2"></i>
                                Événements
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $page == 'chat' ? 'active' : ''; ?>" href="?page=chat">
                                <i class="fas fa-comments me-2"></i>
                                Chat
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="pt-5">
                    <!-- Dashboard Header -->
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                        <div>
                            <h1 class="h2 mb-0">Student Dashboard</h1>
                            <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($student['first_name']); ?>!</p>
                        </div>
                        <div class="btn-toolbar mb-2 mb-md-0">
                            <div class="btn-group me-2">
                                <span class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php echo date('l, F j, Y'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Cards Row -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center p-4">
                                    <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-gradient rounded-circle mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-book text-white fa-lg"></i>
                                    </div>
                                    <h3 class="card-title h4 mb-1"><?php echo $total_courses ?? 5; ?></h3>
                                    <p class="card-text text-muted mb-0">Active Courses</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center p-4">
                                    <div class="d-inline-flex align-items-center justify-content-center bg-success bg-gradient rounded-circle mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-chart-line text-white fa-lg"></i>
                                    </div>
                                    <h3 class="card-title h4 mb-1"><?php echo $average_grade ?? '85%'; ?></h3>
                                    <p class="card-text text-muted mb-0">Average Grade</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center p-4">
                                    <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-gradient rounded-circle mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-calendar-check text-white fa-lg"></i>
                                    </div>
                                    <h3 class="card-title h4 mb-1"><?php echo $attendance_rate ?? '92%'; ?></h3>
                                    <p class="card-text text-muted mb-0">Attendance Rate</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body text-center p-4">
                                    <div class="d-inline-flex align-items-center justify-content-center bg-info bg-gradient rounded-circle mb-3" style="width: 60px; height: 60px;">
                                        <i class="fas fa-comments text-white fa-lg"></i>
                                    </div>
                                    <h3 class="card-title h4 mb-1"><?php echo $unread_messages ?? 3; ?></h3>
                                    <p class="card-text text-muted mb-0">New Messages</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content Row -->
                    <div class="row">
                        <!-- Today's Schedule -->
                        <div class="col-lg-8 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-primary text-white border-0">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-calendar-day me-2"></i>
                                        Today's Schedule
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">Mathematics</h6>
                                                <small class="text-muted">8:00 AM - 9:30 AM</small>
                                            </div>
                                            <span class="badge bg-primary rounded-pill">Room 101</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">Physics</h6>
                                                <small class="text-muted">10:00 AM - 11:30 AM</small>
                                            </div>
                                            <span class="badge bg-success rounded-pill">Lab 2</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">English Literature</h6>
                                                <small class="text-muted">1:00 PM - 2:30 PM</small>
                                            </div>
                                            <span class="badge bg-info rounded-pill">Room 205</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="col-lg-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-success text-white border-0">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-bolt me-2"></i>
                                        Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="?page=chat" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-comments me-2"></i>
                                            Chat with Teachers
                                        </a>
                                        <a href="?page=grades" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-chart-line me-2"></i>
                                            View Grades
                                        </a>
                                        <a href="?page=attendance" class="btn btn-outline-warning btn-sm">
                                            <i class="fas fa-clipboard-check me-2"></i>
                                            Check Attendance
                                        </a>
                                        <a href="?page=courses" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-book me-2"></i>
                                            Course Materials
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities Row -->
                    <div class="row">
                        <!-- Recent Grades -->
                        <div class="col-lg-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-warning text-white border-0">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-star me-2"></i>
                                        Recent Grades
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">Mathematics</h6>
                                                <small class="text-muted">Algebra Test</small>
                                            </div>
                                            <span class="badge bg-success">95%</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">Physics</h6>
                                                <small class="text-muted">Mechanics Quiz</small>
                                            </div>
                                            <span class="badge bg-primary">88%</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center border-0 py-3">
                                            <div>
                                                <h6 class="mb-1">English</h6>
                                                <small class="text-muted">Essay Assignment</small>
                                            </div>
                                            <span class="badge bg-warning">92%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Events -->
                        <div class="col-lg-6 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-info text-white border-0">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        Upcoming Events
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item border-0 py-3">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">Parent-Teacher Meeting</h6>
                                                <small class="text-muted">Tomorrow</small>
                                            </div>
                                            <p class="mb-1 text-muted">Annual review meeting</p>
                                        </div>
                                        <div class="list-group-item border-0 py-3">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">Science Fair</h6>
                                                <small class="text-muted">Next Week</small>
                                            </div>
                                            <p class="mb-1 text-muted">Project presentation day</p>
                                        </div>
                                        <div class="list-group-item border-0 py-3">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">Sports Day</h6>
                                                <small class="text-muted">2 weeks</small>
                                            </div>
                                            <p class="mb-1 text-muted">Annual sports competition</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Academic Progress Row -->
                    <div class="row">
                        <div class="col-12 mb-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-secondary text-white border-0">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-chart-bar me-2"></i>
                                        Academic Progress
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <div class="text-center">
                                                <h4 class="text-primary mb-1">Mathematics</h4>
                                                <div class="progress mb-2" style="height: 10px;">
                                                    <div class="progress-bar bg-primary" style="width: 95%"></div>
                                                </div>
                                                <small class="text-muted">95%</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <div class="text-center">
                                                <h4 class="text-success mb-1">Physics</h4>
                                                <div class="progress mb-2" style="height: 10px;">
                                                    <div class="progress-bar bg-success" style="width: 88%"></div>
                                                </div>
                                                <small class="text-muted">88%</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <div class="text-center">
                                                <h4 class="text-warning mb-1">English</h4>
                                                <div class="progress mb-2" style="height: 10px;">
                                                    <div class="progress-bar bg-warning" style="width: 92%"></div>
                                                </div>
                                                <small class="text-muted">92%</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <div class="text-center">
                                                <h4 class="text-info mb-1">History</h4>
                                                <div class="progress mb-2" style="height: 10px;">
                                                    <div class="progress-bar bg-info" style="width: 85%"></div>
                                                </div>
                                                <small class="text-muted">85%</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
