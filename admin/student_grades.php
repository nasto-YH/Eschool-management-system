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

$page_title = "Student Grades Management";
require_once 'includes/header.php';

// Get student ID from URL parameter
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if (!$student_id) {
    echo '<script>showError("Student ID is required."); window.location.href = "students.php";</script>';
    exit();
}

// Get student information
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, c.name as class_name, acs.name as session_name
    FROM students s 
    JOIN users u ON s.user_id = u.id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN academic_sessions acs ON s.academic_session_id = acs.id
    WHERE s.id = ?
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    echo '<script>showError("Student not found."); window.location.href = "students.php";</script>';
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_grade':
                $exam_schedule_id = $_POST['exam_schedule_id'];
                $marks_obtained = $_POST['marks_obtained'];
                $remarks = trim($_POST['remarks']);
                
                // Check if grade already exists
                $stmt = $pdo->prepare("SELECT id FROM student_grades WHERE student_id = ? AND exam_schedule_id = ?");
                $stmt->execute([$student_id, $exam_schedule_id]);
                if ($stmt->fetch()) {
                    $error_message = "Grade already exists for this student and exam.";
                } else {
                    // Get total marks from exam schedule
                    $stmt = $pdo->prepare("SELECT total_marks FROM exam_schedules WHERE id = ?");
                    $stmt->execute([$exam_schedule_id]);
                    $total_marks = $stmt->fetch()['total_marks'];
                    
                    // Calculate percentage
                    $percentage = 0;
                    if ($total_marks > 0) {
                        $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, percentage, remarks, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$student_id, $exam_schedule_id, $marks_obtained, $percentage, $remarks, $_SESSION['user_id']])) {
                        $success_message = "Grade added successfully!";
                    } else {
                        $error_message = "Error adding grade.";
                    }
                }
                break;
                
            case 'update_grade':
                $grade_id = $_POST['grade_id'];
                $marks_obtained = $_POST['marks_obtained'];
                $remarks = trim($_POST['remarks']);
                
                // Get total marks from exam schedule
                $stmt = $pdo->prepare("
                    SELECT es.total_marks FROM exam_schedules es 
                    JOIN student_grades sg ON es.id = sg.exam_schedule_id 
                    WHERE sg.id = ?
                ");
                $stmt->execute([$grade_id]);
                $total_marks = $stmt->fetch()['total_marks'];
                
                // Calculate percentage
                $percentage = 0;
                if ($total_marks > 0) {
                    $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                }
                
                $stmt = $pdo->prepare("
                    UPDATE student_grades 
                    SET marks_obtained = ?, percentage = ?, remarks = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$marks_obtained, $percentage, $remarks, $grade_id])) {
                    $success_message = "Grade updated successfully!";
                } else {
                    $error_message = "Error updating grade.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM student_grades WHERE id = ? AND student_id = ?");
    if ($stmt->execute([$id, $student_id])) {
        $success_message = "Grade deleted successfully!";
    } else {
        $error_message = "Error deleting grade.";
    }
}

// Get student grades with details and calculate grade dynamically
$stmt = $pdo->prepare("
    SELECT sg.*, es.title as exam_title, es.total_marks, es.exam_date, 
           sub.name as subject_name, et.name as exam_type, acs.name as session_name,
           sg.marks_obtained, sg.percentage, sg.remarks,
           COALESCE(gs.grade, 'F') as grade
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects sub ON es.subject_id = sub.id
    JOIN exam_types et ON es.exam_type_id = et.id
    LEFT JOIN academic_sessions acs ON es.academic_session_id = acs.id
    LEFT JOIN grade_scales gs ON sg.percentage BETWEEN gs.min_percentage AND gs.max_percentage AND gs.is_active = 1
    WHERE sg.student_id = ?
    ORDER BY es.exam_date DESC
");
$stmt->execute([$student_id]);
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available exams for this student's class
$stmt = $pdo->prepare("
    SELECT es.id, es.title, s.name as subject_name, es.exam_date, es.total_marks, et.name as exam_type
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.class_id = ? AND es.exam_date <= CURDATE()
    AND es.id NOT IN (
        SELECT exam_schedule_id FROM student_grades WHERE student_id = ?
    )
    ORDER BY es.exam_date DESC
");
$stmt->execute([$student['class_id'], $student_id]);
$available_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_exams = count($grades);
$total_marks_obtained = array_sum(array_column($grades, 'marks_obtained'));
$total_possible_marks = array_sum(array_column($grades, 'total_marks'));
$overall_percentage = $total_possible_marks > 0 ? round(($total_marks_obtained / $total_possible_marks) * 100, 2) : 0;

// Grade distribution from grade_scales table
$stmt = $pdo->prepare("SELECT grade FROM grade_scales WHERE is_active = 1 ORDER BY min_percentage DESC");
$stmt->execute();
$available_grades = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate grade distribution from the fetched grades (which already include calculated grades)
$grade_values = array_column($grades, 'grade');
$grade_values = array_filter($grade_values, function($grade) {
    return !empty($grade) && $grade !== null;
});
$grade_counts = array_count_values($grade_values);

$grade_distribution = [];
foreach ($available_grades as $grade) {
    $grade_distribution[$grade] = $grade_counts[$grade] ?? 0;
}

// Subject-wise performance
$subject_performance = [];
foreach ($grades as $grade) {
    $subject = $grade['subject_name'];
    if (!isset($subject_performance[$subject])) {
        $subject_performance[$subject] = ['total_marks' => 0, 'obtained_marks' => 0, 'exams' => 0];
    }
    $subject_performance[$subject]['total_marks'] += $grade['total_marks'];
    $subject_performance[$subject]['obtained_marks'] += $grade['marks_obtained'];
    $subject_performance[$subject]['exams']++;
}

foreach ($subject_performance as $subject => &$data) {
    $data['percentage'] = $data['total_marks'] > 0 ? round(($data['obtained_marks'] / $data['total_marks']) * 100, 2) : 0;
}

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
$num_cards = 4;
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
    <!-- Enhanced Responsive Student Information Header -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <div class="mb-3 mb-sm-0">
                        <h4 class="mb-2 fw-bold text-dark">
                            <i class="fas fa-user-graduate me-2 text-primary"></i>
                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                        </h4>
                        <p class="mb-0 text-muted">
                            <i class="fas fa-id-card me-1"></i>Student ID: <?php echo htmlspecialchars($student['student_id']); ?> | 
                            <i class="fas fa-school me-1"></i>Class: <?php echo htmlspecialchars($student['class_name']); ?> | 
                            <i class="fas fa-calendar me-1"></i>Session: <?php echo htmlspecialchars($student['session_name']); ?>
                        </p>
                    </div>
                    <div class="text-end">
                        <a href="students.php" class="btn btn-secondary btn-lg-md">
                            <i class="fas fa-arrow-left me-2"></i>
                            <span class="d-none d-sm-inline">Back to Students</span>
                            <span class="d-sm-none">Back</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Responsive Statistics Cards -->
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[0]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $total_exams; ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Exams</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-file-alt text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[1]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo number_format($overall_percentage, 1); ?>%</h3>
                    <p class="mb-0 text-white-75 small fs-6">Overall Average</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-chart-line text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[2]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo $total_marks_obtained; ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Total Marks</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-trophy text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-6 col-md-3 mb-2 mb-md-3">
        <div class="card stats-card h-100 shadow-sm" style="background: <?php echo $card_gradients[3]; ?>;">
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-between p-3 p-md-4">
                <div class="text-center text-sm-start mb-2 mb-sm-0">
                    <h3 class="text-white mb-1 mb-md-2 fs-4 fs-md-3 fs-lg-2 fw-bold"><?php echo count($available_exams); ?></h3>
                    <p class="mb-0 text-white-75 small fs-6">Pending Exams</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-clock text-white-50 fs-2 fs-md-1 fs-lg-3"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Responsive Charts Row -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-chart-pie me-2"></i>Grade Distribution</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <canvas id="gradeDistributionChart" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-chart-bar me-2"></i>Subject Performance</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <canvas id="subjectPerformanceChart" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Enhanced Responsive Grades Table -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                    <h5 class="mb-2 mb-sm-0 fw-bold"><i class="fas fa-graduation-cap me-2"></i>Student Grades</h5>
                    <button type="button" class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#gradeModal" id="addNewGradeBtn">
                        <i class="fas fa-plus me-2"></i>
                        <span class="d-none d-sm-inline">Add Grade</span>
                        <span class="d-sm-none">Add</span>
                    </button>
                </div>
            </div>
            <div class="card-body p-0 p-md-3">
                <?php if (empty($grades)): ?>
                    <div class="text-center py-4 p-3 p-md-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No grades recorded yet</h5>
                        <p class="text-muted">Start by adding the student's first grade.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="px-3">Exam</th>
                                    <th class="px-3 d-none d-md-table-cell">Subject</th>
                                    <th class="px-3 d-none d-lg-table-cell">Type</th>
                                    <th class="px-3 d-none d-lg-table-cell">Date</th>
                                    <th class="px-3">Marks</th>
                                    <th class="px-3 d-none d-sm-table-cell">Percentage</th>
                                    <th class="px-3">Grade</th>
                                    <th class="px-3 d-none d-md-table-cell">Remarks</th>
                                    <th class="px-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($grades as $grade): ?>
                                    <tr>
                                        <td class="px-3">
                                            <div class="d-flex flex-column">
                                                <strong class="text-primary"><?php echo htmlspecialchars($grade['exam_title']); ?></strong>
                                                <small class="text-muted d-md-none">
                                                    <?php echo htmlspecialchars($grade['subject_name']); ?> • 
                                                    <?php echo htmlspecialchars($grade['exam_type']); ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                        <td class="px-3 d-none d-lg-table-cell"><?php echo htmlspecialchars($grade['exam_type']); ?></td>
                                        <td class="px-3 d-none d-lg-table-cell"><?php echo date('M j, Y', strtotime($grade['exam_date'])); ?></td>
                                        <td class="px-3">
                                            <span class="badge bg-info">
                                                <i class="fas fa-star me-1"></i><?php echo $grade['marks_obtained']; ?>/<?php echo $grade['total_marks']; ?>
                                            </span>
                                        </td>
                                        <td class="px-3 d-none d-sm-table-cell">
                                            <?php if ($grade['percentage'] >= 70): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-percentage me-1"></i><?php echo $grade['percentage']; ?>%
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-percentage me-1"></i><?php echo $grade['percentage']; ?>%
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-3">
                                            <span class="badge bg-primary grade-badge"><?php echo $grade['grade']; ?></span>
                                        </td>
                                        <td class="px-3 d-none d-md-table-cell">
                                            <?php echo htmlspecialchars($grade['remarks'] ?: '-'); ?>
                                        </td>
                                        <td class="px-3">
                                            <div class="d-flex justify-content-center gap-1 flex-wrap">
                                                <button class="btn btn-primary btn-sm edit-grade-btn" 
                                                        data-grade='<?php echo htmlspecialchars(json_encode($grade)); ?>'
                                                        title="Edit Grade">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="confirmDelete('?delete=<?php echo $grade['id']; ?>', 'Are you sure you want to delete this grade?')" 
                                                        class="btn btn-danger btn-sm" title="Delete Grade">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive CSS Styles -->
<style>
    /* Mobile-first responsive utilities */
    .btn-lg-md {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    @media (min-width: 768px) {
        .btn-lg-md {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
        }
    }
    
    /* Enhanced responsive styles for student grades */
    .stats-card {
        transition: transform 0.2s ease-in-out;
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
    }
    
    .grade-badge {
        font-size: 0.8rem;
        padding: 0.25rem 0.5rem;
    }
    
    /* Enhanced Table Responsiveness - Matching other admin files */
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
        
        .d-none.d-lg-table-cell {
            display: none !important;
        }
        
        .d-none.d-sm-table-cell {
            display: none !important;
        }
        
        /* Show mobile-friendly content */
        .d-md-none, .d-lg-none, .d-sm-none {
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
    
    /* Badge enhancements - Matching other admin files */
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
    
    /* Button enhancements - Matching other admin files */
    .btn {
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    /* Card enhancements - Matching other admin files */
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
    
    /* Responsive table improvements */
    @media (max-width: 767.98px) {
        .table-responsive {
            border: none;
        }
        
        .table td, .table th {
            padding: 0.75rem 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .card-body {
            padding: 1rem;
        }
    }
    
    /* Enhanced mobile experience */
    @media (max-width: 575.98px) {
        .table td, .table th {
            padding: 0.5rem 0.25rem;
        }
        
        .btn-sm {
            padding: 0.2rem 0.4rem;
            font-size: 0.7rem;
        }
        
        .card-header, .card-body {
            padding: 0.75rem;
        }
        
        .row.g-3 > [class*="col-"] {
            margin-bottom: 0.5rem;
        }
    }
    
    /* Filter form responsive */
    @media (max-width: 767.98px) {
        .form-control {
            font-size: 16px; /* Prevent zoom on iOS */
        }
        
        .btn-lg-md {
            width: 100%;
            margin-bottom: 0.5rem;
        }
    }
    
    /* Accessibility improvements */
    .form-control:focus,
    .btn:focus {
        outline: none;
    }
    
    /* Smooth transitions */
    * {
        transition: color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
    }
    
    /* Hover effects for better UX */
    .table tbody tr {
        transition: background-color 0.2s ease;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.08);
    }
    
    /* Text utilities for mobile */
    .text-muted {
        color: #6c757d !important;
    }
    
    .fw-bold {
        font-weight: 600 !important;
    }
    
    /* Gap utilities */
    .gap-1 {
        gap: 0.25rem !important;
    }
    
    .gap-2 {
        gap: 0.5rem !important;
    }
    
    /* Enhanced Typography - Matching other admin files */
    .text-primary {
        color: var(--primary-color) !important;
    }
    
    /* Responsive Spacing - Matching other admin files */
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
    
    /* Enhanced Shadows - Matching other admin files */
    .shadow-sm {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
    }
    
    /* Responsive Padding - Matching other admin files */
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
    
    /* Student grades specific responsive adjustments */
    @media (max-width: 767.98px) {
        .stats-card .card-body {
            padding: 1rem !important;
        }
        
        .stats-card h3 {
            font-size: 1.5rem !important;
        }
        
        .stats-card p {
            font-size: 0.8rem !important;
        }
        
        .stats-card i {
            font-size: 1.5rem !important;
        }
    }
    
    @media (max-width: 575.98px) {
        .stats-card .card-body {
            padding: 0.75rem !important;
        }
        
        .stats-card h3 {
            font-size: 1.25rem !important;
        }
        
        .stats-card p {
            font-size: 0.75rem !important;
        }
        
        .stats-card i {
            font-size: 1.25rem !important;
        }
        
        /* Stack charts on very small screens */
        .col-12.col-lg-6 {
            margin-bottom: 1rem;
        }
    }
    
    /* Enhanced form layout for mobile */
    @media (max-width: 575.98px) {
        .row.g-3 > [class*="col-"] {
            margin-bottom: 0.5rem;
        }
        
        /* Make form fields full width on very small screens */
        .col-12.col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    
    /* Chart responsiveness */
    @media (max-width: 767.98px) {
        .card-body canvas {
            max-height: 250px;
        }
    }
    
    @media (max-width: 575.98px) {
        .card-body canvas {
            max-height: 200px;
        }
    }
</style>

<!-- Grade Modal -->
<div class="modal fade" id="gradeModal" tabindex="-1" aria-labelledby="gradeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="gradeModalLabel"><i class="fas fa-plus me-2"></i>Add New Grade</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="gradeForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add_grade">
                    <input type="hidden" name="grade_id" id="gradeId">
                    
                    <div id="newGradeFields">
                        <div class="mb-3">
                            <label for="exam_schedule_id" class="form-label form-label-sm">Exam</label>
                            <select class="form-control form-control-sm" id="exam_schedule_id" name="exam_schedule_id" required>
                                <option value="">Select Exam</option>
                                <?php foreach ($available_exams as $exam): ?>
                                    <option value="<?php echo $exam['id']; ?>">
                                        <?php echo htmlspecialchars($exam['title'] . ' - ' . $exam['subject_name'] . ' (' . $exam['exam_type'] . ') - ' . date('M j, Y', strtotime($exam['exam_date']))); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="marks_obtained" class="form-label form-label-sm">Marks Obtained</label>
                        <input type="number" class="form-control form-control-sm" id="marks_obtained" name="marks_obtained" min="0" max="1000" step="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label form-label-sm">Remarks</label>
                        <textarea class="form-control form-control-sm" id="remarks" name="remarks" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn"><i class="fas fa-save me-2"></i>Add Grade</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Grade Distribution Chart
    const gradeDistributionCtx = document.getElementById('gradeDistributionChart').getContext('2d');
    const gradeLabels = <?php echo json_encode(array_keys($grade_distribution)); ?>;
    const gradeData = <?php echo json_encode(array_values($grade_distribution)); ?>;
    
    // Generate colors based on grade type
    const gradeColors = gradeLabels.map(grade => {
        if (grade.includes('A')) return '#28a745';
        if (grade.includes('B')) return '#17a2b8';
        if (grade.includes('C')) return '#ffc107';
        if (grade.includes('D')) return '#ffc107';
        return '#dc3545';
    });
    
    const gradeDistributionData = {
        labels: gradeLabels,
        datasets: [{
            data: gradeData,
            backgroundColor: gradeColors
        }]
    };
    new Chart(gradeDistributionCtx, {
        type: 'doughnut',
        data: gradeDistributionData,
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Subject Performance Chart
    const subjectPerformanceCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
    const subjectPerformanceData = {
        labels: <?php echo json_encode(array_keys($subject_performance)); ?>,
        datasets: [{
            label: 'Performance %',
            data: <?php echo json_encode(array_column($subject_performance, 'percentage')); ?>,
            backgroundColor: '#007bff',
            borderColor: '#0056b3',
            borderWidth: 1
        }]
    };
    new Chart(subjectPerformanceCtx, {
        type: 'bar',
        data: subjectPerformanceData,
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { 
                    beginAtZero: true, 
                    max: 100,
                    ticks: { callback: function(value) { return value + '%'; } }
                }
            }
        }
    });

    // Grade Modal JavaScript
    const gradeModal = new bootstrap.Modal(document.getElementById('gradeModal'));
    const gradeForm = document.getElementById('gradeForm');
    const modalTitle = document.getElementById('gradeModalLabel');
    const formAction = document.getElementById('formAction');
    const gradeIdInput = document.getElementById('gradeId');
    const newGradeFields = document.getElementById('newGradeFields');
    const marksObtainedInput = document.getElementById('marks_obtained');
    const remarksTextarea = document.getElementById('remarks');
    const submitModalBtn = document.getElementById('submitModalBtn');
    
    console.log('Modal elements found:', {
        gradeModal: !!gradeModal,
        gradeForm: !!gradeForm,
        modalTitle: !!modalTitle,
        formAction: !!formAction,
        gradeIdInput: !!gradeIdInput,
        newGradeFields: !!newGradeFields,
        marksObtainedInput: !!marksObtainedInput,
        remarksTextarea: !!remarksTextarea,
        submitModalBtn: !!submitModalBtn
    });

    // Function to reset the form
    function resetForm() {
        gradeForm.reset();
        formAction.value = 'add_grade';
        gradeIdInput.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Grade';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Grade';
        newGradeFields.style.display = 'block';
    }

    // Open modal for adding new grade
    document.getElementById('addNewGradeBtn').addEventListener('click', function() {
        console.log('Add new grade button clicked');
        resetForm();
        gradeModal.show();
    });

    // Open modal for editing grade
    const editButtons = document.querySelectorAll('.edit-grade-btn');
    console.log('Found edit buttons:', editButtons.length);
    
    editButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Edit button clicked');
            resetForm();
            
            const data = this.dataset;
            console.log('Button data:', data);
            
            formAction.value = 'update_grade';
            gradeIdInput.value = data.id;
            marksObtainedInput.value = data.marks_obtained;
            remarksTextarea.value = data.remarks;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Grade';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Grade';
            
            newGradeFields.style.display = 'none';

            gradeModal.show();
        });
    });
    
    // Alternative approach using event delegation
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-grade-btn')) {
            e.preventDefault();
            console.log('Edit button clicked via delegation');
            const button = e.target.closest('.edit-grade-btn');
            resetForm();
            
            const data = button.dataset;
            console.log('Button data (delegation):', data);
            
            formAction.value = 'update_grade';
            gradeIdInput.value = data.id;
            marksObtainedInput.value = data.marks_obtained;
            remarksTextarea.value = data.remarks;

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Grade';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Grade';
            
            newGradeFields.style.display = 'none';

            gradeModal.show();
        }
    });

    // Clear form when modal is hidden
    document.getElementById('gradeModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 