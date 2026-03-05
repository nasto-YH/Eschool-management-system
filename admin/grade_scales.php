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

$page_title = "Grade Scales Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $min_percentage = $_POST['min_percentage'];
                $max_percentage = $_POST['max_percentage'];
                $grade = trim($_POST['grade']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if grade already exists
                $stmt = $pdo->prepare("SELECT id FROM grade_scales WHERE grade = ?");
                $stmt->execute([$grade]);
                if ($stmt->fetch()) {
                    $error_message = "Grade already exists.";
                } else {
                    // Check for overlapping percentage ranges
                    $stmt = $pdo->prepare("SELECT id FROM grade_scales WHERE 
                        (min_percentage <= ? AND max_percentage >= ?) OR 
                        (min_percentage <= ? AND max_percentage >= ?) OR
                        (min_percentage >= ? AND max_percentage <= ?)");
                    $stmt->execute([$min_percentage, $min_percentage, $max_percentage, $max_percentage, $min_percentage, $max_percentage]);
                    if ($stmt->fetch()) {
                        $error_message = "Percentage range overlaps with existing grade scale.";
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO grade_scales (min_percentage, max_percentage, grade, description, is_active) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        if ($stmt->execute([$min_percentage, $max_percentage, $grade, $description, $is_active])) {
                            $success_message = "Grade scale added successfully!";
                        } else {
                            $error_message = "Error adding grade scale.";
                        }
                    }
                }
                break;
                
            case 'edit':
                $scale_id = $_POST['scale_id'];
                $min_percentage = $_POST['min_percentage'];
                $max_percentage = $_POST['max_percentage'];
                $grade = trim($_POST['grade']);
                $description = trim($_POST['description']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if grade already exists for other scales
                $stmt = $pdo->prepare("SELECT id FROM grade_scales WHERE grade = ? AND id != ?");
                $stmt->execute([$grade, $scale_id]);
                if ($stmt->fetch()) {
                    $error_message = "Grade already exists.";
                } else {
                    // Check for overlapping percentage ranges
                    $stmt = $pdo->prepare("SELECT id FROM grade_scales WHERE id != ? AND 
                        ((min_percentage <= ? AND max_percentage >= ?) OR 
                        (min_percentage <= ? AND max_percentage >= ?) OR
                        (min_percentage >= ? AND max_percentage <= ?))");
                    $stmt->execute([$scale_id, $min_percentage, $min_percentage, $max_percentage, $max_percentage, $min_percentage, $max_percentage]);
                    if ($stmt->fetch()) {
                        $error_message = "Percentage range overlaps with existing grade scale.";
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE grade_scales 
                            SET min_percentage = ?, max_percentage = ?, grade = ?, description = ?, is_active = ? 
                            WHERE id = ?
                        ");
                        if ($stmt->execute([$min_percentage, $max_percentage, $grade, $description, $is_active, $scale_id])) {
                            $success_message = "Grade scale updated successfully!";
                        } else {
                            $error_message = "Error updating grade scale.";
                        }
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM grade_scales WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Grade scale deleted successfully!";
    } else {
        $error_message = "Error deleting grade scale.";
    }
}

// Get grade scale for editing
$edit_scale = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM grade_scales WHERE id = ?");
    $stmt->execute([$id]);
    $edit_scale = $stmt->fetch();
}

// Get all grade scales
$stmt = $pdo->prepare("SELECT * FROM grade_scales ORDER BY min_percentage DESC");
$stmt->execute();
$grade_scales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add statistics queries
$stmt = $pdo->prepare("SELECT COUNT(*) as total_scales FROM grade_scales");
$stmt->execute();
$total_scales = $stmt->fetch()['total_scales'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_scales FROM grade_scales WHERE is_active = 1");
$stmt->execute();
$active_scales = $stmt->fetch()['active_scales'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_scales FROM grade_scales WHERE is_active = 0");
$stmt->execute();
$inactive_scales = $stmt->fetch()['inactive_scales'];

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
    <!-- Enhanced Responsive Statistics Cards -->
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo number_format($total_scales); ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Total Grade Scales</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-graduation-cap text-white-50 fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo number_format($active_scales); ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Active Scales</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-white-50 fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-3 mb-md-4">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
            <div class="card-body p-3 p-md-4 d-flex align-items-center justify-content-between">
                <div>
                    <h3 class="text-white fs-4 fs-md-3 fs-lg-2 mb-1"><?php echo number_format($inactive_scales); ?></h3>
                    <p class="mb-0 text-white-75 fs-6">Inactive Scales</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-times-circle text-white-50 fs-4"></i>
            </div>
        </div>
    </div>
</div>

    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-graduation-cap me-2 text-primary"></i>Grade Scales Management
            </h4>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#gradeScaleModal" id="addNewScaleBtn">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Grade Scale</span>
                    <span class="d-sm-none">Add Scale</span>
        </button>
    </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Grade Scales</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Grade</th>
                                <th class="px-3 d-none d-sm-table-cell">Percentage Range</th>
                                <th class="px-3 d-none d-md-table-cell">Description</th>
                                <th class="px-3 d-none d-sm-table-cell">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grade_scales as $scale): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                        <span class="badge grade-badge 
                                            <?php 
                                            if (in_array($scale['grade'], ['A+', 'A'])) echo 'bg-success';
                                            elseif (in_array($scale['grade'], ['B+', 'B'])) echo 'bg-info';
                                            elseif (in_array($scale['grade'], ['C'])) echo 'bg-warning';
                                            elseif (in_array($scale['grade'], ['D'])) echo 'bg-warning';
                                            else echo 'bg-danger';
                                            ?>">
                                            <?php echo htmlspecialchars($scale['grade']); ?>
                                        </span>
                                            <small class="text-muted d-sm-none">
                                                <?php echo $scale['min_percentage']; ?>% - <?php echo $scale['max_percentage']; ?>%
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($scale['description']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo $scale['min_percentage']; ?>% - <?php echo $scale['max_percentage']; ?>%</td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($scale['description']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <?php if ($scale['is_active']): ?>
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
                                                                                         <button class="btn btn-primary edit-grade-scale-btn" 
                                                     data-id="<?php echo $scale['id']; ?>"
                                                     data-min_percentage="<?php echo $scale['min_percentage']; ?>"
                                                     data-max_percentage="<?php echo $scale['max_percentage']; ?>"
                                                     data-grade="<?php echo htmlspecialchars($scale['grade']); ?>"
                                                     data-description="<?php echo htmlspecialchars($scale['description']); ?>"
                                                     data-is_active="<?php echo $scale['is_active']; ?>"
                                                     title="Edit Grade Scale">
                                                 <i class="fas fa-edit"></i>
                                             </button>
                                            <button onclick="confirmDelete('?delete=<?php echo $scale['id']; ?>', 'Are you sure you want to delete this grade scale?')" 
                                                    class="btn btn-danger" title="Delete Grade Scale">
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

<!-- Enhanced Responsive CSS for Mobile Experience -->
<style>
/* Mobile-First Responsive Utilities */
.fs-4 { font-size: 1.5rem !important; }
.fs-md-3 { font-size: 1.75rem !important; }
.fs-lg-2 { font-size: 2rem !important; }
.fs-6 { font-size: 0.875rem !important; }

/* Enhanced Statistics Cards */
.stats-card {
    transition: transform 0.2s ease-in-out;
}

.stats-card:hover {
    transform: translateY(-2px);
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

.grade-badge {
    font-size: 0.8rem;
    padding: 0.25rem 0.5rem;
}

@media (max-width: 575.98px) {
    .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
    
    .grade-badge {
        font-size: 0.75rem;
        padding: 0.2rem 0.4rem;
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
    
    /* Mobile form layout */
    .row.g-3 .col-12.col-md-6 {
        margin-bottom: 0.5rem;
    }
}

/* Enhanced Button Sizing */
.btn-lg-md { 
    padding: 0.75rem 1.5rem !important; 
    font-size: 1rem !important; 
}

@media (max-width: 575.98px) {
    .btn-lg-md {
        padding: 0.5rem 1rem !important;
        font-size: 0.875rem !important;
    }
}

/* Enhanced Form Layout for Mobile */
@media (max-width: 767.98px) {
    .modal-body .row.g-3 {
        margin-bottom: 0;
    }
    
    .modal-body .col-12.col-md-6 {
        margin-bottom: 0.5rem;
    }
}

/* Enhanced Action Buttons for Mobile */
@media (max-width: 575.98px) {
    .d-flex.justify-content-center.gap-1.flex-wrap {
        gap: 0.25rem !important;
    }
    
    .btn {
        padding: 0.375rem 0.5rem !important;
        font-size: 0.8rem !important;
    }
    
    .btn i {
        font-size: 0.8rem !important;
    }
}

/* Enhanced Table Content for Mobile */
@media (max-width: 767.98px) {
    .table td .d-flex.flex-column small {
        margin-top: 0.25rem;
        font-size: 0.75rem;
    }
    
    .table td .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
}

/* Enhanced Modal Headers for Mobile */
@media (max-width: 575.98px) {
    .modal-header h5, .modal-header h6 {
        font-size: 1rem !important;
    }
    
    .modal-header .btn-close {
        font-size: 0.8rem;
    }
}

/* Enhanced Form Controls for Mobile */
@media (max-width: 767.98px) {
    .form-control-sm {
        font-size: 16px !important;
        padding: 0.5rem 0.75rem !important;
    }
    
    .form-label-sm {
        font-size: 0.875rem !important;
        margin-bottom: 0.5rem !important;
    }
}

/* Enhanced Button Groups for Mobile */
@media (max-width: 575.98px) {
    .d-flex.flex-column.flex-sm-row.gap-2 {
        gap: 0.5rem !important;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 0.25rem;
    }
    
    @media (min-width: 576px) {
        .btn {
            width: auto;
            margin-bottom: 0;
        }
    }
}

/* Enhanced Statistics Cards for Mobile */
@media (max-width: 767.98px) {
    .stats-card .card-body {
        padding: 1rem !important;
    }
    
    .stats-card h3 {
        font-size: 1.5rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .stats-card p {
        font-size: 0.8rem !important;
    }
    
    .stats-card i {
        font-size: 1.5rem !important;
    }
}

@media (max-width: 575.98px) {
    .stats-card h3 {
        font-size: 1.25rem !important;
    }
    
    .stats-card p {
        font-size: 0.75rem !important;
    }
    
    .stats-card i {
        font-size: 1.25rem !important;
    }
}

/* Enhanced Form Switch for Mobile */
@media (max-width: 767.98px) {
    .form-check-label {
        font-size: 0.875rem !important;
    }
    
    .form-check-input {
        transform: scale(1.1);
    }
}

/* Enhanced Textarea for Mobile */
@media (max-width: 767.98px) {
    textarea.form-control-sm {
        font-size: 16px !important;
        min-height: 80px;
    }
}

/* Enhanced Statistics Card Hover for Mobile */
@media (max-width: 767.98px) {
    .stats-card:hover {
        transform: translateY(-1px);
    }
}

/* Enhanced Grade Badge Colors */
@media (max-width: 575.98px) {
    .grade-badge.bg-success,
    .grade-badge.bg-info,
    .grade-badge.bg-warning,
    .grade-badge.bg-danger {
        font-size: 0.7rem !important;
        padding: 0.2rem 0.35rem !important;
    }
}
</style>

<!-- Enhanced Responsive Grade Scale Modal -->
<div class="modal fade" id="gradeScaleModal" tabindex="-1" aria-labelledby="gradeScaleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="gradeScaleModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Grade Scale</span>
                    <span class="d-sm-none">Add Scale</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="gradeScaleForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="scale_id" id="scaleId">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="grade" class="form-label form-label-sm fw-bold">Grade</label>
                            <input type="text" class="form-control form-control-sm" id="grade" name="grade" 
                                   required maxlength="2" placeholder="e.g., A+, A, B+, B, C, D, F">
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="min_percentage" class="form-label form-label-sm fw-bold">Min Percentage</label>
                            <input type="number" class="form-control form-control-sm" id="min_percentage" name="min_percentage" 
                                   min="0" max="100" placeholder="Enter min percentage" required>
                            </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="max_percentage" class="form-label form-label-sm fw-bold">Max Percentage</label>
                            <input type="number" class="form-control form-control-sm" id="max_percentage" name="max_percentage" 
                                   min="0" max="100" placeholder="Enter max percentage" required>
                    </div>
                    
                        <div class="col-12">
                            <label for="description" class="form-label form-label-sm fw-bold">Description</label>
                            <textarea class="form-control form-control-sm" id="description" name="description" 
                                      rows="3" placeholder="e.g., Excellent, Very Good, Good, etc."></textarea>
                    </div>
                    
                        <div class="col-12" id="scaleStatusSwitch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                                <label class="form-check-label fw-bold" for="is_active">
                                Active Grade Scale
                            </label>
                        </div>
                    </div>
                </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Grade Scale</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const gradeScaleModal = new bootstrap.Modal(document.getElementById('gradeScaleModal'));
    const gradeScaleForm = document.getElementById('gradeScaleForm');
    const modalTitle = document.getElementById('gradeScaleModalLabel');
    const formAction = document.getElementById('formAction');
    const scaleId = document.getElementById('scaleId');
    const gradeInput = document.querySelector('#gradeScaleModal #grade');
    const minPercentageInput = document.querySelector('#gradeScaleModal #min_percentage');
    const maxPercentageInput = document.querySelector('#gradeScaleModal #max_percentage');
    const descriptionTextarea = document.querySelector('#gradeScaleModal #description');
    const isActiveInput = document.querySelector('#gradeScaleModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');
    const scaleStatusSwitch = document.getElementById('scaleStatusSwitch');

    // Function to reset the form
    function resetForm() {
        gradeScaleForm.reset();
        formAction.value = 'add';
        scaleId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add New Grade Scale</span><span class="d-sm-none">Add Scale</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Add Grade Scale</span><span class="d-sm-none">Save</span>';
        scaleStatusSwitch.style.display = 'block';
        isActiveInput.checked = true;
    }

    // Open modal for adding new grade scale
    document.getElementById('addNewScaleBtn').addEventListener('click', function() {
        resetForm();
        gradeScaleModal.show();
    });

    // Open modal for editing grade scale
    document.querySelectorAll('.edit-grade-scale-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm();
            
            const data = this.dataset;
            formAction.value = 'edit';
            scaleId.value = data.id;
            gradeInput.value = data.grade;
            minPercentageInput.value = data.min_percentage;
            maxPercentageInput.value = data.max_percentage;
            descriptionTextarea.value = data.description;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Grade Scale</span><span class="d-sm-none">Edit Scale</span>';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Grade Scale</span><span class="d-sm-none">Update</span>';

            gradeScaleModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('gradeScaleModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });

    // Validate percentage range
    minPercentageInput.addEventListener('change', function() {
        const min = parseInt(this.value);
        const max = parseInt(maxPercentageInput.value);
        if (max && min > max) {
            alert('Minimum percentage cannot be greater than maximum percentage.');
            this.value = '';
        }
    });

    maxPercentageInput.addEventListener('change', function() {
        const max = parseInt(this.value);
        const min = parseInt(minPercentageInput.value);
        if (min && max < min) {
            alert('Maximum percentage cannot be less than minimum percentage.');
            this.value = '';
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 