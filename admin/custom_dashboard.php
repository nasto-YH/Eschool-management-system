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
        /* Mobile-First Responsive Design */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: fixed;
            top: 0;
            left: -100%;
            width: 280px;
            z-index: 1050;
            transition: left 0.3s ease;
            overflow-y: auto;
        }
        
        .sidebar.show {
            left: 0;
        }
        
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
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
            margin-left: 0;
            transition: margin-left 0.3s ease;
        }
        
        .sidebar-close-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .sidebar-close-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .mobile-nav-toggle {
            display: block;
            background: #667eea;
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
        
        .mobile-nav-toggle:hover {
            background: #5a6fd8;
        }
        
        /* Desktop Styles */
        @media (min-width: 768px) {
            .sidebar {
                position: static;
                left: 0;
                width: auto;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-nav-toggle,
            .sidebar-close-btn,
            .sidebar-overlay {
                display: none !important;
            }
            
            .sidebar .nav-link {
                font-size: 0.9rem;
            }
        }
        
        /* Enhanced Card Styling */
        .nav-card {
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .nav-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .nav-card .card-body {
            padding: 1.5rem;
        }
        
        .nav-card i {
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .nav-card .card-title {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        
        .nav-card .badge {
            font-size: 0.75rem;
            padding: 0.5rem 0.75rem;
        }
        
        /* Responsive Typography */
        @media (max-width: 767.98px) {
            .nav-card .card-body {
                padding: 1rem;
            }
            
            .nav-card i {
                font-size: 1.5rem !important;
                margin-bottom: 0.75rem;
            }
            
            .nav-card .card-title {
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }
        }
        
        /* Enhanced Alert Styling */
        .alert-info {
            background: linear-gradient(135deg, #d1ecf1, #bee5eb);
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        
        /* Responsive Spacing */
        .p-4 {
            padding: 1.5rem !important;
        }
        
        @media (max-width: 767.98px) {
            .p-4 {
                padding: 1rem !important;
            }
        }
        
        /* Enhanced Welcome Section */
        .welcome-section h2 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 767.98px) {
            .welcome-section h2 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
<!-- Mobile Navigation Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 sidebar" id="sidebar">
            <button class="sidebar-close-btn d-md-none" id="sidebarCloseBtn">
                <i class="fas fa-times"></i>
            </button>
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white mb-0">
                        <i class="fas fa-user me-2"></i>
                        <span class="d-none d-sm-inline">Custom Dashboard</span>
                        <span class="d-sm-none">Dashboard</span>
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
        <main class="col-md-9 ms-sm-auto col-lg-10 main-content">
            <div class="p-4">
                <!-- Mobile Navigation Toggle -->
                <button class="mobile-nav-toggle d-md-none" id="mobileNavToggle">
                    <i class="fas fa-bars me-2"></i>
                    <span class="d-none d-sm-inline">Menu</span>
                    <span class="d-sm-none">Menu</span>
                </button>
                
                <div class="welcome-section">
                    <h2 class="mb-4">
                        <i class="fas fa-hand-wave me-2 text-primary"></i>
                        Welcome, <?= htmlspecialchars($_SESSION['first_name']) ?>!
                    </h2>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <span class="d-none d-sm-inline">Here you can access all the pages and features assigned to your role.</span>
                        <span class="d-sm-none">Access your assigned pages and features.</span>
                    </div>
                </div>
                
                <div class="row g-3 g-md-4">
                    <?php foreach ($all_nav_links as $file => [$label, $icon]):
                        if (!in_array($file, $nav_links)) continue;
                    ?>
                    <div class="col-6 col-sm-6 col-md-4 col-lg-3 mb-3 mb-md-4">
                        <a href="<?= htmlspecialchars($file) ?>" class="card nav-card h-100 text-decoration-none text-dark">
                            <div class="card-body text-center">
                                <i class="<?= $icon ?> fa-2x mb-3"></i>
                                <h5 class="card-title mb-2">
                                    <span class="d-none d-sm-inline"><?= htmlspecialchars($label) ?></span>
                                    <span class="d-sm-none"><?= htmlspecialchars(strlen($label) > 8 ? substr($label, 0, 8) . '...' : $label) ?></span>
                                </h5>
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
<script>
// Mobile Navigation Toggle
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mobileNavToggle = document.getElementById('mobileNavToggle');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    
    function openSidebar() {
        sidebar.classList.add('show');
        sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        sidebar.classList.remove('show');
        sidebarOverlay.classList.remove('show');
        document.body.style.overflow = '';
    }
    
    mobileNavToggle.addEventListener('click', openSidebar);
    sidebarCloseBtn.addEventListener('click', closeSidebar);
    sidebarOverlay.addEventListener('click', closeSidebar);
    
    // Close sidebar on window resize if switching to desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) {
            closeSidebar();
        }
    });
    
    // Close sidebar when clicking on a nav link on mobile
    const navLinks = sidebar.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                closeSidebar();
            }
        });
    });
});
</script>
</body>
</html> 