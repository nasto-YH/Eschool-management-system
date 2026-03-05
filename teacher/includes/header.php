<?php
require_once '../config/database.php';

// Get database connection
$pdo = getConnection();

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user has teacher role
$user_id = $_SESSION['user_id'];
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

// Get teacher infoattendance.php
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

// Get platform settings (school name, logo, etc.)
$stmt = $pdo->prepare("SELECT * FROM platform_settings WHERE id = 1");
$stmt->execute();
$platform_settings = $stmt->fetch();

// Set default values if no settings found
if (!$platform_settings) {
    $platform_settings = [
        'school_name' => 'Scratch E-School',
        'school_tagline' => 'Excellence in Education',
        'logo_url' => '/assets/images/logo.png'
    ];
}

$page_title = isset($page_title) ? $page_title : 'Teacher Dashboard';
$active_page = isset($active_page) ? $active_page : basename($_SERVER['PHP_SELF'], '.php');

// Color interpolation function
function interpolateColor($color1, $color2, $factor) {
    // Remove # if present
    $color1 = ltrim($color1, '#');
    $color2 = ltrim($color2, '#');
    
    // Convert hex to RGB
    $r1 = hexdec(substr($color1, 0, 2));
    $g1 = hexdec(substr($color1, 2, 2));
    $b1 = hexdec(substr($color1, 4, 2));
    
    $r2 = hexdec(substr($color2, 0, 2));
    $g2 = hexdec(substr($color2, 2, 2));
    $b2 = hexdec(substr($color2, 4, 2));
    
    // Interpolate
    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Generate card gradients
$primary_color = $platform_settings['primary_color'] ?? '#007bff';
$secondary_color = $platform_settings['secondary_color'] ?? '#6c757d';

$card_gradients = [];
$num_cards = 4;
for ($i = 0; $i < $num_cards; $i++) {
    // Calculate interpolation factors for the start and end of each card's gradient
    $start_factor = $i / ($num_cards - 1); // 0, 1/3, 2/3, 1
    $end_factor = ($i + 1) / $num_cards; // 1/4, 2/4, 3/4, 1
    
    // Interpolate colors
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    // Create linear gradient string for the current card
    $card_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - <?php echo htmlspecialchars($platform_settings['school_name'] ?? 'Scratch E-School'); ?> Teacher</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
                 /* Small Header Styles */
         .small-header {
             background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#2c3e50'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#34495e'; ?> 100%);
             padding: 15px 20px;
             border-bottom: 1px solid rgba(255,255,255,0.1);
             color: white;
         }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
            color: white;
        }
        
        .header-info {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
        }
        
        .current-date {
            font-weight: 500;
        }

                 /* Classic Sidebar Design */
         .sidebar {
             min-height: 100vh;
             background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#2c3e50'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#34495e'; ?> 100%);
             box-shadow: 4px 0 15px rgba(0,0,0,0.1);
             position: relative;
             border-right: 1px solid rgba(255,255,255,0.1);
         }
        
        .sidebar .position-sticky {
        
            position: relative;
            z-index: 1;
            padding-bottom: 20px;
        }
        
        /* Classic Teacher Profile Section */
        .teacher-profile {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 20px 16px;
            margin: 20px 16px;
            border: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        
                 .teacher-avatar {
             width: 60px;
             height: 60px;
             border-radius: 50%;
             background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>);
             display: flex;
             align-items: center;
             justify-content: center;
             margin: 0 auto 15px;
             font-size: 24px;
             color: white;
             box-shadow: 0 4px 15px <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>40;
             border: 2px solid rgba(255,255,255,0.3);
             transition: transform 0.3s ease;
         }
        
        .teacher-avatar:hover {
            transform: scale(1.05);
        }
        
        .teacher-name {
            font-size: 18px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }
        
        .teacher-role {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }
        
        /* Classic Navigation Links */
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
        
                 /* Simple Sidebar Header with Logo */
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
             background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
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
             line-height: 1.2;
             text-align: center;
         }
        
        /* Classic Section Headers */
        .sidebar-heading {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            margin: 25px 16px 8px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.08);
            border-radius: 4px;
            border-left: 3px solid rgba(255,255,255,0.5);
        }

        /* Main Content */
        .main-content {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            position: relative;
            margin-left: 0;
        }
        
        /* Ensure sidebar and main content are side by side */
        .container-fluid {
            padding-left: 0;
            padding-right: 0;
        }
        
        .row {
            margin-left: 0;
            margin-right: 0;
        }
        
        /* Sidebar positioning */
        .sidebar {
        
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            width: 280px;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
                 /* Sidebar scrollbar styling - Hidden */
         .sidebar::-webkit-scrollbar {
             width: 0px;
             display: none;
         }
         
         .sidebar::-webkit-scrollbar-track {
             display: none;
         }
         
         .sidebar::-webkit-scrollbar-thumb {
             display: none;
         }
         
         .sidebar::-webkit-scrollbar-thumb:hover {
             display: none;
         }
         
         /* Hide scrollbar for Firefox */
         .sidebar {
             scrollbar-width: none;
             -ms-overflow-style: none;
         }
        
        /* Main content positioning */
        .main-content {
            margin-left: 280px;
            width: calc(100% - 280px);
            padding: 20px;
        }
        
                 /* Sidebar toggle functionality */
         .sidebar.collapsed {
             left: -280px;
         }
         
         .main-content.expanded {
             margin-left: 0;
             width: 100%;
         }
         
         /* Responsive adjustments */
         @media (max-width: 768px) {
             .sidebar {
                 position: fixed;
                 top: 0;
                 left: -100%;
                 width: 280px;
                 height: 100vh;
                 z-index: 1050;
                 transition: left 0.3s ease;
                 overflow-y: scroll;
                 overflow-x: hidden;
                 -webkit-overflow-scrolling: touch;
             }
             
             .sidebar.show {
                 left: 0;
             }
             
             .sidebar .position-sticky {
                 position: relative;
                 min-height: 100vh;
                 padding-bottom: 100px;
             }
             
             .main-content {
                 margin-left: 0;
                 width: 100%;
             }
         }
        

        
        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }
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
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        .bg-gradient-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        }
        .btn {
            border-radius: 0.375rem;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-1px);
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75em;
        }
        .progress {
            border-radius: 10px;
            background-color: #e9ecef;
        }
        .progress-bar {
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        .alert {
            border: none;
            border-radius: 0.5rem;
        }
        .btn-group .btn {
            border-radius: 0.375rem;
            margin: 0 2px;
        }
        .btn-group .btn:first-child {
            border-top-left-radius: 0.375rem;
            border-bottom-left-radius: 0.375rem;
        }
        .btn-group .btn:last-child {
            border-top-right-radius: 0.375rem;
            border-bottom-right-radius: 0.375rem;
        }
        .modal-xl {
            max-width: 1140px;
        }
        .student-card {
            transition: all 0.3s ease;
            border-radius: 0.5rem;
        }
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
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
        
        /* Enhanced Card Styles */
        .card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
            border-radius: 0.5rem 0.5rem 0 0 !important;
        }
        
        /* Enhanced Button Styles */
        .btn {
            border-radius: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 20px;
        }
        
        .btn-outline-primary {
            border-color: #667eea;
            color: #667eea;
        }
        
        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-success {
            border-color: #28a745;
            color: #28a745;
        }
        
        .btn-outline-success:hover {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-warning {
            border-color: #ffc107;
            color: #ffc107;
        }
        
        .btn-outline-warning:hover {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        .btn-outline-info {
            border-color: #17a2b8;
            color: #17a2b8;
        }
        
        .btn-outline-info:hover {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border-color: transparent;
            transform: translateY(-2px);
        }
        
        /* Enhanced Table Styles */
        .table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 12px;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: scale(1.01);
        }
        
        /* Enhanced Progress Bar */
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
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Enhanced Alert Styles */
        .alert {
            border-radius: 15px;
            border: none;
            backdrop-filter: blur(10px);
        }
        
        .alert-info {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(111, 66, 193, 0.1));
            color: #17a2b8;
        }
        
        /* Enhanced Badge Styles */
        .badge {
            border-radius: 20px;
            padding: 8px 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* Responsive Enhancements */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                width: 280px;
                z-index: 1050;
                transition: left 0.3s ease;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
        
        /* Modern Statistics Cards */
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
        
        .primary-gradient {
            --gradient-start: #667eea;
            --gradient-end: #764ba2;
        }
        
        .success-gradient {
            --gradient-start: #11998e;
            --gradient-end: #38ef7d;
        }
        
        .warning-gradient {
            --gradient-start: #f093fb;
            --gradient-end: #f5576c;
        }
        
        .info-gradient {
            --gradient-start: #4facfe;
            --gradient-end: #00f2fe;
        }
        
                 .stats-icon {
             width: 50px;
             height: 50px;
             border-radius: 8px;
             background: var(--card-gradient);
             display: flex;
             align-items: center;
             justify-content: center;
             color: white;
             font-size: 20px;
             margin-right: 15px;
             box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
             flex-shrink: 0;
         }
        
        .stats-content {
            flex: 1;
        }
        
        .stats-number {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            line-height: 1;
            margin-bottom: 6px;
        }
        
        .stats-label {
            font-size: 13px;
            color: #718096;
            font-weight: 600;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stats-trend {
            display: flex;
            align-items: center;
            font-size: 11px;
            color: #a0aec0;
            font-weight: 500;
        }
        
        .stats-trend i {
            margin-right: 6px;
            font-size: 10px;
        }

        /* Modern Content Cards */
        .content-card {
            background: white;
            border-radius: 6px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .card-header-modern {
            background: transparent;
            color: #2d3748;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-left {
            display: flex;
            align-items: center;
        }
        
                 .header-left i {
             font-size: 20px;
             margin-right: 12px;
             color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
         }
        
        .header-left h3 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3748;
        }
        
        .header-right {
            display: flex;
            align-items: center;
        }
        
        .btn-modern {
            background: #f7fafc;
            color: #4a5568;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        
        .btn-modern:hover {
            background: #edf2f7;
            color: #2d3748;
            transform: translateY(-1px);
        }
        
        .btn-modern i {
            margin-right: 6px;
            font-size: 10px;
        }
        
        .card-body-modern {
            padding: 25px;
        }

        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 600;
        }

        /* Icon Circle for Dropdown */
        .icon-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Schedule List Styles */
        .schedule-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
                 .schedule-item {
             display: flex;
             align-items: center;
             padding: 20px;
             background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
             border-radius: 12px;
             border-left: 4px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
             transition: all 0.3s ease;
         }
        
                 .schedule-item:hover {
             transform: translateX(5px);
             box-shadow: 0 5px 15px <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>30;
         }
        
        .time-slot {
            display: flex;
            align-items: center;
            margin-right: 20px;
            min-width: 120px;
        }
        
                 .time-slot i {
             color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
             margin-right: 8px;
             font-size: 14px;
         }
        
        .time-slot span {
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
        }
        
        .lesson-info {
            flex: 1;
        }
        
        .lesson-info h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
        }
        
        .lesson-info p {
            margin: 0;
            color: #718096;
            font-size: 14px;
        }
        
        .lesson-status {
            margin-left: 15px;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.upcoming {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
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
            padding: 15px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .action-btn:hover::before {
            left: 100%;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>30;
        }
        
        .action-btn i {
            margin-right: 12px;
            font-size: 16px;
        }
        
        .action-btn.primary {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
        }
        
        .action-btn.success {
            background: linear-gradient(135deg, <?php echo interpolateColor($platform_settings['primary_color'] ?? '#3498db', '#28a745', 0.3); ?> 0%, <?php echo interpolateColor($platform_settings['secondary_color'] ?? '#2980b9', '#20c997', 0.3); ?> 100%);
            color: white;
        }
        
        .action-btn.warning {
            background: linear-gradient(135deg, <?php echo interpolateColor($platform_settings['primary_color'] ?? '#3498db', '#ffc107', 0.3); ?> 0%, <?php echo interpolateColor($platform_settings['secondary_color'] ?? '#2980b9', '#fd7e14', 0.3); ?> 100%);
            color: white;
        }
        
        .action-btn.info {
            background: linear-gradient(135deg, <?php echo interpolateColor($platform_settings['primary_color'] ?? '#3498db', '#17a2b8', 0.3); ?> 0%, <?php echo interpolateColor($platform_settings['secondary_color'] ?? '#2980b9', '#6f42c1', 0.3); ?> 100%);
            color: white;
        }

        /* Action Buttons for Classes */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-action.primary {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
        }
        
        .btn-action.success {
            background: linear-gradient(135deg, <?php echo interpolateColor($platform_settings['primary_color'] ?? '#3498db', '#28a745', 0.3); ?> 0%, <?php echo interpolateColor($platform_settings['secondary_color'] ?? '#2980b9', '#20c997', 0.3); ?> 100%);
            color: white;
        }
        
        .btn-action.warning {
            background: linear-gradient(135deg, <?php echo interpolateColor($platform_settings['primary_color'] ?? '#3498db', '#ffc107', 0.3); ?> 0%, <?php echo interpolateColor($platform_settings['secondary_color'] ?? '#2980b9', '#fd7e14', 0.3); ?> 100%);
            color: white;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }

        /* Class Details */
        .class-details {
            margin-bottom: 20px;
        }
        
        .class-description {
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .class-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            font-size: 13px;
            color: #4a5568;
        }
        
        .meta-item i {
            margin-right: 8px;
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            width: 16px;
        }
        
        /* Progress Bars */
        .progress-container {
            margin-bottom: 15px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            font-size: 13px;
            color: #4a5568;
        }
        
        .progress {
            height: 8px;
            border-radius: 10px;
            background-color: #e2e8f0;
        }
        
        .progress-bar {
            border-radius: 10px;
            transition: width 0.6s ease;
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 20px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* Schedule Page Styles */
        .schedule-cell {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            margin: 2px;
            font-size: 12px;
        }
        
        .schedule-cell .subject-name {
            font-weight: 600;
            font-size: 11px;
            margin-bottom: 2px;
        }
        
        .schedule-cell .class-name {
            font-size: 10px;
            opacity: 0.9;
            margin-bottom: 2px;
        }
        
        .schedule-cell .room-info {
            font-size: 9px;
            opacity: 0.8;
        }
        
        .empty-cell {
            color: #a0aec0;
            text-align: center;
            padding: 8px;
            font-size: 12px;
        }
        
        .table th {
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
            font-weight: 600;
            color: #495057;
            text-align: center;
            padding: 12px 8px;
        }
        
        .table td {
            vertical-align: middle;
            padding: 8px;
            border: 1px solid #e9ecef;
        }
        
        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }

        /* Modern Schedule Container */
        .schedule-container {
            display: flex;
            gap: 1.5rem;
        }
    

        /* Modern Subjects Sidebar */
        .subjects-sidebar {
            width: 280px;
            flex-shrink: 0;
            background: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 0.125rem 0.375rem rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            position: sticky;
            top: 1.5rem;
        }

        .subjects-sidebar h4 {
            margin: 0 0 1rem 0;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            color: #2d3748;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .subjects-sidebar h4 i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }

        .subject-item {
            padding: 0.75rem 1rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 0.5rem;
            border-left: 4px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .subject-item:hover {
            background: rgba(52, 152, 219, 0.05);
            transform: translateX(4px);
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.08);
        }

        .subject-item .fw-bold {
            color: #2d3748;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .subject-item .small {
            color: #718096;
            font-size: 0.75rem;
        }

        /* Modern Timetable Styles */
        .timetable-container {
            flex: 1;
            overflow-x: auto;
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 0.125rem 0.375rem rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            padding: 1px;
        }

        .timetable-grid {
            display: grid;
            grid-template-columns: 80px repeat(7, 1fr);
            gap: 1px;
            background-color: #e2e8f0;
            min-width: 100%;
            width: max-content;
        }

        .timetable-header {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            padding: 1rem 0.5rem;
            text-align: center;
            font-weight: 600;
            font-size: 0.8rem;
            position: sticky;
            top: 0;
            z-index: 10;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        <?php
        // Generate header gradients using the same approach as dashboard cards
        $header_gradients = [];
        $num_headers = 8; // 0-7 (time + 7 days)

        for ($i = 0; $i < $num_headers; $i++) {
            // Calculate interpolation factors for the start and end of each header's gradient
            $start_factor = $i / ($num_headers - 1); // 0, 1/7, 2/7, 3/7, 4/7, 5/7, 6/7, 1
            $end_factor = ($i + 1) / $num_headers; // 1/8, 2/8, 3/8, 4/8, 5/8, 6/8, 7/8, 1
            
            // Interpolate colors using primary and secondary colors
            $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
            $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

            // Create linear gradient string for the current header
            $header_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
        }
        ?>

        /* Header-specific colors using interpolateColor function */
        <?php for ($i = 0; $i < $num_headers; $i++): ?>
        .timetable-header.timetable-header-th-<?php echo $i; ?> {
            background: <?php echo $header_gradients[$i]; ?> !important;
            color: white !important;
        }
        <?php endfor; ?>

        .timetable-time {
            background-color: #f8f9fa;
            padding: 0.5rem;
            text-align: center;
            font-size: 0.75rem;
            color: #2d3748;
            font-weight: 500;
            position: relative;
            border-right: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .timetable-cell {
            min-height: 60px;
            background-color: white;
            position: relative;
            transition: background-color 0.1s ease;
        }

        .timetable-cell:hover {
            background-color: #f8f9fa;
        }

        /* Modern Schedule Block */
        .schedule-block {
            position: absolute;
            left: 4px;
            right: 4px;
            background: white;
            border: none;
            border-radius: 0.5rem;
            padding: 0.5rem;
            font-size: 0.8rem;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 5;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            border-left: 4px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            background: linear-gradient(to right, rgba(52, 152, 219, 0.03) 0%, white 20%);
        }

        .schedule-block:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            z-index: 20;
            background: linear-gradient(to right, rgba(52, 152, 219, 0.05) 0%, #fcfdff 20%);
        }

        .schedule-block .subject-name {
            font-weight: 600;
            color: #2d3748;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
            text-align: center;
            line-height: 1.3;
            font-size: 0.8rem;
            padding: 0 0.25rem;
        }

        .schedule-block .room-info {
            font-size: 0.7rem;
            color: #6b7280;
            margin-top: 0.25rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
        }

        .schedule-block .room-info i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            font-size: 0.6rem;
        }

        .schedule-block .view-icon {
            position: absolute;
            top: 0.25rem;
            right: 0.25rem;
            background: rgba(52, 152, 219, 0.1);
            border-radius: 50%;
            width: 1.5rem;
            height: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.2s ease;
            cursor: pointer;
        }

        .schedule-block:hover .view-icon {
            opacity: 1;
        }

        .schedule-block .view-icon i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            font-size: 0.7rem;
        }

        /* Modal Styles */
        .bg-soft-primary { background-color: rgba(52, 152, 219, 0.1) !important; }
        .bg-soft-success { background-color: rgba(40, 167, 69, 0.1) !important; }
        .bg-soft-info { background-color: rgba(23, 162, 184, 0.1) !important; }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .schedule-container {
                flex-direction: column;
            }
            
            .subjects-sidebar {
                width: 100%;
                max-height: 200px;
                margin-bottom: 20px;
            }
        }

        /* Messages List */
        .messages-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .message-item {
            display: flex;
            align-items: flex-start;
            padding: 16px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .message-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            transition: all 0.3s ease;
        }
        
        .message-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .message-item:hover::before {
            background: <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>;
            width: 6px;
        }
        
        .message-avatar {
            margin-right: 16px;
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.2);
        }
        
        .message-avatar i {
            font-size: 16px;
            color: white;
        }
        
        .message-content {
            flex: 1;
            min-width: 0;
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        
        .message-header strong {
            color: #1a202c;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.2;
        }
        
        .message-time {
            color: #718096;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .message-content p {
            margin: 0;
            color: #4a5568;
            font-size: 13px;
            line-height: 1.5;
            font-weight: 400;
        }

        /* Profile Summary */
        .profile-summary {
            display: flex;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 12px;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .profile-avatar i {
            font-size: 32px;
            color: white;
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-info h4 {
            margin: 0 0 5px 0;
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
        }
        
        .profile-role {
            margin: 0 0 15px 0;
            color: #718096;
            font-size: 14px;
            font-weight: 500;
        }
        
        .profile-details {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            font-size: 13px;
            color: #4a5568;
        }
        
                 .detail-item i {
             margin-right: 8px;
             color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
             width: 16px;
         }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #a0aec0;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .empty-state h4 {
            margin: 0 0 10px 0;
            font-size: 16px;
            font-weight: 600;
            color: #718096;
        }
        
        .empty-state p {
            margin: 0;
            font-size: 14px;
            color: #a0aec0;
        }
        
        /* Schedule Navigation Buttons */
        .schedule-nav-btn {
            transition: all 0.3s ease;
        }
        .schedule-nav-btn:hover {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> !important;
            color: white !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>40;
        }
        
        /* Grades Page Specific Styles */
        .badge-id {
            background: #6c757d;
            color: #fff;
            font-size: 0.75em;
            border-radius: 12px;
            padding: 0.2em 0.7em;
            font-weight: 600;
            display: inline-block;
        }
        
        .grade-input, .remarks-input {
            font-size: 0.9em;
            padding: 0.3em 0.5em;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            transition: border-color 0.15s ease;
        }
        
        .grade-input {
            width: 70px;
            text-align: center;
            font-weight: 600;
        }
        
        .remarks-input {
            width: 100%;
            min-width: 120px;
        }
        
        .grade-input:focus, .remarks-input:focus {
            border-color: #1976d2;
            box-shadow: 0 0 0 0.2rem rgba(25, 118, 210, 0.25);
            outline: none;
        }
        
        .save-btn {
            padding: 0.5em 1.2em;
            font-size: 0.9em;
            border-radius: 4px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5em;
            transition: all 0.2s ease;
        }
        
        .save-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        /* Modern Exam Card Styles */
        .exam-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }
        
        .exam-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .exam-card.selected {
            border: 2px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.2);
        }
        
        .exam-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.25rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .exam-badge {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        
        .exam-actions .btn-modern {
            background: transparent;
            border: 1px solid #e2e8f0;
            color: #64748b;
            padding: 0.4rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .exam-actions .btn-modern:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #475569;
        }
        
        .exam-card-body {
            padding: 1rem 1.25rem;
        }
        
        .exam-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .exam-title i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            font-size: 1.1rem;
        }
        
        .exam-title span {
            font-weight: 600;
            color: #1e293b;
            font-size: 1rem;
        }
        
        .exam-details {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .detail-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 0;
        }
        
        .detail-icon {
            width: 32px;
            height: 32px;
            background: rgba(52, 152, 219, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .detail-icon i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            font-size: 0.9rem;
        }
        
        .detail-content {
            flex: 1;
            min-width: 0;
        }
        
        .detail-label {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            font-size: 0.9rem;
            color: #1e293b;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .exam-card-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid #f1f5f9;
            background: #f8fafc;
        }
        
        .exam-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .exam-action-btn.primary {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
        }
        
        .exam-action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.3);
        }
        
        .exam-action-btn.selected {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            cursor: default;
        }
        
        .exam-action-btn.selected:hover {
            transform: none;
            box-shadow: none;
        }
        
        .exam-action-btn i {
            font-size: 0.9rem;
        }
        
        /* Modern Table Styles for Exams */
        .exam-table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            background: white;
        }
        
        /* Generate table header gradients using the same approach as timetable headers */
        <?php
        $table_header_gradients = [];
        $num_table_headers = 7; // 7 columns in the exam table
        
        for ($i = 0; $i < $num_table_headers; $i++) {
            $start_factor = $i / ($num_table_headers - 1);
            $end_factor = ($i + 1) / $num_table_headers;
            $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
            $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);
            $table_header_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
        }
        ?>
        
        /* Table header-specific colors using interpolateColor function */
        <?php for ($i = 0; $i < $num_table_headers; $i++): ?>
        .exam-table thead th:nth-child(<?php echo $i + 1; ?>) {
            background: <?php echo $table_header_gradients[$i]; ?> !important;
            color: white !important;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8rem;
            padding: 1rem 0.75rem;
            text-align: center;
        }
        <?php endfor; ?>
        
        .exam-table thead th:first-child {
            text-align: center;
        }
        
        .exam-table thead th:last-child {
            text-align: center;
        }
        
        .exam-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .exam-table tbody tr:hover {
            background: #f8fafc;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .exam-table tbody tr.selected-row {
            background: rgba(52, 152, 219, 0.1);
            border-left: 4px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .exam-table tbody td {
            padding: 1rem 0.75rem;
            vertical-align: middle;
            border: none;
            font-size: 0.9rem;
        }
        
        .exam-title {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> !important;
            font-weight: 600;
        }
        
        .exam-date {
            color: #475569;
        }
        
        .exam-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }
        
        .class-badge {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .subject-badge {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }
        
        .type-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .table-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table-action-btn.primary {
            background: transparent;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .table-action-btn.primary:hover {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }
        
        .table-action-btn.selected {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-color: #10b981;
            cursor: default;
        }
        
        .table-action-btn.selected:hover {
            transform: none;
            box-shadow: none;
        }
        
        .table-action-btn i {
            font-size: 0.8rem;
        }
        
        /* Grade Entry Table Styles */
        .grade-entry-table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            background: white;
        }
        
        /* Generate grade entry table header gradients */
        <?php
        $grade_header_gradients = [];
        $num_grade_headers = 5; // 5 columns in the grade entry table
        
        for ($i = 0; $i < $num_grade_headers; $i++) {
            $start_factor = $i / ($num_grade_headers - 1);
            $end_factor = ($i + 1) / $num_grade_headers;
            $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
            $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);
            $grade_header_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
        }
        ?>
        
        /* Grade entry table header-specific colors */
        <?php for ($i = 0; $i < $num_grade_headers; $i++): ?>
        .grade-entry-table thead th:nth-child(<?php echo $i + 1; ?>) {
            background: <?php echo $grade_header_gradients[$i]; ?> !important;
            color: white !important;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8rem;
            padding: 1rem 0.75rem;
            text-align: center;
        }
        <?php endfor; ?>
        
        .grade-entry-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .grade-entry-table tbody tr:hover {
            background: #f8fafc;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .grade-entry-table tbody td {
            padding: 1rem 0.75rem;
            vertical-align: middle;
            border: none;
            font-size: 0.9rem;
        }
        
        .student-id-badge {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        
        .student-name {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> !important;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .grade-input-field, .remarks-input-field {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            background: white;
        }
        
        .grade-input-field {
            text-align: center;
            font-weight: 600;
            min-width: 80px;
        }
        
        .remarks-input-field {
            min-width: 150px;
        }
        
        .grade-input-field:focus, .remarks-input-field:focus {
            outline: none;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            transform: translateY(-1px);
        }
        
        .grade-entry-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .info-message {
            color: #64748b;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .info-message i {
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .save-grades-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .save-grades-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
        }
        
        .save-grades-btn i {
            font-size: 0.9rem;
        }
        
        /* Enhanced Spacing for Grades Page */
        .content-card {
            margin-bottom: 2rem;
        }
        
        .content-card:last-child {
            margin-bottom: 0;
        }
        
        .stats-card {
            margin-bottom: 1.5rem;
        }
        
        /* Additional spacing for better visual separation */
        .card-header-modern {
            margin-bottom: 0;
        }
        
        .card-body-modern {
            padding: 1.5rem;
        }
        
        /* Exam Schedules Table Styles */
        .exam-schedules-table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            background: white;
        }
        
        /* Generate exam schedules table header gradients */
        <?php
        $exam_schedules_header_gradients = [];
        $num_exam_schedules_headers = 8; // 8 columns in the exam schedules table
        
        for ($i = 0; $i < $num_exam_schedules_headers; $i++) {
            $start_factor = $i / ($num_exam_schedules_headers - 1);
            $end_factor = ($i + 1) / $num_exam_schedules_headers;
            $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
            $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);
            $exam_schedules_header_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
        }
        ?>
        
        /* Exam schedules table header-specific colors */
        <?php for ($i = 0; $i < $num_exam_schedules_headers; $i++): ?>
        .exam-schedules-table thead th:nth-child(<?php echo $i + 1; ?>) {
            background: <?php echo $exam_schedules_header_gradients[$i]; ?> !important;
            color: white !important;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8rem;
            padding: 1rem 0.75rem;
            text-align: center;
        }
        <?php endfor; ?>
        
        .exam-schedules-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .exam-schedules-table tbody tr:hover {
            background: #f8fafc;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .exam-schedules-table tbody td {
            padding: 1rem 0.75rem;
            vertical-align: middle;
            border: none;
            font-size: 0.9rem;
        }
        
        .exam-type-badge {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        
        .subject-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .subject-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .subject-code {
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .class-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .exam-datetime {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .exam-date {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .exam-time {
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .room-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .room-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .room-details {
            color: #64748b;
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.3;
        }
        
        .duration {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        
        .status-badge.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .status-badge.secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
        }
        
        .exam-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .exam-action-btn.primary {
            background: transparent;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .exam-action-btn.primary:hover {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }
        
        .exam-action-btn i {
            font-size: 0.8rem;
        }
        
        /* Course Materials Specific Styles */
        .card-title {
            color: #2c3e50;
            font-weight: 600;
        }
        

        
        /* File type badge colors */
        .text-purple {
            color: #6f42c1 !important;
        }
        .text-orange {
            color: #fd7e14 !important;
        }
        
        /* File type badge styling */
        #fileTypeBadge {
            min-width: 140px;
            text-align: center;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        
        /* Make sure the file input and badge align properly */
        .input-group > .form-control:not(:last-child),
        .input-group > .form-select:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        
        .input-group > .input-group-text:last-child {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .spinner-container {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .file-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
            color: #6c757d;
        }
        
        .modal-content {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            padding: 0.5rem 0.75rem;
            border: 1px solid #dee2e6;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            outline: none;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        
        /* Modern Button Styles for Courses Page */
        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .action-btn:hover::before {
            left: 100%;
        }
        
        .action-btn.primary {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        
        .action-btn.primary:hover {
            background: linear-gradient(135deg, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 0%, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 100%);
            border-color: <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
        }
        
        .action-btn.outline {
            background: transparent;
            border: 1px dashed ;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.1);
        }
        
        .action-btn.outline:hover {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
        }
        
        .action-btn.secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            border-color: #6c757d;
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        
        .action-btn.secondary:hover {
            background: linear-gradient(135deg, #5a6268 0%, #6c757d 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }
        
        .action-btn.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-color: #28a745;
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .action-btn.success:hover {
            background: linear-gradient(135deg, #20c997 0%, #28a745 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
        }
        
        .action-btn i {
            font-size: 0.9rem;
        }
        
        /* Button Group Styling */
        .btn-group-modern {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        
        /* Filter Form Button Styling */
        #filterForm .action-btn {
            padding: 0.6rem 1rem;
            font-size: 0.75rem;
        }
        
        /* Header Action Buttons */
        .header-right .action-btn {
            margin-left: 0.5rem;
        }
        
        /* Responsive Button Adjustments */
        @media (max-width: 768px) {
            .action-btn {
                padding: 0.6rem 1rem;
                font-size: 0.75rem;
            }
            
            .btn-group-modern {
                gap: 0.5rem;
            }
            
            .header-right .action-btn {
                margin-left: 0.25rem;
            }
        }
        
        /* Compact Material Cards Design */
        .material-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .material-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .material-header {
            padding: 1rem;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .material-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .material-title h6 {
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.3;
        }
        
        .material-meta {
            padding: 0.75rem 1rem 0.5rem;
            flex-grow: 1;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.25rem;
            font-size: 0.75rem;
            color: #64748b;
        }
        
        .meta-item i {
            width: 12px;
            color: #94a3b8;
        }
        
        .material-badges {
            padding: 0.5rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .badge-lesson {
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
        }
        
        .badge-exercise {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .badge-file {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        
        .file-size {
            font-size: 0.7rem;
            color: #64748b;
            font-weight: 500;
            margin-left: auto;
        }
        
        .material-footer {
            padding: 0.75rem 1rem;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fafafa;
        }
        
        .material-date {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.7rem;
            color: #64748b;
        }
        
        .material-actions {
            display: flex;
            gap: 0.25rem;
        }
        

        
        .download-btn {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
        }
        
        .download-btn:hover {
            background: <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>;
            color: white;
        }
        
        .view-btn {
            background: #6c757d;
            color: white;
        }
        
        .view-btn:hover {
            background: #5a6268;
            color: white;
        }
        
        .edit-btn {
            background: #ffc107;
            color: #212529;
        }
        
        .edit-btn:hover {
            background: #e0a800;
            color: #212529;
        }
        
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        
        .delete-btn:hover {
            background: #c82333;
            color: white;
        }
        
        /* Responsive adjustments for material cards */
        @media (max-width: 768px) {
            .material-card {
                margin-bottom: 1rem;
            }
            
            .material-header {
                padding: 0.75rem;
            }
            
            .material-icon {
                width: 32px;
                height: 32px;
                font-size: 1rem;
            }
            
            .material-title h6 {
                font-size: 0.8rem;
            }
            
            .material-meta {
                padding: 0.5rem 0.75rem 0.25rem;
            }
            
            .material-badges {
                padding: 0.25rem 0.75rem;
            }
            
            .material-footer {
                padding: 0.5rem 0.75rem;
            }
            

        }
        
        /* Chat Interface Styles */
        .chat-container {
            display: flex;
            height: 600px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .students-sidebar {
            width: 300px;
            background: #f8f9fa;
            border-right: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
        }
        
        .chat-sidebar-header {
            padding: 1rem;
            background: linear-gradient(135deg, <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?> 0%, <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?> 100%);
            color: white;
        }
        
        .chat-sidebar-header h5 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .students-search {
            padding: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }
        
        .students-search .input-group {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .students-search .input-group-text {
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            border-right: none;
            color: #64748b;
        }
        
        .students-search .form-control {
            border: 1px solid #e2e8f0;
            border-left: none;
            font-size: 0.85rem;
        }
        
        .students-search .form-control:focus {
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: none;
        }
        
        .students-list {
            flex: 1;
            overflow-y: auto;
            padding: 0.5rem;
        }
        
        .student-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            border: 1px solid #e2e8f0;
        }
        
        .student-item:hover {
            background: #f1f5f9;
            transform: translateX(4px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .student-item.active {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
        }
        
        .student-item.active .student-name {
            color: white !important;
        }
        
        .student-item.active .student-class {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .student-avatar {
            position: relative;
            margin-right: 0.75rem;
        }
        
        .avatar-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .avatar-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
        }
        
        .unread-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-name {
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .student-class {
            font-size: 0.75rem;
            color: #64748b;
        }
        
        .student-status {
            display: none;
        }
        
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }
        
        .chat-header {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8f9fa;
        }
        
        .chat-user-info {
            display: flex;
            align-items: center;
        }
        
        .chat-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 0.75rem;
            color: #64748b;
        }
        
        .chat-user-name {
            font-weight: 600;
            margin: 0;
            font-size: 1rem;
        }
        
        .chat-user-status {
            color: #64748b;
            font-size: 0.8rem;
        }
        
        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: #f8fafc;
        }
        
        .welcome-message {
            text-align: center;
            padding: 3rem 1rem;
            color: #64748b;
        }
        
        .welcome-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #94a3b8;
        }
        
        .welcome-message h5 {
            margin-bottom: 0.5rem;
            color: #475569;
        }
        
        .welcome-message p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        .chat-input-area {
            padding: 1rem;
            border-top: 1px solid #e2e8f0;
            background: white;
        }
        
        .chat-input-area .input-group {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .chat-input-area .form-control {
            border: 1px solid #e2e8f0;
            border-right: none;
        }
        
        .chat-input-area .form-control:focus {
            border-color: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            box-shadow: none;
        }
        
        .chat-input-area .btn {
            border: 1px solid <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
        }
        
        .chat-input-area .btn:hover {
            background: <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>;
            border-color: <?php echo $platform_settings['secondary_color'] ?? '#2980b9'; ?>;
        }
        
        .chat-input-area .btn:disabled {
            background: #6c757d;
            border-color: #6c757d;
            cursor: not-allowed;
        }
        
        /* Message Styles */
        .message {
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
        }
        
        .message.sent {
            justify-content: flex-end;
        }
        
        .message.received {
            justify-content: flex-start;
        }
        
        .message-content {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            position: relative;
        }
        
        .message.sent .message-content {
            background: <?php echo $platform_settings['primary_color'] ?? '#3498db'; ?>;
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.received .message-content {
            background: white;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
        }
        
        /* File Download Button Styles */
        .file-download-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #475569;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }
        
        .file-download-btn:hover {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
            border-color: #94a3b8;
            color: #1e293b;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }
        
        .file-download-btn i {
            font-size: 0.9rem;
            color: #64748b;
        }
        
        .file-download-btn:hover i {
            color: #475569;
        }
        
        /* File Type Icons */
        .file-icon-pdf { color: #ef4444; }
        .file-icon-doc { color: #3b82f6; }
        .file-icon-xls { color: #10b981; }
        .file-icon-ppt { color: #f59e0b; }
        .file-icon-txt { color: #6b7280; }
        .file-icon-zip { color: #8b5cf6; }
        
        .message-time {
            font-size: 0.7rem;
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        
        .message.sent .message-time {
            text-align: right;
        }
        
        .message.received .message-time {
            text-align: left;
        }
        
        /* Modal Chat Styles */
        .chat-messages-modal {
            height: 400px;
            overflow-y: auto;
            padding: 1rem;
            background: #f8fafc;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #64748b;
        }
        
        .empty-state i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #94a3b8;
        }
        
        .empty-state p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .chat-container {
                flex-direction: column;
                height: auto;
            }
            
            .students-sidebar {
                width: 100%;
                height: 200px;
            }
            
            .chat-area {
                height: 400px;
            }
        }
    </style>
</head>
<body>
        <!-- Top Header -->
        <header class="small-header ">
            <div class="header-content ">
                 
                                     <div class="header-info d-flex align-items-center justify-content-between w-100">
                         <!-- Desktop sidebar toggle -->
                         <button class="btn btn-link text-white text-decoration-none d-none d-md-block me-3" type="button" id="sidebarToggleDesktop" title="Toggle Sidebar">
                             <i class="fas fa-bars"></i>
                         </button>
                         <!-- Mobile menu toggle -->
                         <button class="btn btn-link text-white text-decoration-none d-md-none me-3" type="button" id="sidebarToggle">
                             <i class="fas fa-bars"></i>
                         </button>
                    <a href="parent_chat.php" class="text-white text-decoration-none me-3 position-relative">
                        <div class="notification-icon">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_messages > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 0.2em 0.5em;">
                                    <?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-link text-white text-decoration-none dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="min-width: 240px; border: none; border-radius: 10px; overflow: hidden;" aria-labelledby="userDropdown">
                            <li>
                                <div class="px-4 py-3 border-bottom">
                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($teacher['email']); ?></small>
                                </div>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="profile.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-user fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">My Profile</span>
                                        <small class="text-muted">View your personal info</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="parent_chat.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-comments fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Parent Chat</span>
                                        <small class="text-muted">Message with parents</small>
                                    </div>
                                    <?php if ($unread_messages > 0): ?>
                                        <span class="ms-auto badge bg-danger rounded-pill"><?php echo $unread_messages; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="../logout.php">
                                    <div class="icon-circle bg-light bg-opacity-25 text-danger me-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-sign-out-alt fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Logout</span>
                                        <small class="text-muted">Sign out of your account</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Classic Sidebar -->
        <nav class="sidebar">
            <div class="position-sticky pt-3">
                <!-- Logo and School Name -->
                <div class="sidebar-header">
                    <div class="logo-container">
                        <div class="logo-icon">
                            <?php if (!empty($platform_settings['logo_url']) && strpos($platform_settings['logo_url'], 'serve_logo.php') !== false): ?>
                                <img src="<?php echo htmlspecialchars($platform_settings['logo_url']); ?>" alt="School Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                            <?php elseif (!empty($platform_settings['logo_url']) && $platform_settings['logo_url'] !== '/assets/images/logo.png'): ?>
                                <img src="<?php echo htmlspecialchars($platform_settings['logo_url']); ?>" alt="School Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                            <?php else: ?>
                                <i class="fas fa-graduation-cap"></i>
                            <?php endif; ?>
                        </div>
                        <div class="school-info">
                            <h5 class="school-name"><?php echo htmlspecialchars($platform_settings['school_name'] ?? 'Scratch E-School'); ?></h5>
                        </div>
                    </div>
                </div>
                
                <!-- Navigation Menu -->
                <ul class="nav flex-column">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'index' ? 'active' : ''; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Academic Management -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Academic
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'classes' ? 'active' : ''; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'schedule' ? 'active' : ''; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            <span>Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'attendance' ? 'active' : ''; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    
                    <!-- Assessment -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-chart-bar me-2"></i>
                            Assessment
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'grades' ? 'active' : ''; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Grades</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'exams' ? 'active' : ''; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            <span>Exams</span>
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
                        <a class="nav-link <?php echo $active_page == 'courses' ? 'active' : ''; ?>" href="courses.php">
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
                        <a class="nav-link <?php echo $active_page == 'parent_chat' ? 'active' : ''; ?>" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            <span>Parent Chat</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'tickets' ? 'active' : ''; ?>" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Support Tickets</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_page == 'events' ? 'active' : ''; ?>" href="events.php">
                            <i class="fas fa-calendar-alt"></i>
                            <span>School Events</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Main Content -->
        <main class="main-content">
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