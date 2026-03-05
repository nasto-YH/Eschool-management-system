<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Always deny student and parent
if (in_array($_SESSION['role'] ?? '', ['student', 'parent'])) {
    header('Location: ../login.php');
    exit();
}

$current_file = basename(__FILE__);
$stmt = $pdo->prepare("SELECT DISTINCT nav_link FROM role_nav_links WHERE role_id IN (SELECT role_id FROM user_role_assignments WHERE user_id = ?)");
$stmt->execute([$_SESSION['user_id']]);
$allowed_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($current_file, $allowed_links) && ($_SESSION['role'] ?? '') !== 'admin' && ($_SESSION['role'] ?? '') !== 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = "Events Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_event':
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $location = trim($_POST['location']);
                $event_type = $_POST['event_type'];
                $target_audience = $_POST['target_audience'];
                $class_id = !empty($_POST['class_id']) ? $_POST['class_id'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($title) || empty($event_date)) {
                    $error_message = "Title and date are required.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO events (title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$title, $description, $event_date, $start_time, $end_time, $location, $event_type, $target_audience, $class_id, $is_active, $_SESSION['user_id']])) {
                        $success_message = "Event added successfully!";
                    } else {
                        $error_message = "Error adding event.";
                    }
                }
                break;
                
            case 'update_event':
                $event_id = $_POST['event_id'];
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $location = trim($_POST['location']);
                $event_type = $_POST['event_type'];
                $target_audience = $_POST['target_audience'];
                $class_id = !empty($_POST['class_id']) ? $_POST['class_id'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($title) || empty($event_date)) {
                    $error_message = "Title and date are required.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE events 
                        SET title = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, location = ?, event_type = ?, target_audience = ?, class_id = ?, is_active = ? 
                        WHERE id = ?
                    ");
                    if ($stmt->execute([$title, $description, $event_date, $start_time, $end_time, $location, $event_type, $target_audience, $class_id, $is_active, $event_id])) {
                        $success_message = "Event updated successfully!";
                    } else {
                        $error_message = "Error updating event.";
                    }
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

// Get all events with creator info
$stmt = $pdo->prepare("
    SELECT e.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name
    FROM events e
    LEFT JOIN users u ON e.created_by = u.id
    ORDER BY e.event_date DESC, e.start_time ASC
");
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_events = count($events);
$upcoming_events = count(array_filter($events, function($event) {
    return strtotime($event['event_date']) >= strtotime('today') && $event['is_active'] == 1;
}));
$past_events = count(array_filter($events, function($event) {
    return strtotime($event['event_date']) < strtotime('today');
}));

// Helper function to interpolate between two hex colors
function interpolateColor($color1_hex, $color2_hex, $factor) {
    $color1_hex = ltrim($color1_hex, '#');
    $color2_hex = ltrim($color2_hex, '#');

    $r1 = hexdec(substr($color1_hex, 0, 2));
    $g1 = hexdec(substr($color1_hex, 2, 2));
    $b1 = hexdec(substr($color1_hex, 4, 2));

    $r2 = hexdec(substr($color2_hex, 0, 2));
    $g2 = hexdec(substr($color2_hex, 2, 2));
    $b2 = hexdec(substr($color2_hex, 4, 2));

    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);

    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

global $primary_color, $secondary_color;
$card_gradients = [];
$num_cards = 3;
for ($i = 0; $i < $num_cards; $i++) {
    $start_factor = $i / ($num_cards - 1);
    $end_factor = ($i + 1) / $num_cards;
    
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    $card_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
}
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <!-- Enhanced Responsive Event Statistics Cards -->
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo $total_events; ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Total Events</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-alt text-white-50 fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo $upcoming_events; ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Upcoming Events</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-check text-white-50 fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo $past_events; ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Past Events</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-times text-white-50 fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-calendar me-2 text-primary"></i>Events Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#eventModal" id="addNewEventBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Event</span>
                    <span class="d-sm-none">Add Event</span>
                </button>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Events</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <?php if (empty($events)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No events found</h5>
                        <p class="text-muted">Create your first event to get started</p>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#eventModal">
                            <i class="fas fa-plus me-2"></i>Add Event
                        </button>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($events as $event): ?>
                            <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                                <div class="card event-card h-100 <?php echo strtotime($event['event_date']) >= strtotime('today') ? 'upcoming-event' : 'past-event'; ?> shadow-sm">
                                    <div class="event-status <?php echo $event['is_active'] ? '' : 'inactive'; ?>"></div>
                                    <div class="card-body p-3 p-md-4">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h6 class="card-title mb-0 fw-bold"><?php echo htmlspecialchars($event['title']); ?></h6>
                                            <div class="event-actions">
                                                <button class="btn btn-outline-primary btn-sm me-1" 
                                                        onclick="editEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>', '<?php echo htmlspecialchars($event['description']); ?>', '<?php echo $event['event_date']; ?>', '<?php echo $event['start_time']; ?>', '<?php echo $event['end_time']; ?>', '<?php echo htmlspecialchars($event['location']); ?>', '<?php echo $event['event_type']; ?>', '<?php echo $event['target_audience']; ?>', '<?php echo $event['class_id']; ?>', <?php echo $event['is_active']; ?>)"
                                                        title="Edit Event">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="confirmDelete('?delete=<?php echo $event['id']; ?>', 'Are you sure you want to delete this event?')" 
                                                        class="btn btn-outline-danger btn-sm" title="Delete Event">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <span class="badge event-type-badge bg-info"><?php echo htmlspecialchars(ucfirst($event['event_type'])); ?></span>
                                            <span class="badge bg-secondary ms-1"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $event['target_audience']))); ?></span>
                                        </div>
                                        
                                        <p class="event-description mb-3">
                                            <?php echo htmlspecialchars(substr($event['description'], 0, 100)) . (strlen($event['description']) > 100 ? '...' : ''); ?>
                                        </p>
                                        
                                        <div class="event-date mb-2">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </div>
                                        
                                        <?php if ($event['start_time']): ?>
                                            <div class="event-time mb-2">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('g:i A', strtotime($event['start_time'])); ?>
                                                <?php if ($event['end_time']): ?>
                                                    - <?php echo date('g:i A', strtotime($event['end_time'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($event['location']): ?>
                                            <div class="event-location mb-2">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo htmlspecialchars($event['location']); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($event['target_audience'] === 'specific_class' && $event['class_id']): ?>
                                            <div class="event-class mb-2">
                                                <i class="fas fa-users me-1"></i>
                                                <?php 
                                                $class_stmt = $pdo->prepare("SELECT name FROM classes WHERE id = ?");
                                                $class_stmt->execute([$event['class_id']]);
                                                $class_name = $class_stmt->fetchColumn();
                                                echo htmlspecialchars($class_name);
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="creator-info">
                                            <i class="fas fa-user me-1"></i>
                                            Created by <?php echo htmlspecialchars($event['creator_name']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Event Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="eventModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Event</span>
                    <span class="d-sm-none">Add Event</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="eventForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add_event">
                    <input type="hidden" name="event_id" id="eventId">
                    
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="title" class="form-label form-label-sm fw-bold">Event Title</label>
                            <input type="text" class="form-control form-control-sm" id="title" name="title" 
                                   placeholder="Enter event title" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="event_type" class="form-label form-label-sm fw-bold">Event Type</label>
                            <select class="form-control form-control-sm" id="event_type" name="event_type" required>
                                <option value="">Select Type</option>
                                <option value="academic">Academic</option>
                                <option value="sports">Sports</option>
                                <option value="cultural">Cultural</option>
                                <option value="meeting">Meeting</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="target_audience" class="form-label form-label-sm fw-bold">Target Audience</label>
                            <select class="form-control form-control-sm" id="target_audience" name="target_audience" required>
                                <option value="">Select Audience</option>
                                <option value="all">All</option>
                                <option value="students">Students Only</option>
                                <option value="teachers">Teachers Only</option>
                                <option value="specific_class">Specific Class</option>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6" id="class_selection_div" style="display: none;">
                            <label for="class_id" class="form-label form-label-sm fw-bold">Select Class</label>
                            <select class="form-control form-control-sm" id="class_id" name="class_id">
                                <option value="">Select Class</option>
                                <?php
                                $class_stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
                                $class_stmt->execute();
                                while ($class = $class_stmt->fetch()) {
                                    echo "<option value='" . $class['id'] . "'>" . htmlspecialchars($class['name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="event_date" class="form-label form-label-sm fw-bold">Event Date</label>
                            <input type="date" class="form-control form-control-sm" id="event_date" name="event_date" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="start_time" class="form-label form-label-sm fw-bold">Start Time</label>
                            <input type="time" class="form-control form-control-sm" id="start_time" name="start_time">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="end_time" class="form-label form-label-sm fw-bold">End Time</label>
                            <input type="time" class="form-control form-control-sm" id="end_time" name="end_time">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="location" class="form-label form-label-sm fw-bold">Location</label>
                            <input type="text" class="form-control form-control-sm" id="location" name="location" 
                                   placeholder="Event location">
                        </div>
                        
                        <div class="col-12">
                            <label for="description" class="form-label form-label-sm fw-bold">Description</label>
                            <textarea class="form-control form-control-sm" id="description" name="description" 
                                      rows="4" placeholder="Event description"></textarea>
                        </div>
                        
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                                <label class="form-check-label form-label-sm fw-bold" for="is_active">
                                    Active Event
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Event</span>
                        <span class="d-sm-none">Add</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Event Modal JavaScript
    const eventModal = new bootstrap.Modal(document.getElementById('eventModal'));
    const eventForm = document.getElementById('eventForm');
    const modalTitle = document.getElementById('eventModalLabel');
    const formAction = document.getElementById('formAction');
    const eventIdInput = document.getElementById('eventId');
    const submitModalBtn = document.getElementById('submitModalBtn');
    
    // Function to reset the form
    function resetForm() {
        eventForm.reset();
        formAction.value = 'add_event';
        eventIdInput.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add New Event</span><span class="d-sm-none">Add Event</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Add Event</span><span class="d-sm-none">Add</span>';
    }
    
    // Open modal for adding new event
    document.getElementById('addNewEventBtn').addEventListener('click', function() {
        resetForm();
        eventModal.show();
    });
    
    // Clear form when modal is hidden
    document.getElementById('eventModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
    
    // Handle target audience change
    document.getElementById('target_audience').addEventListener('change', function() {
        const classDiv = document.getElementById('class_selection_div');
        if (this.value === 'specific_class') {
            classDiv.style.display = 'block';
        } else {
            classDiv.style.display = 'none';
            document.getElementById('class_id').value = '';
        }
    });
});

function editEvent(id, title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active) {
    document.getElementById('eventId').value = id;
    document.getElementById('title').value = title;
    document.getElementById('description').value = description;
    document.getElementById('event_date').value = event_date;
    document.getElementById('start_time').value = start_time;
    document.getElementById('end_time').value = end_time;
    document.getElementById('location').value = location;
    document.getElementById('event_type').value = event_type;
    document.getElementById('target_audience').value = target_audience;
    document.getElementById('class_id').value = class_id || '';
    document.getElementById('is_active').checked = is_active == 1;
    
    // Show/hide class selection based on target audience
    const classDiv = document.getElementById('class_selection_div');
    if (target_audience === 'specific_class') {
        classDiv.style.display = 'block';
    } else {
        classDiv.style.display = 'none';
    }
    
    document.getElementById('formAction').value = 'update_event';
    document.getElementById('eventModalLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Event';
    document.getElementById('submitModalBtn').innerHTML = '<i class="fas fa-save me-2"></i>Update Event';
    
    new bootstrap.Modal(document.getElementById('eventModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?> 