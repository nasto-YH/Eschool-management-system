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

// Set page title and active page for navigation
$page_titles = [
    'dashboard' => 'Dashboard',
    'schedule' => 'My Schedule',
    'exams' => 'Exams',
    'grades' => 'My Grades',
    'courses' => 'Course Materials',
    'attendance' => 'Attendance',
    'payments' => 'Payments',
    'events' => 'School Events',
    'profile' => 'My Profile',
    'chat' => 'Chat'
];

$page_title = $page_titles[$page] ?? 'Dashboard';
$active_page = $page;

// Include the unified header
require_once 'includes/header.php';

// Include the appropriate page content
$page_file = "pages/{$page}.php";
if (file_exists($page_file)) {
    include $page_file;
} else {
    echo '<div class="alert alert-danger">Page not found.</div>';
}

// Include the unified footer
require_once 'includes/footer.php';
?>
