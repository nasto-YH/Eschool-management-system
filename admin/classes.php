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

$page_title = "Classes Management";
require_once 'includes/header.php';

// جلب السنة الأكاديمية النشطة
$active_session_id = $pdo->query("SELECT id FROM academic_sessions WHERE is_active = 1 ORDER BY start_date DESC LIMIT 1")->fetchColumn();
if (!$active_session_id) {
    echo '<script>showError("No active academic session found. Please add or activate an academic session first.");</script>';
    require_once 'includes/footer.php';
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
                $subject_teachers = isset($_POST['subject_teachers']) ? $_POST['subject_teachers'] : [];
                $stmt = $pdo->prepare("INSERT INTO classes (name, description, capacity, is_active) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $description, $capacity, $is_active])) {
                    $class_id = $pdo->lastInsertId();
                    // ربط المواد
                    if (!empty($subjects)) {
                        $stmt2 = $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                        foreach ($subjects as $sid) {
                            $stmt2->execute([$class_id, $sid]);
                            // ربط المعلمين لكل مادة
                            if (!empty($subject_teachers[$sid])) {
                                $stmt3 = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) VALUES (?, ?, ?, ?)");
                                foreach ($subject_teachers[$sid] as $tid) {
                                    $stmt3->execute([$tid, $class_id, $sid, $active_session_id]);
                                }
                            }
                        }
                    }
                    $success_message = "Class added successfully!";
                } else {
                    $error_message = "Error adding class.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $capacity = (int)$_POST['capacity'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $subjects = isset($_POST['subjects']) ? $_POST['subjects'] : [];
                $subject_teachers = isset($_POST['subject_teachers']) ? $_POST['subject_teachers'] : [];
                $stmt = $pdo->prepare("UPDATE classes SET name = ?, description = ?, capacity = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $description, $capacity, $is_active, $id])) {
                    // حذف الربط القديم
                    $pdo->prepare("DELETE FROM class_subjects WHERE class_id = ?")->execute([$id]);
                    $pdo->prepare("DELETE FROM teacher_classes WHERE class_id = ?")->execute([$id]);
                    // ربط المواد والمعلمين الجدد
                    if (!empty($subjects)) {
                        $stmt2 = $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                        foreach ($subjects as $sid) {
                            $stmt2->execute([$id, $sid]);
                            if (!empty($subject_teachers[$sid])) {
                                $stmt3 = $pdo->prepare("INSERT INTO teacher_classes (teacher_id, class_id, subject_id, academic_session_id) VALUES (?, ?, ?, ?)");
                                foreach ($subject_teachers[$sid] as $tid) {
                                    $stmt3->execute([$tid, $id, $sid, $active_session_id]);
                                }
                            }
                        }
                    }
                    $success_message = "Class updated successfully!";
                } else {
                    $error_message = "Error updating class.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Class deleted successfully!";
    } else {
        $error_message = "Error deleting class.";
    }
}

// Get all classes with student count
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(s.id) as student_count
    FROM classes c 
    LEFT JOIN students s ON c.id = s.class_id AND s.is_active = 1
    GROUP BY c.id
    ORDER BY c.name
");
$stmt->execute();
$classes = $stmt->fetchAll();

// Add statistics queries for dashboard cards
$stmt = $pdo->prepare("SELECT COUNT(*) as total_classes FROM classes");
$stmt->execute();
$total_classes = $stmt->fetch()['total_classes'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_classes FROM classes WHERE is_active = 1");
$stmt->execute();
$active_classes = $stmt->fetch()['active_classes'];

$stmt = $pdo->prepare("SELECT COUNT(*) as inactive_classes FROM classes WHERE is_active = 0");
$stmt->execute();
$inactive_classes = $stmt->fetch()['inactive_classes'];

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

// جلب قائمة المعلمين
$teachers = $pdo->query("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.is_active = 1 ORDER BY u.first_name, u.last_name")->fetchAll();

// جلب المواد
$subjects = $pdo->query("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name")->fetchAll();
// جلب معلمي كل مادة
$subject_teachers = [];
foreach ($subjects as $subj) {
    $stmt = $pdo->prepare("SELECT t.id, CONCAT(u.first_name, ' ', u.last_name) as name FROM teacher_subjects ts JOIN teachers t ON ts.teacher_id = t.id JOIN users u ON t.user_id = u.id WHERE ts.subject_id = ? AND t.is_active = 1 ORDER BY u.first_name, u.last_name");
    $stmt->execute([$subj['id']]);
    $subject_teachers[$subj['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Prepare selected subjects and teachers for each class to be passed to JavaScript
$selected_subjects_for_class = [];
$selected_subject_teachers_for_class = [];

foreach ($classes as $class) {
    $stmt_subjects = $pdo->prepare("SELECT subject_id FROM class_subjects WHERE class_id = ?");
    $stmt_subjects->execute([$class['id']]);
    $selected_subjects_for_class[$class['id']] = $stmt_subjects->fetchAll(PDO::FETCH_COLUMN);

    $selected_subject_teachers_for_class[$class['id']] = [];
    foreach ($selected_subjects_for_class[$class['id']] as $sid) {
        $stmt_teachers = $pdo->prepare("SELECT teacher_id FROM teacher_classes WHERE class_id = ? AND subject_id = ?");
        $stmt_teachers->execute([$class['id'], $sid]);
        $selected_subject_teachers_for_class[$class['id']][$sid] = $stmt_teachers->fetchAll(PDO::FETCH_COLUMN);
    }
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($total_classes); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Classes</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-school text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-4 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($active_classes); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Active Classes</p>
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
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($inactive_classes); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Inactive Classes</p>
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
                <i class="fas fa-chalkboard me-2 text-primary"></i>Classes Management
            </h4>
            <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#classModal" id="addNewClassBtn">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Class</span>
                <span class="d-sm-none">Add Class</span>
            </button>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Classes List</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-striped datatable mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">Class Name</th>
                                <th class="px-3 d-none d-md-table-cell">Description</th>
                                <th class="px-3">Students</th>
                                <th class="px-3 d-none d-sm-table-cell">Capacity</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($class['name']); ?></strong>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($class['description']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($class['description']); ?></td>
                                    <td class="px-3">
                                        <span class="badge bg-info">
                                            <i class="fas fa-user-graduate me-1"></i><?php echo $class['student_count']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3 d-none d-sm-table-cell">
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-users me-1"></i><?php echo $class['capacity']; ?>
                                        </span>
                                    </td>
                                    <td class="px-3">
                                        <?php if ($class['is_active']): ?>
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
                                            <button class="btn btn-primary edit-class-btn" 
                                                    data-id="<?php echo $class['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($class['name']); ?>"
                                                    data-description="<?php echo htmlspecialchars($class['description']); ?>"
                                                    data-capacity="<?php echo $class['capacity']; ?>"
                                                    data-is_active="<?php echo $class['is_active']; ?>"
                                                    data-selected_subjects="<?php echo htmlspecialchars(json_encode($selected_subjects_for_class[$class['id']] ?? [])); ?>"
                                                    data-selected_subject_teachers="<?php echo htmlspecialchars(json_encode($selected_subject_teachers_for_class[$class['id']] ?? [])); ?>"
                                                    title="Edit Class">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <button onclick="confirmDelete('?delete=<?php echo $class['id']; ?>', 'Are you sure you want to delete this class? This will also affect students assigned to this class.')" 
                                                    class="btn btn-danger" title="Delete Class">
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

<!-- Class Modal -->
<div class="modal fade" id="classModal" tabindex="-1" aria-labelledby="classModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="classModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Class</span>
                    <span class="d-sm-none">Add Class</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="classForm">
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="classId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm fw-bold">Class Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" required 
                               placeholder="Enter class name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label form-label-sm fw-bold">Description</label>
                        <textarea class="form-control form-control-sm" id="description" name="description" rows="2" 
                                  placeholder="Enter class description"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label form-label-sm fw-bold">Capacity</label>
                        <input type="number" class="form-control form-control-sm" id="capacity" name="capacity" min="1" max="100" value="30" required>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label fw-bold" for="is_active">
                                Active Class
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label form-label-sm fw-bold">Assign Subjects & Teachers</label>
                        <div class="subject-selection-container">
                            <div class="subject-search-box mb-2">
                                <input type="text" class="form-control form-control-sm" id="subject_search" placeholder="Search subjects..." autocomplete="off">
                            </div>
                            <div class="subject-options-container" id="subject_options">
                                <!-- Subject cards will be populated here by JavaScript -->
                            </div>
                        </div>
                        <small class="form-text text-muted">Search and select subjects, then assign teachers for each subject.</small>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>Close
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitClassModalBtn">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Class</span>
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
    
    /* Custom styles for subject selection within modal */
    .subject-selection-container { 
        padding: 0.8rem; 
        border: 1px solid var(--border-color); 
        border-radius: var(--border-radius-sm); 
        background-color: var(--background-light);
    } 
    
    .subject-card { 
        border: 1px solid var(--border-color); 
        border-radius: var(--border-radius-sm); 
        background: var(--background-card); 
        transition: box-shadow 0.2s, border-color 0.2s;
        margin-bottom: 0.4rem;
        padding: 0.6rem;
    }
    
    .subject-card.selected { 
        box-shadow: var(--shadow-light); 
        border-color: var(--primary-color); 
        background-color: var(--background-light);
    }
    
    .teacher-select { 
        background: var(--background-light); 
        border-radius: var(--border-radius-sm); 
        padding: 0.4rem 0.6rem;
        margin-top: 0.4rem;
    }
    
    .subject-card .badge { 
        font-size: 0.65rem;
        padding: 0.2em 0.5em;
    }
    
    .subject-card .form-label { 
        cursor: pointer; 
        margin-bottom: 0; 
        font-size: 0.85rem;
    }
    
    .subject-options-container { 
        border: 1px solid var(--border-color); 
        border-radius: var(--border-radius-sm);
        max-height: 200px;
        overflow-y: auto;
        padding: 0.5rem;
    }
    
    .form-check-sm .form-check-input { 
        width: 1em; 
        height: 1em; 
        margin-top: 0.1em; 
    }
    
    .form-check-sm .form-check-label { 
        font-size: 0.85rem; 
    }
    
    /* Responsive Subject Selection */
    @media (max-width: 767.98px) {
        .subject-selection-container {
            padding: 0.6rem;
        }
        
        .subject-card {
            padding: 0.5rem;
            margin-bottom: 0.3rem;
        }
        
        .subject-options-container {
            max-height: 150px;
            padding: 0.4rem;
        }
        
        .teacher-select {
            padding: 0.3rem 0.5rem;
            margin-top: 0.3rem;
        }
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
// Pass PHP data to JavaScript for modal
const allSubjects = <?php echo json_encode($subjects); ?>;
const allSubjectTeachers = <?php echo json_encode($subject_teachers); ?>;
const allSelectedSubjectsForClass = <?php echo json_encode($selected_subjects_for_class); ?>;
const allSelectedSubjectTeachersForClass = <?php echo json_encode($selected_subject_teachers_for_class); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const classModal = new bootstrap.Modal(document.getElementById('classModal'));
    const classForm = document.getElementById('classForm');
    const modalTitle = document.getElementById('classModalLabel');
    const formAction = document.getElementById('formAction');
    const classId = document.getElementById('classId');
    const nameInput = document.querySelector('#classModal #name');
    const descriptionInput = document.querySelector('#classModal #description');
    const capacityInput = document.querySelector('#classModal #capacity');
    const isActiveInput = document.querySelector('#classModal #is_active');
    const submitModalBtn = document.getElementById('submitClassModalBtn');
const subjectSearch = document.getElementById('subject_search');
    const subjectOptionsContainer = document.getElementById('subject_options');

    // Function to reset the form and clear dynamic content
    function resetForm() {
        classForm.reset();
        formAction.value = 'add';
        classId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Class';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Class';
        isActiveInput.checked = true; // Default to active for new class
        subjectSearch.value = '';

        // Reset subject and teacher selections
        populateSubjectOptions(); // Call with no selected data to reset to default
    }

    // Populate subject options and attach event listeners dynamically
    function populateSubjectOptions(selectedSubjects = [], selectedSubjectTeachers = {}) {
        subjectOptionsContainer.innerHTML = ''; // Clear existing content
        allSubjects.forEach(subject => {
            const isSelected = selectedSubjects.includes(subject.id.toString());
            let teacherHtml = '';
            const teachersForThisSubject = allSubjectTeachers[subject.id] || [];
            
            if (teachersForThisSubject.length > 0) {
                teachersForThisSubject.forEach(teacher => {
                    const isTeacherSelected = isSelected && selectedSubjectTeachers[subject.id] && selectedSubjectTeachers[subject.id].includes(teacher.id.toString());
                    teacherHtml += `
                        <div class="col-6">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input teacher-checkbox" type="checkbox" name="subject_teachers[${subject.id}][]" value="${teacher.id}" id="teacher_${subject.id}_${teacher.id}" ${isTeacherSelected ? 'checked' : ''}>
                                <label class="form-check-label form-label-sm" for="teacher_${subject.id}_${teacher.id}">
                                    <i class="fas fa-user me-1"></i> ${teacher.name}
                                </label>
                            </div>
                        </div>
                    `;
                });
                // Only show select all if there are multiple teachers
                if (teachersForThisSubject.length > 1) {
                    teacherHtml += `<div class="col-12 text-end"><button type="button" class="btn btn-sm btn-outline-secondary mt-2 select-all-teachers"><i class="fas fa-check-double me-1"></i>Select All</button></div>`;
                }
            } else {
                 teacherHtml = '<p class="text-muted small mb-0">No teachers available for this subject.</p>';
            }

            const teacherCount = isSelected && selectedSubjectTeachers[subject.id] ? selectedSubjectTeachers[subject.id].length : 0;

            const subjectCardHtml = `
                <div class="subject-card ${isSelected ? 'selected' : ''}" data-subject-id="${subject.id}">
                    <div class="d-flex align-items-center mb-2">
                        <input class="form-check-input subject-checkbox me-2" type="checkbox" name="subjects[]" value="${subject.id}" id="subject_${subject.id}" ${isSelected ? 'checked' : ''}>
                        <label class="form-label form-label-sm fw-bold mb-0" for="subject_${subject.id}">
                            <i class="fas fa-book me-2"></i>${subject.name}
                        </label>
                        <span class="badge bg-primary ms-auto" id="teacher_count_${subject.id}">${teacherCount}</span>
                    </div>
                    <div class="teacher-select" style="display:${isSelected ? 'block' : 'none'};">
                        <label class="form-label small">Assign Teacher(s) for this subject:</label>
                        <div class="row g-1">
                            ${teacherHtml}
                        </div>
                    </div>
                </div>
            `;
            subjectOptionsContainer.insertAdjacentHTML('beforeend', subjectCardHtml);
        });
        attachSubjectEventListeners();
    }

    // Attach event listeners for subject/teacher checkboxes and select all buttons
    function attachSubjectEventListeners() {
        subjectOptionsContainer.querySelectorAll('.subject-checkbox').forEach(cb => {
    cb.addEventListener('change', function() {
        const card = this.closest('.subject-card');
        const teacherSel = card.querySelector('.teacher-select');
        if (this.checked) {
            card.classList.add('selected');
            teacherSel.style.display = 'block';
        } else {
            card.classList.remove('selected');
            teacherSel.style.display = 'none';
            teacherSel.querySelectorAll('input[type=checkbox]').forEach(tcb => tcb.checked = false);
            card.querySelector('.badge').textContent = '0';
        }
    });
});

        subjectOptionsContainer.querySelectorAll('.teacher-select').forEach(sel => {
    sel.querySelectorAll('.teacher-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            const card = sel.closest('.subject-card');
            const count = sel.querySelectorAll('.teacher-checkbox:checked').length;
            card.querySelector('.badge').textContent = count;
        });
    });

            sel.querySelectorAll('.select-all-teachers').forEach(btn => {
    btn.addEventListener('click', function() {
                    const teacherCheckboxes = sel.querySelectorAll('.teacher-checkbox');
                    teacherCheckboxes.forEach(cb => { cb.checked = true; });
        const card = btn.closest('.subject-card');
                    card.querySelector('.badge').textContent = teacherCheckboxes.length;
                });
            });
        });
    }

    // Open modal for adding new class
    document.getElementById('addNewClassBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing class
    document.querySelectorAll('.edit-class-btn').forEach(button => {
        button.addEventListener('click', function() {
            const data = this.dataset;
            resetForm(); // Reset first to clear any previous state
            
            // Pass relevant data for current class to populateSubjectOptions
            const selectedSubjects = allSelectedSubjectsForClass[data.id] || [];
            const selectedSubjectTeachers = allSelectedSubjectTeachersForClass[data.id] || {};
            populateSubjectOptions(selectedSubjects, selectedSubjectTeachers); 

            formAction.value = 'edit';
            classId.value = data.id;
            nameInput.value = data.name;
            descriptionInput.value = data.description;
            capacityInput.value = data.capacity;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Class';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Class';

            classModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('classModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 