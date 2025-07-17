<?php
$page_title = "Schedules Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $salle_id = $_POST['salle_id'];
                $time_slot_id = $_POST['time_slot_id'];
                $academic_session_id = $_POST['academic_session_id'];
                
                // Check for schedule conflicts
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM class_schedules 
                    WHERE class_id = ? AND time_slot_id = ? AND academic_session_id = ?
                ");
                $stmt->execute([$class_id, $time_slot_id, $academic_session_id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Schedule conflict: This class already has a schedule for this time slot.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO class_schedules (class_id, subject_id, teacher_id, salle_id, time_slot_id, academic_session_id) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$class_id, $subject_id, $teacher_id, $salle_id, $time_slot_id, $academic_session_id])) {
                        $success_message = "Schedule added successfully!";
                    } else {
                        $error_message = "Error adding schedule.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $class_id = $_POST['class_id'];
                $subject_id = $_POST['subject_id'];
                $teacher_id = $_POST['teacher_id'];
                $salle_id = $_POST['salle_id'];
                $time_slot_id = $_POST['time_slot_id'];
                $academic_session_id = $_POST['academic_session_id'];
                
                // Check for schedule conflicts (excluding current record)
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM class_schedules 
                    WHERE class_id = ? AND time_slot_id = ? AND academic_session_id = ? AND id != ?
                ");
                $stmt->execute([$class_id, $time_slot_id, $academic_session_id, $id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Schedule conflict: This class already has a schedule for this time slot.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE class_schedules 
                        SET class_id = ?, subject_id = ?, teacher_id = ?, salle_id = ?, time_slot_id = ?, academic_session_id = ? 
                        WHERE id = ?
                    ");
                    if ($stmt->execute([$class_id, $subject_id, $teacher_id, $salle_id, $time_slot_id, $academic_session_id, $id])) {
                        $success_message = "Schedule updated successfully!";
                    } else {
                        $error_message = "Error updating schedule.";
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM class_schedules WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Schedule deleted successfully!";
    } else {
        $error_message = "Error deleting schedule.";
    }
}

// Get schedule for editing
$edit_schedule = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM class_schedules WHERE id = ?");
    $stmt->execute([$id]);
    $edit_schedule = $stmt->fetch();
}

// Get all schedules with details
$stmt = $pdo->prepare("
    SELECT cs.*, c.name as class_name, s.name as subject_name, 
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           sal.name as salle_name, ts.start_time, ts.end_time, ts.day_of_week,
           acs.name as session_name
    FROM class_schedules cs
    JOIN classes c ON cs.class_id = c.id
    JOIN subjects s ON cs.subject_id = s.id
    JOIN teachers t ON cs.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN salles sal ON cs.salle_id = sal.id
    JOIN time_slots ts ON cs.time_slot_id = ts.id
    JOIN academic_sessions acs ON cs.academic_session_id = acs.id
    ORDER BY c.name, ts.day_of_week, ts.start_time
");
$stmt->execute();
$schedules = $stmt->fetchAll();

// Get data for dropdowns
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

$stmt = $pdo->prepare("SELECT id, start_time, end_time, day_of_week FROM time_slots ORDER BY day_of_week, start_time");
$stmt->execute();
$time_slots = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$academic_sessions = $stmt->fetchAll();
?>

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

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_schedule ? 'Edit Schedule' : 'Add New Schedule'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_schedule ? 'edit' : 'add'; ?>">
                    <?php if ($edit_schedule): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_schedule['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-control" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['subject_id'] == $subject['id']) ? 'selected' : ''; ?>>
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
                                <option value="<?php echo $teacher['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="salle_id" class="form-label">Salle</label>
                        <select class="form-control" id="salle_id" name="salle_id" required>
                            <option value="">Select Salle</option>
                            <?php foreach ($salles as $salle): ?>
                                <option value="<?php echo $salle['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['salle_id'] == $salle['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($salle['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="time_slot_id" class="form-label">Time Slot</label>
                        <select class="form-control" id="time_slot_id" name="time_slot_id" required>
                            <option value="">Select Time Slot</option>
                            <?php foreach ($time_slots as $slot): ?>
                                <option value="<?php echo $slot['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['time_slot_id'] == $slot['id']) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($slot['day_of_week']) . ' - ' . $slot['start_time'] . ' to ' . $slot['end_time']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="academic_session_id" class="form-label">Academic Session</label>
                        <select class="form-control" id="academic_session_id" name="academic_session_id" required>
                            <option value="">Select Session</option>
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>" 
                                        <?php echo ($edit_schedule && $edit_schedule['academic_session_id'] == $session['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_schedule ? 'Update Schedule' : 'Add Schedule'; ?>
                        </button>
                        <?php if ($edit_schedule): ?>
                            <a href="schedules.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Class Schedules</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Salle</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Session</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($schedule['class_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($schedule['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['salle_name']); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst($schedule['day_of_week']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $schedule['start_time'] . ' - ' . $schedule['end_time']; ?></td>
                                    <td><?php echo htmlspecialchars($schedule['session_name']); ?></td>
                                    <td>
                                        <a href="?edit=<?php echo $schedule['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $schedule['id']; ?>', 'Are you sure you want to delete this schedule?')" 
                                                class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<?php require_once 'includes/footer.php'; ?> 