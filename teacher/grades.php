<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check (from profile.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();
$teacher_id = $teacher ? $teacher['id'] : null;

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'Grades';
$active_page = 'grades';

// --- PAGE-SPECIFIC LOGIC ---
// Fetch classes and subjects assigned to this teacher
$teacher_classes = $pdo->prepare("
    SELECT c.id as class_id, c.name as class_name, s.id as subject_id, s.name as subject_name
    FROM teacher_classes tc
    JOIN classes c ON tc.class_id = c.id
    JOIN subjects s ON tc.subject_id = s.id
    WHERE tc.teacher_id = ?
    ORDER BY c.name, s.name
");
$teacher_classes->execute([$teacher['id']]);
$teacher_classes = $teacher_classes->fetchAll();

// Group by class for dropdown
$class_options = [];
$subject_options = [];
foreach ($teacher_classes as $row) {
    $class_options[$row['class_id']] = $row['class_name'];
    $subject_options[$row['class_id']][$row['subject_id']] = $row['subject_name'];
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch only exam types that the teacher has scheduled exams for (with current filters)
$exam_types = [];
if ($class_id && $subject_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ? AND es.class_id = ? AND es.subject_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id'], $class_id, $subject_id]);
    $exam_types = $stmt->fetchAll();
} else {
    // Optionally, show all types the teacher has for any class/subject if not filtered
    $stmt = $pdo->prepare("
        SELECT DISTINCT et.id, et.name
        FROM exam_schedules es
        JOIN exam_types et ON es.exam_type_id = et.id
        WHERE es.teacher_id = ?
        ORDER BY et.name
    ");
    $stmt->execute([$teacher['id']]);
    $exam_types = $stmt->fetchAll();
}

// Handle selection
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$exam_type_id = isset($_GET['exam_type_id']) ? intval($_GET['exam_type_id']) : 0;

// Fetch students if all selected
$students = [];
$grades = [];
if ($class_id && $subject_id && $exam_type_id) {
    $students_stmt = $pdo->prepare("
        SELECT s.id, s.student_id, u.first_name, u.last_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ? AND s.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $students_stmt->execute([$class_id]);
    $students = $students_stmt->fetchAll();
    // Fetch existing grades for this exam
    $grades_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        WHERE es.class_id = ? AND es.subject_id = ? AND es.exam_type_id = ?
    ");
    $grades_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $grades_rows = $grades_stmt->fetchAll();
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}

// Handle grade submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grades']) && $class_id && $subject_id && $exam_type_id) {
    // Find or create exam_schedule
    $exam_schedule_stmt = $pdo->prepare("SELECT id FROM exam_schedules WHERE class_id = ? AND subject_id = ? AND exam_type_id = ?");
    $exam_schedule_stmt->execute([$class_id, $subject_id, $exam_type_id]);
    $exam_schedule = $exam_schedule_stmt->fetch();
    // Get academic_subsession_id (first available for session 1)
    $subsession_stmt = $pdo->prepare("SELECT id FROM academic_subsessions WHERE session_id = 1 LIMIT 1");
    $subsession_stmt->execute();
    $subsession = $subsession_stmt->fetch();
    $academic_subsession_id = $subsession ? $subsession['id'] : 1;
    if (!$exam_schedule) {
        $insert_exam_stmt = $pdo->prepare("INSERT INTO exam_schedules (title, subject_id, class_id, exam_type_id, academic_session_id, academic_subsession_id, exam_date, start_time, end_time, total_marks, passing_marks) VALUES (?, ?, ?, ?, 1, ?, CURDATE(), '00:00:00', '00:00:00', 100, 50)");
        $insert_exam_stmt->execute([
            $exam_types[array_search($exam_type_id, array_column($exam_types, 'id'))]['name'],
            $subject_id, $class_id, $exam_type_id, $academic_subsession_id
        ]);
        $exam_schedule_id = $pdo->lastInsertId();
    } else {
        $exam_schedule_id = $exam_schedule['id'];
    }
    foreach ($_POST['grades'] as $student_id => $mark) {
        $remarks = trim($_POST['remarks'][$student_id] ?? '');
        $insert_grade_stmt = $pdo->prepare("
            INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, remarks, created_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), remarks = VALUES(remarks), updated_at = CURRENT_TIMESTAMP
        ");
        $insert_grade_stmt->execute([$student_id, $exam_schedule_id, $mark, $remarks, $teacher_id]);
    }
    $success = 'Grades saved successfully!';
    // Refresh grades
    $grades_refresh_stmt = $pdo->prepare("
        SELECT sg.student_id, sg.marks_obtained, sg.remarks
        FROM student_grades sg
        WHERE sg.exam_schedule_id = ?
    ");
    $grades_refresh_stmt->execute([$exam_schedule_id]);
    $grades_rows = $grades_refresh_stmt->fetchAll();
    foreach ($grades_rows as $g) {
        $grades[$g['student_id']] = $g;
    }
}

// Get teacher exams for display
$exam_query = "SELECT es.*, c.name as class_name, s.name as subject_name, et.name as exam_type_name
    FROM exam_schedules es
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    JOIN exam_types et ON es.exam_type_id = et.id
    WHERE es.teacher_id = ?";
$params = [$teacher['id']];
if ($class_id) { $exam_query .= " AND es.class_id = ?"; $params[] = $class_id; }
if ($subject_id) { $exam_query .= " AND es.subject_id = ?"; $params[] = $subject_id; }
if ($exam_type_id) { $exam_query .= " AND es.exam_type_id = ?"; $params[] = $exam_type_id; }
$exam_query .= " ORDER BY es.exam_date DESC, es.start_time DESC";
$exam_stmt = $pdo->prepare($exam_query);
$exam_stmt->execute($params);
$teacher_exams = $exam_stmt->fetchAll();
$selected_exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;

require_once 'includes/header.php';
?>

            <!-- Statistics Cards Row -->
<div class="row">
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($students); ?></div>
                            <div class="stats-label">Students</div>
                <div class="stats-trend">
                    <i class="fas fa-user-graduate"></i>
                    <span>Enrolled</span>
                </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($class_options); ?></div>
                            <div class="stats-label">Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Teaching</span>
                </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($subject_options); ?></div>
                            <div class="stats-label">Subjects</div>
                <div class="stats-trend">
                    <i class="fas fa-book-open"></i>
                    <span>Available</span>
                </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
                        <div class="stats-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stats-content">
                            <div class="stats-number"><?php echo count($exam_types); ?></div>
                            <div class="stats-label">Exam Types</div>
                <div class="stats-trend">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Available</span>
                </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Filter Section -->
<div class="content-card mb-4">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-filter"></i>
                <h3>My Exams</h3>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <form method="get" class="row g-3">
            <div class="col-lg-4 col-md-6 col-12 mb-3">
                        <label for="class_id" class="form-label fw-bold small">
                            <i class="fas fa-chalkboard me-1"></i>Class
                        </label>
                <select name="class_id" id="class_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Class</option>
                    <?php foreach ($class_options as $cid => $cname): ?>
                        <option value="<?php echo $cid; ?>" <?php if ($class_id == $cid) echo 'selected'; ?>><?php echo htmlspecialchars($cname); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-4 col-md-6 col-12 mb-3">
                        <label for="subject_id" class="form-label fw-bold small">
                            <i class="fas fa-book me-1"></i>Subject
                        </label>
                <select name="subject_id" id="subject_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Subject</option>
                    <?php if ($class_id && isset($subject_options[$class_id])): ?>
                        <?php foreach ($subject_options[$class_id] as $sid => $sname): ?>
                            <option value="<?php echo $sid; ?>" <?php if ($subject_id == $sid) echo 'selected'; ?>><?php echo htmlspecialchars($sname); ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-lg-4 col-md-6 col-12 mb-3">
                        <label for="exam_type_id" class="form-label fw-bold small">
                            <i class="fas fa-file-alt me-1"></i>Exam Type
                        </label>
                <select name="exam_type_id" id="exam_type_id" class="form-select" required onchange="this.form.submit()">
                    <option value="">Select Exam Type</option>
                    <?php foreach ($exam_types as $et): ?>
                        <option value="<?php echo $et['id']; ?>" <?php if ($exam_type_id == $et['id']) echo 'selected'; ?>><?php echo htmlspecialchars($et['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
            </div>
        </div>

        <!-- Modern Card-Based Exams Layout -->
<div class="content-card mb-4">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-clipboard-list"></i>
                <h3>My Exams</h3>
            </div>
            <div class="header-right">
                        <span class="badge bg-secondary me-2">
                            <i class="fas fa-filter me-1"></i>
                            <?php echo count($teacher_exams); ?> exams
                        </span>

                    </div>
                </div>
            </div>
    <div class="card-body-modern">
        <?php if (empty($teacher_exams)): ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-times"></i>
                <h4>No Exams Found</h4>
                <p>No exams match your current filters.</p>
                    </div>
        <?php else: ?>
                    <!-- Card View (Default) -->
            <div id="cardView" class="row g-3">
                        <?php foreach ($teacher_exams as $index => $exam): ?>
                            <div class="col-xl-4 col-lg-6 col-md-6 col-12 mb-3">
                        <div class="exam-card h-100 <?php if ($selected_exam_id == $exam['id']) echo 'selected'; ?>">
                            <div class="exam-card-header">
                                <div class="exam-badge">
                                    <span>#<?php echo $index + 1; ?></span>
                                            </div>
                                <div class="exam-actions">
                                            
                                        </div>
                                    </div>
                            <div class="exam-card-body">
                                <div class="exam-title">
                                    <i class="fas fa-file-alt"></i>
                                    <span><?php echo htmlspecialchars($exam['title']); ?></span>
                                </div>
                                
                                <div class="exam-details">
                                    <div class="detail-row">
                                        <div class="detail-icon">
                                            <i class="fas fa-chalkboard"></i>
                                                </div>
                                        <div class="detail-content">
                                            <div class="detail-label">Class</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($exam['class_name']); ?></div>
                                        </div>
                                            </div>
                                            
                                    <div class="detail-row">
                                        <div class="detail-icon">
                                            <i class="fas fa-book"></i>
                                                </div>
                                        <div class="detail-content">
                                            <div class="detail-label">Subject</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($exam['subject_name']); ?></div>
                                        </div>
                                            </div>
                                            
                                    <div class="detail-row">
                                        <div class="detail-icon">
                                            <i class="fas fa-file-alt"></i>
                                                </div>
                                        <div class="detail-content">
                                            <div class="detail-label">Type</div>
                                            <div class="detail-value"><?php echo htmlspecialchars($exam['exam_type_name']); ?></div>
                                        </div>
                                            </div>
                                            
                                    <div class="detail-row">
                                        <div class="detail-icon">
                                            <i class="fas fa-calendar"></i>
                                                </div>
                                        <div class="detail-content">
                                            <div class="detail-label">Date</div>
                                            <div class="detail-value"><?php echo date('M j, Y', strtotime($exam['exam_date'])); ?></div>
                                            </div>
                                        </div>
                                    </div>
                            </div>
                            <div class="exam-card-footer">
                                        <a href="grades.php?class_id=<?php echo $exam['class_id']; ?>&subject_id=<?php echo $exam['subject_id']; ?>&exam_type_id=<?php echo $exam['exam_type_id']; ?>&exam_id=<?php echo $exam['id']; ?>" 
                                   class="exam-action-btn <?php if ($selected_exam_id == $exam['id']) echo 'selected'; else echo 'primary'; ?>">
                                    <i class="fas fa-pen"></i>
                                    <span><?php if ($selected_exam_id == $exam['id']) echo 'Selected'; else echo 'Enter Grades'; ?></span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    

        <?php endif; ?>
    </div>
</div>

<?php if ($selected_exam_id): ?>
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Enhanced Grades Entry Form -->
    <div class="content-card mt-4">
        <div class="card-header-modern">
            <div class="header-content">
                <div class="header-left">
                    <i class="fas fa-users"></i>
                    <h3>Enter Grades for Selected Exam</h3>
                </div>
                <div class="header-right">
                    <span class="badge bg-secondary">
                            <?php echo count($students); ?> students
                        </span>
                    </div>
                </div>
        </div>
        <div class="card-body-modern">
                    <form method="post">
                        <!-- Desktop Table View -->
                        <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover grade-entry-table">
            <thead>
                <tr>
                                        <th class="text-center" style="width: 50px;">
                                            <i class="fas fa-hashtag"></i>
                                        </th>
                                        <th>
                                            <i class="fas fa-id-card me-1"></i>Student ID
                                        </th>
                                        <th>
                                            <i class="fas fa-user me-1"></i>Name
                                        </th>
                                        <th style="width: 120px;">
                                            <i class="fas fa-star me-1"></i>Grade
                                        </th>
                                        <th>
                                            <i class="fas fa-comment me-1"></i>Remarks
                                        </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                    <tr>
                                        <td class="text-center fw-bold text-muted">
                                            <?php echo $i + 1; ?>
                                        </td>
                                        <td>
                                        <span class="student-id-badge">
                                                <i class="fas fa-id-card me-1"></i>
                                                <?php echo htmlspecialchars($student['student_id']); ?>
                                            </span>
                                        </td>
                                        <td>
                                        <div class="student-name">
                                            <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   name="grades[<?php echo $sid; ?>]" 
                                               class="grade-input-field" 
                                                   min="0" 
                                                   max="20" 
                                                   step="0.25"
                                                   value="<?php echo isset($grades[$sid]) ? (float)$grades[$sid]['marks_obtained'] : ''; ?>" 
                                                   required>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="remarks[<?php echo $sid; ?>]" 
                                               class="remarks-input-field" 
                                                   value="<?php echo isset($grades[$sid]) ? htmlspecialchars($grades[$sid]['remarks']) : ''; ?>"
                                                   placeholder="Add remarks...">
                                        </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
                        </div>

                        <!-- Mobile Card View -->
                        <div class="d-md-none">
                            <?php foreach ($students as $i => $student): $sid = $student['id']; ?>
                                <div class="student-grade-card mb-3">
                                    <div class="card-header">
                                        <div class="student-info">
                                            <div class="student-number">
                                                <span class="badge bg-secondary"><?php echo $i + 1; ?></span>
                                            </div>
                                            <div class="student-details">
                                                <h6 class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                                <span class="student-id">ID: <?php echo htmlspecialchars($student['student_id']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-body">
                                        <div class="grade-section mb-3">
                                            <label class="form-label">
                                                <i class="fas fa-star me-2"></i>Grade (0-20)
                                            </label>
                                            <input type="number" 
                                                   name="grades[<?php echo $sid; ?>]" 
                                                   class="form-control grade-input-mobile" 
                                                   min="0" 
                                                   max="20" 
                                                   step="0.25"
                                                   value="<?php echo isset($grades[$sid]) ? (float)$grades[$sid]['marks_obtained'] : ''; ?>" 
                                                   placeholder="Enter grade..."
                                                   required>
                                        </div>
                                        
                                        <div class="remarks-section">
                                            <label class="form-label">
                                                <i class="fas fa-comment me-2"></i>Remarks (Optional)
                                            </label>
                                            <input type="text" 
                                                   name="remarks[<?php echo $sid; ?>]" 
                                                   class="form-control remarks-input-mobile" 
                                                   value="<?php echo isset($grades[$sid]) ? htmlspecialchars($grades[$sid]['remarks']) : ''; ?>"
                                                   placeholder="Add any remarks...">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                <div class="grade-entry-footer">
                    <div class="info-message">
                                <i class="fas fa-info-circle me-1"></i>
                                Grades range: 0-20 (decimals allowed, e.g., 15.5)
                            </div>
                    <button type="submit" class="save-grades-btn">
                        <i class="fas fa-save me-2"></i>
                                Save Grades
                            </button>
                        </div>
    </form>
                </div>
            </div>
<?php endif; ?>
    
<style>
/* Grades Page Responsive Styles */

/* Filter Section Styles */
.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Exam Card Styles */
.exam-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    overflow: hidden;
}

.exam-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}

.exam-card.selected {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.exam-card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 16px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.exam-badge {
    background: #007bff;
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.exam-card-body {
    padding: 16px;
}

.exam-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
}

.exam-title i {
    color: #007bff;
}

.exam-details {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.detail-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.detail-icon {
    width: 24px;
    text-align: center;
    color: #007bff;
}

.detail-content {
    flex: 1;
}

.detail-label {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: 500;
    margin-bottom: 2px;
}

.detail-value {
    font-size: 0.9rem;
    color: #2d3748;
    font-weight: 500;
}

.exam-card-footer {
    padding: 16px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

.exam-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
}

.exam-action-btn.primary {
    background: #007bff;
    color: white;
    border: 1px solid #007bff;
}

.exam-action-btn.primary:hover {
    background: #0056b3;
    border-color: #0056b3;
    color: white;
}

.exam-action-btn.selected {
    background: #28a745;
    color: white;
    border: 1px solid #28a745;
}

.exam-action-btn.selected:hover {
    background: #218838;
    border-color: #218838;
    color: white;
}

/* Student Grade Card Styles */
.student-grade-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: all 0.3s ease;
}

.student-grade-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
}

.student-grade-card .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 16px;
    border-bottom: 1px solid #dee2e6;
}

.student-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.student-number .badge {
    font-size: 0.9rem;
    padding: 6px 10px;
}

.student-details {
    flex: 1;
}

.student-name {
    margin: 0 0 5px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #2d3748;
}

.student-id {
    font-size: 0.85rem;
    color: #6c757d;
    font-weight: 500;
}

.student-grade-card .card-body {
    padding: 16px;
}

.grade-section, .remarks-section {
    margin-bottom: 16px;
}

.grade-section:last-child, .remarks-section:last-child {
    margin-bottom: 0;
}

.form-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-label i {
    color: #007bff;
    width: 16px;
    text-align: center;
}

.form-control {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Grade Entry Footer */
.grade-entry-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 0;
    border-top: 1px solid #e9ecef;
    margin-top: 20px;
}

.info-message {
    color: #6c757d;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-message i {
    color: #007bff;
}

.save-grades-btn {
    background: #28a745;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.save-grades-btn:hover {
    background: #218838;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .form-select, .form-control {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .exam-card {
        margin-bottom: 16px;
    }
    
    .exam-card-header {
        padding: 14px;
    }
    
    .exam-badge {
        padding: 5px 10px;
        font-size: 0.85rem;
    }
    
    .exam-card-body {
        padding: 14px;
    }
    
    .exam-title {
        font-size: 1rem;
        margin-bottom: 14px;
    }
    
    .detail-row {
        gap: 10px;
    }
    
    .detail-icon {
        width: 20px;
    }
    
    .detail-label {
        font-size: 0.75rem;
    }
    
    .detail-value {
        font-size: 0.85rem;
    }
    
    .exam-card-footer {
        padding: 14px;
    }
    
    .exam-action-btn {
        padding: 8px 14px;
        font-size: 0.9rem;
    }
    
    .student-grade-card .card-header {
        padding: 14px;
    }
    
    .student-name {
        font-size: 1rem;
    }
    
    .student-id {
        font-size: 0.8rem;
    }
    
    .student-grade-card .card-body {
        padding: 14px;
    }
    
    .grade-entry-footer {
        flex-direction: column;
        gap: 16px;
        align-items: stretch;
        text-align: center;
    }
    
    .save-grades-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 576px) {
    .form-select, .form-control {
        padding: 6px 10px;
        font-size: 0.85rem;
    }
    
    .exam-card-header {
        padding: 12px;
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .exam-badge {
        padding: 4px 8px;
        font-size: 0.8rem;
    }
    
    .exam-card-body {
        padding: 12px;
    }
    
    .exam-title {
        font-size: 0.95rem;
        margin-bottom: 12px;
    }
    
    .detail-row {
        gap: 8px;
    }
    
    .detail-icon {
        width: 18px;
    }
    
    .detail-label {
        font-size: 0.7rem;
    }
    
    .detail-value {
        font-size: 0.8rem;
    }
    
    .exam-card-footer {
        padding: 12px;
    }
    
    .exam-action-btn {
        padding: 6px 12px;
        font-size: 0.85rem;
    }
    
    .student-grade-card .card-header {
        padding: 12px;
    }
    
    .student-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .student-name {
        font-size: 0.95rem;
    }
    
    .student-id {
        font-size: 0.75rem;
    }
    
    .student-grade-card .card-body {
        padding: 12px;
    }
    
    .grade-section, .remarks-section {
        margin-bottom: 12px;
    }
    
    .form-label {
        font-size: 0.9rem;
    }
    
    .grade-entry-footer {
        padding: 16px 0;
        margin-top: 16px;
    }
    
    .info-message {
        font-size: 0.85rem;
    }
    
    .save-grades-btn {
        padding: 10px 20px;
        font-size: 0.9rem;
    }
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Existing styles for desktop */
.grade-entry-table {
    background: white;
    border-radius: 8px;
    overflow: hidden;
}

.grade-entry-table th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    padding: 12px 8px;
    font-weight: 600;
    color: #495057;
}

.grade-entry-table td {
    padding: 12px 8px;
    vertical-align: middle;
}

.student-id-badge {
    background: #e9ecef;
    color: #495057;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
}

.student-name {
    font-weight: 600;
    color: #2d3748;
}

.grade-input-field, .remarks-input-field {
    border: 2px solid #e9ecef;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    width: 100%;
}

.grade-input-field:focus, .remarks-input-field:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.grade-input-field {
    text-align: center;
    font-weight: 600;
}


</style>



<?php require_once 'includes/footer.php'; ?> 