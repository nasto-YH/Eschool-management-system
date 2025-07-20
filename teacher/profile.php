<?php
$page_title = 'My Profile';
require_once 'includes/header.php';

$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validate input
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is already taken by another user
            $stmt = $pdo->prepare("
                SELECT id FROM users 
                WHERE email = ? AND id != ?
            ");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error_message = 'Email address is already taken by another user.';
            } else {
                // Update user information
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$first_name, $last_name, $email, $phone, $address, $user_id]);
                
                // Update teacher information
                $stmt = $pdo->prepare("
                    UPDATE teachers 
                    SET qualification = ?, specialization = ?, updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([$_POST['qualification'], $_POST['specialization'], $user_id]);
                
                $success_message = 'Profile updated successfully!';
                
                // Refresh teacher data
                $stmt = $pdo->prepare("
                    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
                    FROM teachers t 
                    JOIN users u ON t.user_id = u.id 
                    WHERE t.user_id = ?
                ");
                $stmt->execute([$user_id]);
                $teacher = $stmt->fetch();
            }
        } catch (Exception $e) {
            $error_message = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = 'Please fill in all password fields.';
    } elseif ($new_password !== $confirm_password) {
        $error_message = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!password_verify($current_password, $user['password_hash'])) {
            $error_message = 'Current password is incorrect.';
        } else {
            // Update password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_password_hash, $user_id]);
            
            $success_message = 'Password changed successfully!';
        }
    }
}

// Get teacher's recent activities
$stmt = $pdo->prepare("
    SELECT 'Attendance' as type, 
           CONCAT(c.name, ' - ', s.name) as description,
           sa.created_at as date
    FROM student_attendance sa
    JOIN teacher_classes tc ON sa.class_id = tc.class_id AND sa.subject_id = tc.subject_id
    JOIN classes c ON sa.class_id = c.id
    JOIN subjects s ON sa.subject_id = s.id
    WHERE tc.teacher_id = ? AND sa.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    UNION ALL
    SELECT 'Grade' as type,
           CONCAT(c.name, ' - ', s.name) as description,
           sg.created_at as date
    FROM student_grades sg
    JOIN exam_schedules es ON sg.exam_schedule_id = es.id
    JOIN teacher_classes tc ON es.class_id = tc.class_id AND es.subject_id = tc.subject_id
    JOIN classes c ON es.class_id = c.id
    JOIN subjects s ON es.subject_id = s.id
    WHERE tc.teacher_id = ? AND sg.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER BY date DESC
    LIMIT 10
");
$stmt->execute([$teacher['id'], $teacher['id']]);
$recent_activities = $stmt->fetchAll();
?>

<div class="container-fluid">
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Information -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($teacher['first_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($teacher['last_name']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($teacher['address']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="qualification" class="form-label">Qualification</label>
                                    <input type="text" class="form-control" id="qualification" name="qualification" 
                                           value="<?php echo htmlspecialchars($teacher['qualification']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="specialization" class="form-label">Specialization</label>
                                    <input type="text" class="form-control" id="specialization" name="specialization" 
                                           value="<?php echo htmlspecialchars($teacher['specialization']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password *</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password *</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i>Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Profile Summary -->
        <div class="col-md-4">
            <!-- Teacher Info Card -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Teacher Information</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h5>
                    <p class="text-muted">Teacher</p>
                    
                    <div class="text-start">
                        <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($teacher['employee_id']); ?></p>
                        <p><strong>Hire Date:</strong> <?php echo date('M j, Y', strtotime($teacher['hire_date'])); ?></p>
                        <p><strong>Qualification:</strong> <?php echo htmlspecialchars($teacher['qualification']); ?></p>
                        <p><strong>Specialization:</strong> <?php echo htmlspecialchars($teacher['specialization']); ?></p>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-<?php echo $teacher['is_active'] ? 'success' : 'danger'; ?>">
                                <?php echo $teacher['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activities -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activities</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_activities)): ?>
                        <p class="text-muted small">No recent activities.</p>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <small class="fw-bold"><?php echo htmlspecialchars($activity['type']); ?></small>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($activity['description']); ?></small>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M j', strtotime($activity['date'])); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Quick Stats</h6>
                </div>
                <div class="card-body">
                    <?php
                    // Get teacher's statistics
                    $stmt = $pdo->prepare("
                        SELECT 
                            COUNT(DISTINCT tc.class_id) as total_classes,
                            COUNT(DISTINCT tc.subject_id) as total_subjects,
                            COUNT(DISTINCT s.id) as total_students
                        FROM teacher_classes tc
                        JOIN academic_sessions acs ON tc.academic_session_id = acs.id
                        LEFT JOIN students s ON tc.class_id = s.class_id AND s.is_active = 1
                        WHERE tc.teacher_id = ? AND acs.is_active = 1
                    ");
                    $stmt->execute([$teacher['id']]);
                    $stats = $stmt->fetch();
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stats-card">
                                <h4><?php echo $stats['total_classes']; ?></h4>
                                <small>Classes</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stats-card">
                                <h4><?php echo $stats['total_subjects']; ?></h4>
                                <small>Subjects</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stats-card">
                                <h4><?php echo $stats['total_students']; ?></h4>
                                <small>Students</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 