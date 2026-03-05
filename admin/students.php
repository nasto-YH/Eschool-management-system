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

$page_title = "Students Management";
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
                $student_id = trim($_POST['student_id']);
                $class_id = $_POST['class_id'];
                $academic_session_id = $_POST['academic_session_id'];
                $enrollment_date = $_POST['enrollment_date'];
                $date_of_birth = $_POST['date_of_birth'];
                $gender = $_POST['gender'];
                $emergency_contact = trim($_POST['emergency_contact']);
                $emergency_contact_name = trim($_POST['emergency_contact_name']);
                
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $error_message = "Student username or email already exists.";
                } else {
                    // Check if student ID already exists
                    $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
                    $stmt->execute([$student_id]);
                    if ($stmt->fetch()) {
                        $error_message = "Student ID already exists.";
                    } else {
                        try {
                            $pdo->beginTransaction();
                            
                            // Create student user account
                            $password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$username, $email, $password_hash, $first_name, $last_name, $phone]);
                            $student_user_id = $pdo->lastInsertId();
                            
                            // Assign student role
                            $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'student'");
                            $stmt->execute();
                            $student_role_id = $stmt->fetch()['id'];
                            
                            $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                            $stmt->execute([$student_user_id, $student_role_id]);
                            
                            // Create student record
                            $stmt = $pdo->prepare("INSERT INTO students (user_id, student_id, class_id, academic_session_id, enrollment_date, date_of_birth, gender, emergency_contact, emergency_contact_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$student_user_id, $student_id, $class_id, $academic_session_id, $enrollment_date, $date_of_birth, $gender, $emergency_contact, $emergency_contact_name]);
                            
                            $pdo->commit();
                            $success_message = "Student account created successfully!";
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error_message = "Error creating student: " . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'edit':
                $student_db_id = $_POST['student_id'];
                $user_id = $_POST['user_id'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $phone = trim($_POST['phone']);
                $student_id = trim($_POST['student_id_number']);
                $class_id = $_POST['class_id'];
                $academic_session_id = $_POST['academic_session_id'];
                $enrollment_date = $_POST['enrollment_date'];
                $date_of_birth = $_POST['date_of_birth'];
                $gender = $_POST['gender'];
                $emergency_contact = trim($_POST['emergency_contact']);
                $emergency_contact_name = trim($_POST['emergency_contact_name']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Check if student ID already exists for other students
                $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ? AND id != ?");
                $stmt->execute([$student_id, $student_db_id]);
                if ($stmt->fetch()) {
                    $error_message = "Student ID already exists.";
                } else {
                    try {
                        $pdo->beginTransaction();
                        
                        // Update user info
                        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ? WHERE id = ?");
                        $stmt->execute([$first_name, $last_name, $phone, $user_id]);
                        
                        // Update student info
                        $stmt = $pdo->prepare("UPDATE students SET student_id = ?, class_id = ?, academic_session_id = ?, enrollment_date = ?, date_of_birth = ?, gender = ?, emergency_contact = ?, emergency_contact_name = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$student_id, $class_id, $academic_session_id, $enrollment_date, $date_of_birth, $gender, $emergency_contact, $emergency_contact_name, $is_active, $student_db_id]);
                        
                        $pdo->commit();
                        $success_message = "Student updated successfully!";
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = "Error updating student: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $student_db_id = $_GET['delete'];
    try {
        $pdo->beginTransaction();
        
        // Get user_id first
        $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
        $stmt->execute([$student_db_id]);
        $student_user_id = $stmt->fetch()['user_id'];
        
        // Delete student record
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$student_db_id]);
        
        // Delete student user role assignments
        $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ?");
        $stmt->execute([$student_user_id]);
        
        // Delete student user account
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$student_user_id]);
        
        $pdo->commit();
        $success_message = "Student deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Error deleting student: " . $e->getMessage();
    }
}

// Get student for editing
$edit_student = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name, u.phone, u.email, u.username
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    $edit_student = $stmt->fetch();
}

// Get all students
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.is_active as user_active,
           c.name as class_name, acs.name as session_name,
           u.username, u.password_hash
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN academic_sessions acs ON s.academic_session_id = acs.id
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get classes for dropdown
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get academic sessions for dropdown
$stmt = $pdo->prepare("SELECT id, name FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$academic_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add statistics queries before HTML output
// Get statistics for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_students FROM students");
$stmt->execute();
$total_students = $stmt->fetch()['total_students'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_students FROM students WHERE is_active = 1");
$stmt->execute();
$active_students = $stmt->fetch()['active_students'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_students FROM students WHERE is_active = 0");
$stmt->execute();
$inactive_students = $stmt->fetch()['inactive_students'];

// Get data for graph - students by class
$stmt = $pdo->prepare("
    SELECT c.name as class_name, COUNT(s.id) as student_count 
    FROM classes c 
    LEFT JOIN students s ON c.id = s.class_id AND s.is_active = 1
    WHERE c.is_active = 1 
    GROUP BY c.id, c.name 
    ORDER BY c.name
");
$stmt->execute();
$students_by_class = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Get primary and secondary colors from header.php scope (defined there)
// Assuming $primary_color and $secondary_color are available from includes/header.php
global $primary_color, $secondary_color; // Ensure these are accessible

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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_students); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Students</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-user-graduate text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_students); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Students</p>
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_students); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Students</p>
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
                <i class="fas fa-user-graduate me-2 text-primary"></i>Students Management
            </h4>
            <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#studentModal" id="addNewStudentBtn">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Student</span>
                <span class="d-sm-none">Add Student</span>
        </button>
    </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Students List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Name</th>
                                <th class="px-3 d-none d-sm-table-cell">Student ID</th>
                                <th class="px-3 d-none d-md-table-cell">Class</th>
                                <th class="px-3 d-none d-md-table-cell">Session</th>
                                <th class="px-3 d-none d-lg-table-cell">Email</th>
                                <th class="px-3 d-none d-sm-table-cell">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            <small class="text-muted d-sm-none">
                                                <?php echo htmlspecialchars($student['student_id']); ?>
                                            </small>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($student['class_name']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell"><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($student['class_name']); ?></td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($student['session_name']); ?></td>
                                    <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <?php if ($student['is_active'] && $student['user_active']): ?>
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
                                            <button class="btn btn-primary edit-student-btn" 
                                                    data-id="<?php echo $student['id']; ?>"
                                                    data-user_id="<?php echo $student['user_id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($student['username']); ?>"
                                                    data-email="<?php echo htmlspecialchars($student['email']); ?>"
                                                    data-first_name="<?php echo htmlspecialchars($student['first_name']); ?>"
                                                    data-last_name="<?php echo htmlspecialchars($student['last_name']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($student['phone']); ?>"
                                                    data-student_id_number="<?php echo htmlspecialchars($student['student_id']); ?>"
                                                    data-class_id="<?php echo $student['class_id']; ?>"
                                                    data-academic_session_id="<?php echo $student['academic_session_id']; ?>"
                                                    data-enrollment_date="<?php echo $student['enrollment_date']; ?>"
                                                    data-date_of_birth="<?php echo $student['date_of_birth']; ?>"
                                                    data-gender="<?php echo htmlspecialchars($student['gender']); ?>"
                                                    data-emergency_contact="<?php echo htmlspecialchars($student['emergency_contact']); ?>"
                                                    data-emergency_contact_name="<?php echo htmlspecialchars($student['emergency_contact_name']); ?>"
                                                    data-is_active="<?php echo $student['is_active']; ?>"
                                                    title="Edit Student">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="student_grades.php?student_id=<?php echo $student['id']; ?>" 
                                               class="btn btn-info" title="View Grades">
                                                <i class="fas fa-chart-line"></i>
                                            </a>
                                            <a href="student_attendance.php?student_id=<?php echo $student['id']; ?>" 
                                               class="btn btn-warning" title="View Attendance">
                                                <i class="fas fa-clipboard-check"></i>
                                            </a>
                                            <button onclick="confirmDelete('?delete=<?php echo $student['id']; ?>', 'Are you sure you want to delete this student? This will also delete their user account.')" 
                                                    class="btn btn-danger" title="Delete Student">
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

<!-- Enhanced Responsive Students by Class Chart -->
<div class="row g-3 g-md-4 mb-3 mb-md-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-chart-bar me-2 text-primary"></i>
                    <span class="d-none d-sm-inline">Students by Class</span>
                    <span class="d-sm-none">Students by Class</span>
                </h5>
            </div>
            <div class="card-body p-3 p-md-4">
            <canvas id="studentsByClassChart" height="80"></canvas>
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

/* Large Mobile Table Optimizations */
@media (max-width: 991.98px) {
    .d-none.d-lg-table-cell {
        display: none !important;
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

/* Chart Responsiveness */
@media (max-width: 767.98px) {
    #studentsByClassChart {
        height: 200px !important;
    }
}

@media (max-width: 575.98px) {
    #studentsByClassChart {
        height: 180px !important;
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
    
    .modal-body h6 {
        font-size: 1rem !important;
        margin-bottom: 1rem !important;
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
</style>

<!-- Enhanced Responsive Student Modal -->
<div class="modal fade" id="studentModal" tabindex="-1" aria-labelledby="studentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="studentModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Student</span>
                    <span class="d-sm-none">Add Student</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="studentForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="student_id" id="studentDbId">
                    <input type="hidden" name="user_id" id="userId">
                    
                    <div id="newStudentFields">
                        <h6 class="text-primary fw-bold mb-3">
                            <i class="fas fa-user me-2"></i>
                            <span class="d-none d-sm-inline">Student Account</span>
                            <span class="d-sm-none">Account</span>
                        </h6>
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
                    
                    <h6 class="text-primary fw-bold mt-4 mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <span class="d-none d-sm-inline">Student Information</span>
                        <span class="d-sm-none">Information</span>
                    </h6>
                    <div class="row g-3">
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
                            <label for="student_id_number" class="form-label form-label-sm fw-bold">Student ID</label>
                            <input type="text" class="form-control form-control-sm" id="student_id_number" name="student_id_number" 
                                   placeholder="Enter student ID" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="class_id" class="form-label form-label-sm fw-bold">Class</label>
                        <select class="form-control form-control-sm" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="academic_session_id" class="form-label form-label-sm fw-bold">Academic Session</label>
                        <select class="form-control form-control-sm" id="academic_session_id" name="academic_session_id" required>
                            <option value="">Select Session</option>
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>">
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="enrollment_date" class="form-label form-label-sm fw-bold">Enrollment Date</label>
                        <input type="date" class="form-control form-control-sm" id="enrollment_date" name="enrollment_date" required>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="date_of_birth" class="form-label form-label-sm fw-bold">Date of Birth</label>
                        <input type="date" class="form-control form-control-sm" id="date_of_birth" name="date_of_birth">
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="gender" class="form-label form-label-sm fw-bold">Gender</label>
                        <select class="form-control form-control-sm" id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="emergency_contact" class="form-label form-label-sm fw-bold">Emergency Contact</label>
                            <input type="text" class="form-control form-control-sm" id="emergency_contact" name="emergency_contact" 
                                   placeholder="Enter emergency contact">
                    </div>
                    
                        <div class="col-12 col-md-6">
                            <label for="emergency_contact_name" class="form-label form-label-sm fw-bold">Emergency Contact Name</label>
                            <input type="text" class="form-control form-control-sm" id="emergency_contact_name" name="emergency_contact_name" 
                                   placeholder="Enter contact name">
                        </div>
                    </div>
                    
                    <div class="mb-3 mt-3" id="studentStatusSwitch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label fw-bold" for="is_active">
                                    Active Student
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
                        <span class="d-none d-sm-inline">Add Student</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
<script>
document.addEventListener('DOMContentLoaded', function() {
    const studentModal = new bootstrap.Modal(document.getElementById('studentModal'));
    const studentForm = document.getElementById('studentForm');
    const modalTitle = document.getElementById('studentModalLabel');
    const formAction = document.getElementById('formAction');
    const studentDbId = document.getElementById('studentDbId');
    const userId = document.getElementById('userId');
    const newStudentFields = document.getElementById('newStudentFields');
    const usernameInput = document.querySelector('#studentModal #username');
    const emailInput = document.querySelector('#studentModal #email');
    const passwordInput = document.querySelector('#studentModal #password');
    const firstNameInput = document.querySelector('#studentModal #first_name');
    const lastNameInput = document.querySelector('#studentModal #last_name');
    const phoneInput = document.querySelector('#studentModal #phone');
    const studentIdNumberInput = document.querySelector('#studentModal #student_id_number');
    const classIdSelect = document.querySelector('#studentModal #class_id');
    const academicSessionIdSelect = document.querySelector('#studentModal #academic_session_id');
    const enrollmentDateInput = document.querySelector('#studentModal #enrollment_date');
    const dateOfBirthInput = document.querySelector('#studentModal #date_of_birth');
    const genderSelect = document.querySelector('#studentModal #gender');
    const emergencyContactInput = document.querySelector('#studentModal #emergency_contact');
    const emergencyContactNameInput = document.querySelector('#studentModal #emergency_contact_name');
    const isActiveInput = document.querySelector('#studentModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');
    const studentStatusSwitch = document.getElementById('studentStatusSwitch');

    // Function to reset the form
    function resetForm() {
        studentForm.reset();
        formAction.value = 'add';
        studentDbId.value = '';
        userId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i><span class="d-none d-sm-inline">Add New Student</span><span class="d-sm-none">Add Student</span>';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Add Student</span><span class="d-sm-none">Save</span>';
        newStudentFields.style.display = 'block'; // Show fields for new student
        usernameInput.setAttribute('required', 'required');
        emailInput.setAttribute('required', 'required');
        passwordInput.setAttribute('required', 'required');
        studentStatusSwitch.style.display = 'none'; // Hide status switch for new student
        isActiveInput.checked = true; // Default to active for new
    }

    // Open modal for adding new student
    document.getElementById('addNewStudentBtn').addEventListener('click', function() {
        resetForm();
        studentModal.show();
    });

    // Open modal for editing student
    document.querySelectorAll('.edit-student-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            studentDbId.value = data.id;
            userId.value = data.user_id;
            usernameInput.value = data.username;
            emailInput.value = data.email;
            firstNameInput.value = data.first_name;
            lastNameInput.value = data.last_name;
            phoneInput.value = data.phone;
            studentIdNumberInput.value = data.student_id_number;
            classIdSelect.value = data.class_id;
            academicSessionIdSelect.value = data.academic_session_id;
            enrollmentDateInput.value = data.enrollment_date;
            dateOfBirthInput.value = data.date_of_birth;
            genderSelect.value = data.gender;
            emergencyContactInput.value = data.emergency_contact;
            emergencyContactNameInput.value = data.emergency_contact_name;
            isActiveInput.checked = data.is_active == '1';

            newStudentFields.style.display = 'none'; // Hide username/email/password for edit
            usernameInput.removeAttribute('required');
            emailInput.removeAttribute('required');
            passwordInput.removeAttribute('required');
            studentStatusSwitch.style.display = 'block'; // Show status switch for edit

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i><span class="d-none d-sm-inline">Edit Student</span><span class="d-sm-none">Edit</span>';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i><span class="d-none d-sm-inline">Update Student</span><span class="d-sm-none">Update</span>';

            studentModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('studentModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Students by Class Chart
    const studentsByClassCtx = document.getElementById('studentsByClassChart').getContext('2d');
    const studentsByClassData = {
        labels: <?php echo json_encode(array_column($students_by_class, 'class_name')); ?>,
        datasets: [{
            label: 'Students',
            data: <?php echo json_encode(array_column($students_by_class, 'student_count')); ?>,
            backgroundColor: '#007bff',
            borderColor: '#0056b3',
            borderWidth: 1,
            borderRadius: 4,
            hoverBackgroundColor: '#0056b3'
        }]
    };
    
    const chartOptions = {
            responsive: true,
        maintainAspectRatio: false,
            plugins: {
            legend: { 
                display: false 
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: '#007bff',
                borderWidth: 1,
                cornerRadius: 6,
                displayColors: false
            }
            },
            scales: {
            y: { 
                beginAtZero: true, 
                ticks: { 
                    precision: 0,
                    font: {
                        size: window.innerWidth < 768 ? 10 : 12
                    }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.1)'
                }
            },
            x: {
                ticks: {
                    font: {
                        size: window.innerWidth < 768 ? 10 : 12
                    },
                    maxRotation: 45,
                    minRotation: 0
                },
                grid: {
                    display: false
                }
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    };
    
    new Chart(studentsByClassCtx, {
        type: 'bar',
        data: studentsByClassData,
        options: chartOptions
    });
    
    // Handle window resize for chart responsiveness
    window.addEventListener('resize', function() {
        const chart = Chart.getChart(studentsByClassCtx);
        if (chart) {
            chart.options.scales.y.ticks.font.size = window.innerWidth < 768 ? 10 : 12;
            chart.options.scales.x.ticks.font.size = window.innerWidth < 768 ? 10 : 12;
            chart.update();
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 