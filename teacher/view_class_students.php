<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

// Get class_id from URL parameter
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$class_id) {
    header('Location: classes.php');
    exit();
}

// Get class details
$stmt = $conn->prepare('SELECT c.*, s.name as subject_name 
    FROM classes c 
    LEFT JOIN teacher_classes tc ON c.id = tc.class_id 
    LEFT JOIN subjects s ON tc.subject_id = s.id 
    WHERE c.id = ?');
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    header('Location: classes.php');
    exit();
}

// Get students in this class with attendance summary
$stmt = $conn->prepare('
    SELECT 
        s.*, 
        u.first_name, 
        u.last_name, 
        u.email, 
        u.phone,
        u.profile_picture,
        u.id as user_id,
        COUNT(CASE WHEN a.status = "present" THEN 1 END) as present_count,
        COUNT(CASE WHEN a.status = "absent" THEN 1 END) as absent_count,
        COUNT(CASE WHEN a.status = "late" THEN 1 END) as late_count,
        COUNT(a.id) as total_attendance
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN student_attendance a ON s.id = a.student_id 
    WHERE s.class_id = ? AND s.is_active = 1 
    GROUP BY s.id 
    ORDER BY u.first_name, u.last_name
');
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Class Students';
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
        /* Small Header Styles */
        .small-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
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
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            position: relative;
            border-right: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar .position-sticky {
            position: relative;
            z-index: 1;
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
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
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
        }
        
        .main-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="%23e0e6ed" opacity="0.3"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            pointer-events: none;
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
        
        /* Modern Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            border-radius: 15px;
            padding: 30px;
            color: white;
            box-shadow: 0 8px 25px rgba(44, 62, 80, 0.15);
            margin-bottom: 30px;
        }
        
        .dashboard-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: white;
        }
        
        .dashboard-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
        }
        
        .current-time {
            font-size: 1.5rem;
            font-weight: 600;
            color: #3498db;
            margin-bottom: 5px;
        }
        
        .current-date {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.7);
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
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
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
            color: #3498db;
        }
        
        .header-left h3 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
            color: white;
        }
        
        .header-right {
            display: flex;
            align-items: center;
        }
        
        .btn-modern {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        
        .btn-modern:hover {
            background: rgba(255,255,255,0.2);
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-modern i {
            margin-right: 6px;
            font-size: 10px;
        }
        
        .card-body-modern {
            padding: 25px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
            color: #cbd5e0;
        }
        
        .empty-state h4 {
            margin: 0 0 15px 0;
            font-size: 18px;
            font-weight: 600;
            color: #718096;
        }
        
        .empty-state p {
            margin: 0 0 25px 0;
            font-size: 16px;
            color: #a0aec0;
            line-height: 1.5;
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
        
        /* Page Specific Styles */
        :root {
            --primary-color: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --secondary-color: #4cc9f0;
            --accent-color: #f72585;
            --success-color: #4ade80;
            --warning-color: #fcd34d;
            --danger-color: #f87171;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
            --gray-color: #94a3b8;
            --card-border-radius: 16px;
            --btn-border-radius: 8px;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background-color: #f1f5f9;
            color: var(--dark-color);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .page-title i {
            background: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.25rem;
            box-shadow: 0 4px 15px -3px rgba(67, 97, 238, 0.3);
        }
        
        /* Class Info Card */
        .class-info-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: var(--card-border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .class-info-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            pointer-events: none;
        }
        
        .class-info-card h3 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .class-info-card p {
            opacity: 0.9;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .class-info-card p i {
            margin-right: 0.75rem;
            opacity: 0.8;
        }
        
        .class-info-card .badge {
            background: rgba(255,255,255,0.2);
            color: white;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            margin-top: 1rem;
            display: inline-block;
        }
        
        /* Student Cards */
        .student-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.25rem;
        }
        
        .student-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
            position: relative;
        }
        
        .student-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #3b82f6;
        }
        
        .student-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
            border-color: #d1d5db;
        }
        
        .student-card-header {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f3f4f6;
            background: #f9fafb;
        }
        
        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
            margin-right: 0.875rem;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.25);
            transition: transform 0.3s ease;
        }
        
        .student-card:hover .student-avatar {
            transform: scale(1.05);
        }
        
        .student-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
            color: #1f2937;
            line-height: 1.2;
        }
        
        .student-info p {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 0;
            font-weight: 500;
        }
        
        .student-card-body {
            padding: 1.25rem;
        }
        
        .student-contact {
            margin-bottom: 1.25rem;
        }
        
        .student-contact p {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.8rem;
            color: #4b5563;
            padding: 0.25rem 0;
        }
        
        .student-contact p i {
            width: 16px;
            margin-right: 0.5rem;
            color: #3b82f6;
            font-size: 0.8rem;
        }
        
        .attendance-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            background: #f9fafb;
            border-radius: 8px;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
        }
        
        .attendance-stat {
            text-align: center;
            padding: 0.25rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .attendance-stat:hover {
            background: #f3f4f6;
            transform: translateY(-1px);
        }
        
        .attendance-stat .number {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }
        
        .attendance-stat .number i {
            margin-right: 0.2rem;
            font-size: 0.75rem;
        }
        
        .attendance-stat .present {
            color: #059669;
        }
        
        .attendance-stat .absent {
            color: #dc2626;
        }
        
        .attendance-stat .late {
            color: #d97706;
        }
        
        .attendance-stat .label {
            font-size: 0.65rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }
        
        .student-card-footer {
            padding: 0.875rem 1.25rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            background: #f9fafb;
        }
        
        .student-card-footer .btn {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid;
        }
        
        .student-card-footer .btn i {
            margin-right: 0.4rem;
            font-size: 0.8rem;
        }
        
        .student-card-footer .btn-outline-primary {
            color: #3b82f6;
            border-color: #3b82f6;
            background: white;
        }
        
        .student-card-footer .btn-outline-primary:hover {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.25);
        }
        
        .student-card-footer .btn-outline-success {
            color: #059669;
            border-color: #059669;
            background: white;
        }
        
        .student-card-footer .btn-outline-success:hover {
            background: #059669;
            border-color: #059669;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(5, 150, 105, 0.25);
        }
        
        /* Toggle Sidebar Button */
        .toggle-sidebar {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1060;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--primary-color);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: var(--card-border-radius);
            border: none;
            box-shadow: 0 25px 50px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .modal-header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem;
            border-bottom: none;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.05);
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                position: fixed;
                left: -280px;
                width: 280px;
                z-index: 1050;
                transition: left 0.3s ease;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 1.5rem;
            }
            
            .toggle-sidebar {
                display: block !important;
            }
            
            .student-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }
        
        @media (max-width: 576px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .page-header .btn-toolbar {
                margin-top: 1rem;
                width: 100%;
                justify-content: flex-start;
            }
            
            .student-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Small Header -->
            <header class="small-header">
                <div class="header-content">
                    <h4 class="header-title">Teacher Portal</h4>
                    <div class="header-info d-flex align-items-center">
                        <a href="parent_chat.php" class="text-white text-decoration-none me-3 position-relative">
                            <div class="notification-icon">
                                <i class="fas fa-bell"></i>
                                <?php 
                                // Get unread messages count
                                $unread_messages = 0;
                                if ($teacher) {
                                    $stmt = $conn->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
                                    $stmt->execute([$user_id, $user_id]);
                                    $unread_messages = $stmt->fetchColumn();
                                }
                                ?>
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
                                        <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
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
                                        <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                            <i class="fas fa-comments fa-sm"></i>
                                        </div>
                                        <div>
                                            <span class="d-block">Parent Chat</span>
                                            <small class="text-muted">Message with parents</small>
                                        </div>
                                        <?php if ($unread_messages > 0): ?>
                                            <span class="ms-auto badge bg-danger rounded-pill"><?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li><div class="dropdown-divider m-0"></div></li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="../logout.php">
                                        <div class="icon-circle bg-light bg-opacity-25 text-danger me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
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
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">


                    <!-- Navigation Menu -->
                    <ul class="nav flex-column">
                        <!-- Dashboard -->
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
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
                            <a class="nav-link active" href="classes.php">
                                <i class="fas fa-chalkboard"></i>
                                <span>My Classes</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-clock"></i>
                                <span>Schedule</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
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
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i>
                                <span>Grades</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="exams.php">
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
                            <a class="nav-link" href="courses.php">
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
                            <a class="nav-link" href="parent_chat.php">
                                <i class="fas fa-user-friends"></i>
                                <span>Parent Chat</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="tickets.php">
                                <i class="fas fa-ticket-alt"></i>
                                <span>Support Tickets</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content mt-4">
                <!-- Class Information Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="content-card">
                            <div class="card-header-modern">
                                <div class="header-content">
                                    <div class="header-left">
                                        <i class="fas fa-info-circle"></i>
                                        <h3>Class Information</h3>
                                    </div>
                                    <div class="header-right">
                                        <a href="classes.php" class="btn-modern">
                                            <i class="fas fa-arrow-left"></i>
                                            Back to Classes
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body-modern">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-chalkboard text-primary me-2"></i>
                                            <strong>Class Name:</strong>
                                            <span class="ms-2"><?php echo htmlspecialchars($class['name']); ?></span>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-book text-primary me-2"></i>
                                            <strong>Subject:</strong>
                                            <span class="ms-2"><?php echo htmlspecialchars($class['subject_name'] ?? 'Not assigned'); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-users text-primary me-2"></i>
                                            <strong>Students:</strong>
                                            <span class="ms-2"><?php echo count($students); ?> active students</span>
                                        </div>
                                        <?php if (!empty($class['description'])): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="fas fa-info-circle text-primary me-2"></i>
                                            <strong>Description:</strong>
                                            <span class="ms-2"><?php echo htmlspecialchars($class['description']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <span class="badge bg-success">Active Class</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Grid -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="content-card">
                            <div class="card-header-modern">
                                <div class="header-content">
                                    <div class="header-left">
                                        <i class="fas fa-user-graduate"></i>
                                        <h3>Students List</h3>
                                    </div>
                                    <div class="header-right">
                                        <span class="badge bg-primary"><?php echo count($students); ?> Students</span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body-modern">
                                <?php if ($students): ?>
                                <div class="student-grid">
                                    <?php foreach ($students as $index => $student): ?>
                                    <div class="student-card animate-fade-in" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                                        <div class="student-card-header">
                                            <div class="student-avatar">
                                                <i class="fas fa-user-graduate"></i>
                                            </div>
                                            <div class="student-info">
                                                <h4><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h4>
                                                <p>ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                                            </div>
                                        </div>
                                        <div class="student-card-body">
                                            <div class="student-contact">
                                                <p>
                                                    <i class="fas fa-envelope"></i>
                                                    <?php echo htmlspecialchars($student['email']); ?>
                                                </p>
                                                <p>
                                                    <i class="fas fa-phone"></i>
                                                    <?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?>
                                                </p>
                                            </div>
                                            <div class="attendance-stats">
                                                <div class="attendance-stat">
                                                    <div class="number present">
                                                        <i class="fas fa-check-circle"></i>
                                                        <?php echo $student['present_count']; ?>
                                                    </div>
                                                    <div class="label">Present</div>
                                                </div>
                                                <div class="attendance-stat">
                                                    <div class="number absent">
                                                        <i class="fas fa-times-circle"></i>
                                                        <?php echo $student['absent_count']; ?>
                                                    </div>
                                                    <div class="label">Absent</div>
                                                </div>
                                                <div class="attendance-stat">
                                                    <div class="number late">
                                                        <i class="fas fa-clock"></i>
                                                        <?php echo $student['late_count']; ?>
                                                    </div>
                                                    <div class="label">Late</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="student-card-footer">
                                            <button type="button" class="btn btn-sm btn-outline-primary me-2" onclick="viewStudentGrades(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                                <i class="fas fa-chart-line"></i> Grades
                                            </button>
                                            <a href="parent_chat.php?chat_user=<?php echo $student['user_id']; ?>&chat_name=<?php echo urlencode($student['first_name'] . ' ' . $student['last_name']); ?>" 
                                               class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-comments"></i> Chat
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-user-graduate"></i>
                                    <h4>No Students Found</h4>
                                    <p>There are no active students assigned to this class.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Student Profile Modal -->
    <div class="modal fade" id="studentProfileModal" tabindex="-1" aria-labelledby="studentProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="studentProfileModalLabel">
                        <i class="fas fa-user-graduate me-2"></i>
                        Student Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="student-avatar mx-auto" style="width: 80px; height: 80px; font-size: 2rem;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3 id="modalStudentName" class="mt-3"></h3>
                        <p class="text-muted" id="modalStudentId"></p>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header">
                                    <i class="fas fa-info-circle"></i>
                                    Personal Information
                                </div>
                                <div class="card-body">
                                    <p class="d-flex align-items-center mb-3">
                                        <i class="fas fa-envelope text-primary me-3"></i>
                                        <span id="modalStudentEmail"></span>
                                    </p>
                                    <p class="d-flex align-items-center mb-3">
                                        <i class="fas fa-phone text-primary me-3"></i>
                                        <span id="modalStudentPhone"></span>
                                    </p>
                                    <p class="d-flex align-items-center">
                                        <i class="fas fa-id-card text-primary me-3"></i>
                                        <span id="modalStudentId2"></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header">
                                    <i class="fas fa-chart-bar"></i>
                                    Attendance Summary
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-4">
                                            <div class="p-3 rounded bg-light text-center">
                                                <div class="fs-4 fw-bold text-success" id="modalPresentCount">0</div>
                                                <div class="small text-muted">Present</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-3 rounded bg-light text-center">
                                                <div class="fs-4 fw-bold text-danger" id="modalAbsentCount">0</div>
                                                <div class="small text-muted">Absent</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-3 rounded bg-light text-center">
                                                <div class="fs-4 fw-bold text-warning" id="modalLateCount">0</div>
                                                <div class="small text-muted">Late</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" class="btn btn-outline-primary" id="modalEmailBtn">
                        <i class="fas fa-envelope"></i>
                        Send Email
                    </a>
                    <a href="#" class="btn btn-outline-success" id="modalChatBtn">
                        <i class="fas fa-comments"></i>
                        Start Chat
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i>
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Grades Modal -->
    <div class="modal fade" id="studentGradesModal" tabindex="-1" aria-labelledby="studentGradesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0" style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 1.5rem;">
                    <div class="d-flex align-items-center">
                        <div class="me-3" style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0" id="studentGradesModalLabel">Student Academic Performance</h5>
                            <small class="opacity-75">Comprehensive grade analysis and statistics</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Student Header Section -->
                    <div class="bg-light border-bottom" style="padding: 2rem;">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <div class="student-avatar" style="width: 70px; height: 70px; font-size: 1.75rem; background: #3b82f6; border-radius: 15px;">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <div class="col">
                                <h4 id="gradesStudentName" class="mb-1" style="color: #1f2937; font-weight: 600;">Alex Rodriguez</h4>
                                <p class="text-muted mb-0" id="gradesStudentId">Student ID: STU0005</p>
                                <div class="mt-2">
                                    <span class="badge bg-primary me-2">Active Student</span>
                                    <span class="badge bg-success">Enrolled</span>
                                </div>
                            </div>
                            <div class="col-auto text-end">
                                <div class="text-muted small">Last Updated</div>
                                <div class="fw-semibold">Today</div>
                            </div>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div id="gradesLoading" class="text-center py-5 d-none">
                        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <h5 class="text-muted">Loading Academic Records</h5>
                        <p class="text-muted small">Please wait while we fetch the student's performance data...</p>
                    </div>
                    
                    <!-- Grades Content -->
                    <div id="gradesContent" class="">
                        <!-- Statistics Cards -->
                        <div class="p-4" style="background: #f8fafc;">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);">
                                        <div class="card-body text-center p-3">
                                            <div class="mb-2">
                                                <i class="fas fa-calculator text-primary" style="font-size: 1.5rem;"></i>
                                            </div>
                                            <h6 class="card-title text-primary mb-1">Average Grade</h6>
                                            <h3 class="text-primary mb-0" id="averageGrade" style="font-weight: 700;">10.50</h3>
                                            <small class="text-muted">out of 20.00</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);">
                                        <div class="card-body text-center p-3">
                                            <div class="mb-2">
                                                <i class="fas fa-file-alt text-success" style="font-size: 1.5rem;"></i>
                                            </div>
                                            <h6 class="card-title text-success mb-1">Total Exams</h6>
                                            <h3 class="text-success mb-0" id="totalExams" style="font-weight: 700;">1</h3>
                                            <small class="text-muted">exams taken</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);">
                                        <div class="card-body text-center p-3">
                                            <div class="mb-2">
                                                <i class="fas fa-trophy text-warning" style="font-size: 1.5rem;"></i>
                                            </div>
                                            <h6 class="card-title text-warning mb-1">Highest Grade</h6>
                                            <h3 class="text-warning mb-0" id="highestGrade" style="font-weight: 700;">10.50</h3>
                                            <small class="text-muted">best performance</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);">
                                        <div class="card-body text-center p-3">
                                            <div class="mb-2">
                                                <i class="fas fa-chart-line text-info" style="font-size: 1.5rem;"></i>
                                            </div>
                                            <h6 class="card-title text-info mb-1">Lowest Grade</h6>
                                            <h3 class="text-info mb-0" id="lowestGrade" style="font-weight: 700;">10.50</h3>
                                            <small class="text-muted">needs improvement</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Grades Table -->
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0" style="color: #1f2937; font-weight: 600;">
                                    <i class="fas fa-list-alt me-2 text-primary"></i>
                                    Exam Results
                                </h5>
                                <div class="text-muted small">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Detailed performance breakdown
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover border-0" style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
                                    <thead style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);">
                                        <tr>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-file-alt me-2 text-primary"></i>Exam
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-book me-2 text-primary"></i>Subject
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-tag me-2 text-primary"></i>Type
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-calendar me-2 text-primary"></i>Date
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-star me-2 text-primary"></i>Grade
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-percentage me-2 text-primary"></i>Percentage
                                            </th>
                                            <th class="border-0 py-3 px-4" style="color: #374151; font-weight: 600;">
                                                <i class="fas fa-check-circle me-2 text-primary"></i>Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody id="gradesTableBody">
                                        <tr class="border-0">
                                            <td class="py-3 px-4">
                                                <div class="fw-semibold text-dark">controle1</div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="text-muted">Physics</span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="badge" style="background: #dbeafe; color: #1e40af; font-weight: 500;">Controle</span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="text-muted">7/22/2025</span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="fw-semibold text-dark">10.50/20.00</div>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="badge bg-danger" style="font-weight: 500;">52.5%</span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <span class="badge bg-success" style="font-weight: 500;">Pass</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- No Grades Message -->
                        <div id="noGradesMessage" class="text-center py-5 d-none">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-chart-line fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-muted mb-2">No Academic Records Found</h5>
                            <p class="text-muted mb-0">This student hasn't taken any exams yet.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>



    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View student profile function
        function viewStudentProfile(student) {
            // Populate modal with student data
            document.getElementById('modalStudentName').textContent = student.first_name + ' ' + student.last_name;
            document.getElementById('modalStudentId').textContent = 'Student ID: ' + student.student_id;
            document.getElementById('modalStudentId2').textContent = student.student_id;
            document.getElementById('modalStudentEmail').textContent = student.email;
            document.getElementById('modalStudentPhone').textContent = student.phone || 'N/A';
            document.getElementById('modalPresentCount').textContent = student.present_count;
            document.getElementById('modalAbsentCount').textContent = student.absent_count;
            document.getElementById('modalLateCount').textContent = student.late_count;
            
            // Set up email and chat links
            document.getElementById('modalEmailBtn').href = 'mailto:' + student.email;
            document.getElementById('modalChatBtn').href = 'parent_chat.php?chat_user=' + student.user_id + '&chat_name=' + encodeURIComponent(student.first_name + ' ' + student.last_name);
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('studentProfileModal'));
            modal.show();
        }

        // View student grades function
        function viewStudentGrades(student) {
            // Populate modal header
            document.getElementById('gradesStudentName').textContent = student.first_name + ' ' + student.last_name;
            document.getElementById('gradesStudentId').textContent = 'Student ID: ' + student.student_id;
            
            // Show loading state
            document.getElementById('gradesLoading').classList.remove('d-none');
            document.getElementById('gradesContent').classList.add('d-none');
            document.getElementById('noGradesMessage').classList.add('d-none');
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('studentGradesModal'));
            modal.show();
            
            // Load grades data
            loadStudentGrades(student.id);
        }

        // Load student grades from server
        function loadStudentGrades(studentId) {
            fetch(`api/get_student_grades.php?student_id=${studentId}`)
                .then(response => response.json())
                .then(data => {
                    // Hide loading
                    document.getElementById('gradesLoading').classList.add('d-none');
                    
                    if (data.success && data.grades && data.grades.length > 0) {
                        // Show grades content
                        document.getElementById('gradesContent').classList.remove('d-none');
                        
                        // Calculate statistics
                        const grades = data.grades;
                        const totalExams = grades.length;
                        const totalMarks = grades.reduce((sum, grade) => sum + parseFloat(grade.marks_obtained), 0);
                        const averageGrade = totalMarks / totalExams;
                        const highestGrade = Math.max(...grades.map(g => parseFloat(g.marks_obtained)));
                        const lowestGrade = Math.min(...grades.map(g => parseFloat(g.marks_obtained)));
                        
                        // Update statistics
                        document.getElementById('averageGrade').textContent = averageGrade.toFixed(2);
                        document.getElementById('totalExams').textContent = totalExams;
                        document.getElementById('highestGrade').textContent = highestGrade.toFixed(2);
                        document.getElementById('lowestGrade').textContent = lowestGrade.toFixed(2);
                        
                        // Populate grades table
                        const tableBody = document.getElementById('gradesTableBody');
                        tableBody.innerHTML = '';
                        
                        grades.forEach(grade => {
                            const percentage = ((parseFloat(grade.marks_obtained) / parseFloat(grade.total_marks)) * 100).toFixed(1);
                            const status = percentage >= 50 ? 'Pass' : 'Fail';
                            const statusClass = percentage >= 50 ? 'success' : 'danger';
                            
                            const row = `
                                <tr>
                                    <td><strong>${grade.exam_title}</strong></td>
                                    <td>${grade.subject_name}</td>
                                    <td><span class="badge bg-info">${grade.exam_type}</span></td>
                                    <td>${new Date(grade.exam_date).toLocaleDateString()}</td>
                                    <td><strong>${grade.marks_obtained}/${grade.total_marks}</strong></td>
                                    <td><span class="badge bg-${percentage >= 80 ? 'success' : percentage >= 60 ? 'warning' : 'danger'}">${percentage}%</span></td>
                                    <td><span class="badge bg-${statusClass}">${status}</span></td>
                                </tr>
                            `;
                            tableBody.innerHTML += row;
                        });
                    } else {
                        // Show no grades message
                        document.getElementById('noGradesMessage').classList.remove('d-none');
                    }
                })
                .catch(error => {
                    console.error('Error loading grades:', error);
                    document.getElementById('gradesLoading').classList.add('d-none');
                    document.getElementById('noGradesMessage').classList.remove('d-none');
                    document.getElementById('noGradesMessage').innerHTML = `
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h5 class="text-warning">Error Loading Grades</h5>
                        <p class="text-muted">Unable to load grades. Please try again.</p>
                    `;
                });
        }

        // Real-time clock update
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: false,
                hour: '2-digit',
                minute: '2-digit'
            });
            
            // Update the current time element
            const currentTimeElement = document.getElementById('current-time');
            if (currentTimeElement) {
                currentTimeElement.textContent = timeString;
            }
        }
        
        // Update clock every second
        setInterval(updateClock, 1000);
        updateClock(); // Initial call

        // Scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
        
        // Show/hide floating action button based on scroll
        window.addEventListener('scroll', function() {
            const scrollToTopBtn = document.getElementById('scrollToTopBtn');
            if (window.scrollY > 300) {
                scrollToTopBtn.style.display = 'flex';
            } else {
                scrollToTopBtn.style.display = 'none';
            }
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + B to go back to classes
            if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
                e.preventDefault();
                window.location.href = 'classes.php';
            }
            
            // Esc to close modal if open
            if (e.key === 'Escape') {
                const modal = document.getElementById('studentProfileModal');
                if (modal.classList.contains('show')) {
                    bootstrap.Modal.getInstance(modal).hide();
                }
            }
        });

        // Add smooth animations for cards
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all cards
        document.querySelectorAll('.card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });
        
        // Enhanced student card animations
        document.querySelectorAll('.student-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 200);
        });
    </script>
</body>
</html>
