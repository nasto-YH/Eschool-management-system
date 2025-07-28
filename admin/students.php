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
                $student_id = trim($_POST['student_id_number']);
                $class_id = $_POST['class_id'];
                $academic_session_id = $_POST['academic_session_id'];
                $enrollment_date = $_POST['enrollment_date'];
                $date_of_birth = $_POST['date_of_birth'];
                $gender = $_POST['gender'];
                $emergency_contact = trim($_POST['emergency_contact']);
                $emergency_contact_name = trim($_POST['emergency_contact_name']);
                $payment_category_id = $_POST['payment_category_id'];
                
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
                            $stmt = $pdo->prepare("INSERT INTO students (user_id, student_id, class_id, academic_session_id, enrollment_date, date_of_birth, gender, emergency_contact, emergency_contact_name, payment_category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$student_user_id, $student_id, $class_id, $academic_session_id, $enrollment_date, $date_of_birth, $gender, $emergency_contact, $emergency_contact_name, $payment_category_id]);
                            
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
           c.name as class_name, acs.name as session_name
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    JOIN academic_sessions acs ON s.academic_session_id = acs.id
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$students = $stmt->fetchAll();

// Get classes for dropdown
$stmt = $pdo->prepare("SELECT id, name FROM classes WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$classes = $stmt->fetchAll();

// Get academic sessions for dropdown
$stmt = $pdo->prepare("SELECT id, name FROM academic_sessions ORDER BY start_date DESC");
$stmt->execute();
$academic_sessions = $stmt->fetchAll();

// Get payment categories for dropdown
$stmt = $pdo->prepare("SELECT id, name, amount FROM payment_categories ORDER BY name");
$stmt->execute();
$payment_categories = $stmt->fetchAll();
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
                    <?php echo $edit_student ? 'Edit Student' : 'Add New Student'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_student ? 'edit' : 'add'; ?>">
                    <?php if ($edit_student): ?>
                        <input type="hidden" name="student_id" value="<?php echo $edit_student['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $edit_student['user_id']; ?>">
                    <?php endif; ?>
                    
                    <?php if (!$edit_student): ?>
                        <h6 class="text-primary">Student Account</h6>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    <?php endif; ?>
                    
                    <h6 class="text-primary mt-4">Student Information</h6>
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['first_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['last_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['phone']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="student_id_number" class="form-label">Student ID</label>
                        <input type="text" class="form-control" id="student_id_number" name="student_id_number" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['student_id']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                        <?php echo ($edit_student && $edit_student['class_id'] == $class['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="academic_session_id" class="form-label">Academic Session</label>
                        <select class="form-control" id="academic_session_id" name="academic_session_id" required>
                            <option value="">Select Session</option>
                            <?php foreach ($academic_sessions as $session): ?>
                                <option value="<?php echo $session['id']; ?>" 
                                        <?php echo ($edit_student && $edit_student['academic_session_id'] == $session['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($session['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if (!$edit_student): ?>
                    <div class="mb-3">
                        <label for="payment_category_id" class="form-label">Payment Category *</label>
                        <select class="form-control" id="payment_category_id" name="payment_category_id" required>
                            <option value="">Select Payment Category</option>
                            <?php foreach ($payment_categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?> 
                                    (<?php echo $category['amount'] ? '$' . number_format($category['amount'], 2) : 'Variable'; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">This category will be fixed for the student and cannot be changed later.</small>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="enrollment_date" class="form-label">Enrollment Date</label>
                        <input type="date" class="form-control" id="enrollment_date" name="enrollment_date" 
                               value="<?php echo $edit_student ? $edit_student['enrollment_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="date_of_birth" class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                               value="<?php echo $edit_student ? $edit_student['date_of_birth'] : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="gender" class="form-label">Gender</label>
                        <select class="form-control" id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($edit_student && $edit_student['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($edit_student && $edit_student['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($edit_student && $edit_student['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="emergency_contact" class="form-label">Emergency Contact</label>
                        <input type="text" class="form-control" id="emergency_contact" name="emergency_contact" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['emergency_contact']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                        <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" 
                               value="<?php echo $edit_student ? htmlspecialchars($edit_student['emergency_contact_name']) : ''; ?>">
                    </div>
                    
                    <?php if ($edit_student): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?php echo $edit_student['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active Student
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_student ? 'Update Student' : 'Add Student'; ?>
                        </button>
                        <?php if ($edit_student): ?>
                            <a href="students.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Students List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Student ID</th>
                                <th>Class</th>
                                <th>Session</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['session_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td>
                                        <?php if ($student['is_active'] && $student['user_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="student_grades.php?student_id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="View Grades">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                        <a href="student_attendance.php?student_id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline-warning" title="View Attendance">
                                            <i class="fas fa-clipboard-check"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $student['id']; ?>', 'Are you sure you want to delete this student? This will also delete their user account.')" 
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

<?php require_once 'includes/footer.php'; ?> 