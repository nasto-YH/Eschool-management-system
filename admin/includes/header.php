<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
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
$user_role_names = array_column($user_roles, 'name');
$user_role_ids = array_column($user_roles, 'id');

// Get user info
$stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

$page_title = isset($page_title) ? $page_title : 'Admin Dashboard';

// Fetch primary and secondary colors from platform settings
$stmt = $pdo->query("SELECT primary_color, secondary_color FROM platform_settings WHERE id = 1");
$colors = $stmt->fetch(PDO::FETCH_ASSOC);
$primary_color = $colors['primary_color'] ?? '#667eea'; // Default if not found
$secondary_color = $colors['secondary_color'] ?? '#764ba2'; // Default if not found

// Dynamically get allowed nav links for this user
$nav_links = [];
if (!empty($user_role_ids)) {
    $in = str_repeat('?,', count($user_role_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN ($in)");
    $stmt->execute($user_role_ids);
    $nav_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Categorized nav links with titles
$all_nav_links_categorized = [
    'main' => [
        'title' => 'Main Navigation',
        'links' => [
            'index.php' => ['Dashboard', 'fas fa-tachometer-alt'],
        ]
    ],
    'academic_management' => [
        'title' => 'Academic Management',
        'links' => [
            'academic_sessions.php' => ['Academic Sessions', 'fas fa-calendar-alt'],
            'academic_subsessions.php' => ['Academic Sub Sessions', 'fas fa-calendar-check'],
            'classes.php' => ['Classes', 'fas fa-chalkboard'],
            'salles.php' => ['Salles', 'fas fa-door-open'],
            'subjects.php' => ['Subjects', 'fas fa-book'],
            'schedules.php' => ['Schedules', 'fas fa-clock'],
        ]
    ],
    'people' => [
        'title' => 'People Management',
        'links' => [
            'teachers.php' => ['Teachers', 'fas fa-user-tie'],
            'students.php' => ['Students', 'fas fa-user-graduate'],
            'parents.php' => ['Parents', 'fas fa-user-friends'],
            'users.php' => ['Users', 'fas fa-users'],
            'roles.php' => ['Roles', 'fas fa-user-tag'], // This might be for user role assignments based on previous discussions
        ]
    ],
    'assessment_and_finance' => [
        'title' => 'Assessment & Finance',
        'links' => [
            'exams.php' => ['Exams', 'fas fa-file-alt'],
            'grades.php' => ['Grades', 'fas fa-chart-line'],
            'attendance.php' => ['Attendance', 'fas fa-clipboard-check'],
            'payments.php' => ['Payments', 'fas fa-credit-card'],
        ]
    ],
    'platform' => [
        'title' => 'Platform Settings',
        'links' => [
            'events.php' => ['Events', 'fas fa-calendar'],
            'tickets.php' => ['Tickets', 'fas fa-ticket-alt'],
            'settings.php' => ['Settings', 'fas fa-cog'],
            'profile.php' => ['Profile', 'fas fa-user'],
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Admin</title>
    
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: <?php echo htmlspecialchars($primary_color); ?>;
            --secondary-color: <?php echo htmlspecialchars($secondary_color); ?>;
            --accent-color: #0d6efd; /* A consistent accent blue, often used for links/active states */
            --background-light: #f8f9fa;
            --background-card: #ffffff;
            --text-dark: #343a40;
            --text-muted: #6c757d;
            --border-color: #e9ecef;
            --shadow-light: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            --shadow-medium: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            --border-radius-card: 0.75rem;
            --border-radius-sm: 0.375rem;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--background-light);
            color: var(--text-dark);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--background-light);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--secondary-color);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-color);
        }

        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            padding-top: 2rem;
            box-shadow: var(--shadow-medium);
            position: sticky;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1000;
            overflow-x: hidden;
            overflow-y: auto; /* Enable scroll for sidebar content */
            transition: all 0.3s ease;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 0.6rem 1rem; /* Slightly smaller padding */
            border-radius: var(--border-radius-sm);
            margin: 0.1rem 0.5rem; /* Reduced margin */
            transition: all 0.3s ease;
            font-size: 0.9rem; /* Smaller font size */
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.15); /* Slightly more prominent hover */
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            width: 18px; /* Slightly smaller icon size */
            margin-right: 8px; /* Reduced margin */
            text-align: center;
        }
        .sidebar .nav-item-header {
            color: rgba(255,255,255,0.6);
            font-size: 0.75rem; /* Smaller font for headers */
            padding: 0.75rem 1rem 0.25rem; /* Adjusted padding */
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            margin-top: 0.75rem;
        }

        .main-content {
            background-color: var(--background-light);
            min-height: 100vh;
            padding-top: 1rem; /* Adjust top padding */
        }

        .navbar {
            border-radius: var(--border-radius-card); /* Rounded corners for navbar */
            margin-top: 1rem; /* Margin from top */
            margin-left: 1rem; /* Margin from sidebar */
            margin-right: 1rem;
            padding: 0.5rem 1rem; /* Smaller padding */
            background-color: var(--background-card) !important; /* Ensure white background */
        }
        .navbar-brand {
            font-weight: 700; /* Bolder */
            color: var(--primary-color) !important; /* Use primary color */
            font-size: 1.25rem; /* Slightly larger */
        }
        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-medium);
            border-radius: var(--border-radius-sm);
        }
        .dropdown-item {
            padding: 0.5rem 1rem; /* Smaller padding */
            font-size: 0.9rem; /* Smaller font */
        }
        .dropdown-item:hover {
            background-color: var(--background-light);
            color: var(--primary-color);
        }
        .dropdown-item i {
            width: 18px;
            margin-right: 8px;
            text-align: center;
        }

        .card {
            border: none;
            box-shadow: var(--shadow-light);
            border-radius: var(--border-radius-card);
            margin-bottom: 1.5rem; /* Consistent bottom margin */
            background-color: var(--background-card);
        }
        .card-header {
            background-color: var(--background-card);
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            padding: 0.75rem 1.25rem; /* Smaller padding */
            font-size: 1rem; /* Smaller font size */
            color: var(--text-dark);
            border-top-left-radius: var(--border-radius-card); /* Apply radius to top */
            border-top-right-radius: var(--border-radius-card);
        }
        .card-body {
            padding: 1.25rem; /* Slightly smaller padding */
        }

        .btn {
            border-radius: var(--border-radius-sm);
            font-size: 0.9rem; /* Smaller font size for buttons */
            padding: 0.5rem 1rem; /* Smaller padding for buttons */
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background-color: <?php echo hex2rgb($primary_color, 0.9); ?>; /* Darken on hover */
            border-color: <?php echo hex2rgb($primary_color, 0.9); ?>;
        }
        .btn-secondary {
            background-color: var(--text-muted);
            border-color: var(--text-muted);
        }
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        .table {
            font-size: 0.9rem; /* Smaller font for table content */
        }
        .table thead th {
            background-color: transparent; /* Remove background from table header */
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            color: var(--text-dark);
            padding: 0.75rem 1rem; /* Smaller padding for table headers */
            font-size: 0.9rem; /* Smaller font for table headers */
        }
        .table tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02); /* More subtle stripe */
        }
        .table td {
            padding: 0.6rem 1rem; /* Smaller padding for table cells */
            vertical-align: middle;
        }

        .badge {
            font-size: 0.7rem; /* Smaller badge font */
            padding: 0.3em 0.6em; /* Smaller badge padding */
            border-radius: var(--border-radius-sm);
        }

        .stats-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-radius: var(--border-radius-card);
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-medium);
        }
        .stats-card .card-body {
            padding: 1rem 1.25rem; /* Reduced padding */
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .stats-card h3 {
            font-size: 1.75rem; /* Smaller font size */
            font-weight: 600;
            margin-bottom: 0.25rem; /* Reduced margin */
        }
        .stats-card p {
            font-size: 0.85rem; /* Smaller paragraph font */
            margin-bottom: 0;
            opacity: 0.8;
        }
        .stats-card i {
            font-size: 2.25rem; /* Smaller icon size */
            opacity: 0.5;
        }

        .form-control {
            border-radius: var(--border-radius-sm);
            padding: 0.5rem 0.75rem; /* Smaller padding */
            font-size: 0.9rem; /* Smaller font size */
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.075);
            border-color: var(--border-color);
        }
        .form-control:focus {
            border-color: <?php echo hex2rgb($primary_color, 0.5); ?>;
            box-shadow: 0 0 0 0.25rem <?php echo hex2rgb($primary_color, 0.25); ?>;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -250px; /* Hide sidebar by default on small screens */
                width: 250px;
                transform: translateX(0);
                z-index: 1040; /* Above navbar */
            }
            .sidebar.collapse.show {
                transform: translateX(250px); /* Show sidebar */
            }
            .main-content {
                margin-left: 0;
                padding-left: 1rem;
                padding-right: 1rem;
            }
            .navbar {
                margin-left: 0.5rem;
                margin-right: 0.5rem;
            }
            .stats-card .card-body {
                flex-direction: column;
                align-items: flex-start;
            }
            .stats-card i {
                margin-top: 0.5rem;
                margin-bottom: 0.5rem;
            }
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
                            <i class="fas fa-graduation-cap me-2"></i>
                            Scratch E-School
                        </h4>
                        <small class="text-white-50">Admin Panel</small>
                    </div>
                    <ul class="nav flex-column">
                        <?php 
                        $current_page = basename($_SERVER['PHP_SELF']);
                        foreach ($all_nav_links_categorized as $category): ?>
                            <li class="nav-item-header"><?php echo htmlspecialchars($category['title']); ?></li>
                            <?php foreach ($category['links'] as $file => [$label, $icon]):
                                if (!in_array($file, $nav_links)) continue;
                            ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $current_page == $file ? 'active' : ''; ?>" 
                                   href="<?php echo $file; ?>" 
                                   title="<?php echo htmlspecialchars($label); ?>">
                                    <i class="<?php echo $icon; ?>"></i>
                                    <?php echo htmlspecialchars($label); ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>

                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item-header">Admin Tools</li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $current_page == 'role_management.php' ? 'active' : ''; ?>" 
                               href="role_management.php" 
                               title="Role Management">
                                <i class="fas fa-users-cog"></i>
                                Role Management
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>
            
            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top navbar -->
                <nav class="navbar navbar-expand-lg navbar-light shadow-sm mb-4">
                    <div class="container-fluid">
                        <button class="navbar-toggler d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target=".sidebar" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        
                        <div class="navbar-nav ms-auto">
                            <div class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle me-1"></i>
                                    <?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </nav>
                