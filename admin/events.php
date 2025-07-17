<?php
$page_title = "Events Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $location = trim($_POST['location']);
                $event_type = $_POST['event_type'];
                $target_audience = $_POST['target_audience'];
                $class_id = $_POST['class_id'] ?: null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("
                    INSERT INTO events (title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$title, $description, $event_date, $start_time, $end_time, $location, $event_type, $target_audience, $class_id, $is_active, $_SESSION['user_id']])) {
                    $success_message = "Event added successfully!";
                } else {
                    $error_message = "Error adding event.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $location = trim($_POST['location']);
                $event_type = $_POST['event_type'];
                $target_audience = $_POST['target_audience'];
                $class_id = $_POST['class_id'] ?: null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("
                    UPDATE events 
                    SET title = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, location = ?, event_type = ?, target_audience = ?, class_id = ?, is_active = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$title, $description, $event_date, $start_time, $end_time, $location, $event_type, $target_audience, $class_id, $is_active, $id])) {
                    $success_message = "Event updated successfully!";
                } else {
                    $error_message = "Error updating event.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Event deleted successfully!";
    } else {
        $error_message = "Error deleting event.";
    }
}

// Get event for editing
$edit_event = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $edit_event = $stmt->fetch();
}

// Get all events with details
$stmt = $pdo->prepare("
    SELECT e.*, c.name as class_name, CONCAT(u.first_name, ' ', u.last_name) as created_by_name
    FROM events e
    LEFT JOIN classes c ON e.class_id = c.id
    JOIN users u ON e.created_by = u.id
    ORDER BY e.event_date DESC, e.start_time
");
$stmt->execute();
$events = $stmt->fetchAll();

// Get classes for dropdown
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

// Calculate event statistics
$total_events = count($events);
$upcoming_events = 0;
$past_events = 0;
$today = date('Y-m-d');

foreach ($events as $event) {
    if ($event['event_date'] >= $today) {
        $upcoming_events++;
    } else {
        $past_events++;
    }
}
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

<!-- Event Statistics -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stats-card">
            <div class="card-body text-center">
                <h3><?php echo $total_events; ?></h3>
                <p>Total Events</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body text-center">
                <h3><?php echo $upcoming_events; ?></h3>
                <p>Upcoming Events</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
            <div class="card-body text-center">
                <h3><?php echo $past_events; ?></h3>
                <p>Past Events</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_event ? 'Edit Event' : 'Add New Event'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_event ? 'edit' : 'add'; ?>">
                    <?php if ($edit_event): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_event['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Event Title</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo $edit_event ? htmlspecialchars($edit_event['title']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_event ? htmlspecialchars($edit_event['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="event_date" class="form-label">Event Date</label>
                        <input type="date" class="form-control" id="event_date" name="event_date" 
                               value="<?php echo $edit_event ? $edit_event['event_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="time" class="form-control" id="start_time" name="start_time" 
                                       value="<?php echo $edit_event ? $edit_event['start_time'] : ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="time" class="form-control" id="end_time" name="end_time" 
                                       value="<?php echo $edit_event ? $edit_event['end_time'] : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="location" class="form-label">Location</label>
                        <input type="text" class="form-control" id="location" name="location" 
                               value="<?php echo $edit_event ? htmlspecialchars($edit_event['location']) : ''; ?>" 
                               placeholder="e.g., School Auditorium">
                    </div>
                    
                    <div class="mb-3">
                        <label for="event_type" class="form-label">Event Type</label>
                        <select class="form-control" id="event_type" name="event_type" required>
                            <option value="">Select Event Type</option>
                            <option value="academic" <?php echo ($edit_event && $edit_event['event_type'] == 'academic') ? 'selected' : ''; ?>>Academic</option>
                            <option value="sports" <?php echo ($edit_event && $edit_event['event_type'] == 'sports') ? 'selected' : ''; ?>>Sports</option>
                            <option value="cultural" <?php echo ($edit_event && $edit_event['event_type'] == 'cultural') ? 'selected' : ''; ?>>Cultural</option>
                            <option value="meeting" <?php echo ($edit_event && $edit_event['event_type'] == 'meeting') ? 'selected' : ''; ?>>Meeting</option>
                            <option value="other" <?php echo ($edit_event && $edit_event['event_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_audience" class="form-label">Target Audience</label>
                        <select class="form-control" id="target_audience" name="target_audience" required>
                            <option value="">Select Target Audience</option>
                            <option value="all" <?php echo ($edit_event && $edit_event['target_audience'] == 'all') ? 'selected' : ''; ?>>All</option>
                            <option value="students" <?php echo ($edit_event && $edit_event['target_audience'] == 'students') ? 'selected' : ''; ?>>Students</option>
                            <option value="teachers" <?php echo ($edit_event && $edit_event['target_audience'] == 'teachers') ? 'selected' : ''; ?>>Teachers</option>
                            <option value="specific_class" <?php echo ($edit_event && $edit_event['target_audience'] == 'specific_class') ? 'selected' : ''; ?>>Specific Class</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="class_selection" style="display: none;">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($edit_event && $edit_event['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_event && $edit_event['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Event
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_event ? 'Update Event' : 'Add Event'; ?>
                        </button>
                        <?php if ($edit_event): ?>
                            <a href="events.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">School Events</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Location</th>
                                <th>Audience</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <?php 
                                $is_upcoming = $event['event_date'] >= $today;
                                $is_today = $event['event_date'] == $today;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                        <?php if ($event['description']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($event['description'], 0, 50)) . (strlen($event['description']) > 50 ? '...' : ''); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $type_colors = [
                                            'academic' => 'bg-primary',
                                            'sports' => 'bg-success',
                                            'cultural' => 'bg-warning',
                                            'meeting' => 'bg-info',
                                            'other' => 'bg-secondary'
                                        ];
                                        $color = $type_colors[$event['event_type']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <?php echo ucfirst($event['event_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($is_today): ?>
                                            <span class="badge bg-danger">Today</span><br>
                                        <?php endif; ?>
                                        <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                    </td>
                                    <td>
                                        <?php if ($event['start_time'] && $event['end_time']): ?>
                                            <?php echo $event['start_time'] . ' - ' . $event['end_time']; ?>
                                        <?php else: ?>
                                            <span class="text-muted">All day</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($event['location'] ?: '-'); ?></td>
                                    <td>
                                        <?php if ($event['target_audience'] == 'specific_class' && $event['class_name']): ?>
                                            <?php echo htmlspecialchars($event['class_name']); ?>
                                        <?php else: ?>
                                            <span class="badge bg-info"><?php echo ucfirst($event['target_audience']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_upcoming): ?>
                                            <span class="badge bg-success">Upcoming</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Past</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $event['id']; ?>', 'Are you sure you want to delete this event?')" 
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

<script>
// Show/hide class selection based on target audience
document.getElementById('target_audience').addEventListener('change', function() {
    const classSelection = document.getElementById('class_selection');
    if (this.value === 'specific_class') {
        classSelection.style.display = 'block';
        document.getElementById('class_id').required = true;
    } else {
        classSelection.style.display = 'none';
        document.getElementById('class_id').required = false;
    }
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    const targetAudience = document.getElementById('target_audience');
    if (targetAudience.value === 'specific_class') {
        document.getElementById('class_selection').style.display = 'block';
        document.getElementById('class_id').required = true;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 