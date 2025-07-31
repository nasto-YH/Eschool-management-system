<?php
$page_title = "Grades Management";
require_once 'includes/header.php';

// One-time update for NULL percentages
try {
    $updateNullPercents = $pdo->prepare("
        UPDATE student_grades sg
        JOIN exam_schedules es ON sg.exam_schedule_id = es.id
        SET sg.percentage = ROUND((sg.marks_obtained / es.total_marks) * 100, 2)
        WHERE sg.percentage IS NULL 
        AND es.total_marks > 0
        AND sg.marks_obtained IS NOT NULL
    ");
    $updateNullPercents->execute();
} catch (PDOException $e) {
    // Log error but don't break the page
    error_log("Error updating NULL percentages: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_grade':
                $student_id = $_POST['student_id'];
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
                    
                    // Calculate percentage with proper error handling and rounding
                    $percentage = 0;
                    if ($total_marks > 0) {
                        $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                    }
                    
                    // Determine grade
                    $grade = '';
                    if ($percentage >= 90) $grade = 'A+';
                    elseif ($percentage >= 80) $grade = 'A';
                    elseif ($percentage >= 70) $grade = 'B+';
                    elseif ($percentage >= 60) $grade = 'B';
                    elseif ($percentage >= 50) $grade = 'C';
                    elseif ($percentage >= 40) $grade = 'D';
                    else $grade = 'F';
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, percentage, grade, remarks, created_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$student_id, $exam_schedule_id, $marks_obtained, $percentage, $grade, $remarks, $_SESSION['user_id']])) {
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
                
                // Calculate percentage with proper error handling and rounding
                $percentage = 0;
                if ($total_marks > 0) {
                    $percentage = round(($marks_obtained / $total_marks) * 100, 2);
                }
                
                // Determine grade
                $grade = '';
                if ($percentage >= 90) $grade = 'A+';
                elseif ($percentage >= 80) $grade = 'A';
                elseif ($percentage >= 70) $grade = 'B+';
                elseif ($percentage >= 60) $grade = 'B';
                elseif ($percentage >= 50) $grade = 'C';
                elseif ($percentage >= 40) $grade = 'D';
                else $grade = 'F';
                
                $stmt = $pdo->prepare("
                    UPDATE student_grades 
                    SET marks_obtained = ?, percentage = ?, grade = ?, remarks = ? 
                    WHERE id = ?
                ");
                if ($stmt->execute([$marks_obtained, $percentage, $grade, $remarks, $grade_id])) {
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
    $stmt = $pdo->prepare("DELETE FROM student_grades WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Grade deleted successfully!";
    } else {
        $error_message = "Error deleting grade.";
    }
}

// Get grade for editing
$edit_grade = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM student_grades WHERE id = ?");
    $stmt->execute([$id]);
    $edit_grade = $stmt->fetch();
}

// Get all grades with details
$stmt = $pdo->prepare("
    SELECT sg.*, s.student_id as student_number, 
           CONCAT(u.first_name, ' ', u.last_name) as student_name,
           c.name as class_name, sub.name as subject_name,
           es.title as exam_title, es.total_marks, es.exam_date,
           sg.marks_obtained, sg.percentage,
           et.name as exam_type, acs.name as session_name,
           CONCAT(tu.first_name, ' ', tu.last_name) as teacher_name
    FROM student_grades sg
    JOIN students s ON sg.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN subjects sub ON es.subject_id = sub.id
    JOIN exam_types et ON es.exam_type_id = et.id
    JOIN academic_sessions acs ON es.academic_session_id = acs.id
    JOIN teachers t ON sg.created_by = t.id
    JOIN users tu ON t.user_id = tu.id
    ORDER BY es.exam_date DESC, u.first_name, u.last_name
");
$stmt->execute();
$grades = $stmt->fetchAll();

// Get data for dropdowns
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, CONCAT(u.first_name, ' ', u.last_name) as name, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    WHERE s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT es.id, es.title, s.name as subject_name, c.name as class_name, es.exam_date
    FROM exam_schedules es
    JOIN subjects s ON es.subject_id = s.id
    JOIN classes c ON es.class_id = c.id
    ORDER BY es.exam_date DESC
");
$stmt->execute();
$exams = $stmt->fetchAll();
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

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_grade ? 'Edit Grade' : 'Add New Grade'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_grade ? 'update_grade' : 'add_grade'; ?>">
                    <?php if ($edit_grade): ?>
                        <input type="hidden" name="grade_id" value="<?php echo $edit_grade['id']; ?>">
                    <?php endif; ?>
                    
                    <?php if (!$edit_grade): ?>
                        <div class="mb-3">
                            <label for="student_filter" class="form-label">Filter Students</label>
                            <input type="text" id="student_filter" class="form-control mb-2" placeholder="Type to search by name, ID, or class..." onkeyup="filterStudents()">
                            <label for="student_id" class="form-label">Student</label>
                            <select class="form-control" id="student_id" name="student_id" required>
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ') - ' . $student['class_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="exam_schedule_id" class="form-label">Exam</label>
                            <select class="form-control" id="exam_schedule_id" name="exam_schedule_id" required>
                                <option value="">Select Exam</option>
                                <?php foreach ($exams as $exam): ?>
                                    <option value="<?php echo $exam['id']; ?>">
                                        <?php echo htmlspecialchars($exam['title'] . ' - ' . $exam['subject_name'] . ' (' . $exam['class_name'] . ') - ' . date('M j, Y', strtotime($exam['exam_date']))); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="marks_obtained" class="form-label">Marks Obtained</label>
                        <input type="number" class="form-control" id="marks_obtained" name="marks_obtained" 
                               value="<?php echo $edit_grade ? $edit_grade['marks_obtained'] : ''; ?>" 
                               min="0" max="1000" step="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo $edit_grade ? htmlspecialchars($edit_grade['remarks']) : ''; ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_grade ? 'Update Grade' : 'Add Grade'; ?>
                        </button>
                        <?php if ($edit_grade): ?>
                            <a href="grades.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Student Grades</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Exam</th>
                                <th>Subject</th>
                                <th>Class</th>
                                <th>Marks</th>
                                <th>Percentage</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                                <tr data-debug='<?php echo htmlspecialchars(json_encode([
                                    'id' => $grade['id'],
                                    'marks_obtained' => $grade['marks_obtained'],
                                    'total_marks' => $grade['total_marks'],
                                    'percentage' => $grade['percentage'],
                                    'calculated' => $grade['total_marks'] > 0 ? ($grade['marks_obtained'] / $grade['total_marks']) * 100 : 0
                                ]), ENT_QUOTES, 'UTF-8'); ?>'>
                                    <td>
                                        <strong><?php echo htmlspecialchars($grade['student_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo $grade['student_number']; ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($grade['exam_title']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['class_name']); ?></td>
                                    <td><?php echo $grade['marks_obtained']; ?> / <?php echo $grade['total_marks']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $grade['percentage'] >= 50 ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php 
                                            // Calculate percentage on the fly if it's not set
                                            $percentage = $grade['percentage'];
                                            if (!is_numeric($percentage) && is_numeric($grade['marks_obtained']) && is_numeric($grade['total_marks']) && $grade['total_marks'] > 0) {
                                                $percentage = round(($grade['marks_obtained'] / $grade['total_marks']) * 100, 1);
                                                
                                                // Update the database with the calculated percentage
                                                try {
                                                    $updateStmt = $pdo->prepare("UPDATE student_grades SET percentage = ? WHERE id = ?");
                                                    $updateStmt->execute([$percentage, $grade['id']]);
                                                } catch (PDOException $e) {
                                                    // Log error but don't break the page
                                                    error_log("Error updating percentage for grade ID {$grade['id']}: " . $e->getMessage());
                                                }
                                            }
                                            
                                            echo is_numeric($percentage) ? number_format((float)$percentage, 1) . '%' : 'N/A';
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($grade['exam_date'])); ?></td>
                                    <td>
                                        <a href="?edit=<?php echo $grade['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $grade['id']; ?>', 'Are you sure you want to delete this grade?')" 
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

<script src="grades.js"></script>
<?php require_once 'includes/footer.php'; ?> 