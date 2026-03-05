<?php
$page_title = "Schedules Management - Timetable Builder";
require_once 'includes/header.php';

// Add statistics queries for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_schedules FROM class_schedules");
$stmt->execute();
$total_schedules = $stmt->fetch()['total_schedules'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_schedules FROM class_schedules cs JOIN classes c ON cs.class_id = c.id WHERE c.is_active = 1");
$stmt->execute();
$active_schedules = $stmt->fetch()['active_schedules'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_schedules FROM class_schedules cs JOIN classes c ON cs.class_id = c.id WHERE c.is_active = 0");
$stmt->execute();
$inactive_schedules = $stmt->fetch()['inactive_schedules'];

// Helper function to interpolate between two hex colors
function interpolateColor($color1_hex, $color2_hex, $factor) {
    // Remove # if present
    $color1_hex = ltrim($color1_hex, '#');
    $color2_hex = ltrim($color2_hex, '#');

    // Convert hex to RGB components
    $r1 = hexdec(substr($color1_hex, 0, 2));
    $g1 = hexdec(substr($color1_hex, 2, 2));
    $b1 = hexdec(substr($color1_hex, 4, 2));

    $r2 = hexdec(substr($color2_hex, 0, 2));
    $g2 = hexdec(substr($color2_hex, 2, 2));
    $b2 = hexdec(substr($color2_hex, 4, 2));

    // Interpolate each component
    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);

    // Convert back to hex
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Get primary and secondary colors from header.php scope
global $primary_color, $secondary_color;

$card_gradients = [];
$num_cards = 4; // Increased to 4 to match index.php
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

// Get data for the timetable builder
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.is_active = 1 
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$teachers = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM salles WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$salles = $stmt->fetchAll();

// Fix: fetch start_date and end_date for session date logic
$stmt = $pdo->prepare("SELECT id, name, start_date, end_date FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$academic_sessions = $stmt->fetchAll();

// Get selected parameters
$selected_class_id = isset($_GET['class_id']) ? $_GET['class_id'] : ($classes[0]['id'] ?? null);
$selected_session_id = isset($_GET['session_id']) ? $_GET['session_id'] : ($academic_sessions[0]['id'] ?? null);
$selected_subsession_id = isset($_GET['subsession_id']) ? $_GET['subsession_id'] : null;

// Get subsessions for the selected session
$subsessions = [];
if ($selected_session_id) {
    $stmt = $pdo->prepare("SELECT id, name FROM academic_subsessions WHERE session_id = ? ORDER BY start_date");
    $stmt->execute([$selected_session_id]);
    $subsessions = $stmt->fetchAll();
}

$existing_schedules = [];
if ($selected_class_id && $selected_session_id) {
    $query = "
        SELECT cs.*, s.name as subject_name, s.id as subject_id,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week,
               ass.name as subsession_name
        FROM class_schedules cs
        JOIN subjects s ON cs.subject_id = s.id
        JOIN teachers t ON cs.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN salles sal ON cs.salle_id = sal.id
        JOIN time_slots ts ON cs.time_slot_id = ts.id
        LEFT JOIN academic_subsessions ass ON cs.academic_subsession_id = ass.id
        WHERE cs.class_id = ? AND cs.academic_session_id = ?
    ";
    
    $params = [$selected_class_id, $selected_session_id];
    
    // Add subsession filter if selected
    if ($selected_subsession_id) {
        $query .= " AND cs.academic_subsession_id = ?";
        $params[] = $selected_subsession_id;
    }
    
    $query .= " ORDER BY ts.day_of_week, ts.start_time";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $existing_schedules = $stmt->fetchAll();
}

// Get selected session's start and end dates
$session_start_date = null;
$session_end_date = null;
if ($selected_session_id) {
    foreach ($academic_sessions as $sess) {
        if ($sess['id'] == $selected_session_id) {
            $session_start_date = $sess['start_date'];
            $session_end_date = $sess['end_date'];
            break;
        }
    }
}

// Calculate allowed range (2 weeks before and after)
$allowed_start_date = $session_start_date ? date('Y-m-d', strtotime($session_start_date . ' -14 days')) : null;
$allowed_end_date = $session_end_date ? date('Y-m-d', strtotime($session_end_date . ' +14 days')) : null;
?>

<script>
window.SCHEDULE_SESSION = {
    sessionStart: <?php echo ($session_start_date ?: $allowed_start_date) ? '"' . ($session_start_date ?: $allowed_start_date) . '"' : 'null'; ?>,
    sessionEnd: <?php echo ($session_end_date ?: $allowed_end_date) ? '"' . ($session_end_date ?: $allowed_end_date) . '"' : 'null'; ?>,
    allowedStart: <?php echo $allowed_start_date ? '"' . $allowed_start_date . '"' : 'null'; ?>,
    allowedEnd: <?php echo $allowed_end_date ? '"' . $allowed_end_date . '"' : 'null'; ?>
};
window.EXISTING_SCHEDULES = <?php echo json_encode($existing_schedules); ?>;
</script>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Enhanced Responsive Statistics Cards -->
<div class="row g-2 g-md-3 g-lg-4 mb-3 mb-md-4">
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_schedules); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Schedules</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-alt text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_schedules); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Schedules</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_schedules); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Schedules</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-times-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[3]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo count($classes); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Available Classes</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-school text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Timetable Builder Header -->
<div class="row g-3 g-md-4 mb-3 mb-md-4">
    <div class="col-12">
        <div class="card compact-card shadow-sm">
            <div class="card-header bg-white py-3 py-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <h5 class="mb-2 mb-sm-0 fw-bold text-dark">
                        <i class="fas fa-calendar-alt me-2 text-primary"></i>Timetable Builder
                    </h5>
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <button type="button" class="btn btn-success btn-sm" id="print_timetable">
                            <i class="fas fa-print me-1"></i>
                            <span class="d-none d-sm-inline">Print</span>
                        </button>
                        <button type="button" class="btn btn-info btn-sm" id="view_summary">
                            <i class="fas fa-table me-1"></i>
                            <span class="d-none d-sm-inline">Summary</span>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body py-3 py-md-4">
                <div class="row align-items-end g-2 g-md-3">
                    <div class="col-12 col-sm-12 col-md-4 mb-2 mb-md-0">
                        <label for="class_search" class="form-label form-label-sm fw-bold mb-1">Select Class</label>
                        <div class="position-relative">
                            <input type="text" class="form-control form-control-sm" id="class_search" placeholder="Search classes..." autocomplete="off">
                            <select class="form-control form-control-sm" id="class_selector" style="display: none;">
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo $class['id']; ?>" 
                                            <?php echo $selected_class_id == $class['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="" disabled>No classes found</option>
                            </select>
                            <div id="class_search_results" class="position-absolute w-100 bg-white border rounded shadow-sm" style="display: none; z-index: 1000; max-height: 200px; overflow-y: auto;"></div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-12 col-md-4 mb-2 mb-md-0">
                        <label for="session_selector" class="form-label form-label-sm fw-bold mb-1">Academic Session</label>
                        <select class="form-control form-control-sm" id="session_selector">
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>" 
                                        <?php echo $selected_session_id == $session['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-12 col-md-4 mb-2 mb-md-0">
                        <label for="subsession_selector" class="form-label form-label-sm fw-bold mb-1">Sub Session</label>
                        <select class="form-control form-control-sm" id="subsession_selector">
                            <option value="">All Sub Sessions</option>
                            <?php foreach ($subsessions as $subsession): ?>
                                <option value="<?php echo $subsession['id']; ?>" 
                                        <?php echo $selected_subsession_id == $subsession['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subsession['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Navigation Controls -->
<div class="row g-3 g-md-4 mb-3 mb-md-4">
    <div class="col-12">
        <div class="card compact-card shadow-sm">
            <div class="card-body py-3 py-md-4">
                <div class="row align-items-center g-2 g-md-3">
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="prev_week_btn" title="Previous week">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="today_btn" title="Go to current week">
                            <span class="d-none d-sm-inline">Today</span>
                            <span class="d-sm-none">Now</span>
                        </button>
                    </div>
                    <div class="col text-center">
                        <span id="current_week_label" class="fw-bold text-primary fs-6 fs-md-5"></span>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="next_week_btn" title="Next week">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary btn-sm" id="copy_week_btn" title="Copy this week's schedule">
                            <i class="fas fa-copy me-1"></i>
                            <span class="d-none d-sm-inline">Copy Week</span>
                            <span class="d-sm-none">Copy</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Timetable Builder Interface -->
<div class="row g-3 g-md-4">
    <!-- Enhanced Responsive Draggable Subjects Panel -->
    <div class="col-12 col-lg-3 mb-3 mb-lg-0">
        <div class="card compact-card shadow-sm h-100">
            <div class="card-header bg-white py-3 py-md-4">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-list me-2 text-primary"></i>
                    <span class="d-none d-sm-inline">Available Subjects</span>
                    <span class="d-sm-none">Subjects</span>
                </h6>
            </div>
            <div class="card-body py-3 py-md-4" id="subjects_panel">
                <div class="mb-3">
                    <input type="text" class="form-control form-control-sm" id="subject_search" 
                           placeholder="Search subjects..." autocomplete="off">
                </div>
                <div class="subjects-list" id="subjects_list">
                    <?php foreach ($subjects as $index => $subject): ?>
                        <div class="subject-item" 
                             draggable="true" 
                             data-subject-id="<?php echo $subject['id']; ?>"
                             data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>"
                             data-subject-index="<?php echo $index; ?>"
                             data-total-subjects="<?php echo count($subjects); ?>">
                            <div class="subject-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="subject-content">
                                <div class="subject-name"><?php echo htmlspecialchars($subject['name']); ?></div>
                                <div class="subject-drag-hint d-none d-sm-block">Drag to timetable</div>
                                <div class="subject-drag-hint d-sm-none">Tap to add</div>
                            </div>
                            <div class="subject-drag-indicator">
                                <i class="fas fa-grip-vertical"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Responsive Timetable Grid -->
    <div class="col-12 col-lg-9">
        <div class="card compact-card shadow-sm h-100">
            <div class="card-header bg-white py-3 py-md-4">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-calendar-week me-2 text-primary"></i>
                    <span class="d-none d-sm-inline">Weekly Timetable</span>
                    <span class="d-sm-none">Timetable</span>
                </h6>
            </div>
            <div class="card-body py-3 py-md-4">
                <div class="timetable-container">
                    <div class="timetable-grid" id="timetable_grid">
                        <!-- Time slots will be generated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Schedule Details Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-calendar-plus me-2"></i>
                    <span class="d-none d-sm-inline">Schedule Details</span>
                    <span class="d-sm-none">Schedule</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <form id="schedule_form">
                    <input type="hidden" id="schedule_id" name="schedule_id">
                    <input type="hidden" id="time_slot_id" name="time_slot_id">
                    <input type="hidden" id="day_of_week" name="day_of_week">
                    <input type="hidden" id="start_time" name="start_time">
                    <input type="hidden" id="end_time" name="end_time">
                    <input type="hidden" id="schedule_date" name="schedule_date">
                    
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="subject_id" class="form-label form-label-sm fw-bold">Subject</label>
                            <select class="form-control form-control-sm" id="subject_id" name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="teacher_id" class="form-label form-label-sm fw-bold">Teacher</label>
                            <select class="form-control form-control-sm" id="teacher_id" name="teacher_id" required>
                                <option value="">Select Teacher</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Teachers are automatically filtered based on the selected subject</small>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="salle_id" class="form-label form-label-sm fw-bold">Room</label>
                            <select class="form-control form-control-sm" id="salle_id" name="salle_id" required>
                                <option value="">Select Room</option>
                                <?php foreach ($salles as $salle): ?>
                                    <option value="<?php echo $salle['id']; ?>">
                                        <?php echo htmlspecialchars($salle['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label class="form-label form-label-sm fw-bold">Time Slot</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="custom_start_time" class="form-label form-label-sm small">Start Time</label>
                                    <input type="time" class="form-control form-control-sm" id="custom_start_time" name="custom_start_time">
                                </div>
                                <div class="col-6">
                                    <label for="custom_end_time" class="form-label form-label-sm small">End Time</label>
                                    <input type="time" class="form-control form-control-sm" id="custom_end_time" name="custom_end_time">
                                </div>
                            </div>
                            <input type="hidden" class="form-control form-control-sm" id="time_display" readonly>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer p-3 p-md-4">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="fas fa-times-circle me-2"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="save_schedule">
                    <i class="fas fa-save me-2"></i>Save Schedule
                </button>
                <button type="button" class="btn btn-danger btn-sm" id="delete_schedule" style="display: none;">
                    <i class="fas fa-trash me-2"></i>Delete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Timetable Summary Modal -->
<div class="modal fade" id="summaryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-table me-2"></i>
                    <span class="d-none d-sm-inline">Timetable Summary</span>
                    <span class="d-sm-none">Summary</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div id="summary_content">
                    <!-- Summary will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Copy Week Modal -->
<div class="modal fade" id="copyWeekModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-copy me-2"></i>
                    <span class="d-none d-sm-inline">Copy Week</span>
                    <span class="d-sm-none">Copy</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <form id="copy_week_form">
                    <div class="mb-3">
                        <label for="target_week_start" class="form-label form-label-sm fw-bold">Select Target Week Start Date</label>
                        <input type="date" class="form-control form-control-sm" id="target_week_start" name="target_week_start" required>
                        <small class="form-text text-muted">The week you want to copy the schedule to.</small>
                    </div>
                </form>
                <div id="copy_week_status" class="mt-3"></div>
            </div>
            <div class="modal-footer p-3 p-md-4">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="fas fa-times-circle me-2"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="confirm_copy_week">
                    <i class="fas fa-copy me-2"></i>Copy
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Custom CSS for Timetable -->
<style>
.timetable-container {
    overflow-x: auto;
    overflow-y: auto;
}

.timetable-grid {
    display: grid;
    grid-template-columns: 70px repeat(7, 1fr);
    gap: 1px;
    background-color: #dee2e6;
    border: 1px solid #dee2e6;
    min-width: 750px;
}

.timetable-header {
    background-color: #f8f9fa;
    padding: 6px;
    text-align: center;
    font-weight: 600;
    font-size: 0.75rem;
    border-bottom: 2px solid #dee2e6;
    color: #495057;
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
    background: <?php echo $header_gradients[$i]; ?>;
    color: white;
}
<?php endfor; ?>

.timetable-time {
    background-color: #f8f9fa;
    padding: 6px;
    text-align: center;
    font-size: 0.75rem;
    font-weight: 600;
    border-right: 2px solid #dee2e6;
    color: #495057;
}

.timetable-cell {
    background-color: white;
    min-height: 50px;
    padding: 4px;
    position: relative;
    border: 1px solid #e9ecef;
    transition: background-color 0.2s;
}

.timetable-cell:hover {
    background-color: #f8f9fa;
}

.timetable-cell.drag-over {
    background-color: #e3f2fd;
    border: 2px dashed #2196f3;
}

.schedule-block {
    background: var(--primary-color);
    color: white;
    padding: 6px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.7rem;
    position: relative;
    transition: all 0.2s;
    min-height: 35px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    overflow: hidden;
}

.schedule-block:hover {
    transform: scale(1.02);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.schedule-block .subject-name {
    font-weight: 600;
    margin-bottom: 2px;
    font-size: 0.75rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.schedule-block .room-info {
    font-size: 0.65rem;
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
    color: #3498db;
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
    color: #3498db;
    font-size: 0.7rem;
}

.schedule-block .edit-icon {
    position: absolute;
    top: 2px;
    right: 2px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.2s;
    cursor: pointer;
    font-size: 0.6rem;
}

.schedule-block:hover .edit-icon {
    opacity: 1;
}

.schedule-block .edit-icon:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.1);
}

.subjects-list {
    height: 500px;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 5px;
}

.subject-item {
    color: white;
    padding: 12px;
    margin: 8px 0;
    border-radius: 12px;
    cursor: grab;
    transition: all 0.3s ease;
    user-select: none;
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.subject-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.subject-item:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.subject-item:hover::before {
    opacity: 1;
}

.subject-item:active {
    cursor: grabbing;
    transform: translateY(-1px) scale(0.98);
}

.subject-item.dragging {
    opacity: 0.7;
    transform: rotate(5deg) scale(1.05);
    box-shadow: 0 12px 35px rgba(0,0,0,0.3);
}

.subject-icon {
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    backdrop-filter: blur(10px);
}

.subject-icon i {
    font-size: 16px;
    color: white;
}

.subject-content {
    flex: 1;
    min-width: 0;
}

.subject-name {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.subject-drag-hint {
    font-size: 11px;
    opacity: 0.8;
    font-style: italic;
}

.subject-drag-indicator {
    opacity: 0.6;
    transition: opacity 0.3s ease;
}

.subject-item:hover .subject-drag-indicator {
    opacity: 1;
}

.subject-drag-indicator i {
    font-size: 14px;
    color: rgba(255,255,255,0.8);
}

/* Custom scrollbar for subjects list */
.subjects-list::-webkit-scrollbar {
    width: 6px;
}

.subjects-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.subjects-list::-webkit-scrollbar-thumb {
    background: <?php echo $card_gradients[0]; ?>;
    border-radius: 3px;
}

.subjects-list::-webkit-scrollbar-thumb:hover {
    background: <?php echo $card_gradients[1]; ?>;
}

.time-slots {
    display: flex;
    flex-direction: column;
}

.time-slot {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8em;
    color: #6c757d;
}

/* Loading spinner */
.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Summary table styles */
.summary-table {
    width: 100%;
    border-collapse: collapse;
}

.summary-table th,
.summary-table td {
    border: 1px solid #dee2e6;
    padding: 8px;
    text-align: center;
}

.summary-table th {
    background-color: #f8f9fa;
    font-weight: bold;
}

.summary-table .day-header {
    background-color: #e3f2fd;
    font-weight: bold;
}

.summary-table .time-header {
    background-color: #f5f5f5;
    font-weight: bold;
    width: 100px;
}

.summary-table .schedule-cell {
    background-color: #e3f2fd;
    padding: 8px;
    vertical-align: middle;
}

.summary-table .schedule-info {
    text-align: center;
}

.summary-table .empty-cell {
    background-color: #f8f9fa;
    color: #6c757d;
    font-style: italic;
}

.stat-card {
    text-align: center;
    margin-bottom: 15px;
}

.stat-card h5 {
    margin: 0;
    font-size: 2rem;
    font-weight: bold;
}

.stat-card small {
    font-size: 0.9rem;
    opacity: 0.9;
}

/* Form validation styles */
.is-invalid {
    border-color: #dc3545 !important;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
}

.invalid-feedback {
    display: block;
    width: 100%;
    margin-top: 0.25rem;
    font-size: 0.875em;
    color: #dc3545;
}

/* Dashboard cards styling */
.stats-card {
    transition: transform 0.2s ease-in-out;
}
.stats-card:hover {
    transform: translateY(-2px);
}

/* Compact card styling */
.compact-card {
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: box-shadow 0.2s ease-in-out;
}

.compact-card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.compact-card .card-header {
    border-bottom: 1px solid #e9ecef;
    font-weight: 600;
}

.compact-card .card-body {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
}

/* Class search styling */
.class-search-item {
    padding: 8px 12px;
    cursor: pointer;
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
}

.class-search-item:hover {
    background-color: #f8f9fa;
}

.class-search-item.selected {
    background-color: #e3f2fd;
    color: #1976d2;
}

.class-search-item:last-child {
    border-bottom: none;
}

/* Ensure table content stays on one line and is smaller */
.table th, .table td {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 150px; /* Adjust as needed */
}

/* Medium size for action buttons in table */
.table .btn {
    padding: 0.35rem 0.7rem; /* Slightly larger padding */
    font-size: 0.85rem; /* Slightly larger font size */
}

.table .btn i {
    font-size: 0.85rem; /* Match icon size to font size */
}
</style>

<!-- Enhanced Responsive CSS for Mobile Experience -->
<style>
/* Mobile-First Responsive Utilities */
.fs-4 { font-size: 1.5rem !important; }
.fs-md-3 { font-size: 1.75rem !important; }
.fs-lg-2 { font-size: 2rem !important; }
.fs-6 { font-size: 0.875rem !important; }
.fs-md-5 { font-size: 1rem !important; }

/* Enhanced Statistics Cards Responsiveness */
.stats-card {
    transition: all 0.3s ease;
    min-height: 120px;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

/* Mobile Statistics Cards - Compact Design */
@media (max-width: 767.98px) {
    .stats-card {
        margin-bottom: 0.75rem !important;
    }
    
    .stats-card .card-body {
        padding: 0.75rem !important;
        min-height: 80px;
    }
    
    .stats-card h3 {
        font-size: 1.25rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .stats-card p {
        font-size: 0.75rem !important;
        margin-bottom: 0 !important;
    }
    
    .stats-card i {
        font-size: 1.5rem !important;
        opacity: 0.6;
    }
    
    /* Reduce spacing between cards on mobile */
    .row.g-2.g-md-3.g-lg-4 {
        margin-bottom: 1rem !important;
    }
    
    /* Make cards more compact on very small screens */
    @media (max-width: 575.98px) {
        .stats-card .card-body {
            padding: 0.5rem !important;
            min-height: 70px;
        }
        
        .stats-card h3 {
            font-size: 1.1rem !important;
        }
        
        .stats-card p {
            font-size: 0.7rem !important;
        }
        
        .stats-card i {
            font-size: 1.25rem !important;
        }
    }
}

/* Tablet Statistics Cards - Medium size */
@media (min-width: 768px) and (max-width: 991.98px) {
    .stats-card .card-body {
        padding: 1rem !important;
    }
    
    .stats-card h3 {
        font-size: 1.5rem !important;
    }
    
    .stats-card p {
        font-size: 0.85rem !important;
    }
    
    .stats-card i {
        font-size: 1.75rem !important;
    }
}

/* Desktop Statistics Cards - Full size */
@media (min-width: 992px) {
    .stats-card .card-body {
        padding: 1.25rem !important;
    }
    
    .stats-card h3 {
        font-size: 1.75rem !important;
    }
    
    .stats-card p {
        font-size: 0.9rem !important;
    }
    
    .stats-card i {
        font-size: 2rem !important;
    }
}

/* Mobile Timetable Optimizations */
@media (max-width: 767.98px) {
    .timetable-grid {
        min-width: 600px;
        grid-template-columns: 60px repeat(7, 1fr);
    }
    
    .timetable-header {
        padding: 4px !important;
        font-size: 0.7rem !important;
    }
    
    .timetable-time {
        padding: 4px !important;
        font-size: 0.7rem !important;
    }
    
    .timetable-cell {
        min-height: 40px !important;
        padding: 2px !important;
    }
    
    .schedule-block {
        min-height: 30px !important;
        padding: 4px !important;
    }
    
    .schedule-block .subject-name {
        font-size: 0.7rem !important;
    }
    
    .schedule-block .room-info {
        font-size: 0.6rem !important;
    }
}

/* Extra Small Mobile Timetable */
@media (max-width: 575.98px) {
    .timetable-grid {
        min-width: 500px;
        grid-template-columns: 50px repeat(7, 1fr);
    }
    
    .timetable-header {
        padding: 3px !important;
        font-size: 0.65rem !important;
    }
    
    .timetable-time {
        padding: 3px !important;
        font-size: 0.65rem !important;
    }
    
    .timetable-cell {
        min-height: 35px !important;
        padding: 1px !important;
    }
    
    .schedule-block {
        min-height: 25px !important;
        padding: 3px !important;
    }
    
    .schedule-block .subject-name {
        font-size: 0.65rem !important;
    }
    
    .schedule-block .room-info {
        font-size: 0.55rem !important;
    }
}

/* Enhanced Responsive Subjects Panel */
@media (max-width: 767.98px) {
    .subjects-list {
        height: 300px;
        max-height: 50vh;
    }
}

@media (max-width: 575.98px) {
    .subjects-list {
        height: 250px;
        max-height: 40vh;
    }
}

@media (max-width: 767.98px) {
    .subject-item {
        padding: 10px;
        margin: 6px 0;
        gap: 10px;
    }
}

@media (max-width: 575.98px) {
    .subject-item {
        padding: 8px;
        margin: 4px 0;
        gap: 8px;
    }
    
    .subject-icon {
        width: 35px;
        height: 35px;
    }
    
    .subject-icon i {
        font-size: 14px;
    }
    
    .subject-name {
        font-size: 13px;
    }
    
    .subject-drag-hint {
        font-size: 10px;
    }
    
    .subject-drag-indicator i {
        font-size: 12px;
    }
}

/* Enhanced Button Responsiveness */
.btn {
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Badge Responsiveness */
.badge {
    font-size: 0.7rem;
    padding: 0.35em 0.65em;
}

@media (max-width: 575.98px) {
    .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
}

/* Modal Responsiveness */
@media (max-width: 575.98px) {
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-body, .modal-footer {
        padding: 1rem !important;
    }
    
    .form-control-sm {
        font-size: 16px; /* Prevent zoom on iOS */
    }
}

/* Enhanced Typography */
.text-primary {
    color: var(--primary-color) !important;
}

.fw-bold {
    font-weight: 600 !important;
}

/* Responsive Spacing */
.g-3.g-md-4 {
    --bs-gutter-x: 1rem;
    --bs-gutter-y: 1rem;
}

@media (min-width: 768px) {
    .g-3.g-md-4 {
        --bs-gutter-x: 1.5rem;
        --bs-gutter-y: 1.5rem;
    }
}

/* Enhanced Shadows */
.shadow-sm {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
}

/* Responsive Padding */
.p-3.p-md-4 {
    padding: 1rem !important;
}

@media (min-width: 768px) {
    .p-3.p-md-4 {
        padding: 1.5rem !important;
    }
}

/* Mobile-First Responsive Layout */
@media (max-width: 991.98px) {
    .col-lg-3 {
        margin-bottom: 1rem;
    }
    
    .timetable-container {
        margin-top: 1rem;
    }
}

/* Enhanced Mobile Experience */
@media (max-width: 767.98px) {
    .card-header h5, .card-header h6 {
        font-size: 1rem !important;
    }
    
    .btn-sm {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
    
    .form-control-sm {
        font-size: 16px !important;
    }
    
    .modal-dialog {
        margin: 0.25rem;
    }
}

/* Print Styles */
@media print {
    .btn, .modal, .subjects-list {
        display: none !important;
    }
    
    .timetable-grid {
        min-width: none !important;
        width: 100% !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .card-header {
        background: none !important;
        border: none !important;
    }
}
</style>

<!-- JavaScript for Timetable Builder -->
<script>
class TimetableBuilder {
    constructor() {
        this.days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        this.currentWeekStart = this.getInitialWeekStart();
        this.allowedStart = window.SCHEDULE_SESSION.allowedStart;
        this.allowedEnd = window.SCHEDULE_SESSION.allowedEnd;
        this.timeSlots = this.generateTimeSlots();
        this.schedules = [];
        this.currentClassId = document.getElementById('class_selector').value;
        this.currentSessionId = document.getElementById('session_selector').value;
        this.init();
    }

    generateTimeSlots() {
        const slots = [];
        for (let hour = 8; hour <= 18; hour++) {
            const startTime = `${hour.toString().padStart(2, '0')}:00:00`;
            const endTime = `${(hour + 1).toString().padStart(2, '0')}:00:00`;
            slots.push({
                id: `slot_${hour}`,
                start: startTime,
                end: endTime,
                display: `${hour.toString().padStart(2, '0')}:00 - ${(hour + 1).toString().padStart(2, '0')}:00`
            });
        }
        return slots;
    }

    getInitialWeekStart() {
        let sessionStart = window.SCHEDULE_SESSION.sessionStart;
        if (!sessionStart || sessionStart === 'null' || isNaN(new Date(sessionStart))) {
            sessionStart = window.SCHEDULE_SESSION.allowedStart;
        }
        if (!sessionStart || sessionStart === 'null' || isNaN(new Date(sessionStart))) {
            sessionStart = this.formatDate(new Date());
        }
        return this.getWeekStart(sessionStart);
    }

    getWeekStart(dateStr) {
        const date = new Date(dateStr);
        const day = date.getDay();
        const diff = (day === 0 ? -6 : 1) - day; // Monday as start
        date.setDate(date.getDate() + diff);
        date.setHours(0,0,0,0);
        return date;
    }

    formatDate(date) {
        return date.toISOString().slice(0, 10);
    }

    formatDisplayDate(date) {
        return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
    }

    init() {
        const todayBtn = document.getElementById('today_btn');
        todayBtn.addEventListener('click', (e) => {
            e.preventDefault();
            this.goToToday();
        });
        
        // Disable Today button if current date is outside session dates
        this.updateTodayButtonState();
        document.getElementById('prev_week_btn').addEventListener('click', (e) => {
            e.preventDefault();
            this.changeWeek(-1);
        });
        document.getElementById('next_week_btn').addEventListener('click', (e) => {
            e.preventDefault();
            this.changeWeek(1);
        });
        document.getElementById('class_selector').addEventListener('change', (e) => {
            this.currentClassId = e.target.value;
            this.loadSchedules();
        });
        document.getElementById('session_selector').addEventListener('change', (e) => {
            this.currentSessionId = e.target.value;
            this.loadSchedules();
        });
        // Modal save button
        document.getElementById('save_schedule').addEventListener('click', () => {
            this.saveSchedule();
        });
        // Modal delete button (optional, if you want to support delete)
        if (document.getElementById('delete_schedule')) {
            document.getElementById('delete_schedule').addEventListener('click', () => {
                this.deleteSchedule();
            });
        }
        this.updateWeekLabel();
        this.renderTimetable();
        this.setupDragAndDrop();
        this.loadSchedules(); // Initial load
        document.getElementById('copy_week_btn').addEventListener('click', () => {
            // افتح المودال
            const modal = new bootstrap.Modal(document.getElementById('copyWeekModal'));
            // عيّن تاريخ البداية الحالي كقيمة افتراضية للأسبوع الهدف (أو الأسبوع التالي)
            const weekStart = this.formatDate(this.currentWeekStart);
            const targetInput = document.getElementById('target_week_start');
            const nextWeek = new Date(this.currentWeekStart);
            nextWeek.setDate(nextWeek.getDate() + 7);
            targetInput.value = this.formatDate(nextWeek);
            document.getElementById('copy_week_status').innerHTML = '';
            modal.show();
        });
        document.getElementById('confirm_copy_week').addEventListener('click', async () => {
            const targetDate = document.getElementById('target_week_start').value;
            if (!targetDate) {
                document.getElementById('copy_week_status').innerHTML = '<div class="alert alert-danger">Please select a target week start date.</div>';
                return;
            }
            document.getElementById('copy_week_status').innerHTML = '<span class="loading"></span> Copying...';
            // أرسل الطلب إلى السيرفر
            const weekStart = this.formatDate(this.currentWeekStart);
            const url = `api/schedule_actions.php?action=copy_week`;
            const formData = new FormData();
            formData.append('class_id', this.currentClassId);
            formData.append('session_id', this.currentSessionId);
            formData.append('source_week_start', weekStart);
            formData.append('target_week_start', targetDate);
            try {
                const response = await fetch(url, { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    document.getElementById('copy_week_status').innerHTML = '<div class="alert alert-success">Week copied successfully!</div>';
                    // أعد تحميل الجدول للأسبوع الهدف
                    this.currentWeekStart = new Date(targetDate);
                    this.updateWeekLabel();
                    this.loadSchedules();
                    setTimeout(() => {
                        bootstrap.Modal.getInstance(document.getElementById('copyWeekModal')).hide();
                    }, 1000);
                } else {
                    document.getElementById('copy_week_status').innerHTML = `<div class="alert alert-danger">${result.message || 'Error copying week.'}</div>`;
                }
            } catch (error) {
                document.getElementById('copy_week_status').innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
            }
        });
        
        // Print timetable functionality
        document.getElementById('print_timetable').addEventListener('click', () => {
            this.printTimetable();
        });
        
        // Summary functionality
        document.getElementById('view_summary').addEventListener('click', () => {
            this.showSummary();
        });
    }

    printTimetable() {
        // Get current class and session info
        const classSelector = document.getElementById('class_selector');
        const sessionSelector = document.getElementById('session_selector');
        const className = classSelector.options[classSelector.selectedIndex].text;
        const sessionName = sessionSelector.options[sessionSelector.selectedIndex].text;
        const weekLabel = document.getElementById('current_week_label').textContent;
        
        // Create print window content
        const printContent = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Weekly Timetable - ${className}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .print-header { text-align: center; margin-bottom: 20px; }
                    .print-header h1 { color: #333; margin-bottom: 5px; }
                    .print-header p { color: #666; margin: 0; }
                    .timetable-grid { 
                        display: grid; 
                        grid-template-columns: 80px repeat(7, 1fr); 
                        gap: 1px; 
                        background-color: #dee2e6; 
                        border: 1px solid #dee2e6; 
                        width: 100%; 
                        max-width: 1000px; 
                        margin: 0 auto; 
                    }
                    .timetable-header { 
                        background-color: #f8f9fa; 
                        padding: 8px; 
                        text-align: center; 
                        font-weight: bold; 
                        border-bottom: 2px solid #dee2e6; 
                        font-size: 12px; 
                    }
                    /* Header-specific colors for print using interpolateColor function */
                    <?php for ($i = 0; $i < $num_headers; $i++): ?>
                    .timetable-header.timetable-header-th-<?php echo $i; ?> {
                        background: <?php echo $header_gradients[$i]; ?> !important;
                        color: white !important;
                    }
                    <?php endfor; ?>
                    .timetable-time { 
                        background-color: #f8f9fa; 
                        padding: 6px; 
                        text-align: center; 
                        font-size: 11px; 
                        font-weight: bold; 
                        border-right: 2px solid #dee2e6; 
                    }
                    .timetable-cell { 
                        background-color: white; 
                        min-height: 50px; 
                        padding: 4px; 
                        border: 1px solid #e9ecef; 
                        position: relative; 
                    }
                    .schedule-block { 
                        background: #007bff; 
                        color: white; 
                        padding: 6px; 
                        border-radius: 4px; 
                        font-size: 10px; 
                        min-height: 35px; 
                        display: flex; 
                        flex-direction: column; 
                        justify-content: center; 
                        overflow: hidden; 
                    }
                    .schedule-block .subject-name { 
                        font-weight: 600; 
                        margin-bottom: 2px; 
                        font-size: 11px; 
                        white-space: nowrap; 
                        overflow: hidden; 
                        text-overflow: ellipsis; 
                    }
                    .schedule-block .room-info { 
                        font-size: 9px; 
                        color: #6b7280;
                        white-space: nowrap; 
                        overflow: hidden; 
                        text-overflow: ellipsis; 
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 0.25rem;
                    }
                    
                    .schedule-block .room-info i {
                        color: #007bff;
                        font-size: 8px;
                    }
                    @media print {
                        body { margin: 0; }
                        .timetable-grid { max-width: none; }
                    }
                </style>
            </head>
            <body>
                <div class="print-header">
                    <h1>Weekly Timetable</h1>
                    <p><strong>Class:</strong> ${className} | <strong>Session:</strong> ${sessionName}</p>
                    <p><strong>Week:</strong> ${weekLabel}</p>
                </div>
                <div class="timetable-grid">
                    ${document.getElementById('timetable_grid').innerHTML}
                </div>
            </body>
            </html>
        `;
        
        // Open print window
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.focus();
        
        // Wait for content to load then print
        printWindow.onload = function() {
            printWindow.print();
            printWindow.close();
        };
    }

    showSummary() {
        // Get current class and session info
        const classSelector = document.getElementById('class_selector');
        const sessionSelector = document.getElementById('session_selector');
        const className = classSelector.options[classSelector.selectedIndex].text;
        const sessionName = sessionSelector.options[sessionSelector.selectedIndex].text;
        const weekLabel = document.getElementById('current_week_label').textContent;
        
        // Calculate statistics
        const totalSchedules = this.schedules.length;
        const schedulesByDay = {};
        const schedulesBySubject = {};
        const schedulesByTeacher = {};
        const schedulesByRoom = {};
        
        this.schedules.forEach(schedule => {
            // Count by day
            schedulesByDay[schedule.day_of_week] = (schedulesByDay[schedule.day_of_week] || 0) + 1;
            
            // Count by subject
            schedulesBySubject[schedule.subject_name] = (schedulesBySubject[schedule.subject_name] || 0) + 1;
            
            // Count by teacher
            schedulesByTeacher[schedule.teacher_name] = (schedulesByTeacher[schedule.teacher_name] || 0) + 1;
            
            // Count by room
            schedulesByRoom[schedule.salle_name] = (schedulesByRoom[schedule.salle_name] || 0) + 1;
        });
        
        // Create summary content
        let summaryHTML = `
            <div class="row">
                <div class="col-12 mb-3">
                    <div class="alert alert-info">
                        <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Week Overview</h6>
                        <p class="mb-1"><strong>Class:</strong> ${className}</p>
                        <p class="mb-1"><strong>Session:</strong> ${sessionName}</p>
                        <p class="mb-0"><strong>Week:</strong> ${weekLabel}</p>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h3 class="text-primary">${totalSchedules}</h3>
                            <p class="mb-0">Total Schedules</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h3 class="text-success">${Object.keys(schedulesBySubject).length}</h3>
                            <p class="mb-0">Subjects</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h3 class="text-info">${Object.keys(schedulesByTeacher).length}</h3>
                            <p class="mb-0">Teachers</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h3 class="text-warning">${Object.keys(schedulesByRoom).length}</h3>
                            <p class="mb-0">Rooms</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Schedules by Day</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;
        
        // Add day statistics
        const dayNames = {
            'monday': 'Monday', 'tuesday': 'Tuesday', 'wednesday': 'Wednesday',
            'thursday': 'Thursday', 'friday': 'Friday', 'saturday': 'Saturday', 'sunday': 'Sunday'
        };
        
        Object.keys(dayNames).forEach(day => {
            const count = schedulesByDay[day] || 0;
            summaryHTML += `
                                        <tr>
                                            <td>${dayNames[day]}</td>
                                            <td><span class="badge bg-primary">${count}</span></td>
                                        </tr>`;
        });
        
        summaryHTML += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-book me-2"></i>Schedules by Subject</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th>Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;
        
        // Add subject statistics
        Object.entries(schedulesBySubject).forEach(([subject, count]) => {
            summaryHTML += `
                                        <tr>
                                            <td>${subject}</td>
                                            <td><span class="badge bg-success">${count}</span></td>
                                        </tr>`;
        });
        
        summaryHTML += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Schedules by Teacher</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Teacher</th>
                                            <th>Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;
        
        // Add teacher statistics
        Object.entries(schedulesByTeacher).forEach(([teacher, count]) => {
            summaryHTML += `
                                        <tr>
                                            <td>${teacher}</td>
                                            <td><span class="badge bg-info">${count}</span></td>
                                        </tr>`;
        });
        
        summaryHTML += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-door-open me-2"></i>Schedules by Room</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Room</th>
                                            <th>Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;
        
        // Add room statistics
        Object.entries(schedulesByRoom).forEach(([room, count]) => {
            summaryHTML += `
                                        <tr>
                                            <td>${room}</td>
                                            <td><span class="badge bg-warning">${count}</span></td>
                                        </tr>`;
        });
        
        summaryHTML += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
        
        // Update modal content and show
        document.getElementById('summary_content').innerHTML = summaryHTML;
        const summaryModal = new bootstrap.Modal(document.getElementById('summaryModal'));
        summaryModal.show();
    }

    async loadSchedules() {
        try {
            const weekStart = this.formatDate(this.currentWeekStart);
            const url = `api/schedule_actions.php?action=get_schedules&class_id=${this.currentClassId}&session_id=${this.currentSessionId}&week_start=${weekStart}`;
            const response = await fetch(url);
            const result = await response.json();
            if (result.success) {
                this.schedules = result.schedules;
                this.renderTimetable();
                this.setupDragAndDrop();
            } else {
                this.schedules = [];
                this.renderTimetable();
            }
        } catch (error) {
            this.schedules = [];
            this.renderTimetable();
        }
    }

    changeWeek(offset) {
        const newStart = new Date(this.currentWeekStart);
        newStart.setDate(newStart.getDate() + offset * 7);
        const allowedStart = new Date(this.allowedStart);
        const allowedEnd = new Date(this.allowedEnd);
        if (newStart < allowedStart || newStart > allowedEnd) return;
        this.currentWeekStart = newStart;
        this.updateWeekLabel();
        this.loadSchedules();
    }

    updateTodayButtonState() {
        const today = new Date();
        const sessionStart = new Date(window.SCHEDULE_SESSION.sessionStart);
        const sessionEnd = new Date(window.SCHEDULE_SESSION.sessionEnd);
        const todayBtn = document.getElementById('today_btn');
        
        // Disable button if today is outside the academic session dates
        todayBtn.disabled = today < sessionStart || today > sessionEnd;
        if (todayBtn.disabled) {
            todayBtn.title = 'Current date is outside the academic session dates';
            todayBtn.classList.add('disabled');
        } else {
            todayBtn.title = 'Go to current week';
            todayBtn.classList.remove('disabled');
        }
    }

    goToToday() {
        const today = new Date();
        const weekStart = this.getWeekStart(today);
        const allowedStart = new Date(this.allowedStart);
        const allowedEnd = new Date(this.allowedEnd);
        
        // If today is outside allowed range, snap to the nearest allowed date
        if (weekStart < allowedStart) {
            this.currentWeekStart = allowedStart;
        } else if (weekStart > allowedEnd) {
            this.currentWeekStart = allowedEnd;
        } else {
            this.currentWeekStart = weekStart;
        }
        
        this.updateWeekLabel();
        this.loadSchedules();
    }

    updateWeekLabel() {
        const weekStart = new Date(this.currentWeekStart);
        const weekEnd = new Date(weekStart);
        weekEnd.setDate(weekStart.getDate() + 6);
        document.getElementById('current_week_label').textContent =
            this.formatDisplayDate(weekStart) + ' - ' + this.formatDisplayDate(weekEnd);
    }

    renderTimetable() {
        const grid = document.getElementById('timetable_grid');
        grid.innerHTML = '';
        // Header row
        const headerRow = document.createElement('div');
        headerRow.className = 'timetable-header timetable-header-th-0';
        headerRow.textContent = 'Time';
        grid.appendChild(headerRow);
        // Day headers with day and date
        for (let i = 0; i < this.days.length; i++) {
            const dayHeader = document.createElement('div');
            dayHeader.className = `timetable-header timetable-header-th-${i + 1}`;
            const dayDate = new Date(this.currentWeekStart);
            dayDate.setDate(dayDate.getDate() + i);
            // Day name
            const dayName = document.createElement('div');
            dayName.textContent = this.days[i].charAt(0).toUpperCase() + this.days[i].slice(1);
            // Date below
            const dateLabel = document.createElement('div');
            dateLabel.className = 'text-muted';
            dateLabel.style.fontSize = '0.9em';
            dateLabel.textContent = dayDate.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
            dayHeader.appendChild(dayName);
            dayHeader.appendChild(dateLabel);
            grid.appendChild(dayHeader);
        }
        // تتبع الخانات المغطاة
        const coveredCells = {};
        // Time slots and cells
        this.timeSlots.forEach((slot, slotIdx) => {
            // Time column
            const timeCell = document.createElement('div');
            timeCell.className = 'timetable-time';
            timeCell.textContent = slot.display;
            grid.appendChild(timeCell);
            // Day columns
            for (let i = 0; i < this.days.length; i++) {
                const day = this.days[i];
                const cell = document.createElement('div');
                cell.className = 'timetable-cell';
                cell.dataset.day = day;
                cell.dataset.timeSlot = slot.id;
                cell.dataset.startTime = slot.start;
                cell.dataset.endTime = slot.end;
                // Set the date for this cell
                const cellDate = new Date(this.currentWeekStart);
                cellDate.setDate(cellDate.getDate() + i + 1);
                cell.dataset.date = this.formatDate(cellDate);
                // مفتاح الخانة
                const cellKey = `${cell.dataset.date}_${day}_${slot.start}`;
                // إذا كانت هذه الخانة مغطاة مسبقاً، لا ترسم أي شيء
                if (coveredCells[cellKey]) {
                    grid.appendChild(cell);
                    continue;
                }
                // ابحث عن حصة تبدأ في هذه الخانة
                const schedule = this.schedules.find(s => {
                    if (s.day_of_week !== day || s.schedule_date !== cell.dataset.date) return false;
                    // وقت الحصة
                    const schStart = s.start_time;
                    // وقت الخانة
                    const slotStart = slot.start;
                    // تحويل للثواني
                    function toSec(t) { const [h,m,s] = t.split(':'); return parseInt(h)*3600+parseInt(m)*60+parseInt(s); }
                    const schStartSec = toSec(schStart);
                    const slotStartSec = toSec(slotStart);
                    // الحصة تبدأ داخل هذه الخانة
                    return (schStartSec >= slotStartSec && schStartSec < slotStartSec + 3600);
                });
                if (schedule) {
                    // احسب كم خانة تغطيها الحصة
                    const schStartMin = (() => { const [h,m,s]=schedule.start_time.split(':'); return parseInt(h)*60+parseInt(m)+(parseInt(s)||0)/60; })();
                    const schEndMin = (() => { const [h,m,s]=schedule.end_time.split(':'); return parseInt(h)*60+parseInt(m)+(parseInt(s)||0)/60; })();
                    const slotStartMin = (() => { const [h,m,s]=slot.start.split(':'); return parseInt(h)*60+parseInt(m)+(parseInt(s)||0)/60; })();
                    let durationMin = schEndMin - schStartMin;
                    let slotDuration = 60; // كل خانة ساعة
                    let slotsCovered = Math.ceil(durationMin / slotDuration);
                    // غطِ الخانات التالية
                    for (let k = 0; k < slotsCovered; k++) {
                        const nextSlotIdx = slotIdx + k;
                        if (nextSlotIdx >= this.timeSlots.length) break;
                        const nextSlot = this.timeSlots[nextSlotIdx];
                        const nextCellKey = `${cell.dataset.date}_${day}_${nextSlot.start}`;
                        coveredCells[nextCellKey] = true;
                    }
                    // مرر عدد الخانات المغطاة إلى addScheduleBlockToCell
                    this.addScheduleBlockToCell(cell, schedule, slotsCovered, schStartMin, slotStartMin, durationMin);
                }
                // Click handler to open modal
                cell.addEventListener('click', () => {
                    this.openScheduleModal({
                        subjectId: schedule ? schedule.subject_id : '',
                        subjectName: schedule ? schedule.subject_name : ''
                    }, cell, schedule || null);
                });
                grid.appendChild(cell);
            }
        });
    }

    setupDragAndDrop() {
        // Make subjects draggable
        const subjectItems = document.querySelectorAll('.subject-item');
        subjectItems.forEach(item => {
            item.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/plain', JSON.stringify({
                    subjectId: item.dataset.subjectId,
                    subjectName: item.dataset.subjectName
                }));
                item.classList.add('dragging');
            });
            item.addEventListener('dragend', () => {
                item.classList.remove('dragging');
            });
        });
        // Setup drop zones
        const timetableGrid = document.getElementById('timetable_grid');
        timetableGrid.addEventListener('dragover', (e) => {
            e.preventDefault();
            const cell = e.target.closest('.timetable-cell');
            if (cell) {
                cell.classList.add('drag-over');
            }
        });
        timetableGrid.addEventListener('dragleave', (e) => {
            const cell = e.target.closest('.timetable-cell');
            if (cell) {
                cell.classList.remove('drag-over');
            }
        });
        timetableGrid.addEventListener('drop', (e) => {
            e.preventDefault();
            const cell = e.target.closest('.timetable-cell');
            if (cell) {
                cell.classList.remove('drag-over');
                const data = JSON.parse(e.dataTransfer.getData('text/plain'));
                this.openScheduleModal(data, cell);
                // Reset the drag state
                document.querySelectorAll('.dragging').forEach(el => el.classList.remove('dragging'));
            }
        });
    }

    addScheduleBlockToCell(cell, schedule, slotsCovered = 1, schStartMin = null, slotStartMin = null, durationMin = null) {
        cell.innerHTML = '';
        const block = document.createElement('div');
        block.className = 'schedule-block';
        block.dataset.scheduleId = schedule.id;
        block.dataset.subjectId = schedule.subject_id;
        block.dataset.subjectName = schedule.subject_name;
        block.dataset.teacherName = schedule.teacher_name;
        block.dataset.salleName = schedule.salle_name;
        block.dataset.dayOfWeek = schedule.day_of_week;
        block.dataset.startTime = schedule.start_time;
        block.dataset.endTime = schedule.end_time;
        
        // Calculate top and height for long blocks
        let top = 0;
        if (schStartMin !== null && slotStartMin !== null) {
            if (schStartMin > slotStartMin) {
                top = ((schStartMin - slotStartMin) / 60) * 100;
            }
        }
        let height = 100 * slotsCovered;
        if (durationMin !== null) {
            height = (durationMin / 60) * 100;
            if (height > 100) { 
                height *= 1.037;
            }
        }
        
        block.style.position = 'absolute';
        block.style.left = '0';
        block.style.right = '0';
        
        block.style.width = '100%';
        block.style.top = top + '%';
        block.style.height = height + '%';
        block.style.zIndex = 2;
        block.style.boxSizing = 'border-box';
        
        // Create edit icon
        const editIcon = document.createElement('div');
        editIcon.className = 'edit-icon';
        editIcon.innerHTML = '<i class="fas fa-edit"></i>';
        editIcon.title = 'Edit Schedule';
        
        // Add click event to edit icon
        editIcon.addEventListener('click', (e) => {
            e.stopPropagation();
            this.openScheduleModal({
                subjectId: schedule.subject_id,
                subjectName: schedule.subject_name
            }, cell, schedule);
        });
        
        block.innerHTML = `
            <div class="subject-name">${schedule.subject_name}</div>
            <div class="room-info">
                <i class="fas fa-map-marker-alt"></i>
                <span>${schedule.salle_name}</span>
            </div>
            <div class="view-icon">
                <i class="fas fa-eye"></i>
            </div>
        `;
        
        // Add edit icon to block
        block.appendChild(editIcon);
        
        cell.style.position = 'relative';
        cell.appendChild(block);
    }

    openScheduleModal(subjectData, cell, existingSchedule = null) {
        const modalElement = document.getElementById('scheduleModal');
        const modal = bootstrap.Modal.getInstance(modalElement) || new bootstrap.Modal(modalElement);
        
        // Clean up any existing modal instances and backdrops
        const cleanupModal = () => {
            document.body.classList.remove('modal-open');
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => backdrop.remove());
        };
        
        // Add event listener for when the modal is hidden
        const onModalHidden = () => {
            modalElement.removeEventListener('hidden.bs.modal', onModalHidden);
            cleanupModal();
            // Re-enable body scrolling
            document.body.style.overflow = '';
            document.body.style.paddingRight = ''; // Reset any padding added by Bootstrap
        };
        
        // Remove any existing listeners to prevent duplicates
        modalElement.removeEventListener('hidden.bs.modal', onModalHidden);
        modalElement.addEventListener('hidden.bs.modal', onModalHidden);
        
        // Handle modal close button and overlay click
        const closeButtons = modalElement.querySelectorAll('[data-bs-dismiss="modal"]');
        closeButtons.forEach(button => {
            button.onclick = () => {
                modal.hide();
            };
        });
        
        // Handle ESC key press
        document.onkeydown = (e) => {
            if (e.key === 'Escape' && modalElement.classList.contains('show')) {
                modal.hide();
            }
        };
        
        // Fill form data
        const subjectSelect = document.getElementById('subject_id');
        subjectSelect.value = subjectData.subjectId || '';
        // Only trigger change if a subject is pre-selected
        if (subjectSelect.value) {
            subjectSelect.dispatchEvent(new Event('change'));
        } else {
            // Clear teacher dropdown if no subject
            const teacherSelect = document.getElementById('teacher_id');
            teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
        }
        document.getElementById('time_slot_id').value = cell.dataset.timeSlot;
        document.getElementById('day_of_week').value = cell.dataset.day;
        document.getElementById('start_time').value = cell.dataset.startTime;
        document.getElementById('end_time').value = cell.dataset.endTime;
        document.getElementById('schedule_date').value = cell.dataset.date;
        document.getElementById('time_display').value = `${cell.dataset.startTime} - ${cell.dataset.endTime}`;
        if (existingSchedule) {
            document.getElementById('schedule_id').value = existingSchedule.id;
            document.getElementById('teacher_id').value = existingSchedule.teacher_id;
            document.getElementById('salle_id').value = existingSchedule.salle_id;
            document.getElementById('delete_schedule').style.display = 'block';
            document.getElementById('custom_start_time').value = existingSchedule.start_time ? existingSchedule.start_time.slice(0,5) : '';
            document.getElementById('custom_end_time').value = existingSchedule.end_time ? existingSchedule.end_time.slice(0,5) : '';
        } else {
            document.getElementById('schedule_id').value = '';
            document.getElementById('teacher_id').value = '';
            document.getElementById('salle_id').value = '';
            document.getElementById('delete_schedule').style.display = 'none';
            document.getElementById('custom_start_time').value = cell.dataset.startTime ? cell.dataset.startTime.slice(0,5) : '';
            document.getElementById('custom_end_time').value = cell.dataset.endTime ? cell.dataset.endTime.slice(0,5) : '';
        }
        // Reset form validation
        document.getElementById('teacher_id').classList.remove('is-invalid');
        document.getElementById('salle_id').classList.remove('is-invalid');
        // Only load teachers if a subject is selected
        if (subjectSelect.value) {
            this.loadTeachersForSubject(subjectSelect.value);
        }
        modal.show();
    }
    async loadTeachersForSubject(subjectId) {
        try {
            const response = await fetch(`api/schedule_actions.php?action=get_teachers_by_subject&subject_id=${subjectId}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();
            if (result.success) {
                const teacherSelect = document.getElementById('teacher_id');
                const currentValue = teacherSelect.value;
                teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
                result.teachers.forEach(teacher => {
                    const option = document.createElement('option');
                    option.value = teacher.id;
                    option.textContent = teacher.name;
                    if (teacher.id == currentValue) {
                        option.selected = true;
                    }
                    teacherSelect.appendChild(option);
                });
                if (result.teachers.length === 0) {
                    const option = document.createElement('option');
                    option.value = '';
                    option.textContent = 'No teachers available for this subject';
                    option.disabled = true;
                    teacherSelect.appendChild(option);
                }
            } else {
                console.error('Error loading teachers:', result.message);
            }
        } catch (error) {
            console.error('Error loading teachers for subject:', error);
        }
    }

    async saveSchedule() {
        // Gather form data
        const form = document.getElementById('schedule_form');
        const formData = new FormData(form);
        formData.append('action', 'save');
        formData.append('class_id', this.currentClassId);
        formData.append('academic_session_id', this.currentSessionId);
        formData.append('custom_start_time', document.getElementById('custom_start_time').value);
        formData.append('custom_end_time', document.getElementById('custom_end_time').value);
        formData.set('start_time', document.getElementById('custom_start_time').value);
        formData.set('end_time', document.getElementById('custom_end_time').value);
        // Show loading state
        const saveButton = document.getElementById('save_schedule');
        const originalText = saveButton.innerHTML;
        saveButton.innerHTML = '<span class="loading"></span> Saving...';
        saveButton.disabled = true;
        try {
            const response = await fetch('api/schedule_actions.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                // Properly close modal and remove backdrop
                const modalEl = document.getElementById('scheduleModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) {
                    modalInstance.hide();
                } else {
                    // If no instance found, manually hide and clean up
                    modalEl.classList.remove('show');
                    modalEl.style.display = 'none';
                    document.body.classList.remove('modal-open');
                    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                }
                this.loadSchedules();
            } else {
                alert(result.message || 'Error saving schedule');
            }
        } catch (error) {
            alert('Error saving schedule: ' + error.message);
        } finally {
            saveButton.innerHTML = originalText;
            saveButton.disabled = false;
        }
    }

    async deleteSchedule() {
        const scheduleId = document.getElementById('schedule_id').value;
        if (!scheduleId) {
            alert('No schedule selected for deletion.');
            return;
        }
        if (!confirm('Are you sure you want to delete this schedule?')) {
            return;
        }
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('schedule_id', scheduleId);
            const response = await fetch('api/schedule_actions.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                const modalEl = document.getElementById('scheduleModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.hide();
                document.body.classList.remove('modal-open');
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                this.loadSchedules();
            } else {
                alert(result.message || 'Error deleting schedule');
            }
        } catch (error) {
            alert('Error deleting schedule: ' + error.message);
        }
    }
}

// Initialize the timetable builder when the page loads
document.addEventListener('DOMContentLoaded', () => {
    window.timetableBuilderInstance = new TimetableBuilder();
    
    // Add subject change event to update teachers
    document.getElementById('subject_id').addEventListener('change', function() {
        const builder = window.timetableBuilderInstance;
        if (builder && this.value) {
            builder.loadTeachersForSubject(this.value);
        } else {
            // Clear teacher dropdown if no subject is selected
            const teacherSelect = document.getElementById('teacher_id');
            teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
        }
    });
    
    // Add subject search functionality
    const subjectSearch = document.getElementById('subject_search');
    const subjectsList = document.getElementById('subjects_list');
    const subjectItems = subjectsList.querySelectorAll('.subject-item');
    
    // Function to set subject background colors based on position
    function setSubjectColors() {
        const totalSubjects = subjectItems.length;
        
        subjectItems.forEach((item, index) => {
            let background;
            
            if (index === 0) {
                // First subject - use primary color
                background = 'var(--primary-color)';
            } else if (index === totalSubjects - 1) {
                // Last subject - use secondary color
                background = 'var(--secondary-color)';
            } else {
                // Middle subjects - use progressive gradient based on position
                const factor = index / (totalSubjects - 1);
                const startColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim();
                const endColor = getComputedStyle(document.documentElement).getPropertyValue('--secondary-color').trim();
                
                // Create a progressive gradient that changes based on position
                const interpolatedColor = interpolateColor(startColor, endColor, factor);
                background = `linear-gradient(135deg, ${startColor} 0%, ${interpolatedColor} 50%, ${endColor} 100%)`;
            }
            
            item.style.background = background;
        });
    }
    
    // Helper function to interpolate between two colors
    function interpolateColor(color1, color2, factor) {
        // Convert hex to RGB
        const hexToRgb = (hex) => {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return result ? {
                r: parseInt(result[1], 16),
                g: parseInt(result[2], 16),
                b: parseInt(result[3], 16)
            } : null;
        };
        
        // Convert RGB to hex
        const rgbToHex = (r, g, b) => {
            return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
        };
        
        // Parse colors (handle both hex and rgb format)
        let rgb1, rgb2;
        
        if (color1.startsWith('rgb')) {
            const match = color1.match(/rgb\((\d+),\s*(\d+),\s*(\d+)\)/);
            rgb1 = { r: parseInt(match[1]), g: parseInt(match[2]), b: parseInt(match[3]) };
        } else {
            rgb1 = hexToRgb(color1);
        }
        
        if (color2.startsWith('rgb')) {
            const match = color2.match(/rgb\((\d+),\s*(\d+),\s*(\d+)\)/);
            rgb2 = { r: parseInt(match[1]), g: parseInt(match[2]), b: parseInt(match[3]) };
        } else {
            rgb2 = hexToRgb(color2);
        }
        
        if (!rgb1 || !rgb2) return color1;
        
        // Interpolate each component
        const r = Math.round(rgb1.r + (rgb2.r - rgb1.r) * factor);
        const g = Math.round(rgb1.g + (rgb2.g - rgb1.g) * factor);
        const b = Math.round(rgb1.b + (rgb2.b - rgb1.b) * factor);
        
        return rgbToHex(r, g, b);
    }
    
    // Set colors when page loads
    setSubjectColors();
    
    // Function to sync subjects panel height with timetable
    function syncSubjectsPanelHeight() {
        const timetableContainer = document.querySelector('.timetable-container');
        const subjectsPanel = document.querySelector('.subjects-list');
        
        if (timetableContainer && subjectsPanel) {
            const timetableHeight = timetableContainer.offsetHeight;
            subjectsPanel.style.height = timetableHeight - 47 + 'px';
        }
    }
    
    // Sync heights initially and on window resize
    syncSubjectsPanelHeight();
    window.addEventListener('resize', syncSubjectsPanelHeight);
    
    // Also sync when timetable content changes
    const observer = new MutationObserver(syncSubjectsPanelHeight);
    const timetableGrid = document.getElementById('timetable_grid');
    if (timetableGrid) {
        observer.observe(timetableGrid, { childList: true, subtree: true });
    }
    
    subjectSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        
        subjectItems.forEach(item => {
            const subjectName = item.dataset.subjectName.toLowerCase();
            if (subjectName.includes(searchTerm)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    });
    
    // Clear search when search input is cleared
    subjectSearch.addEventListener('keyup', function() {
        if (this.value === '') {
            subjectItems.forEach(item => {
                item.style.display = 'flex';
            });
        }
    });
    
    // Add class search functionality
    const classSearch = document.getElementById('class_search');
    const classSelector = document.getElementById('class_selector');
    const classSearchResults = document.getElementById('class_search_results');
    const classOptions = classSelector.querySelectorAll('option:not([disabled])');
    
    // Get all classes data
    const classesData = <?php echo json_encode($classes); ?>;
    let selectedClassId = '<?php echo $selected_class_id; ?>';
    
    // Set initial value
    const selectedClass = classesData.find(c => c.id == selectedClassId);
    if (selectedClass) {
        classSearch.value = selectedClass.name;
    }
    
    classSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        const results = classesData.filter(cls => 
            cls.name.toLowerCase().includes(searchTerm)
        );
        
        displayClassSearchResults(results);
    });
    
    classSearch.addEventListener('focus', function() {
        if (this.value.trim() === '') {
            displayClassSearchResults(classesData);
        }
    });
    
    // Hide results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.position-relative')) {
            classSearchResults.style.display = 'none';
        }
    });
    
    function displayClassSearchResults(results) {
        classSearchResults.innerHTML = '';
        
        if (results.length === 0) {
            classSearchResults.innerHTML = '<div class="class-search-item text-muted">No classes found</div>';
        } else {
            results.forEach(cls => {
                const item = document.createElement('div');
                item.className = 'class-search-item';
                item.textContent = cls.name;
                item.dataset.classId = cls.id;
                
                if (cls.id == selectedClassId) {
                    item.classList.add('selected');
                }
                
                item.addEventListener('click', function() {
                    selectedClassId = cls.id;
                    classSearch.value = cls.name;
                    classSelector.value = cls.id;
                    classSearchResults.style.display = 'none';
                    
                    // Trigger change event for the timetable builder
                    const changeEvent = new Event('change');
                    classSelector.dispatchEvent(changeEvent);
                });
                
                classSearchResults.appendChild(item);
            });
        }
        
        classSearchResults.style.display = 'block';
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 