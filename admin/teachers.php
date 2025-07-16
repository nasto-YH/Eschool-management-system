<?php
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
                $specialization = trim($_POST['specialization']);
                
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
                            $stmt->execute([$user_id, $employee_id, $hire_date, $qualification, $specialization]);
                            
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
                $specialization = trim($_POST['specialization']);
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
                        $stmt->execute([$employee_id, $hire_date, $qualification, $specialization, $is_active, $teacher_id]);
                        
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

// Get teacher for editing
$edit_teacher = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name, u.phone, u.email, u.username
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $edit_teacher = $stmt->fetch();
}

// Get all teachers
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.is_active as user_active
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY u.first_name, u.last_name
");
$stmt->execute();
$teachers = $stmt->fetchAll();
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
                    <?php echo $edit_teacher ? 'Edit Teacher' : 'Add New Teacher'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_teacher ? 'edit' : 'add'; ?>">
                    <?php if ($edit_teacher): ?>
                        <input type="hidden" name="teacher_id" value="<?php echo $edit_teacher['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $edit_teacher['user_id']; ?>">
                    <?php endif; ?>
                    
                    <?php if (!$edit_teacher): ?>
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
                    
                    <div class="mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['first_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['last_name']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['phone']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Employee ID</label>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" 
                               value="<?php echo $edit_teacher ? htmlspecialchars($edit_teacher['employee_id']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="hire_date" class="form-label">Hire Date</label>
                        <input type="date" class="form-control" id="hire_date" name="hire_date" 
                               value="<?php echo $edit_teacher ? $edit_teacher['hire_date'] : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualification" class="form-label">Qualification</label>
                        <textarea class="form-control" id="qualification" name="qualification" rows="2"><?php echo $edit_teacher ? htmlspecialchars($edit_teacher['qualification']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="specialization" class="form-label">Specialization</label>
                        <textarea class="form-control" id="specialization" name="specialization" rows="2"><?php echo $edit_teacher ? htmlspecialchars($edit_teacher['specialization']) : ''; ?></textarea>
                    </div>
                    
                    <?php if ($edit_teacher): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?php echo $edit_teacher['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Active Teacher
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_teacher ? 'Update Teacher' : 'Add Teacher'; ?>
                        </button>
                        <?php if ($edit_teacher): ?>
                            <a href="teachers.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Teachers List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Employee ID</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Hire Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($teacher['hire_date'])); ?></td>
                                    <td>
                                        <?php if ($teacher['is_active'] && $teacher['user_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $teacher['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="teacher_subjects.php?teacher_id=<?php echo $teacher['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Manage Subjects">
                                            <i class="fas fa-book"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $teacher['id']; ?>', 'Are you sure you want to delete this teacher? This will also delete their user account.')" 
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