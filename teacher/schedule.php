<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check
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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'My Schedule';
$active_page = 'schedule';

// Get current week offset from URL parameter
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;

// Calculate the start of the week based on offset
$current_week_start = date('Y-m-d', strtotime('monday this week' . ($week_offset > 0 ? ' +' . $week_offset . ' weeks' : ($week_offset < 0 ? '-' . abs($week_offset) . ' weeks' : ''))));
$week_start_date = $current_week_start;
$week_end_date = date('Y-m-d', strtotime($week_start_date . ' +6 days'));

// Get all time slots
$stmt = $pdo->prepare("SELECT DISTINCT start_time, end_time FROM time_slots ORDER BY start_time ASC");
$stmt->execute();
$time_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedule for the teacher
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           c.name as class_name,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, sal.capacity, sal.room_type, sal.building, sal.floor,
           ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN classes c ON cs.class_id = c.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.teacher_id = ?
      AND cs.academic_session_id = (SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1)
      AND cs.schedule_date BETWEEN ? AND ?
    ORDER BY ts.day_of_week, ts.start_time ASC
");

$stmt->execute([
    $teacher['id'],
    $week_start_date,
    $week_end_date
]);
$schedule_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize schedule by day and time
$schedule = [];
foreach ($schedule_data as $class) {
    $day = $class['day_of_week'];
    $time = $class['start_time'];
    if (!isset($schedule[$day])) {
        $schedule[$day] = [];
    }
    $schedule[$day][$time] = $class;
}

$days = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 
         'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'];

// Calculate dates for each day of the week
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($current_week_start . ' +' . $i . ' days'));
    $day_name = strtolower(date('l', strtotime($date)));
    $week_dates[$day_name] = $date;
}

$is_current_week = $week_offset == 0;

// Get today's classes (always based on current date, not week offset)
$today_date = date('Y-m-d');
$today_day = strtolower(date('l'));
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           c.name as class_name,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, sal.capacity, sal.room_type, sal.building, sal.floor,
           ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN classes c ON cs.class_id = c.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.teacher_id = ?
      AND cs.academic_session_id = (SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1)
      AND cs.schedule_date = ?
    ORDER BY ts.start_time ASC
");
$stmt->execute([$teacher['id'], $today_date]);
$today_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming classes (next 3 days) - always based on current date
$upcoming_classes = [];
$current_date = new DateTime();
for ($i = 1; $i <= 3; $i++) {
    $future_date = clone $current_date;
    $future_date->modify("+$i days");
    $future_date_str = $future_date->format('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT cs.*, s.name as subject_name, s.code as subject_code,
               c.name as class_name,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               sal.name as salle_name, sal.capacity, sal.room_type, sal.building, sal.floor,
               ts.start_time, ts.end_time, ts.day_of_week
        FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
        JOIN classes c ON cs.class_id = c.id
        JOIN teachers t ON cs.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        WHERE cs.teacher_id = ?
          AND cs.academic_session_id = (SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1)
          AND cs.schedule_date = ?
        ORDER BY ts.start_time ASC
    
    ");
    $stmt->execute([$teacher['id'], $future_date_str]);
    $day_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($day_classes)) {
        $upcoming_classes = array_merge($upcoming_classes, $day_classes);
    }
}

// Calculate statistics for current academic session
$current_date = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           c.name as class_name,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, sal.capacity, sal.room_type, sal.building, sal.floor,
           ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN classes c ON cs.class_id = c.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    WHERE cs.teacher_id = ?
      AND cs.academic_session_id = (SELECT id FROM academic_sessions WHERE is_active = 1 LIMIT 1)
      AND cs.schedule_date >= acs.start_date 
      AND (acs.end_date IS NULL OR cs.schedule_date <= acs.end_date)
    ORDER BY cs.schedule_date, ts.start_time ASC
");
$stmt->execute([$teacher['id']]);
$all_schedule_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filter out past classes for statistics
$current_date_time = new DateTime();
$filtered_schedule_data = [];
$total_hours = 0;
$classes_per_day = [];

foreach ($all_schedule_data as $class) {
    $class_date = new DateTime($class['schedule_date'] . ' ' . $class['start_time']);
    
    // Only count classes that are today or in the future
    if ($class_date >= $current_date_time) {
        $filtered_schedule_data[] = $class;
        
        // Calculate duration
        $start = strtotime($class['start_time']);
        $end = strtotime($class['end_time']);
        $duration = ($end - $start) / 3600;
        $total_hours += $duration;
        
        // Count classes per day
        $day = date('l', strtotime($class['schedule_date']));
        if (!isset($classes_per_day[$day])) {
            $classes_per_day[$day] = 0;
        }
        $classes_per_day[$day]++;
    }
}

$total_classes = count($filtered_schedule_data);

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

        :root {
            --primary-color: #4e73df;
            --primary-light: #eef1fd;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --gray-100: #f8f9fc;
            --gray-200: #eaecf4;
            --gray-300: #dddfeb;
            --gray-600: #858796;
            --gray-800: #5a5c69;
        }
        
        /* Main Content */
        .main-content {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            position: relative;
        }
        
        /* Modern Modal Styling */
        .modal-content {
            border: none;
            border-radius: 0.5rem;
            overflow: hidden;
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            border: none;
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
        }

        .modal-title {
            font-weight: 700;
            font-size: 1.25rem;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            border-top: 1px solid var(--gray-200);
            padding: 1rem 1.5rem;
        }

        .bg-soft-primary { background-color: rgba(78, 115, 223, 0.1) !important; }
        .bg-soft-success { background-color: rgba(28, 200, 138, 0.1) !important; }
        .bg-soft-info { background-color: rgba(54, 185, 204, 0.1) !important; }

        /* Modern Schedule Container */
        .schedule-container {
            display: flex;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        /* Modern Subjects Sidebar */
        .subjects-sidebar {
            width: 280px;
            flex-shrink: 0;
            background: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: 0 0.125rem 0.375rem rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-200);
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            position: sticky;
            top: 1.5rem;
        }

        .subjects-sidebar h4 {
            margin: 0 0 1rem 0;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--gray-200);
            color: var(--gray-800);
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .subjects-sidebar h4 i {
            color: var(--primary-color);
        }

        .subject-item {
            padding: 0.75rem 1rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 0.5rem;
            border-left: 4px solid var(--primary-color);
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-200);
        }

        .subject-item:hover {
            background: var(--primary-light);
            transform: translateX(4px);
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.08);
        }

        .subject-item .fw-bold {
            color: var(--gray-800);
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .subject-item .small {
            color: var(--gray-600);
            font-size: 0.75rem;
        }

        /* Modern Timetable Styles */
        .timetable-container {
            flex: 1;
            overflow-x: auto;
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 0.125rem 0.375rem rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-200);
            padding: 1px;
        }

        .timetable-grid {
            display: grid;
            grid-template-columns: 80px repeat(7, 1fr);
            gap: 1px;
            background-color: var(--gray-200);
            min-width: 100%;
            width: max-content;
        }

        .timetable-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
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

        .timetable-time {
            background-color: var(--gray-100);
            padding: 0.5rem;
            text-align: center;
            font-size: 0.75rem;
            color: var(--gray-800);
            font-weight: 500;
            position: relative;
            border-right: 1px solid var(--gray-200);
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
            background-color: var(--gray-100);
        }

        /* Modern Schedule Block */
        .schedule-block {
            position: absolute;
            left: 4px;
            right: 4px;
            top: 2px;
            bottom: 2px;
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
            border-left: 4px solid var(--primary-color);
            background: linear-gradient(to right, rgba(78, 115, 223, 0.03) 0%, white 20%);
        }

        .schedule-block:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            z-index: 20;
            background: linear-gradient(to right, rgba(78, 115, 223, 0.05) 0%, #fcfdff 20%);
        }

        .schedule-block .subject-name {
            font-weight: 600;
            color: var(--gray-800);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
            text-align: center;
            line-height: 1.3;
            font-size: 0.8rem;
            padding: 0 0.25rem;
        }

        .schedule-block .schedule-time {
            font-size: 0.7rem;
            color: white;
            background: var(--primary-color);
            padding: 0.15rem 0.5rem;
            border-radius: 1rem;
            margin-top: 0.25rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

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
        
        /* Enhanced Card Styles */
        .card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            border-bottom: none;
            border-radius: 6px 6px 0 0 !important;
            
        }
        
        /* Enhanced Button Styles */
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
            transform: translateY(-1px);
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
        
        /* Modern Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            border-radius: 8px;
            padding: 25px;
            color: white;
            box-shadow: 0 4px 15px rgba(44, 62, 80, 0.1);
            margin-bottom: 25px;
        }
        
        .dashboard-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: white;
        }
        
        .dashboard-subtitle {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0;
        }
        
        .current-time {
            font-size: 1.3rem;
            font-weight: 600;
            color: #3498db;
            margin-bottom: 4px;
        }
        
        .current-date {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
        }

        /* Small Week Info and Navigation Controls */
        .week-info-small {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.85rem;
        }
        
        .week-date-range {
            color: #cecece;
            
        }
        
        .current-week-indicator {
            color: #28a745;
            font-size: 0.75rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .current-week-indicator i {
            font-size: 6px;
            color: #28a745;
        }
        
        .navigation-controls-small {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        
        .nav-btn-small {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
            font-size: 12px;
            transition: all 0.2s ease;
            border: 1px solid #dee2e6;
            background: #f8f9fa;
            color: #6c757d;
            cursor: pointer;
        }
        
        .nav-btn-small:hover {
            background: #e9ecef;
            color: #495057;
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .nav-btn-small.prev {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            border-color: #ff6b6b;
        }
        
        .nav-btn-small.prev:hover {
            background: linear-gradient(135deg, #ee5a52 0%, #d63031 100%);
            color: white;
        }
        
        .nav-btn-small.current {
            background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
            color: white;
            border-color: #74b9ff;
        }
        
        .nav-btn-small.current:hover {
            background: linear-gradient(135deg, #0984e3 0%, #0652DD 100%);
            color: white;
        }
        
        .nav-btn-small.next {
            background: linear-gradient(135deg, #55a3ff 0%, #2d3436 100%);
            color: white;
            border-color: #55a3ff;
        }
        
        .nav-btn-small.next:hover {
            background: linear-gradient(135deg, #2d3436 0%, #636e72 100%);
            color: white;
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
            
            .navigation-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .week-info {
                flex-direction: column;
                gap: 10px;
            }
            
            .navigation-controls {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .nav-btn {
                padding: 10px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Modern Sidebar -->
        
        <!-- Small Header -->
        <header class="small-header">
            <div class="header-content">
                <h4 class="header-title">Teacher Portal</h4>
                <div class="header-info d-flex align-items-center">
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
                                        <span class="ms-auto badge bg-danger rounded-pill"><?php echo $unread_messages; ?></span>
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
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="schedule.php">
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
                        <a class="nav-link" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Support Tickets</span>
                        </a>
                    </li>
                    

                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">



            <!-- Statistics Cards -->
    <div class="row mb-4 mt-4">
                <div class="col-md-3">
                    <div class="card bg-dark text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?php echo $total_classes; ?></h4>
                                    <p class="mb-0">Total Classes</p>
                        </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chalkboard fa-2x"></i>
                    </div>
                </div>
                            </div>
                        </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?php echo round($total_hours, 1); ?>h</h4>
                                    <p class="mb-0">Total Hours</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?php echo count($today_classes); ?></h4>
                                    <p class="mb-0">Today's Classes</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-calendar-day fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="mb-0"><?php echo count($upcoming_classes); ?></h4>
                                    <p class="mb-0">Upcoming Classes</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-calendar-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today's Classes & Upcoming Classes -->
            <div class="row mb-4">
                <!-- Today's Classes -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-calendar-day me-1"></i> Today's Classes
                                                </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($today_classes)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No classes scheduled for today</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($today_classes as $class): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($class['subject_name']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($class['class_name']); ?> • 
                                                    <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                                    <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                                </small>
                                            </div>
                                            <div class="btn-group">
                                                <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-clipboard-check"></i>
                                                </a>
                                                <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                        </div>
                                                </div>
                                    <?php endforeach; ?>
                                                </div>
                            <?php endif; ?>
                                                </div>
                                                </div>
                                            </div>

                <!-- Upcoming Classes -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-calendar-alt me-1"></i> Upcoming Classes
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($upcoming_classes)): ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-calendar-check fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">No upcoming classes</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach (array_slice($upcoming_classes, 0, 5) as $class): ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($class['subject_name']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($class['class_name']); ?> • 
                                                    <?php echo ucfirst($class['day_of_week']); ?> • 
                                                    <?php echo date('H:i', strtotime($class['start_time'])); ?> - 
                                                    <?php echo date('H:i', strtotime($class['end_time'])); ?>
                                                </small>
                                            </div>
                                            <div class="btn-group">
                                                <a href="attendance.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-clipboard-check"></i>
                                                </a>
                                                <a href="class_details.php?class_id=<?php echo $class['class_id']; ?>&subject_id=<?php echo $class['subject_id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

            <!-- Timetable Grid -->
    <div class="row">
        <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <h6 class="mb-0 me-3">
                                        <i class="fas fa-calendar-week me-1"></i> Weekly Schedule
                                    </h6>
                                    <div class="week-info-small">
                                        <span class="week-date-range" id="week-date-range">
                                            <?php echo date('M j', strtotime($week_start_date)); ?> - <?php echo date('M j, Y', strtotime($week_end_date)); ?>
                                        </span>
                                        <span class="current-week-indicator" id="current-week-indicator" style="display: <?php echo $is_current_week ? 'flex' : 'none'; ?>">
                                            <i class="fas fa-circle"></i> Current
                                        </span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="navigation-controls-small">
                                        <button type="button" class="nav-btn-small prev" data-week="<?php echo $week_offset - 1 ?>" title="Previous Week">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <button type="button" class="nav-btn-small current" data-week="0" title="Current Week">
                                            <i class="fas fa-calendar-day"></i>
                                        </button>
                                        <button type="button" class="nav-btn-small next" data-week="<?php echo $week_offset + 1 ?>" title="Next Week">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                        <!-- Fallback links for when JavaScript fails -->
                                        <div style="display: none;">
                                            <a href="?week=<?php echo $week_offset - 1 ?>" id="fallback-prev">Previous</a>
                                            <a href="?week=0" id="fallback-current">Current</a>
                                            <a href="?week=<?php echo $week_offset + 1 ?>" id="fallback-next">Next</a>
                                        </div>
                                    </div>
                                </div>
                    </div>
                </div>
                        <div class="card-body">
                            <div class="schedule-container">
                                <!-- Classes Sidebar -->
                                <div class="subjects-sidebar">
                                    <h4><i class="fas fa-chalkboard me-2"></i>Classes</h4>
                                    <div id="subjects_list">
                                        <!-- Classes will be populated by JavaScript -->
                            </div>
                        </div>
                                
                                <!-- Timetable -->
                                <div class="timetable-container">
                                    <div class="timetable-grid" id="timetable_grid">
                                        <!-- Grid will be rendered by JS -->
                                    </div>
                                    <div id="timetable-loading" style="display: none; text-align: center; padding: 20px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 20px;">
                                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                                        <p class="mt-2 mb-0">Loading schedule...</p>
                                    </div>
                                </div>
                                                            </div>
                        </div>
                </div>
            </div>
        </div>
    </div>

            <!-- Modern Modal for class details -->
            <div class="modal fade" id="classDetailsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content overflow-hidden">
                        <div class="modal-header text-white p-4">
                            <div>
                                <h5 class="modal-title fw-bold mb-1" id="modalSubjectName"></h5>
                                <div class="d-flex align-items-center text-white-50 small">
                                    <i class="fas fa-clock me-2"></i>
                                    <span id="modalTime"></span>
                        </div>
                    </div>
                            <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                        <div class="modal-body p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="bg-soft-primary rounded p-3 me-3">
                                    <i class="fas fa-chalkboard fa-2x text-primary"></i>
                            </div>
                                <div>
                                    <h6 class="mb-0 text-muted small">Class</h6>
                                    <p class="mb-0 fw-bold" id="modalClassName"></p>
                        </div>
                                                </div>
                            <div class="d-flex align-items-center mb-4">
                                <div class="bg-soft-success rounded p-3 me-3">
                                    <i class="fas fa-door-open fa-2x text-success"></i>
                                                </div>
                                <div>
                                    <h6 class="mb-0 text-muted small">Room</h6>
                                    <p class="mb-0 fw-bold" id="modalSalleName"></p>
                                                </div>
                                                </div>
                                                <div class="d-flex align-items-center">
                                <div class="bg-soft-info rounded p-3 me-3">
                                    <i class="fas fa-calendar-day fa-2x text-info"></i>
                                </div>
                                                    <div>
                                    <h6 class="mb-0 text-muted small">Day</h6>
                                    <p class="mb-0 fw-bold" id="modalDay"></p>
                                                    </div>
                                                </div>
                                                </div>
                        <div class="modal-footer bg-light p-3">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                                <i class="fas fa-times me-2"></i>Close
                            </button>
                        </div>
                </div>
            </div>
        </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<script>
// Render the timetable grid with dynamic time slots
(function() {
    // Get schedule data from PHP
    const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    const dayLabels = <?php echo json_encode($days); ?>;
    const weekDates = <?php echo json_encode($week_dates); ?>;
    const scheduleData = <?php echo json_encode($schedule_data); ?>;
    const timetableGrid = document.getElementById('timetable_grid');
    const subjectsList = document.getElementById('subjects_list');
    
    // Extract unique classes for the sidebar
    const classes = {};
    scheduleData.forEach(item => {
        if (!classes[item.class_id]) {
            classes[item.class_id] = {
                name: item.class_name,
                subject: item.subject_name,
                count: 0
            };
        }
        classes[item.class_id].count++;
    });
    
    // Populate classes sidebar
    Object.entries(classes).forEach(([id, classInfo]) => {
        const classEl = document.createElement('div');
        classEl.className = 'subject-item';
        classEl.innerHTML = `
            <div class="fw-bold">${classInfo.name}</div>
            <div class="text-muted small">${classInfo.subject} • ${classInfo.count} session${classInfo.count > 1 ? 's' : ''}</div>
        `;
        subjectsList.appendChild(classEl);
    });
    
    // Create time slots from 08:00 to 19:00 with 30-minute intervals
    const timeSlots = [];
    for (let hour = 8; hour < 20; hour++) {
        // Full hour
        timeSlots.push({
            time: `${String(hour).padStart(2, '0')}:00:00`,
            isHalfHour: false
        });
        // Half hour (except for 19:30)
        if (hour < 19) {
            timeSlots.push({
                time: `${String(hour).padStart(2, '0')}:30:00`,
                isHalfHour: true
            });
        }
    }
    
    // Helper function to convert time string to minutes since midnight
    function timeToMinutes(timeStr) {
        const [hours, minutes] = timeStr.split(':').map(Number);
        return hours * 60 + minutes;
    }
    
    // Helper function to format time for display
    function formatTime(timeStr) {
        return timeStr.substring(0, 5);
    }
    
    // Create header row with day names and dates
    const headerRow = document.createElement('div');
    headerRow.className = 'timetable-header';
    headerRow.textContent = 'Time';
    timetableGrid.appendChild(headerRow);
    
    days.forEach(day => {
        const dayHeader = document.createElement('div');
        dayHeader.className = 'timetable-header';
        const dayName = day.charAt(0).toUpperCase() + day.slice(1);
        const dateLabel = document.createElement('div');
        dateLabel.className = 'text-white-50';
        dateLabel.style.fontSize = '0.8em';
        dateLabel.textContent = weekDates[day] ? new Date(weekDates[day]).toLocaleDateString(undefined, { 
            day: '2-digit', 
            month: 'short', 
            year: 'numeric' 
        }) : '';
        dayHeader.innerHTML = `${dayName}<br>${dateLabel.outerHTML}`;
        timetableGrid.appendChild(dayHeader);
    });
    
    // Create time slots and cells
    timeSlots.forEach((slot, index) => {
        // Skip half-hour rows for better readability
        if (slot.isHalfHour) return;
        
        // Time column
        const timeCell = document.createElement('div');
        timeCell.className = 'timetable-time';
        timeCell.textContent = formatTime(slot.time);
        timeCell.style.gridRow = `span 2`;
        timetableGrid.appendChild(timeCell);
        
        // Create cells for each day
        days.forEach(day => {
            const cell = document.createElement('div');
            cell.className = 'timetable-cell';
            cell.style.gridRow = `span 2`;
            
            // Find classes for this day and time slot
            const currentTime = timeToMinutes(slot.time);
            const classesForSlot = scheduleData.filter(cls => {
                if (cls.day_of_week !== day) return false;
                
                const startTime = timeToMinutes(cls.start_time);
                const endTime = timeToMinutes(cls.end_time);
                
                return currentTime >= startTime && currentTime < endTime;
            });
            
            // Create blocks for classes
            const PIXELS_PER_MINUTE = 1;

            classesForSlot.forEach(cls => {
                const startTime = timeToMinutes(cls.start_time);
                const endTime = timeToMinutes(cls.end_time);
                const duration = endTime - startTime;

                if (currentTime === startTime) {
                    const block = document.createElement('div');
                    block.className = 'schedule-block';

                    const height = duration * PIXELS_PER_MINUTE;
                    block.style.height = `${height}px`;
                    block.style.top = '2px';
                    block.style.bottom = 'auto';

                    // Handle overlapping classes
                    const overlappingClasses = classesForSlot.length;
                    if (overlappingClasses > 1) {
                        const index = classesForSlot.indexOf(cls);
                        const widthPercent = 100 / overlappingClasses;
                        block.style.left = `${index * widthPercent}%`;
                        block.style.width = `${widthPercent}%`;
                    }

                    // Store class data for modal
                    block.dataset.subject = cls.subject_name;
                    block.dataset.class = cls.class_name;
                    block.dataset.salle = cls.salle_name;
                    block.dataset.startTime = cls.start_time;
                    block.dataset.endTime = cls.end_time;
                    block.dataset.day = day.charAt(0).toUpperCase() + day.slice(1);

                    // Block content
                    block.innerHTML = `
                        <div class="subject-name">${cls.subject_name}</div>
                        <div class="schedule-time">${formatTime(cls.start_time)} - ${formatTime(cls.end_time)}</div>
                    `;

                    // Add click event for modal
                    block.addEventListener('click', function () {
                        const modal = new bootstrap.Modal(document.getElementById('classDetailsModal'));
                        document.getElementById('modalSubjectName').textContent = this.dataset.subject;
                        document.getElementById('modalClassName').textContent = this.dataset.class;
                        document.getElementById('modalSalleName').textContent = this.dataset.salle;
                        document.getElementById('modalTime').textContent =
                            `${formatTime(this.dataset.startTime)} - ${formatTime(this.dataset.endTime)}`;
                        document.getElementById('modalDay').textContent = this.dataset.day;
                        modal.show();
                    });

                    cell.appendChild(block);
                }
            });
            
            timetableGrid.appendChild(cell);
        });
    });
    
    // Add a final time marker
    const finalTimeCell = document.createElement('div');
    finalTimeCell.className = 'timetable-time';
    finalTimeCell.textContent = '19:00';
    finalTimeCell.style.gridRow = 'span 1';
    timetableGrid.appendChild(finalTimeCell);
    
    // Add empty cells for the last row
    for (let i = 0; i < 7; i++) {
        const cell = document.createElement('div');
        cell.className = 'timetable-cell';
        cell.style.gridRow = 'span 1';
        timetableGrid.appendChild(cell);
    }
})();

// Export schedule function
function exportSchedule() {
    const scheduleData = <?php echo json_encode($schedule_data); ?>;
    const weekDates = <?php echo json_encode($week_dates); ?>;
    
    let csvContent = "Subject,Class,Day,Time,Room\n";
    
    scheduleData.forEach(classItem => {
        const day = classItem.day_of_week.charAt(0).toUpperCase() + classItem.day_of_week.slice(1);
        const time = `${classItem.start_time.substring(0, 5)} - ${classItem.end_time.substring(0, 5)}`;
        
        csvContent += `"${classItem.subject_name}","${classItem.class_name}","${day}","${time}","${classItem.salle_name}"\n`;
    });
    
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);
    link.setAttribute("href", url);
    link.setAttribute("download", "teacher_schedule.csv");
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Highlight today's classes in the timetable
function highlightTodayClasses() {
    const today = new Date().toLocaleDateString('en-US', { weekday: 'long' }).toLowerCase();
    const todayCells = document.querySelectorAll(`[data-day="${today}"]`);
    
    todayCells.forEach(cell => {
        cell.style.backgroundColor = 'rgba(255, 193, 7, 0.1)';
        cell.style.border = '2px solid #ffc107';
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

// AJAX Navigation Functions
function loadSchedule(weekOffset) {
    // Get elements with null checks
    const loadingElement = document.getElementById('timetable-loading');
    const gridElement = document.getElementById('timetable_grid');
    const dateRangeElement = document.getElementById('week-date-range');
    const currentIndicatorElement = document.getElementById('current-week-indicator');
    
    // Check if elements exist before proceeding
    if (!loadingElement || !gridElement || !dateRangeElement || !currentIndicatorElement) {
        console.error('Required elements not found');
        return;
    }
    
    // Show loading indicator
    loadingElement.style.display = 'block';
    gridElement.style.opacity = '0.5';
    
    // Update URL without page refresh
    const url = new URL(window.location);
    url.searchParams.set('week', weekOffset);
    window.history.pushState({}, '', url);
    
    // Fetch new schedule data
    fetch(`schedule_ajax.php?week=${weekOffset}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Update week date range
            if (dateRangeElement) {
                dateRangeElement.textContent = data.week_range;
            }
            
            // Update current week indicator
            if (currentIndicatorElement) {
                if (data.is_current_week) {
                    currentIndicatorElement.style.display = 'flex';
                } else {
                    currentIndicatorElement.style.display = 'none';
                }
            }
            
            // Update timetable grid
            if (gridElement) {
                gridElement.innerHTML = data.timetable_html;
            }
            
            // Update navigation buttons
            updateNavigationButtons(weekOffset);
            
            // Re-attach click events to new schedule blocks
            attachScheduleBlockEvents();
            
            // Hide loading indicator
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }
            if (gridElement) {
                gridElement.style.opacity = '1';
            }
            
            // Re-highlight today's classes
            setTimeout(highlightTodayClasses, 500);
        })
        .catch(error => {
            console.error('Error loading schedule:', error);
            // Hide loading indicator on error
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }
            if (gridElement) {
                gridElement.style.opacity = '1';
            }
            
            // Fallback to regular navigation
            console.log('Falling back to regular navigation...');
            window.location.href = `?week=${weekOffset}`;
        });
}

function updateNavigationButtons(currentWeek) {
    // Get navigation buttons with null checks
    const prevButton = document.querySelector('.nav-btn-small.prev');
    const nextButton = document.querySelector('.nav-btn-small.next');
    const allButtons = document.querySelectorAll('.nav-btn-small');
    
    // Update button data attributes
    if (prevButton) {
        prevButton.setAttribute('data-week', currentWeek - 1);
    }
    if (nextButton) {
        nextButton.setAttribute('data-week', currentWeek + 1);
    }
    
    // Update current button state
    allButtons.forEach(btn => {
        if (btn) {
            btn.classList.remove('current');
            if (parseInt(btn.getAttribute('data-week')) === 0) {
                btn.classList.add('current');
            }
        }
    });
}

// Function to attach click events to schedule blocks
function attachScheduleBlockEvents() {
    const scheduleBlocks = document.querySelectorAll('.schedule-block');
    const modalElement = document.getElementById('classDetailsModal');
    
    if (!modalElement) {
        console.warn('Modal element not found');
        return;
    }
    
    scheduleBlocks.forEach(block => {
        if (block) {
            block.addEventListener('click', function() {
                const modal = new bootstrap.Modal(modalElement);
                const subjectElement = document.getElementById('modalSubjectName');
                const classElement = document.getElementById('modalClassName');
                const salleElement = document.getElementById('modalSalleName');
                const timeElement = document.getElementById('modalTime');
                const dayElement = document.getElementById('modalDay');
                
                if (subjectElement && this.dataset.subject) {
                    subjectElement.textContent = this.dataset.subject;
                }
                if (classElement && this.dataset.class) {
                    classElement.textContent = this.dataset.class;
                }
                if (salleElement && this.dataset.salle) {
                    salleElement.textContent = this.dataset.salle;
                }
                if (timeElement && this.dataset.startTime && this.dataset.endTime) {
                    timeElement.textContent = `${this.dataset.startTime.substring(0, 5)} - ${this.dataset.endTime.substring(0, 5)}`;
                }
                if (dayElement && this.dataset.day) {
                    dayElement.textContent = this.dataset.day;
                }
                
                modal.show();
            });
        }
    });
}

// Add event listeners to navigation buttons
document.addEventListener('DOMContentLoaded', function() {
    const navButtons = document.querySelectorAll('.nav-btn-small');
    navButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const weekOffset = parseInt(this.getAttribute('data-week'));
            loadSchedule(weekOffset);
        });
    });
    
    // Attach initial schedule block events
    attachScheduleBlockEvents();
});

// Call highlight function after timetable is rendered
setTimeout(highlightTodayClasses, 1000);
</script>

<?php require_once 'includes/footer.php'; ?>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Initialize Bootstrap tooltips and popovers -->
<script>
    // Initialize all tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize all popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Initialize dropdowns
    var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });
</script> 