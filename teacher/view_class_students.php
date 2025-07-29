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
        
        /* Modern Sidebar Design */
        .sidebar {
            min-height: 100vh;
            background: var(--primary-dark);
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            z-index: 100;
        }
        
        .sidebar-brand {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .sidebar-brand img {
            height: 40px;
        }
        
        .sidebar-brand h2 {
            color: white;
            font-size: 1.25rem;
            margin: 0 0 0 0.75rem;
            font-weight: 600;
        }
        
        /* Teacher Profile Section */
        .teacher-profile {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--card-border-radius);
            padding: 1.5rem;
            margin: 0 1rem 1.5rem;
            border: 1px solid rgba(255,255,255,0.2);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .teacher-profile:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        
        .teacher-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--accent-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.75rem;
            color: white;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.2);
            border: 3px solid rgba(255,255,255,0.2);
        }
        
        .teacher-name {
            font-size: 1.125rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.25rem;
        }
        
        .teacher-role {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            background: rgba(255,255,255,0.1);
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            display: inline-block;
            margin-top: 0.5rem;
        }
        
        /* Navigation Links */
        .nav-section {
            margin-bottom: 1.5rem;
        }
        
        .sidebar-heading {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.6);
            font-weight: 600;
            margin: 1.5rem 1.5rem 0.75rem;
            display: flex;
            align-items: center;
        }
        
        .sidebar-heading i {
            margin-right: 0.5rem;
            font-size: 0.875rem;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 0.75rem 1.5rem;
            border-radius: var(--btn-border-radius);
            margin: 0.25rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 15px -3px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 0.75rem;
            font-size: 1rem;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            background-color: #f8fafc;
            min-height: 100vh;
            padding: 2rem;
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
        
        /* Enhanced Card Styles */
        .card {
            border: none;
            border-radius: var(--card-border-radius);
            box-shadow: 0 4px 25px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            font-size: 1.125rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .card-header i {
            color: var(--primary-color);
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }
        
        .card-body {
            padding: 1.5rem;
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
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .student-card {
            background: white;
            border-radius: var(--card-border-radius);
            overflow: hidden;
            box-shadow: 0 4px 25px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .student-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .student-card-header {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .student-avatar {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: linear-gradient(45deg, var(--primary-light), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-right: 1rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .student-info h4 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--dark-color);
        }
        
        .student-info p {
            font-size: 0.875rem;
            color: var(--gray-color);
            margin-bottom: 0;
        }
        
        .student-card-body {
            padding: 1.5rem;
        }
        
        .student-contact {
            margin-bottom: 1.5rem;
        }
        
        .student-contact p {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.875rem;
            color: var(--dark-color);
        }
        
        .student-contact p i {
            width: 20px;
            margin-right: 0.75rem;
            color: var(--primary-color);
        }
        
        .attendance-stats {
            display: flex;
            justify-content: space-between;
            background: #f8fafc;
            border-radius: 12px;
            padding: 1rem;
        }
        
        .attendance-stat {
            text-align: center;
        }
        
        .attendance-stat .number {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .attendance-stat .number i {
            margin-right: 0.25rem;
            font-size: 0.875rem;
        }
        
        .attendance-stat .present {
            color: var(--success-color);
        }
        
        .attendance-stat .absent {
            color: var(--danger-color);
        }
        
        .attendance-stat .late {
            color: var(--warning-color);
        }
        
        .attendance-stat .label {
            font-size: 0.75rem;
            color: var(--gray-color);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .student-card-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
        }
        
        .student-card-footer .btn {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border-radius: var(--btn-border-radius);
            display: flex;
            align-items: center;
        }
        
        .student-card-footer .btn i {
            margin-right: 0.5rem;
        }
        
        /* Enhanced Button Styles */
        .btn {
            border-radius: var(--btn-border-radius);
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn i {
            margin-right: 0.5rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary-color);
            color: white;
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
        
        /* Floating Action Button */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: 0 4px 25px rgba(67, 97, 238, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .fab:hover {
            transform: scale(1.1);
            background: var(--primary-dark);
            box-shadow: 0 8px 35px rgba(67, 97, 238, 0.4);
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
    </style>
</head>
<body>
    <!-- Toggle Sidebar Button (Mobile) -->
    <button class="toggle-sidebar" id="toggleSidebar">
        <i class="fas fa-bars"></i>
    </button>

    <div class="container-fluid">
        <div class="row">
            <!-- Modern Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar" id="sidebar">
                <div class="sidebar-brand">
                    <i class="fas fa-school fa-lg" style="color: white;"></i>
                    <h2>Scratch E-School</h2>
                </div>
                
                <!-- Teacher Profile Section -->
                <div class="teacher-profile">
                    <div class="teacher-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="teacher-name"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></div>
                    <div class="teacher-role">Teacher</div>
                </div>

                <!-- Navigation Menu -->
                <div class="nav-section">
                    <div class="sidebar-heading">
                        <i class="fas fa-compass"></i> Main Navigation
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-home"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <div class="sidebar-heading">
                        <i class="fas fa-graduation-cap"></i> Academic
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="classes.php">
                                <i class="fas fa-chalkboard"></i>
                                <span>My Classes</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Schedule</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-clipboard-check"></i>
                                <span>Attendance</span>
                            </a>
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
                    </ul>
                </div>
                
                <div class="nav-section">
                    <div class="sidebar-heading">
                        <i class="fas fa-book"></i> Resources
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="courses.php">
                                <i class="fas fa-book-open"></i>
                                <span>Course Materials</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <div class="sidebar-heading">
                        <i class="fas fa-comments"></i> Communication
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="parent_chat.php">
                                <i class="fas fa-comment-dots"></i>
                                <span>Parent Chat</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tickets.php">
                                <i class="fas fa-ticket-alt"></i>
                                <span>Support Tickets</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <div class="sidebar-heading">
                        <i class="fas fa-user-circle"></i> Account
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user-cog"></i>
                                <span>Profile</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1 class="page-title">
                        <i class="fas fa-users"></i>
                        Class Students
                    </h1>
                    <div class="btn-toolbar">
                        <a href="classes.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i>
                            Back to Classes
                        </a>
                    </div>
                </div>

                <!-- Class Information Card -->
                <div class="class-info-card animate-fade-in">
                    <div class="row">
                        <div class="col-md-8">
                            <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                            <p>
                                <i class="fas fa-book"></i>
                                <strong>Subject:</strong> <?php echo htmlspecialchars($class['subject_name'] ?? 'Not assigned'); ?>
                            </p>
                            <p>
                                <i class="fas fa-users"></i>
                                <strong>Students:</strong> <?php echo count($students); ?> active students
                            </p>
                            <?php if (!empty($class['description'])): ?>
                            <p>
                                <i class="fas fa-info-circle"></i>
                                <strong>Description:</strong> <?php echo htmlspecialchars($class['description']); ?>
                            </p>
                            <?php endif; ?>
                            <span class="badge bg-success">Active Class</span>
                        </div>
                        <div class="col-md-4 d-flex align-items-center justify-content-end">
                            <div class="text-center">
                                <div style="font-size: 3rem; opacity: 0.5;">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Grid -->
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
                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                    onclick="viewStudentProfile(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                <i class="fas fa-eye"></i> View Profile
                            </button>
                            <a href="parent_chat_window.php?student_id=<?php echo $student['user_id']; ?>" 
                               class="btn btn-sm btn-outline-success">
                                <i class="fas fa-comments"></i> Chat
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="card animate-fade-in">
                    <div class="card-body text-center py-5">
                        <div style="font-size: 4rem; color: var(--gray-color); margin-bottom: 1.5rem;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h4>No Students Found</h4>
                        <p class="text-muted">There are no active students assigned to this class.</p>
                    </div>
                </div>
                <?php endif; ?>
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

    <!-- Floating Action Button -->
    <div class="fab" onclick="scrollToTop()" id="scrollToTopBtn" style="display: none;">
        <i class="fas fa-arrow-up"></i>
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
            document.getElementById('modalChatBtn').href = 'parent_chat_window.php?student_id=' + student.user_id;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('studentProfileModal'));
            modal.show();
        }

        // Toggle sidebar on mobile
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggleSidebar');
            
            if (window.innerWidth < 992 && 
                !sidebar.contains(event.target) && 
                !toggleBtn.contains(event.target) && 
                sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });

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
    </script>
</body>
</html>
