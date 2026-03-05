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

$page_title = "Academic Sessions";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // If this session is active, deactivate others
                if ($is_active) {
                    $stmt = $pdo->prepare("UPDATE academic_sessions SET is_active = 0");
                    $stmt->execute();
                }
                
                $stmt = $pdo->prepare("INSERT INTO academic_sessions (name, start_date, end_date, is_active) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $start_date, $end_date, $is_active])) {
                    $success_message = "Academic session added successfully!";
                } else {
                    $error_message = "Error adding academic session.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // If this session is active, deactivate others
                if ($is_active) {
                    $stmt = $pdo->prepare("UPDATE academic_sessions SET is_active = 0 WHERE id != ?");
                    $stmt->execute([$id]);
                }
                
                $stmt = $pdo->prepare("UPDATE academic_sessions SET name = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $start_date, $end_date, $is_active, $id])) {
                    $success_message = "Academic session updated successfully!";
                } else {
                    $error_message = "Error updating academic session.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM academic_sessions WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Academic session deleted successfully!";
    } else {
        $error_message = "Error deleting academic session.";
    }
}

// Get all academic sessions
$stmt = $pdo->prepare("SELECT * FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$sessions = $stmt->fetchAll();

// Add statistics queries for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_sessions FROM academic_sessions");
$stmt->execute();
$total_sessions = $stmt->fetch()['total_sessions'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_sessions FROM academic_sessions WHERE is_active = 1");
$stmt->execute();
$active_sessions = $stmt->fetch()['active_sessions'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_sessions FROM academic_sessions WHERE is_active = 0");
$stmt->execute();
$inactive_sessions = $stmt->fetch()['inactive_sessions'];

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
$num_cards = 3;
for ($i = 0; $i < $num_cards; $i++) {
    // Calculate interpolation factors for the start and end of each card's gradient
    $start_factor = $i / ($num_cards - 1); // 0, 1/2, 1
    $end_factor = ($i + 1) / $num_cards; // 1/3, 2/3, 1
    
    // Interpolate colors
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    // Create linear gradient string for the current card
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

<!-- Enhanced Responsive Statistics Cards -->
<div class="row g-2 g-md-3 g-lg-4 mb-3 mb-md-4">
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_sessions); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Academic Sessions</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-calendar-alt text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_sessions); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Sessions</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-12 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_sessions); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Sessions</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-times-circle text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-calendar-alt me-2 text-primary"></i>Academic Sessions Management
            </h4>
            <button type="button" class="btn btn-primary btn-sm btn-lg-md" data-bs-toggle="modal" data-bs-target="#academicSessionModal" id="addNewSessionBtn">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Academic Session</span>
                <span class="d-sm-none">Add Session</span>
            </button>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Academic Sessions List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Name</th>
                                <th class="px-3 d-none d-md-table-cell">Start Date</th>
                                <th class="px-3 d-none d-md-table-cell">End Date</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $session): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($session['name']); ?></strong>
                                            <small class="text-muted d-md-none">
                                                <?php echo date('M j, Y', strtotime($session['start_date'])); ?> - 
                                                <?php echo date('M j, Y', strtotime($session['end_date'])); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($session['start_date'])); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo date('M j, Y', strtotime($session['end_date'])); ?></td>
                                    <td class="px-3">
                                        <?php if ($session['is_active']): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>
                                                <span class="d-none d-sm-inline">Active</span>
                                                <span class="d-sm-none">✓</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-minus-circle me-1"></i>
                                                <span class="d-none d-sm-inline">Inactive</span>
                                                <span class="d-sm-none">-</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-session-btn" 
                                                    data-id="<?php echo $session['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($session['name']); ?>"
                                                    data-start_date="<?php echo $session['start_date']; ?>"
                                                    data-end_date="<?php echo $session['end_date']; ?>"
                                                    data-is_active="<?php echo $session['is_active']; ?>"
                                                    title="Edit Session">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="academic_subsessions.php?session_id=<?php echo $session['id']; ?>" 
                                               class="btn btn-info" title="Manage Subsessions">
                                                <i class="fas fa-list"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $session['id']; ?>', 'Are you sure you want to delete this academic session? This will also delete all related data.')" 
                                                    class="btn btn-danger" title="Delete Session">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Academic Session Modal -->
<div class="modal fade" id="academicSessionModal" tabindex="-1" aria-labelledby="academicSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="academicSessionModalLabel">
                    <i class="fas fa-calendar-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Academic Session</span>
                    <span class="d-sm-none">Add Session</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="academicSessionForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="sessionId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm fw-bold">Session Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" required 
                               placeholder="Enter session name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="start_date" class="form-label form-label-sm fw-bold">Start Date</label>
                        <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="end_date" class="form-label form-label-sm fw-bold">End Date</label>
                        <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch">
                            <label class="form-check-label fw-bold" for="is_active">
                                Active Session
                            </label>
                        </div>
                        <small class="form-text text-muted">Only one session can be active at a time</small>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Session</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const academicSessionModal = new bootstrap.Modal(document.getElementById('academicSessionModal'));
    const academicSessionForm = document.getElementById('academicSessionForm');
    const modalTitle = document.getElementById('academicSessionModalLabel');
    const formAction = document.getElementById('formAction');
    const sessionId = document.getElementById('sessionId');
    const nameInput = document.querySelector('#academicSessionModal #name');
    const startDateInput = document.querySelector('#academicSessionModal #start_date');
    const endDateInput = document.querySelector('#academicSessionModal #end_date');
    const isActiveInput = document.querySelector('#academicSessionModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        academicSessionForm.reset();
        formAction.value = 'add';
        sessionId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Add New Academic Session';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Session';
        isActiveInput.checked = false; // Ensure checkbox is unchecked for new sessions
    }

    // Open modal for adding new session
    document.getElementById('addNewSessionBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing session
    document.querySelectorAll('.edit-session-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            sessionId.value = data.id;
            nameInput.value = data.name;
            startDateInput.value = data.start_date;
            endDateInput.value = data.end_date;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Academic Session';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Session';

            academicSessionModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('academicSessionModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 

<!-- Enhanced Responsive Styles -->
<style>
    /* Mobile-First Responsive Utilities */
    .fs-4 { font-size: 1.5rem !important; }
    .fs-md-3 { font-size: 1.75rem !important; }
    .fs-lg-2 { font-size: 2rem !important; }
    
    .btn-lg-md { 
        padding: 0.75rem 1.5rem !important; 
        font-size: 1rem !important; 
    }
    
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
    
    /* Enhanced Table Responsiveness */
    .table-responsive {
        border-radius: 0.375rem;
        overflow: hidden;
    }
    
    .table th, .table td {
        vertical-align: middle;
        border-top: none;
    }
    
    .table thead th {
        background-color: var(--background-light);
        border-bottom: 2px solid var(--border-color);
        font-weight: 600;
        color: var(--text-dark);
        font-size: 0.9rem;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    /* Mobile Table Optimizations */
    @media (max-width: 767.98px) {
        .table th, .table td {
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
        }
        
        .table thead th {
            font-size: 0.8rem;
            padding: 0.5rem;
        }
        
        /* Hide less important columns on mobile */
        .d-none.d-md-table-cell {
            display: none !important;
        }
        
        /* Show mobile-friendly content */
        .d-md-none {
            display: block !important;
        }
        
        /* Compact action buttons */
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        /* Better mobile spacing */
        .card-header, .card-body {
            padding: 1rem !important;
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
    
    /* Enhanced Card Styling */
    .card {
        border: none;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        transition: all 0.2s ease;
    }
    
    .card:hover {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }
    
    .card-header {
        background-color: var(--background-card);
        border-bottom: 1px solid var(--border-color);
        font-weight: 600;
    }
</style> 