<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Debug logging (commented out for production)
// error_log("API Request: " . print_r($_POST, true));
// error_log("API GET: " . print_r($_GET, true));

// Check if user is logged in and has admin privileges
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get user roles from database
$stmt = $pdo->prepare("
    SELECT ur.name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user_roles = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Check if user has admin or super_admin role
if (!in_array('admin', $user_roles) && !in_array('super_admin', $user_roles)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access - Admin privileges required']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// error_log("Action: " . $action);

try {
    switch ($action) {
        case 'save_schedule':
        case 'save':
            handleSaveSchedule($pdo);
            break;
            
        case 'delete':
            handleDeleteSchedule($pdo);
            break;
            
        case 'get_schedules':
            handleGetSchedules($pdo);
            break;
            
        case 'get_summary':
            handleGetSummary($pdo);
            break;
            
        case 'get_teachers_by_subject':
            handleGetTeachersBySubject($pdo);
            break;
            
        case 'get_subsessions':
            handleGetSubsessions($pdo);
            break;
            
        case 'copy_week':
            handleCopyWeek($pdo);
            break;
            
        case 'get_classes_by_teacher':
            handleGetClassesByTeacher($pdo);
            exit;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    }
} catch (Exception $e) {
    // error_log("API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function handleSaveSchedule($pdo) {
    // Debug logging
    error_log("=== SAVE SCHEDULE DEBUG ===");
    error_log("POST data: " . print_r($_POST, true));
    
    $class_id = $_POST['class_id'] ?? null;
    $subject_id = $_POST['subject_id'] ?? null;
    $teacher_id = $_POST['teacher_id'] ?? null;
    $salle_id = $_POST['salle_id'] ?? null;
    $time_slot_id = $_POST['time_slot_id'] ?? null;
    $academic_session_id = $_POST['academic_session_id'] ?? null;
    $academic_subsession_id = $_POST['subsession_id'] ?? null;
    $schedule_id = $_POST['schedule_id'] ?? null;
    $day_of_week = $_POST['day_of_week'] ?? null;
    $start_time = $_POST['start_time'] ?? null;
    $end_time = $_POST['end_time'] ?? null;
    $schedule_date = $_POST['schedule_date'] ?? null;

    error_log("Parsed data: class_id=$class_id, subject_id=$subject_id, teacher_id=$teacher_id, salle_id=$salle_id, day=$day_of_week, start=$start_time, end=$end_time, date=$schedule_date");
    error_log("Session: $academic_session_id, Subsession: " . ($academic_subsession_id ?? 'NULL') . ", Schedule ID: " . ($schedule_id ?? 'NULL'));

    // error_log("Received data: class_id=$class_id, subject_id=$subject_id, teacher_id=$teacher_id, salle_id=$salle_id, day=$day_of_week, start=$start_time, end=$end_time");

    // Validate required fields
    if (!$class_id || !$subject_id || !$teacher_id || !$salle_id || !$academic_session_id || !$day_of_week || !$start_time || !$end_time || !$schedule_date) {
        $missing = [];
        if (!$class_id) $missing[] = 'class_id';
        if (!$subject_id) $missing[] = 'subject_id';
        if (!$teacher_id) $missing[] = 'teacher_id';
        if (!$salle_id) $missing[] = 'salle_id';
        if (!$academic_session_id) $missing[] = 'academic_session_id';
        if (!$day_of_week) $missing[] = 'day_of_week';
        if (!$start_time) $missing[] = 'start_time';
        if (!$end_time) $missing[] = 'end_time';
        if (!$schedule_date) $missing[] = 'schedule_date';
        
        echo json_encode(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing)]);
        return;
    }

    // Find or create time slot
    $stmt = $pdo->prepare("
        SELECT id FROM time_slots 
        WHERE day_of_week = ? AND start_time = ? AND end_time = ?
    ");
    $stmt->execute([$day_of_week, $start_time, $end_time]);
    $time_slot = $stmt->fetch();

    // Debug logging
    error_log("Time slot search - day: $day_of_week, start: $start_time, end: $end_time");
    error_log("Time slot found: " . ($time_slot ? 'YES' : 'NO'));

    if (!$time_slot) {
        // Create new time slot
        $stmt = $pdo->prepare("
            INSERT INTO time_slots (day_of_week, start_time, end_time) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$day_of_week, $start_time, $end_time]);
        $time_slot_id = $pdo->lastInsertId();
        error_log("Created new time slot: $time_slot_id");
    } else {
        $time_slot_id = $time_slot['id'];
        error_log("Using existing time slot: $time_slot_id");
    }

    // Check for schedule conflicts
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM class_schedules 
        WHERE class_id = ? AND time_slot_id = ? AND academic_session_id = ? AND schedule_date = ?
        " . ($academic_subsession_id ? "AND academic_subsession_id = ?" : "AND academic_subsession_id IS NULL")
        . ($schedule_id ? " AND id != ?" : "")
    );
    
    // Debug logging
    error_log("Conflict check - class_id: $class_id, time_slot_id: $time_slot_id, academic_session_id: $academic_session_id, schedule_date: $schedule_date, academic_subsession_id: " . ($academic_subsession_id ?? 'NULL') . ", schedule_id: " . ($schedule_id ?? 'NULL'));
    
    if ($schedule_id) {
        if ($academic_subsession_id) {
            $stmt->execute([$class_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id, $schedule_id]);
        } else {
            $stmt->execute([$class_id, $time_slot_id, $academic_session_id, $schedule_date, $schedule_id]);
        }
    } else {
        if ($academic_subsession_id) {
            $stmt->execute([$class_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id]);
        } else {
            $stmt->execute([$class_id, $time_slot_id, $academic_session_id, $schedule_date]);
        }
    }
    
    $conflict_count = $stmt->fetchColumn();
    error_log("Conflict count: $conflict_count");
    
    if ($conflict_count > 0) {
        echo json_encode(['success' => false, 'message' => 'Schedule conflict: This class already has a schedule for this time slot.']);
        return;
    }

    // Check for teacher conflicts
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM class_schedules 
        WHERE teacher_id = ? AND time_slot_id = ? AND academic_session_id = ? AND schedule_date = ?
        " . ($academic_subsession_id ? "AND academic_subsession_id = ?" : "AND academic_subsession_id IS NULL")
        . ($schedule_id ? " AND id != ?" : "")
    );
    
    if ($schedule_id) {
        if ($academic_subsession_id) {
            $stmt->execute([$teacher_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id, $schedule_id]);
        } else {
            $stmt->execute([$teacher_id, $time_slot_id, $academic_session_id, $schedule_date, $schedule_id]);
        }
    } else {
        if ($academic_subsession_id) {
            $stmt->execute([$teacher_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id]);
        } else {
            $stmt->execute([$teacher_id, $time_slot_id, $academic_session_id, $schedule_date]);
        }
    }
    
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Teacher conflict: This teacher already has a class at this time.']);
        return;
    }

    // Check for salle conflicts
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM class_schedules 
        WHERE salle_id = ? AND time_slot_id = ? AND academic_session_id = ? AND schedule_date = ?
        " . ($academic_subsession_id ? "AND academic_subsession_id = ?" : "AND academic_subsession_id IS NULL")
        . ($schedule_id ? " AND id != ?" : "")
    );
    
    if ($schedule_id) {
        if ($academic_subsession_id) {
            $stmt->execute([$salle_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id, $schedule_id]);
        } else {
            $stmt->execute([$salle_id, $time_slot_id, $academic_session_id, $schedule_date, $schedule_id]);
        }
    } else {
        if ($academic_subsession_id) {
            $stmt->execute([$salle_id, $time_slot_id, $academic_session_id, $schedule_date, $academic_subsession_id]);
        } else {
            $stmt->execute([$salle_id, $time_slot_id, $academic_session_id, $schedule_date]);
        }
    }
    
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Room conflict: This room is already occupied at this time.']);
        return;
    }

    if ($schedule_id) {
        // Update existing schedule
        $stmt = $pdo->prepare("
            UPDATE class_schedules 
            SET class_id = ?, subject_id = ?, teacher_id = ?, salle_id = ?, time_slot_id = ?, academic_session_id = ?, academic_subsession_id = ?, schedule_date = ?
            WHERE id = ?
        ");
        $success = $stmt->execute([$class_id, $subject_id, $teacher_id, $salle_id, $time_slot_id, $academic_session_id, $academic_subsession_id, $schedule_date, $schedule_id]);
        // error_log("Updating schedule $schedule_id: " . ($success ? 'success' : 'failed'));
    } else {
        // Create new schedule
        $stmt = $pdo->prepare("
            INSERT INTO class_schedules (class_id, subject_id, teacher_id, salle_id, time_slot_id, academic_session_id, academic_subsession_id, schedule_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $success = $stmt->execute([$class_id, $subject_id, $teacher_id, $salle_id, $time_slot_id, $academic_session_id, $academic_subsession_id, $schedule_date]);
        // error_log("Creating new schedule: " . ($success ? 'success' : 'failed'));
    }

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Schedule saved successfully']);
    } else {
        $error = $stmt->errorInfo();
        echo json_encode(['success' => false, 'message' => 'Error saving schedule: ' . $error[2]]);
    }
}

function handleDeleteSchedule($pdo) {
    // دعم استقبال schedule_id من POST أو JSON
    $schedule_id = $_POST['schedule_id'] ?? null;
    if (!$schedule_id) {
        $input = json_decode(file_get_contents('php://input'), true);
        $schedule_id = $input['schedule_id'] ?? null;
    }

    if (!$schedule_id) {
        echo json_encode(['success' => false, 'message' => 'Schedule ID is required']);
        return;
    }

    $stmt = $pdo->prepare("DELETE FROM class_schedules WHERE id = ?");
    $success = $stmt->execute([$schedule_id]);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Schedule deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting schedule']);
    }
}

function handleGetSchedules($pdo) {
    $class_id = $_GET['class_id'] ?? null;
    $session_id = $_GET['session_id'] ?? null;
    $week_start = $_GET['week_start'] ?? null;
    if (!$class_id || !$session_id || !$week_start) {
        echo json_encode(['success' => false, 'message' => 'Class ID, Session ID, and week_start are required']);
        return;
    }
    $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
    $query = "
        SELECT cs.*, s.name as subject_name, s.id as subject_id,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week
        FROM class_schedules cs
        JOIN subjects s ON cs.subject_id = s.id
        JOIN teachers t ON cs.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        WHERE cs.class_id = ? AND cs.academic_session_id = ?
          AND cs.schedule_date >= ? AND cs.schedule_date <= ?
        ORDER BY ts.day_of_week, ts.start_time
    ";
    $params = [$class_id, $session_id, $week_start, $week_end];
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'schedules' => $schedules]);
}

function handleGetSummary($pdo) {
    $class_id = $_GET['class_id'] ?? null;
    $session_id = $_GET['session_id'] ?? null;

    if (!$class_id || !$session_id) {
        echo json_encode(['success' => false, 'message' => 'Class ID and Session ID are required']);
        return;
    }

    // Get class and session names
    $stmt = $pdo->prepare("SELECT name FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $class_name = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT name FROM academic_sessions WHERE id = ?");
    $stmt->execute([$session_id]);
    $session_name = $stmt->fetchColumn();

    // Get schedules
    $stmt = $pdo->prepare("
        SELECT cs.*, s.name as subject_name,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week
        FROM class_schedules cs
        JOIN subjects s ON cs.subject_id = s.id
        JOIN teachers t ON cs.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        WHERE cs.class_id = ? AND cs.academic_session_id = ?
        ORDER BY ts.day_of_week, ts.start_time
    ");
    $stmt->execute([$class_id, $session_id]);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generate summary HTML
    $html = generateSummaryHTML($class_name, $session_name, $schedules);
    
    echo json_encode(['success' => true, 'html' => $html]);
}

function generateSummaryHTML($class_name, $session_name, $schedules) {
    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
    $time_slots = [];
    
    // Generate time slots from 8 AM to 6 PM
    for ($hour = 8; $hour <= 18; $hour++) {
        $start_time = sprintf('%02d:00', $hour);
        $end_time = sprintf('%02d:00', $hour + 1);
        $time_slots[] = [
            'start' => $start_time,
            'end' => $end_time,
            'display' => "$start_time - $end_time"
        ];
    }

    $html = "
    <div class='summary-container'>
        <h4 class='mb-3'>Timetable Summary - $class_name ($session_name)</h4>
        
        <div class='table-responsive'>
            <table class='summary-table'>
                <thead>
                    <tr>
                        <th class='time-header'>Time</th>";
    
    foreach ($days as $day) {
        $day_display = ucfirst($day);
        $html .= "<th class='day-header'>$day_display</th>";
    }
    
    $html .= "</tr></thead><tbody>";

    foreach ($time_slots as $slot) {
        $html .= "<tr>";
        $html .= "<td class='time-header'>{$slot['display']}</td>";
        
        foreach ($days as $day) {
            $schedule = null;
            foreach ($schedules as $s) {
                if ($s['day_of_week'] === $day && $s['start_time'] === $slot['start']) {
                    $schedule = $s;
                    break;
                }
            }
            
            if ($schedule) {
                $html .= "<td class='schedule-cell'>
                    <div class='schedule-info'>
                        <strong>{$schedule['subject_name']}</strong><br>
                        <small>{$schedule['teacher_name']}</small><br>
                        <small>{$schedule['salle_name']}</small>
                    </div>
                </td>";
            } else {
                $html .= "<td class='empty-cell'>-</td>";
            }
        }
        
        $html .= "</tr>";
    }
    
    $html .= "</tbody></table></div>";

    // Add summary statistics
    $total_schedules = count($schedules);
    $subjects_count = count(array_unique(array_column($schedules, 'subject_name')));
    $teachers_count = count(array_unique(array_column($schedules, 'teacher_name')));
    $rooms_count = count(array_unique(array_column($schedules, 'salle_name')));

    $html .= "
    <div class='summary-stats mt-4'>
        <div class='row'>
            <div class='col-md-3'>
                <div class='stat-card bg-primary text-white p-3 rounded'>
                    <h5>$total_schedules</h5>
                    <small>Total Sessions</small>
                </div>
            </div>
            <div class='col-md-3'>
                <div class='stat-card bg-success text-white p-3 rounded'>
                    <h5>$subjects_count</h5>
                    <small>Subjects</small>
                </div>
            </div>
            <div class='col-md-3'>
                <div class='stat-card bg-info text-white p-3 rounded'>
                    <h5>$teachers_count</h5>
                    <small>Teachers</small>
                </div>
            </div>
            <div class='col-md-3'>
                <div class='stat-card bg-warning text-white p-3 rounded'>
                    <h5>$rooms_count</h5>
                    <small>Rooms Used</small>
                </div>
            </div>
        </div>
    </div>";

    $html .= "</div>";

    return $html;
}

function handleGetTeachersBySubject($pdo) {
    $subject_id = $_GET['subject_id'] ?? null;

    if (!$subject_id) {
        echo json_encode(['success' => false, 'message' => 'Subject ID is required']);
        return;
    }

    $stmt = $pdo->prepare("
        SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name 
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        JOIN teacher_subjects ts ON t.id = ts.teacher_id
        WHERE ts.subject_id = ? AND t.is_active = 1 AND u.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$subject_id]);
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'teachers' => $teachers]);
}

function handleGetSubsessions($pdo) {
    $session_id = $_GET['session_id'] ?? null;

    if (!$session_id) {
        echo json_encode(['success' => false, 'message' => 'Session ID is required']);
        return;
    }

    $stmt = $pdo->prepare("
        SELECT id, name, start_date, end_date, is_active
        FROM academic_subsessions 
        WHERE session_id = ? 
        ORDER BY start_date
    ");
    $stmt->execute([$session_id]);
    $subsessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'subsessions' => $subsessions]);
}

function handleCopyWeek($pdo) {
    $class_id = $_POST['class_id'] ?? null;
    $session_id = $_POST['session_id'] ?? null;
    $source_week_start = $_POST['source_week_start'] ?? null;
    $target_week_start = $_POST['target_week_start'] ?? null;
    if (!$class_id || !$session_id || !$source_week_start || !$target_week_start) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
        return;
    }
    $source_start = new DateTime($source_week_start);
    $target_start = new DateTime($target_week_start);
    $interval_days = $target_start->diff($source_start)->days;
    // جلب جميع الحصص في أسبوع المصدر
    $source_end = clone $source_start;
    $source_end->modify('+6 days');
    $stmt = $pdo->prepare("SELECT * FROM class_schedules WHERE class_id = ? AND academic_session_id = ? AND schedule_date >= ? AND schedule_date <= ?");
    $stmt->execute([$class_id, $session_id, $source_start->format('Y-m-d'), $source_end->format('Y-m-d')]);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$schedules) {
        echo json_encode(['success' => false, 'message' => 'No schedules found in the source week.']);
        return;
    }
    $inserted = 0;
    foreach ($schedules as $sch) {
        // احسب اليوم الجديد
        $src_date = new DateTime($sch['schedule_date']);
        $days_offset = $src_date->diff($source_start)->days;
        $new_date = clone $target_start;
        $new_date->modify("+{$days_offset} days");
        // تحقق من عدم وجود حصة في نفس الوقت في الأسبوع الهدف
        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM class_schedules WHERE class_id = ? AND academic_session_id = ? AND schedule_date = ? AND time_slot_id = ?");
        $stmt2->execute([$class_id, $session_id, $new_date->format('Y-m-d'), $sch['time_slot_id']]);
        if ($stmt2->fetchColumn() > 0) {
            continue; // تجاوز إذا هناك تعارض
        }
        // انسخ الحصة
        $stmt3 = $pdo->prepare("INSERT INTO class_schedules (class_id, subject_id, teacher_id, salle_id, time_slot_id, academic_session_id, schedule_date, academic_subsession_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt3->execute([
            $sch['class_id'],
            $sch['subject_id'],
            $sch['teacher_id'],
            $sch['salle_id'],
            $sch['time_slot_id'],
            $sch['academic_session_id'],
            $new_date->format('Y-m-d'),
            $sch['academic_subsession_id']
        ]);
        $inserted++;
    }
    if ($inserted > 0) {
        echo json_encode(['success' => true, 'message' => "Copied $inserted schedules to target week."]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No schedules copied (possible conflicts in target week).']);
    }
}

function handleGetClassesByTeacher($pdo) {
    $teacher_id = $_GET['teacher_id'] ?? null;
    $subject_id = $_GET['subject_id'] ?? null;
    if (!$teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Teacher ID is required']);
        return;
    }
    $params = [$teacher_id];
    $sql = "SELECT DISTINCT c.id, c.name FROM teacher_classes tc JOIN classes c ON tc.class_id = c.id WHERE tc.teacher_id = ? AND c.is_active = 1";
    if ($subject_id) {
        $sql .= " AND tc.subject_id = ?";
        $params[] = $subject_id;
    }
    $sql .= " ORDER BY c.name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'classes' => $classes]);
}
?> 