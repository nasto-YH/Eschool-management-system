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

$page_title = "Teachers Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $phone = trim($_POST['phone']);
                $employee_id = trim($_POST['employee_id']);
                $hire_date = $_POST['hire_date'];
                $qualification = trim($_POST['qualification']);
                $specializations = $_POST['specializations'] ?? [];
                
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $error_message = "Username or email already exists.";
                } else {
                    // Check if employee ID already exists
                    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ?");
                    $stmt->execute([$employee_id]);
                    if ($stmt->fetch()) {
                        $error_message = "Employee ID already exists.";
                    } else {
                        try {
                            $pdo->beginTransaction();
                            
                            // Create user account
                            $password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $phone]);
                            $user_id = $pdo->lastInsertId();
                            
                            // Assign teacher role
                            $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'teacher'");
                            $stmt->execute();
                            $role_id = $stmt->fetch()['id'];
                            
                            $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                            $stmt->execute([$user_id, $role_id]);
                            
                            // Create teacher record
                            $stmt = $pdo->prepare("INSERT INTO teachers (user_id, employee_id, hire_date, qualification, specialization) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$user_id, $employee_id, $hire_date, $qualification, '']);
                            $teacher_id = $pdo->lastInsertId();
                            
                            // Add teacher subjects
                            if (!empty($specializations)) {
                                $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                                foreach ($specializations as $subject_id) {
                                    $stmt->execute([$teacher_id, $subject_id]);
                                }
                            }
                            
                            $pdo->commit();
                            $success_message = "Teacher added successfully!";
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error_message = "Error adding teacher: " . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'edit':
                $teacher_id = $_POST['teacher_id'];
                $user_id = $_POST['user_id'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $phone = trim($_POST['phone']);
                $employee_id = trim($_POST['employee_id']);
                $hire_date = $_POST['hire_date'];
                $qualification = trim($_POST['qualification']);
                $specializations = $_POST['specializations'] ?? [];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if employee ID already exists for other teachers
                $stmt = $pdo->prepare("SELECT id FROM teachers WHERE employee_id = ? AND id != ?");
                $stmt->execute([$employee_id, $teacher_id]);
                if ($stmt->fetch()) {
                    $error_message = "Employee ID already exists.";
                } else {
                    try {
                        $pdo->beginTransaction();
                        
                        // Update user info
                        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?");
                        $stmt->execute([$first_name, $last_name, $phone, $user_id]);
                        
                        // Update teacher info
                        $stmt = $pdo->prepare("UPDATE teachers SET employee_id = ?, hire_date = ?, qualification = ?, specialization = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$employee_id, $hire_date, $qualification, '', $is_active, $teacher_id]);
                        
                        // Update teacher subjects
                        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                        $stmt->execute([$teacher_id]);
                        
                        if (!empty($specializations)) {
                            $stmt = $pdo->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                            foreach ($specializations as $subject_id) {
                                $stmt->execute([$teacher_id, $subject_id]);
                            }
                        }
                        
                        $pdo->commit();
                        $success_message = "Teacher updated successfully!";
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = "Error updating teacher: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $teacher_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();
        
        // Get user_id first
        $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        $user_id = $stmt->fetch()['user_id'];
        
        // Delete teacher subjects
        $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete teacher record
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->execute([$teacher_id]);
        
        // Delete user role assignments
        $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Delete user account
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        $success_message = "Teacher deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting teacher: " . $e->getMessage();
    }
}

// Get all teachers with their subjects
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.is_active as user_active,
           GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') as subjects,
           GROUP_CONCAT(DISTINCT ts.subject_id) as selected_subjects
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN teacher_subjects ts ON t.id = ts.teacher_id
    LEFT JOIN subjects s ON ts.subject_id = s.id
    GROUP BY t.id
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all subjects for specialization dropdown
$stmt = $pdo->prepare("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add statistics queries for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_teachers FROM teachers");
$stmt->execute();
$total_teachers = $stmt->fetch()['total_teachers'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_teachers FROM teachers WHERE is_active = 1");
$stmt->execute();
$active_teachers = $stmt->fetch()['active_teachers'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_teachers FROM teachers WHERE is_active = 0");
$stmt->execute();
$inactive_teachers = $stmt->fetch()['inactive_teachers'];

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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_teachers); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Teachers</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-chalkboard-teacher text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_teachers); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Teachers</p>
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_teachers); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Teachers</p>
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
                <i class="fas fa-chalkboard-teacher me-2 text-primary"></i>Teachers Management
            </h4>
            <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#teacherModal" id="addNewTeacherBtn">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Teacher</span>
                <span class="d-sm-none">Add Teacher</span>
            </button>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Teachers List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Name</th>
                                <th class="px-3 d-none d-sm-table-cell">Employee ID</th>
                                <th class="px-3 d-none d-md-table-cell">Email</th>
                                <th class="px-3 d-none d-md-table-cell">Phone</th>
                                <th class="px-3 text-center">Subjects</th>
                                <th class="px-3 d-none d-sm-table-cell">Hire Date</th>
                                <th class="px-3 d-none d-sm-table-cell">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></strong>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($teacher['employee_id']); ?>
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($teacher['email']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($teacher['employee_id']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td class="px-3">
                                        <?php if ($teacher['subjects']): ?>
                                            <span class="badge bg-info">
                                                <i class="fas fa-book me-1"></i>
                                                <span class="d-none d-sm-inline"><?php echo htmlspecialchars($teacher['subjects']); ?></span>
                                                <span class="d-sm-none"><?php echo count(explode(',', $teacher['subjects'])); ?> sub</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-book-open me-1"></i>No subjects
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo date('M j, Y', strtotime($teacher['hire_date'])); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <?php if ($teacher['is_active'] && $teacher['user_active']): ?>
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
                                            <button class="btn btn-primary edit-teacher-btn" 
                                                    data-id="<?php echo $teacher['id']; ?>"
                                                    data-user_id="<?php echo $teacher['user_id']; ?>"
                                                    data-first_name="<?php echo htmlspecialchars($teacher['first_name']); ?>"
                                                    data-last_name="<?php echo htmlspecialchars($teacher['last_name']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($teacher['phone']); ?>"
                                                    data-employee_id="<?php echo htmlspecialchars($teacher['employee_id']); ?>"
                                                    data-hire_date="<?php echo $teacher['hire_date']; ?>"
                                                    data-qualification="<?php echo htmlspecialchars($teacher['qualification']); ?>"
                                                    data-is_active="<?php echo $teacher['is_active']; ?>"
                                                    data-subjects="<?php echo htmlspecialchars(json_encode($teacher['selected_subjects'] ? explode(',', $teacher['selected_subjects']) : [])); ?>" 
                                                    title="Edit Teacher">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="confirmDelete('?delete=<?php echo $teacher['id']; ?>', 'Are you sure you want to delete this teacher? This will also delete their user account.')" 
                                                    class="btn btn-danger" title="Delete Teacher">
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

/* Custom styles for subject selection within modal */
.subject-selection-container { 
    border: 1px solid var(--border-color); 
    border-radius: var(--border-radius-sm); 
    background-color: var(--background-light);
    padding: 0.8rem; 
} 
.subject-search-box { 
    padding-bottom: 0.5rem;
    margin-bottom: 0.5rem;
    border-bottom: 1px solid var(--border-color);
}
.subject-options-container {
    max-height: 150px; /* Reduced max height */
    overflow-y: auto;
    padding-right: 0.5rem; /* Space for scrollbar */
}
/* Custom scrollbar for subject options - inherited from header.php but can be overridden */
.subject-options-container::-webkit-scrollbar {
    width: 6px;
}
.subject-options-container::-webkit-scrollbar-thumb {
    background: var(--secondary-color);
    border-radius: 3px;
}
.subject-options-container::-webkit-scrollbar-thumb:hover {
    background: var(--primary-color);
}
.subject-option {
    padding: 0.5rem;
    border-radius: var(--border-radius-sm); 
    transition: all 0.2s ease;
    cursor: pointer;
    margin-bottom: 0.2rem; /* Small margin between options */
}
.subject-option:hover {
    background-color: var(--background-light); 
}
.subject-option.selected { 
    box-shadow: var(--shadow-light); 
    border: 1px solid var(--primary-color); 
    background-color: rgba(var(--primary-rgb), 0.05); /* Lighter primary background */
}
.subject-option .form-check {
    padding-left: 0; /* Remove default form-check padding */
    display: flex;
    align-items: center;
}
.subject-option .form-check-input { 
    display: none; /* Hide the actual checkbox */
}
.subject-option .form-check-label {
    cursor: pointer;
    width: 100%; /* Make label fill container */
    font-size: 0.9rem; /* Smaller label font */
    margin-bottom: 0;
    display: flex;
    align-items: center;
}
.subject-option .form-check-label i { 
    margin-right: 8px; 
    width: 18px;
    text-align: center;
}
.subject-option .form-check-input:checked + .form-check-label {
    color: var(--primary-color);
    font-weight: 500;
}
.selected-subjects {
    padding: 0.5rem;
    border-top: 1px solid var(--border-color);
    background: var(--background-card);
    min-height: 40px;
    border-radius: var(--border-radius-sm);
    margin-top: 0.5rem;
}
.selected-subject-tag {
    display: inline-block;
    background: var(--primary-color);
    color: white;
    padding: 0.2rem 0.4rem; /* Smaller padding */
    border-radius: var(--border-radius-sm);
    margin: 0.1rem;
    font-size: 0.75rem; /* Smaller font */
    position: relative;
}
.selected-subject-tag .remove-subject-modal {
    margin-left: 0.4rem; /* Smaller margin */
    cursor: pointer;
    opacity: 0.8;
    font-size: 0.8em; /* Smaller icon */
}
.selected-subject-tag .remove-subject-modal:hover {
    opacity: 1;
}

/* Enhanced Subject Selection for Mobile */
@media (max-width: 575.98px) {
    .subject-selection-container {
        padding: 0.5rem !important;
    }
    
    .subject-option {
        padding: 0.4rem !important;
        margin-bottom: 0.15rem !important;
    }
    
    .subject-option .form-check-label {
        font-size: 0.85rem !important;
    }
    
    .selected-subject-tag {
        font-size: 0.7rem !important;
        padding: 0.15rem 0.3rem !important;
    }
}
</style>

<!-- Enhanced Responsive Teacher Modal -->
<div class="modal fade" id="teacherModal" tabindex="-1" aria-labelledby="teacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="teacherModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Teacher</span>
                    <span class="d-sm-none">Add Teacher</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="teacherForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="teacher_id" id="teacherId">
                    <input type="hidden" name="user_id" id="userId">
                    
                    <div id="newTeacherFields">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="username" class="form-label form-label-sm fw-bold">Username</label>
                                <input type="text" class="form-control form-control-sm" id="username" name="username" 
                                       placeholder="Enter username" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label form-label-sm fw-bold">Email</label>
                                <input type="email" class="form-control form-control-sm" id="email" name="email" 
                                       placeholder="Enter email" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label form-label-sm fw-bold">Password</label>
                                <input type="password" class="form-control form-control-sm" id="password" name="password" 
                                       placeholder="Enter password" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-3 mt-3">
                        <div class="col-12 col-md-6">
                            <label for="first_name" class="form-label form-label-sm fw-bold">First Name</label>
                            <input type="text" class="form-control form-control-sm" id="first_name" name="first_name" 
                                   placeholder="Enter first name" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="last_name" class="form-label form-label-sm fw-bold">Last Name</label>
                            <input type="text" class="form-control form-control-sm" id="last_name" name="last_name" 
                                   placeholder="Enter last name" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="phone" class="form-label form-label-sm fw-bold">Phone</label>
                            <input type="text" class="form-control form-control-sm" id="phone" name="phone" 
                                   placeholder="Enter phone number">
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="employee_id" class="form-label form-label-sm fw-bold">Employee ID</label>
                            <input type="text" class="form-control form-control-sm" id="employee_id" name="employee_id" 
                                   placeholder="Enter employee ID" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="hire_date" class="form-label form-label-sm fw-bold">Hire Date</label>
                            <input type="date" class="form-control form-control-sm" id="hire_date" name="hire_date" required>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <label for="qualification" class="form-label form-label-sm fw-bold">Qualification</label>
                            <textarea class="form-control form-control-sm" id="qualification" name="qualification" 
                                      rows="2" placeholder="Enter qualification"></textarea>
                        </div>
                    </div>
                    
                    <div class="mb-3 mt-3">
                        <label for="specializations" class="form-label form-label-sm fw-bold">Specializations (Subjects)</label>
                        <div class="subject-selection-container">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control form-control-sm" id="subject_search_modal" 
                                       placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container" style="max-height: 150px; padding: 0.5rem;">
                                <div class="subject-options" id="subject_options_modal">
                                    <!-- Subjects will be populated here by JavaScript -->
                                </div>
                            </div>
                            <div class="selected-subjects mt-2 p-2" id="selected_subjects_modal" style="min-height: 38px;">
                                <small class="text-muted">Selected subjects will appear here</small>
                            </div>
                        </div>
                        <small class="form-text text-muted">Click on subjects to select/deselect them</small>
                    </div>
                    
                    <div class="mb-3" id="teacherStatusSwitch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label fw-bold" for="is_active">
                                Active Teacher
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
                        <span class="d-none d-sm-inline">Add Teacher</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Pass PHP data to JavaScript for modal
const allSubjects = <?php echo json_encode($subjects); ?>;
const allTeachersData = <?php echo json_encode($teachers); ?>; // Pass all teachers data including selected_subjects

document.addEventListener('DOMContentLoaded', function() {
    const teacherModal = new bootstrap.Modal(document.getElementById('teacherModal'));
    const teacherForm = document.getElementById('teacherForm');
    const modalTitle = document.getElementById('teacherModalLabel');
    const formAction = document.getElementById('formAction');
    const teacherId = document.getElementById('teacherId');
    const userId = document.getElementById('userId');
    const newTeacherFields = document.getElementById('newTeacherFields');
    const usernameInput = document.querySelector('#teacherModal #username');
    const emailInput = document.querySelector('#teacherModal #email');
    const passwordInput = document.querySelector('#teacherModal #password');
    const firstNameInput = document.querySelector('#teacherModal #first_name');
    const lastNameInput = document.querySelector('#teacherModal #last_name');
    const phoneInput = document.querySelector('#teacherModal #phone');
    const employeeIdInput = document.querySelector('#teacherModal #employee_id');
    const hireDateInput = document.querySelector('#teacherModal #hire_date');
    const qualificationInput = document.querySelector('#teacherModal #qualification');
    const isActiveInput = document.querySelector('#teacherModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');
    const teacherStatusSwitch = document.getElementById('teacherStatusSwitch');

    // Subject selection elements (for modal)
    const subjectSearchModal = document.getElementById('subject_search_modal');
    const subjectOptionsModalContainer = document.getElementById('subject_options_modal');
    const selectedSubjectsModalContainer = document.getElementById('selected_subjects_modal');
    
    // Function to populate subject options dynamically
    function populateSubjectOptionsModal(selectedSubjects = []) {
        subjectOptionsModalContainer.innerHTML = ''; // Clear existing content
        allSubjects.forEach(subject => {
            const isSelected = selectedSubjects.includes(subject.id.toString());
            const subjectOptionHtml = `
                <div class="subject-option ${isSelected ? 'selected' : ''}" data-subject-id="${subject.id}">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               name="specializations[]" 
                               value="${subject.id}" 
                               id="subject_modal_${subject.id}" ${isSelected ? 'checked' : ''}>
                        <label class="form-check-label" for="subject_modal_${subject.id}">
                            <i class="fas fa-book me-2"></i>${subject.name}
                        </label>
                    </div>
                </div>
            `;
            subjectOptionsModalContainer.insertAdjacentHTML('beforeend', subjectOptionHtml);
        });
        attachSubjectEventListenersModal();
        updateSelectedSubjectsModal();
    }

    // Attach event listeners for subject checkboxes and overall option clicks in modal
    function attachSubjectEventListenersModal() {
        subjectOptionsModalContainer.querySelectorAll('.subject-option').forEach(option => {
            option.addEventListener('click', function(e) {
                const checkbox = this.querySelector('input[type="checkbox"]');
                checkbox.checked = !checkbox.checked;
                updateSelectedSubjectsModal();
                // Add/remove selected class visually
                if (checkbox.checked) {
                    this.classList.add('selected');
                } else {
                    this.classList.remove('selected');
                }
            });
        });
    }
    
    // Update selected subjects display for modal
    function updateSelectedSubjectsModal() {
        const selectedSubjects = [];
        subjectOptionsModalContainer.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            if (checkbox.checked) {
                const label = checkbox.nextElementSibling;
                const subjectName = label.textContent.trim();
                selectedSubjects.push({
                    id: checkbox.value,
                    name: subjectName
                });
            }
        });
        
        if (selectedSubjects.length > 0) {
            selectedSubjectsModalContainer.innerHTML = '';
            selectedSubjects.forEach(subject => {
                const tag = document.createElement('span');
                tag.className = 'badge bg-primary me-1 mb-1 selected-subject-tag'; // Use badge styling and our custom tag class
                tag.innerHTML = `
                    ${subject.name}
                    <i class="fas fa-times-circle ms-1 remove-subject-modal" data-subject-id="${subject.id}"></i>
                `;
                selectedSubjectsModalContainer.appendChild(tag);
            });
        } else {
            selectedSubjectsModalContainer.innerHTML = '<small class="text-muted">Selected subjects will appear here</small>';
        }

        // Add event listeners to newly created remove icons
        document.querySelectorAll('.remove-subject-modal').forEach(icon => {
            icon.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent click from bubbling to parent .subject-option
                const subjectIdToRemove = this.dataset.subjectId;
                const checkbox = document.querySelector(`#subject_modal_${subjectIdToRemove}`);
                if (checkbox) {
                    checkbox.checked = false;
                    const optionDiv = checkbox.closest('.subject-option');
                    if (optionDiv) {
                        optionDiv.classList.remove('selected');
                    }
                    updateSelectedSubjectsModal();
                }
            });
        });
    }
    
    // Function to reset the form and subject selection
    function resetForm() {
        teacherForm.reset();
        formAction.value = 'add';
        teacherId.value = '';
        userId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Teacher';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Teacher';
        newTeacherFields.style.display = 'block'; // Show fields for new teacher
        usernameInput.setAttribute('required', 'required');
        emailInput.setAttribute('required', 'required');
        passwordInput.setAttribute('required', 'required');
        teacherStatusSwitch.style.display = 'none'; // Hide status switch for new teacher

        subjectSearchModal.value = ''; // Clear search
        populateSubjectOptionsModal(); // Re-populate to ensure all options are shown and deselected
        isActiveInput.checked = true; // Default to active for new
    }

    // Open modal for adding new teacher
    document.getElementById('addNewTeacherBtn').addEventListener('click', function() {
        resetForm();
        teacherModal.show();
    });

    // Open modal for editing teacher
    document.querySelectorAll('.edit-teacher-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            teacherId.value = data.id;
            userId.value = data.user_id;
            firstNameInput.value = data.first_name;
            lastNameInput.value = data.last_name;
            phoneInput.value = data.phone;
            employeeIdInput.value = data.employee_id;
            hireDateInput.value = data.hire_date;
            qualificationInput.value = data.qualification;
            isActiveInput.checked = data.is_active == '1';

            newTeacherFields.style.display = 'none'; // Hide username/email/password for edit
            usernameInput.removeAttribute('required');
            emailInput.removeAttribute('required');
            passwordInput.removeAttribute('required');
            teacherStatusSwitch.style.display = 'block'; // Show status switch for edit

            // Set selected subjects for editing
            const selectedSubjects = JSON.parse(data.subjects || '[]');
            populateSubjectOptionsModal(selectedSubjects); // Populate subjects with selected ones

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Teacher';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Teacher';

            teacherModal.show();
        });
    });

    // Subject selection search functionality for modal
    subjectSearchModal.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        subjectOptionsModalContainer.querySelectorAll('.subject-option').forEach(option => {
            const subjectName = option.querySelector('.form-check-label').textContent.toLowerCase();
            if (subjectName.includes(searchTerm)) {
                option.style.display = '';
            } else {
                option.style.display = 'none';
            }
        });
    });

    // Clear form when modal is hidden
    document.getElementById('teacherModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 