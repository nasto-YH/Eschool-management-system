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

// Fetch platform settings
$stmt = $pdo->query("SELECT primary_color, secondary_color, school_name, logo_url FROM platform_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
$primary_color = $settings['primary_color'] ?? '#667eea'; // Default if not found
$secondary_color = $settings['secondary_color'] ?? '#764ba2'; // Default if not found
$school_name = $settings['school_name'] ?? 'Scratch E-School'; // Default if not found
$logo_url = $settings['logo_url'] ?? '/assets/images/logo.png'; // Default if not found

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
    <title><?php echo htmlspecialchars($page_title); ?> - <?php echo htmlspecialchars($school_name); ?> Admin</title>
    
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
            padding: 0.6rem 1rem;
            border-radius: var(--border-radius-sm);
            margin: 0.1rem 0.5rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, transparent 0%, transparent 100%);
        }
        
        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.6s ease;
        }
        
        .sidebar .nav-link::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
            border-radius: var(--border-radius-sm);
        }
        
        .sidebar .nav-link:hover {
            color: white;
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.08) 100%);
        }
        
        .sidebar .nav-link:hover::before {
            left: 100%;
        }
        
        .sidebar .nav-link:hover::after {
            opacity: 1;
        }
        
        .sidebar .nav-link.active {
            color: white;
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            transform: translateX(5px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            border-left: 3px solid rgba(255,255,255,0.8);
        }
        
        .sidebar .nav-link.active::after {
            opacity: 1;
        }
        .sidebar .nav-link i {
            width: 18px; /* Slightly smaller icon size */
            margin-right: 8px; /* Reduced margin */
            text-align: center;
        }
        .sidebar .nav-item-header {
            color: rgba(255,255,255,0.6);
            font-size: 0.75rem;
            padding: 0.75rem 1rem 0.25rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            margin-top: 0.75rem;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-item-header::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 1rem;
            right: 1rem;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .sidebar .nav-item-header:hover {
            color: rgba(255,255,255,0.8);
            transform: translateX(3px);
        }
        
        .sidebar .nav-item-header:hover::before {
            transform: scaleX(1);
        }
        
        /* Sidebar logo and title hover effects */
        .logo-container {
            position: relative;
            display: inline-block;
        }
        
        .logo-container::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .logo-container:hover::before {
            width: 80px;
            height: 80px;
        }
        
        .sidebar-logo:hover {
            transform: scale(1.1) rotate(2deg);
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
        }
        
        .sidebar-logo-icon:hover {
            transform: scale(1.1) rotate(5deg);
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
        }
        
        .sidebar-title:hover {
            transform: scale(1.05);
            text-shadow: 0 2px 8px rgba(255,255,255,0.3);
        }
        
        .sidebar-subtitle:hover {
            transform: scale(1.1);
            color: rgba(255,255,255,0.8) !important;
        }

        .main-content {
            background-color: var(--background-light);
            min-height: 100vh;
            padding-top: 1rem; /* Adjust top padding */
        }

        .navbar {
            border-radius: var(--border-radius-card); /* Rounded corners for navbar */
            margin-top: 0.5rem; /* Margin from top */
            padding: 0.5rem 1rem; /* Smaller padding */
            background-color: var(--background-card) !important; /* Ensure white background */
        }
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            font-size: 1.25rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .navbar-brand::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.1), transparent);
            transition: left 0.6s ease;
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
            text-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        
        .navbar-brand:hover::before {
            left: 100%;
        }
        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-medium);
            border-radius: var(--border-radius-sm);
            animation: dropdownFadeIn 0.3s ease-out;
        }
        
        @keyframes dropdownFadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .nav-link.dropdown-toggle {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        
        .nav-link.dropdown-toggle::after {
            transition: transform 0.3s ease;
        }
        
        .nav-link.dropdown-toggle:hover {
            color: var(--primary-color) !important;
            transform: translateY(-1px);
        }
        
        .nav-link.dropdown-toggle:hover::after {
            transform: rotate(180deg);
        }
        .dropdown-item {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .dropdown-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
            opacity: 0.1;
            transition: left 0.5s ease;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, var(--background-light) 0%, rgba(13, 110, 253, 0.05) 100%);
            color: var(--primary-color);
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .dropdown-item:hover::before {
            left: 100%;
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
            background-color: rgb(<?php echo hex2rgb($primary_color); ?>);
            border-color: rgb(<?php echo hex2rgb($primary_color); ?>);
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
            border-color: rgb(<?php echo hex2rgb($primary_color); ?>);
            box-shadow: 0 0 0 0.25rem rgba(<?php echo hex2rgb($primary_color); ?>, 0.25);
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
        .swal2-cancel-button:hover {
            background-color: color-mix(in srgb, var(--secondary-color) 85%, black) !important;
            border-color: color-mix(in srgb, var(--secondary-color) 85%, black) !important;
            transform: translateY(-2px) !important;
        }
        
        /* Enhanced Mobile Sidebar Styles */
        .sidebar {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1040;
        }
        
        /* Mobile Sidebar Overlay and Animation */
        @media (max-width: 767.98px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: 280px;
                height: 100vh;
                transform: translateX(-100%);
                overflow-y: auto;
                overflow-x: hidden;
                box-shadow: 0 0 20px rgba(0,0,0,0.3);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            /* Sidebar overlay styles */
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(2px);
                z-index: 1039;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }
            
            .sidebar-overlay.show {
                opacity: 1;
                visibility: visible;
            }
            
            /* Ensure main content doesn't shift when sidebar opens */
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
            }
            
            /* Enhanced navbar toggler for mobile */
            .navbar-toggler {
                border: none;
                padding: 0.5rem;
                border-radius: 0.375rem;
                transition: all 0.2s ease;
                background-color: transparent;
            }
            
            .navbar-toggler:hover {
                background-color: rgba(0,0,0,0.1);
            }
            
            .navbar-toggler:focus {
                box-shadow: 0 0 0 0.25rem rgba(0,0,0,0.1);
            }
            
            /* Sidebar close button styling */
            .sidebar-close-btn {
                position: absolute;
                top: 1rem;
                right: 1rem;
                background: rgba(255,255,255,0.2);
                border: none;
                color: white;
                border-radius: 50%;
                width: 2.5rem;
                height: 2.5rem;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.2s ease;
                z-index: 1050;
            }
            
            .sidebar-close-btn:hover {
                background: rgba(255,255,255,0.3);
                transform: scale(1.1);
            }
            
            .sidebar-close-btn:focus {
                outline: none;
                box-shadow: 0 0 0 0.25rem rgba(255,255,255,0.3);
            }
            
            /* Prevent body scroll when sidebar is open */
            body.sidebar-open {
                overflow: hidden;
            }
            
            /* Ensure sidebar content is properly positioned */
            .sidebar .position-sticky {
                position: relative;
                padding-top: 4rem;
            }
        }
        
        /* Tablet and Desktop Sidebar */
        @media (min-width: 768px) {
            .sidebar {
                position: sticky;
                top: 0;
                transform: none !important;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
            
            .sidebar-close-btn {
                display: none !important;
            }
            
            .sidebar .position-sticky {
                padding-top: 1rem;
            }
        }

        /* Enhanced dropdown styling */
        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-medium);
            border-radius: var(--border-radius-sm);
            animation: dropdownFadeIn 0.3s ease-out;
        }
        
        .dropdown-item {
            padding: 0.75rem 1.25rem;
            color: var(--text-dark);
            transition: all 0.2s ease;
            border-radius: 0.375rem;
            margin: 0.25rem 0.5rem;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, var(--background-light) 0%, rgba(102, 126, 234, 0.05) 100%);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .dropdown-divider {
            margin: 0.5rem 0.75rem;
            border-color: var(--border-color);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Overlay for Mobile -->
            <div class="sidebar-overlay"></div>
            
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <!-- Mobile Close Button -->
                    <button type="button" class="sidebar-close-btn d-md-none" aria-label="Close sidebar">
                        <i class="fas fa-times"></i>
                    </button>
                    
                    <div class="text-center mb-4">
                        <div class="mb-2 logo-container">
                            <img src="<?php echo htmlspecialchars($logo_url); ?>" 
                                 alt="<?php echo htmlspecialchars($school_name); ?>" 
                                 class="img-fluid sidebar-logo" 
                                 style="max-height: 50px; max-width: 150px; object-fit: contain; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                            <i class="fas fa-graduation-cap me-2 sidebar-logo-icon" style="display: none; font-size: 2rem; color: white; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);"></i>
                        </div>
                        <h4 class="text-white mb-0 sidebar-title" style="transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
                            <?php echo htmlspecialchars($school_name); ?>
                        </h4>
                        <small class="text-white-50 sidebar-subtitle" style="transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);">Admin Panel</small>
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
                        
                        
                        <button class="navbar-toggler d-md-none" type="button" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        
                        <!-- User Profile Dropdown Menu -->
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
                
