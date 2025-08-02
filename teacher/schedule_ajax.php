<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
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
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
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

if (!$teacher) {
    http_response_code(404);
    echo json_encode(['error' => 'Teacher not found']);
    exit();
}

// Get week offset from request
$week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;

// Calculate the start of the week based on offset
$current_week_start = date('Y-m-d', strtotime('monday this week' . ($week_offset > 0 ? ' +' . $week_offset . ' weeks' : ($week_offset < 0 ? '-' . abs($week_offset) . ' weeks' : ''))));
$week_start_date = $current_week_start;
$week_end_date = date('Y-m-d', strtotime($week_start_date . ' +6 days'));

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

// Calculate dates for each day of the week
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($current_week_start . ' +' . $i . ' days'));
    $day_name = strtolower(date('l', strtotime($date)));
    $week_dates[$day_name] = $date;
}

$is_current_week = $week_offset == 0;

// Prepare response data
$response = [
    'week_range' => date('M j', strtotime($week_start_date)) . ' - ' . date('M j, Y', strtotime($week_end_date)),
    'is_current_week' => $is_current_week,
    'schedule_data' => $schedule_data,
    'week_dates' => $week_dates,
    'timetable_html' => generateTimetableHTML($schedule_data, $week_dates)
];

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);

function generateTimetableHTML($schedule_data, $week_dates) {
    $days = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 
             'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'];
    
    $html = '';
    
    // Create time slots from 08:00 to 19:00 with 30-minute intervals
    $timeSlots = [];
    for ($hour = 8; $hour < 20; $hour++) {
        // Full hour
        $timeSlots[] = [
            'time' => sprintf('%02d:00:00', $hour),
            'isHalfHour' => false
        ];
        // Half hour (except for 19:30)
        if ($hour < 19) {
            $timeSlots[] = [
                'time' => sprintf('%02d:30:00', $hour),
                'isHalfHour' => true
            ];
        }
    }
    
    // Create header row
    $html .= '<div class="timetable-header">Time</div>';
    foreach ($days as $day => $dayLabel) {
        $dateLabel = $week_dates[$day] ? date('M j', strtotime($week_dates[$day])) : '';
        $html .= '<div class="timetable-header">' . $dayLabel . '<br><small>' . $dateLabel . '</small></div>';
    }
    
    // Create time slots and cells
    foreach ($timeSlots as $slot) {
        // Skip half-hour rows for better readability
        if ($slot['isHalfHour']) continue;
        
        // Time column
        $html .= '<div class="timetable-time" style="grid-row: span 2;">' . substr($slot['time'], 0, 5) . '</div>';
        
        // Create cells for each day
        foreach ($days as $day => $dayLabel) {
            $html .= '<div class="timetable-cell" style="grid-row: span 2;">';
            
            // Find classes for this day and time slot
            $currentTime = strtotime($slot['time']);
            $classesForSlot = array_filter($schedule_data, function($cls) use ($day, $currentTime) {
                if ($cls['day_of_week'] !== $day) return false;
                
                $startTime = strtotime($cls['start_time']);
                $endTime = strtotime($cls['end_time']);
                
                return $currentTime >= $startTime && $currentTime < $endTime;
            });
            
            // Create blocks for classes
            foreach ($classesForSlot as $cls) {
                $startTime = strtotime($cls['start_time']);
                $endTime = strtotime($cls['end_time']);
                $duration = $endTime - $startTime;
                
                if (strtotime($slot['time']) === $startTime) {
                    $height = max(60, $duration / 60); // Minimum 60px height
                    $html .= '<div class="schedule-block" style="height: ' . $height . 'px; top: 2px; bottom: auto;" 
                                data-subject="' . htmlspecialchars($cls['subject_name']) . '"
                                data-class="' . htmlspecialchars($cls['class_name']) . '"
                                data-salle="' . htmlspecialchars($cls['salle_name']) . '"
                                data-start-time="' . $cls['start_time'] . '"
                                data-end-time="' . $cls['end_time'] . '"
                                data-day="' . ucfirst($day) . '">';
                    $html .= '<div class="subject-name">' . htmlspecialchars($cls['subject_name']) . '</div>';
                    $html .= '<div class="schedule-time">' . substr($cls['start_time'], 0, 5) . ' - ' . substr($cls['end_time'], 0, 5) . '</div>';
                    $html .= '</div>';
                }
            }
            
            $html .= '</div>';
        }
    }
    
    // Add final time marker
    $html .= '<div class="timetable-time" style="grid-row: span 1;">19:00</div>';
    
    // Add empty cells for the last row
    for ($i = 0; $i < 7; $i++) {
        $html .= '<div class="timetable-cell" style="grid-row: span 1;"></div>';
    }
    
    return $html;
}
?> 