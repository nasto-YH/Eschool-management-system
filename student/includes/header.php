<?php
// Get platform settings for dynamic colors
$stmt = $pdo->prepare('SELECT * FROM platform_settings WHERE id = 1');
$stmt->execute();
$platform_settings = $stmt->fetch(PDO::FETCH_ASSOC);

$primary_color = $platform_settings['primary_color'] ?? '#667eea';
$secondary_color = $platform_settings['secondary_color'] ?? '#764ba2';

// Helper function to interpolate between two hex colors
function interpolateColor($color1_hex, $color2_hex, $factor) {
    $color1_hex = ltrim($color1_hex, '#');
    $color2_hex = ltrim($color2_hex, '#');

    $r1 = hexdec(substr($color1_hex, 0, 2));
    $g1 = hexdec(substr($color1_hex, 2, 2));
    $b1 = hexdec(substr($color1_hex, 4, 2));

    $r2 = hexdec(substr($color2_hex, 0, 2));
    $g2 = hexdec(substr($color2_hex, 2, 2));
    $b2 = hexdec(substr($color2_hex, 4, 2));

    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);

    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Generate card gradients
$card_gradients = [];
$num_cards = 4;
for ($i = 0; $i < $num_cards; $i++) {
    $start_factor = $i / ($num_cards - 1);
    $end_factor = ($i + 1) / $num_cards;
    
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    $card_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
}

// Generate header gradients
$header_gradients = [];
for ($i = 0; $i < 3; $i++) {
    $factor = $i / 2;
    $grad_color = interpolateColor($primary_color, $secondary_color, $factor);
    $header_gradients[] = "linear-gradient(135deg, {$grad_color} 0%, " . interpolateColor($grad_color, '#ffffff', 0.3) . " 100%)";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Student Portal'); ?> - <?php echo htmlspecialchars($platform_settings['school_name'] ?? 'Scratch E-School'); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: <?php echo $primary_color; ?>;
            --secondary-color: <?php echo $secondary_color; ?>;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 20px 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            width: 100%;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .logo-icon i {
            font-size: 20px;
            color: white;
        }

        .school-info {
            text-align: center;
        }

        .school-name {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }

        .student-role {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        /* Navigation Links */
        .sidebar .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 14px 20px;
            border-radius: 6px;
            margin: 4px 16px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid transparent;
            background: rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.12);
            border-color: rgba(255,255,255,0.2);
            color: white;
            transform: translateX(4px);
        }

        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.15);
            border-left: 3px solid white;
            color: white;
            font-weight: 600;
        }

        .sidebar .nav-link i {
            width: 24px;
            margin-right: 12px;
            font-size: 16px;
            transition: transform 0.3s ease;
        }

        .sidebar .nav-link:hover i {
            transform: scale(1.1);
        }

        .sidebar .nav-link span {
            font-size: 14px;
            font-weight: 500;
        }

        /* Section Headers */
        .sidebar-heading {
            color: rgba(255,255,255,0.7);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 20px 16px 8px 16px;
            padding: 0;
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        /* Top Header */
        .top-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            position: relative;
        }

        .top-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-left h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: #2c3e50;
            letter-spacing: -0.5px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 8px;
            font-size: 13px;
            border: 1px solid #e9ecef;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #6c757d;
        }

        .info-item strong {
            color: #2c3e50;
            font-weight: 600;
        }

        .logout-btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: 2px solid #dc3545;
            color: #dc3545;
            background: transparent;
        }

        .logout-btn:hover {
            background: #dc3545;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
            text-decoration: none;
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-header-modern {
            background: transparent;
            border-bottom: 1px solid #e9ecef;
            padding: 20px 25px;
            border-radius: 0;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-left i {
            font-size: 20px;
            color: var(--primary-color);
        }

        .header-left h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body-modern {
            padding: 25px;
        }

        /* Stats Cards */
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: none;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--card-gradient);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        /* Mini stats cards for profile page */
        .stats-card.mini {
            padding: 1rem;
            min-height: auto;
            height: auto;
        }

        .stats-card.mini .stats-icon.mini {
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
        }

        .stats-card.mini .stats-number.mini {
            font-size: 1rem;
            font-weight: 600;
        }

        .stats-card.mini .stats-label.mini {
            font-size: 0.8rem;
        }

        /* Mini stats for payment page */
        .mini-stat {
            padding: 0.5rem;
        }

        .mini-stat-number {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--bs-dark);
        }

        .mini-stat-label {
            font-size: 0.8rem;
            color: var(--bs-secondary);
            margin-top: 0.25rem;
        }

        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            background: var(--card-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stats-icon i {
            font-size: 20px;
            color: white;
        }

        .stats-content {
            position: relative;
            z-index: 1;
        }

        .stats-number {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stats-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .stats-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: #28a745;
            font-weight: 500;
        }

        .stats-trend i {
            font-size: 10px;
        }

        /* Buttons */
        .btn-modern {
            background: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .btn-modern:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            text-decoration: none;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: none;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            text-decoration: none;
        }

        .action-btn.primary {
            background: var(--primary-color);
            color: white;
        }

        .action-btn.success {
            background: #28a745;
            color: white;
        }

        .action-btn.warning {
            background: #ffc107;
            color: #212529;
        }

        .action-btn.info {
            background: #17a2b8;
            color: white;
        }

        /* Tables */
        .exam-schedules-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .exam-schedules-table th {
            background: #f8f9fa;
            color: #495057;
            font-weight: 600;
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
            font-size: 14px;
        }

        .exam-schedules-table td {
            padding: 15px;
            border-bottom: 1px solid #f1f3f4;
            font-size: 14px;
        }

        .exam-schedules-table tr:hover {
            background-color: #f8f9fa;
        }

        .exam-action-btn {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.3s ease;
        }

        .exam-action-btn:hover {
            transform: translateY(-1px);
            text-decoration: none;
        }

        .exam-action-btn.primary {
            background: var(--primary-color);
            color: white;
        }

        .exam-action-btn.success {
            background: #28a745;
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h4 {
            margin-bottom: 10px;
            color: #495057;
        }

        .empty-state p {
            margin-bottom: 20px;
            font-size: 14px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1050;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .top-header {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .header-left {
                width: 100%;
                justify-content: space-between;
            }

            .header-left h1 {
                font-size: 22px;
            }

            .header-right {
                width: 100%;
                justify-content: space-between;
            }

            .student-info {
                padding: 6px 12px;
                gap: 15px;
                flex-wrap: wrap;
            }

            .info-item {
                font-size: 11px;
                gap: 4px;
            }

            .logout-btn {
                padding: 6px 12px;
                font-size: 11px;
            }

            .stats-card {
                margin-bottom: 20px;
            }

            .stats-number {
                font-size: 24px;
            }
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Mobile Sidebar Toggle */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            color: #333;
            font-size: 20px;
            padding: 10px;
        }

        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }
        }

        /* Enhanced Schedule Items */
        .schedule-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }

        .schedule-item:hover {
            transform: translateX(5px);
            background: #e9ecef;
        }

        .time-slot {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 140px;
            color: #6c757d;
            font-weight: 500;
            font-size: 14px;
        }

        .time-slot i {
            color: var(--primary-color);
        }

        .lesson-info {
            flex: 1;
            margin-left: 20px;
        }

        .lesson-info h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
        }

        .lesson-info p {
            margin: 0;
            font-size: 14px;
            color: #6c757d;
        }

        .lesson-status {
            display: flex;
            align-items: center;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.upcoming {
            background: #e3f2fd;
            color: #1976d2;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            text-decoration: none;
        }

        .action-btn i {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        /* Messages List */
        .messages-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .message-item {
            padding: 15px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .message-item:last-child {
            border-bottom: none;
        }

        .message-content {
            width: 100%;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .message-header strong {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }

        .message-time {
            font-size: 12px;
            color: #6c757d;
            font-weight: 500;
        }

        .message-content p {
            margin: 0;
            font-size: 13px;
            color: #6c757d;
            line-height: 1.4;
        }

        /* Enhanced Stats Cards */
        .stats-card {
            background: white;
            border-radius: 6px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            height: 140px;
            display: flex;
            align-items: center;
        }

        .stats-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--card-gradient);
        }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            background: var(--card-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            flex-shrink: 0;
        }

        .stats-icon i {
            font-size: 24px;
            color: white;
        }

        .stats-content {
            flex: 1;
        }

        .stats-number {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
            line-height: 1;
        }

        .stats-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .stats-trend {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #28a745;
            font-weight: 500;
        }

        .stats-trend i {
            margin-right: 0px !important;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="school-info">
                    <div class="school-name"><?php echo htmlspecialchars($platform_settings['school_name'] ?? 'Scratch E-School'); ?></div>
                    <div class="student-role">Student Portal</div>
                </div>
            </div>
        </div>

        <div class="position-sticky">
            <ul class="nav flex-column">
                <!-- Dashboard -->
                <li class="nav-item">
                    <h6 class="sidebar-heading">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Overview
                    </h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'dashboard' ? 'active' : ''; ?>" href="index.php?page=dashboard">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- Academic -->
                <li class="nav-item">
                    <h6 class="sidebar-heading">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Academic
                    </h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'schedule' ? 'active' : ''; ?>" href="index.php?page=schedule">
                        <i class="fas fa-clock"></i>
                        <span>Schedule</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'exams' ? 'active' : ''; ?>" href="index.php?page=exams">
                        <i class="fas fa-file-alt"></i>
                        <span>Exams</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'grades' ? 'active' : ''; ?>" href="index.php?page=grades">
                        <i class="fas fa-chart-line"></i>
                        <span>Grades</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'attendance' ? 'active' : ''; ?>" href="index.php?page=attendance">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Attendance</span>
                    </a>
                </li>

                <!-- Resources -->
                <li class="nav-item">
                    <h6 class="sidebar-heading">
                        <i class="fas fa-folder-open me-2"></i>
                        Resources
                    </h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'courses' ? 'active' : ''; ?>" href="index.php?page=courses">
                        <i class="fas fa-book"></i>
                        <span>Course Materials</span>
                    </a>
                </li>

                <!-- Communication -->
                <li class="nav-item">
                    <h6 class="sidebar-heading">
                        <i class="fas fa-comments me-2"></i>
                        Communication
                    </h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'chat' ? 'active' : ''; ?>" href="index.php?page=chat">
                        <i class="fas fa-comments"></i>
                        <span>Chat</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'events' ? 'active' : ''; ?>" href="index.php?page=events">
                        <i class="fas fa-calendar-alt"></i>
                        <span>School Events</span>
                    </a>
                </li>

                <!-- Account -->
                <li class="nav-item">
                    <h6 class="sidebar-heading">
                        <i class="fas fa-user me-2"></i>
                        Account
                    </h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'profile' ? 'active' : ''; ?>" href="index.php?page=profile">
                        <i class="fas fa-user-circle"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $active_page == 'payments' ? 'active' : ''; ?>" href="index.php?page=payments">
                        <i class="fas fa-credit-card"></i>
                        <span>Payments</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="header-left">
                <button class="sidebar-toggle d-md-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h1><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?></h1>
            </div>
            <div class="header-right">
                <div class="student-info">
                    <div class="info-item"><strong>ID:</strong> <?php echo htmlspecialchars($student['student_id'] ?? 'N/A'); ?></div>
                    <div class="info-item"><strong>Class:</strong> <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></div>
                    <div class="info-item"><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                </div>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>

        <!-- Page Content -->
        <div class="container-fluid p-4"> 