<?php
$page_title = "Subjects Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $code = trim($_POST['code']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if subject code already exists
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetch()) {
                    $error_message = "Subject code already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description, is_active) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$name, $code, $description, $is_active])) {
                        $success_message = "Subject added successfully!";
                    } else {
                        $error_message = "Error adding subject.";
                    }
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $code = trim($_POST['code']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if subject code already exists for other subjects
                $stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ? AND id != ?");
                $stmt->execute([$code, $id]);
                if ($stmt->fetch()) {
                    $error_message = "Subject code already exists.";
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ?, is_active = ? WHERE id = ?");
                    if ($stmt->execute([$name, $code, $description, $is_active, $id])) {
                        $success_message = "Subject updated successfully!";
                    } else {
                        $error_message = "Error updating subject.";
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Subject deleted successfully!";
    } else {
        $error_message = "Error deleting subject.";
    }
}

// Get all subjects with teacher count
$stmt = $pdo->prepare("
    SELECT s.*, COUNT(DISTINCT ts.teacher_id) as teacher_count, COUNT(DISTINCT cs.class_id) as class_count
    FROM subjects s 
    LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
    LEFT JOIN class_subjects cs ON s.id = cs.subject_id
    GROUP BY s.id
    ORDER BY s.name
");
$stmt->execute();
$subjects = $stmt->fetchAll();

// Add statistics queries for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_subjects FROM subjects");
$stmt->execute();
$total_subjects = $stmt->fetch()['total_subjects'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_subjects FROM subjects WHERE is_active = 1");
$stmt->execute();
$active_subjects = $stmt->fetch()['active_subjects'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_subjects FROM subjects WHERE is_active = 0");
$stmt->execute();
$inactive_subjects = $stmt->fetch()['inactive_subjects'];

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

    // Interpolate each channel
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_subjects); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Subjects</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-book-open text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_subjects); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Subjects</p>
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_subjects); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Subjects</p>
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
                <i class="fas fa-book-open me-2 text-primary"></i>Subjects Management
            </h4>
            <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#subjectModal" id="addNewSubjectBtn">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Subject</span>
                <span class="d-sm-none">Add Subject</span>
            </button>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Subjects List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Subject Name</th>
                                <th class="px-3 d-none d-sm-table-cell">Code</th>
                                <th class="px-3 d-none d-md-table-cell">Description</th>
                                <th class="px-3 text-center">Teachers</th>
                                <th class="px-3 text-center">Classes</th>
                                <th class="px-3 d-none d-sm-table-cell">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($subject['name']); ?></strong>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($subject['code']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($subject['code']); ?></code>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($subject['description']); ?></td>
                                    <td class="px-3">
                                        <span class="badge bg-info">
                                            <i class="fas fa-chalkboard-teacher me-1"></i><?php echo $subject['teacher_count']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <span class="badge bg-warning">
                                            <i class="fas fa-school me-1"></i><?php echo $subject['class_count']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <?php if ($subject['is_active']): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-minus-circle me-1"></i>Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary edit-subject-btn" 
                                                    data-id="<?php echo $subject['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                    data-code="<?php echo htmlspecialchars($subject['code']); ?>"
                                                    data-description="<?php echo htmlspecialchars($subject['description']); ?>"
                                                    data-is_active="<?php echo $subject['is_active']; ?>"
                                                    title="Edit Subject">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button onclick="confirmDelete('?delete=<?php echo $subject['id']; ?>', 'Are you sure you want to delete this subject? This will also affect teachers and classes assigned to this subject.')" 
                                                    class="btn btn-danger" title="Delete Subject">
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

<!-- Subject Modal -->
<div class="modal fade" id="subjectModal" tabindex="-1" aria-labelledby="subjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="subjectModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Subject</span>
                    <span class="d-sm-none">Add Subject</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="subjectForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="subjectId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm fw-bold">Subject Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" 
                               placeholder="e.g., Mathematics" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="code" class="form-label form-label-sm fw-bold">Subject Code</label>
                        <input type="text" class="form-control form-control-sm" id="code" name="code" 
                               placeholder="e.g., MATH101" required>
                        <small class="form-text text-muted">e.g., MATH101, PHY101</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label form-label-sm fw-bold">Description</label>
                        <textarea class="form-control form-control-sm" id="description" name="description" rows="3" 
                                  placeholder="Enter subject description"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label fw-bold" for="is_active">
                                Active Subject
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Subject</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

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
        
        /* Better mobile spacing */
        .card-header, .card-body {
            padding: 1rem !important;
        }
    }
    
    /* Extra Small Mobile Table Optimizations */
    @media (max-width: 575.98px) {
        .d-none.d-sm-table-cell {
            display: none !important;
        }
        
        .d-sm-none {
            display: block !important;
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
    
    .p-0.p-md-3 {
        padding: 0 !important;
    }
    
    @media (min-width: 768px) {
        .p-0.p-md-3 {
            padding: 1rem !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const subjectModal = new bootstrap.Modal(document.getElementById('subjectModal'));
    const subjectForm = document.getElementById('subjectForm');
    const modalTitle = document.getElementById('subjectModalLabel');
    const formAction = document.getElementById('formAction');
    const subjectId = document.getElementById('subjectId');
    const nameInput = document.querySelector('#subjectModal #name');
    const codeInput = document.querySelector('#subjectModal #code');
    const descriptionInput = document.querySelector('#subjectModal #description');
    const isActiveInput = document.querySelector('#subjectModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        subjectForm.reset();
        formAction.value = 'add';
        subjectId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Subject';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Subject';
        isActiveInput.checked = true; // Default to active for new subject
    }

    // Open modal for adding new subject
    document.getElementById('addNewSubjectBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing subject
    document.querySelectorAll('.edit-subject-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            subjectId.value = data.id;
            nameInput.value = data.name;
            codeInput.value = data.code;
            descriptionInput.value = data.description;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Subject';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Subject';

            subjectModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('subjectModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 