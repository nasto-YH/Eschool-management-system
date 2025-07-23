<?php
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

// Get schedule for the student's class
$stmt = $pdo->prepare("
    SELECT cs.*, s.name as subject_name, s.code as subject_code,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week
    FROM class_schedules cs
    JOIN subjects s ON cs.subject_id = s.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    WHERE cs.class_id = ?
      AND cs.academic_session_id = ?
      AND cs.schedule_date BETWEEN ? AND ?
    ORDER BY ts.day_of_week, ts.start_time ASC
");

$stmt->execute([
    $student['class_id'],
    $student['academic_session_id'],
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

$days = ['monday' => 'Lundi', 'tuesday' => 'Mardi', 'wednesday' => 'Mercredi', 
         'thursday' => 'Jeudi', 'friday' => 'Vendredi', 'saturday' => 'Samedi', 'sunday' => 'Dimanche'];

// Calculate dates for each day of the week
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($current_week_start . ' +' . $i . ' days'));
    $day_name = strtolower(date('l', strtotime($date)));
    $week_dates[$day_name] = $date;
}

$is_current_week = $week_offset == 0;
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Emploi de temps</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="?page=schedule&week=<?php echo $week_offset -1?>" class="btn btn-sm btn-primary text-white">
                <i class="fas fa-chevron-left"></i> Semaine précédente
            </a>
            <a href="?page=schedule&week=0" class="btn btn-sm btn-secondary text-white">
                <i class="fas fa-calendar-day"></i> Cette semaine
            </a>
            <a href="?page=schedule&week=<?php echo $week_offset +1?>" class="btn btn-sm btn-primary text-white">
                Semaine suivante <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </div>
</div>

<!-- Timetable Grid (Read-Only) -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">
                    <i class="fas fa-calendar-week me-1"></i> Emploi de temps hebdomadaire
                </h6>
            </div>
            <div class="card-body">
                <div class="schedule-container">
                    <!-- Subjects Sidebar -->
                    <div class="subjects-sidebar">
                        <h4><i class="fas fa-book me-2"></i>Matières</h4>
                        <div id="subjects_list">
                            <!-- Subjects will be populated by JavaScript -->
                        </div>
                    </div>
                    
                    <!-- Timetable -->
                    <div class="timetable-container">
                        <div class="timetable-grid" id="timetable_grid">
                            <!-- Grid will be rendered by JS -->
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
            <div class="modal-header bg-gradient-primary text-white p-4">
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
                        <i class="fas fa-chalkboard-teacher fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Professeur</h6>
                        <p class="mb-0 fw-bold" id="modalTeacherName"></p>
                    </div>
                </div>
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-soft-success rounded p-3 me-3">
                        <i class="fas fa-door-open fa-2x text-success"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Salle</h6>
                        <p class="mb-0 fw-bold" id="modalSalleName"></p>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <div class="bg-soft-info rounded p-3 me-3">
                        <i class="fas fa-calendar-day fa-2x text-info"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 text-muted small">Jour</h6>
                        <p class="mb-0 fw-bold" id="modalDay"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Fermer
                </button>
            </div>
        </div>
    </div>
</div>

<style>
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
</style>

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
    
    // Extract unique subjects for the sidebar
    const subjects = {};
    scheduleData.forEach(item => {
        if (!subjects[item.subject_id]) {
            subjects[item.subject_id] = {
                name: item.subject_name,
                code: item.subject_code,
                teacher: item.teacher_name,
                count: 0
            };
        }
        subjects[item.subject_id].count++;
    });
    
    // Populate subjects sidebar
    Object.entries(subjects).forEach(([id, subject]) => {
        const subjectEl = document.createElement('div');
        subjectEl.className = 'subject-item';
        subjectEl.innerHTML = `
            <div class="fw-bold">${subject.name}</div>
            <div class="text-muted small">${subject.teacher} • ${subject.count} séance${subject.count > 1 ? 's' : ''}</div>
        `;
        subjectsList.appendChild(subjectEl);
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
    headerRow.textContent = 'Heure';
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
        // Skip half-hour rows for better readability (we'll use them for positioning only)
        if (slot.isHalfHour) return;
        
        // Time column
        const timeCell = document.createElement('div');
        timeCell.className = 'timetable-time';
        timeCell.textContent = formatTime(slot.time);
        
        // Span 2 rows (for the hour block)
        timeCell.style.gridRow = `span 2`;
        timetableGrid.appendChild(timeCell);
        
        // Create cells for each day
        days.forEach(day => {
            const cell = document.createElement('div');
            cell.className = 'timetable-cell';
            cell.style.gridRow = `span 2`; // Span 2 rows for the hour block
            
            // Find classes for this day and time slot
            const currentTime = timeToMinutes(slot.time);
            const classesForSlot = scheduleData.filter(cls => {
                if (cls.day_of_week !== day) return false;
                
                const startTime = timeToMinutes(cls.start_time);
                const endTime = timeToMinutes(cls.end_time);
                
                // Check if this time slot is within the class time
                return currentTime >= startTime && currentTime < endTime;
            });
            
            // If we have classes at this time, create blocks
            const PIXELS_PER_MINUTE = 1; // 1 hour = 60min = 120px

classesForSlot.forEach(cls => {
    const startTime = timeToMinutes(cls.start_time);
    const endTime = timeToMinutes(cls.end_time);
    const duration = endTime - startTime;

    // Only create block at the start time
    if (currentTime === startTime) {
        const block = document.createElement('div');
        block.className = 'schedule-block';

        // Calculate height based on duration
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
        block.dataset.teacher = cls.teacher_name;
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
            document.getElementById('modalTeacherName').textContent = this.dataset.teacher;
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
</script>

<!-- Schedule Summary -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>
                    Résumé des matières
                </h5>
            </div>
            <div class="card-body">
                <?php
                $subjects_summary = [];
                foreach ($schedule_data as $class) {
                    $subject = $class['subject_name'];
                    if (!isset($subjects_summary[$subject])) {
                        $subjects_summary[$subject] = [
                            'teacher' => $class['teacher_name'],
                            'hours' => 0,
                            'salles' => []
                        ];
                    }
                    // Calculate duration in hours (can be fractional)
                    $start = strtotime($class['start_time']);
                    $end = strtotime($class['end_time']);
                    $duration = ($end - $start) / 3600; // duration in hours
                    $subjects_summary[$subject]['hours'] += $duration;
                    if (!in_array($class['salle_name'], $subjects_summary[$subject]['salles'])) {
                        $subjects_summary[$subject]['salles'][] = $class['salle_name'];
                    }
                }
                ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th>Professeur</th>
                                <th>Heures</th>
                                <th>Salles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (
    $subjects_summary as $subject => $info): ?>
    <tr>
        <td>
            <span class="subject-badge <?php echo strtolower($subject); ?>">
                <?php echo htmlspecialchars($subject); ?>
            </span>
        </td>
        <td><?php echo htmlspecialchars($info['teacher']); ?></td>
        <td>
            <?php
            $hours = floor($info['hours']);
            $minutes = round(($info['hours'] - $hours) * 60);
            ?>
            <span class="badge bg-info">
                <?php echo $hours . 'h' . ($minutes > 0 ? ' ' . $minutes . 'min' : ''); ?>
            </span>
        </td>
        <td>
            <?php foreach ($info['salles'] as $salle): ?>
                <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($salle); ?></span>
            <?php endforeach; ?>
        </td>
    </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Répartition par jour
                </h5>
            </div>
            <div class="card-body">
                <?php
                $daily_summary = [];
                foreach ($days as $day_key => $day_name) {
                    $daily_summary[$day_name] = 0;
                }
                
                foreach ($schedule_data as $class) {
                    $day_name = $days[$class['day_of_week']];
                    $daily_summary[$day_name]++;
                }
                ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jour</th>
                                <th>Nombre de cours</th>
                                <th>Progression</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daily_summary as $day => $count): ?>
                                <tr>
                                    <td><strong><?php echo $day; ?></strong></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $count; ?></span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <?php 
                                            $max_courses = max($daily_summary);
                                            $percentage = $max_courses > 0 ? ($count / $max_courses) * 100 : 0;
                                            ?>
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $percentage; ?>%"
                                                 aria-valuenow="<?php echo $count; ?>" 
                                                 aria-valuemin="0" aria-valuemax="<?php echo $max_courses; ?>">
                                                <?php echo $count; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Legend -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-info-circle me-2"></i>
            Légende
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>Matières</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="subject-badge subject-math">Mathématiques</span>
                    <span class="subject-badge subject-physics">Physique</span>
                    <span class="subject-badge subject-chemistry">Chimie</span>
                    <span class="subject-badge subject-biology">Biologie</span>
                    <span class="subject-badge subject-english">Anglais</span>
                    <span class="subject-badge subject-history">Histoire</span>
                </div>
            </div>
            <div class="col-md-6">
                <h6>Informations</h6>
                <ul class="list-unstyled">
                    <li><i class="fas fa-user text-primary me-2"></i>Nom du professeur</li>
                    <li><i class="fas fa-map-marker-alt text-success me-2"></i>Numéro de salle</li>
                    <li><i class="fas fa-clock text-info me-2"></i>Heures de cours</li>
                    <li><i class="fas fa-calendar-day text-warning me-2"></i>Jour actuel (surbrillance)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.schedule-item {
    transition: all 0.3s ease;
    cursor: pointer;
}

.schedule-item:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.schedule-table th {
    text-align: center;
    vertical-align: middle;
    font-weight: 600;
}

.schedule-table td {
    padding: 8px;
    border: 1px solid #dee2e6;
}

@media print {
    .btn-toolbar, .card-header {
        display: none !important;
    }
    
    .schedule-table {
        font-size: 12px;
    }
    
    .schedule-item {
        background: #f8f9fa !important;
        color: #000 !important;
        border: 1px solid #dee2e6;
    }
}
</style> 