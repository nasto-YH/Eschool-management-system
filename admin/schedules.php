<?php
$page_title = "Schedules Management - Timetable Builder";
require_once 'includes/header.php';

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

<!-- Timetable Builder Header -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Timetable Builder
                </h4>
            </div>
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-4">
                        <label for="class_selector" class="form-label">Select Class</label>
                        <select class="form-control" id="class_selector">
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo $selected_class_id == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="session_selector" class="form-label">Academic Session</label>
                        <select class="form-control" id="session_selector">
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>" 
                                        <?php echo $selected_session_id == $session['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="button" class="btn btn-success me-2" id="save_timetable">
                            <i class="fas fa-save me-1"></i> Save
                        </button>
                        <button type="button" class="btn btn-info" id="view_summary">
                            <i class="fas fa-table me-1"></i> Summary
                        </button>
                    </div>
                </div>
                <div class="row mt-3 align-items-center">
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-secondary" id="prev_week_btn" title="Previous week"><i class="fas fa-chevron-left"></i></button>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-primary" id="today_btn" title="Go to current week">Today</button>
                    </div>
                    <div class="col text-center">
                        <span id="current_week_label" class="fw-bold"></span>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-secondary" id="next_week_btn" title="Next week"><i class="fas fa-chevron-right"></i></button>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary" id="copy_week_btn" title="Copy this week's schedule"><i class="fas fa-copy me-1"></i>Copy Week</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Timetable Builder Interface -->
<div class="row">
    <!-- Draggable Subjects Panel -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h6 class="mb-0">
                    <i class="fas fa-list me-1"></i> Available Subjects
                </h6>
            </div>
            <div class="card-body" id="subjects_panel">
                <div class="subjects-list">
                    <?php foreach ($subjects as $subject): ?>
                        <div class="subject-item" 
                             draggable="true" 
                             data-subject-id="<?php echo $subject['id']; ?>"
                             data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>">
                            <i class="fas fa-book me-2"></i>
                            <?php echo htmlspecialchars($subject['name']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable Grid -->
    <div class="col-md-9">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">
                    <i class="fas fa-calendar-week me-1"></i> Weekly Timetable
                </h6>
            </div>
            <div class="card-body">
                <div class="timetable-container">
                    <div class="timetable-grid" id="timetable_grid">
                        <!-- Time slots will be generated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Schedule Details Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Schedule Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="schedule_form">
                    <input type="hidden" id="schedule_id" name="schedule_id">
                    <input type="hidden" id="time_slot_id" name="time_slot_id">
                    <input type="hidden" id="day_of_week" name="day_of_week">
                    <input type="hidden" id="start_time" name="start_time">
                    <input type="hidden" id="end_time" name="end_time">
                    <input type="hidden" id="schedule_date" name="schedule_date">
                    
                    <div class="mb-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-control" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach (
                                $subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="teacher_id" class="form-label">Teacher</label>
                        <select class="form-control" id="teacher_id" name="teacher_id" required>
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Teachers are automatically filtered based on the selected subject</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="salle_id" class="form-label">Salle</label>
                        <select class="form-control" id="salle_id" name="salle_id" required>
                            <option value="">Select Salle</option>
                            <?php foreach ($salles as $salle): ?>
                                <option value="<?php echo $salle['id']; ?>">
                                    <?php echo htmlspecialchars($salle['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Time Slot</label>
                        <div class="row g-2">
                            <div class="col">
                                <label for="custom_start_time" class="form-label">Start Time</label>
                                <input type="time" class="form-control" id="custom_start_time" name="custom_start_time">
                            </div>
                            <div class="col">
                                <label for="custom_end_time" class="form-label">End Time</label>
                                <input type="time" class="form-control" id="custom_end_time" name="custom_end_time">
                            </div>
                        </div>
                        <input type="hidden" class="form-control" id="time_display" readonly>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save_schedule">Save Schedule</button>
                <button type="button" class="btn btn-danger" id="delete_schedule">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Timetable Summary Modal -->
<div class="modal fade" id="summaryModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Timetable Summary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="summary_content">
                    <!-- Summary will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Copy Week Modal -->
<div class="modal fade" id="copyWeekModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Copy Week</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="copy_week_form">
                    <div class="mb-3">
                        <label for="target_week_start" class="form-label">Select Target Week Start Date</label>
                        <input type="date" class="form-control" id="target_week_start" name="target_week_start" required>
                        <small class="form-text text-muted">The week you want to copy the schedule to.</small>
                    </div>
                </form>
                <div id="copy_week_status" class="mt-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirm_copy_week">Copy</button>
            </div>
        </div>
    </div>
</div>

<!-- Custom CSS for Timetable -->
<style>
.timetable-container {
    overflow-x: auto;
}

.timetable-grid {
    display: grid;
    grid-template-columns: 80px repeat(7, 1fr);
    gap: 1px;
    background-color: #dee2e6;
    border: 1px solid #dee2e6;
    min-width: 800px;
}

.timetable-header {
    background-color: #f8f9fa;
    padding: 10px;
    text-align: center;
    font-weight: bold;
    border-bottom: 2px solid #dee2e6;
}

.timetable-time {
    background-color: #f8f9fa;
    padding: 8px;
    text-align: center;
    font-size: 0.9em;
    border-right: 2px solid #dee2e6;
}

.timetable-cell {
    background-color: white;
    min-height: 60px;
    padding: 5px;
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 8px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.8em;
    position: relative;
    transition: all 0.2s;
    min-height: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.schedule-block:hover {
    transform: scale(1.02);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.schedule-block .subject-name {
    font-weight: bold;
    margin-bottom: 2px;
}

.schedule-block .teacher-name {
    font-size: 0.7em;
    opacity: 0.9;
}

.schedule-block .salle-name {
    font-size: 0.7em;
    opacity: 0.8;
}

.subjects-list {
    max-height: 400px;
    overflow-y: auto;
}

.subject-item {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 10px;
    margin: 5px 0;
    border-radius: 6px;
    cursor: grab;
    transition: all 0.2s;
    user-select: none;
}

.subject-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.subject-item:active {
    cursor: grabbing;
}

.subject-item.dragging {
    opacity: 0.5;
    transform: rotate(5deg);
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
        headerRow.className = 'timetable-header';
        headerRow.textContent = 'Time';
        grid.appendChild(headerRow);
        // Day headers with day and date
        for (let i = 0; i < this.days.length; i++) {
            const dayHeader = document.createElement('div');
            dayHeader.className = 'timetable-header';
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
        // حساب top و height للبلوك الطويل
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
        block.innerHTML = `
            <div class="subject-name">${schedule.subject_name}</div>
            <div class="teacher-name">${schedule.teacher_name}</div>
            <div class="salle-name">${schedule.salle_name}</div>
        `;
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
});
</script>

<?php require_once 'includes/footer.php'; ?> 