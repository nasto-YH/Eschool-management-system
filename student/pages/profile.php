<?php
// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $errors = [];
    
    // Validation
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    // Check if email already exists (excluding current user)
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $student['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = "This email is already in use";
        }
    }
    
    // Update profile if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        if ($stmt->execute([$first_name, $last_name, $email, $phone, $address, $student['user_id']])) {
            $success_message = "Profile updated successfully!";
            
            // Update session data
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            
            // Refresh student data
            $stmt = $pdo->prepare("
                SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.address, u.profile_picture,
                       c.name as class_name, acs.name as session_name
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                JOIN academic_sessions acs ON s.academic_session_id = acs.id
                WHERE s.user_id = ?
            ");
            $stmt->execute([$student['user_id']]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $errors[] = "Error updating profile";
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $password_errors = [];
    
    // Validation
    if (empty($current_password)) $password_errors[] = "Current password is required";
    if (empty($new_password)) $password_errors[] = "New password is required";
    if (strlen($new_password) < 6) $password_errors[] = "New password must be at least 6 characters";
    if ($new_password !== $confirm_password) $password_errors[] = "Passwords do not match";
    
    // Verify current password
    if (empty($password_errors)) {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$student['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($current_password, $user['password_hash'])) {
            $password_errors[] = "Current password is incorrect";
        }
    }
    
    // Update password if no errors
    if (empty($password_errors)) {
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        
        if ($stmt->execute([$new_password_hash, $student['user_id']])) {
            $password_success = "Password changed successfully!";
        } else {
            $password_errors[] = "Error changing password";
        }
    }
}


?>



<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($password_success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $password_success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($errors) && !empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($password_errors) && !empty($password_errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($password_errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>



<div class="row">
    <!-- Profile Information -->
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-user"></i>
                        <h3>Personal Information</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-12 mb-3">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                            <div class="invalid-feedback">
                                First name is required.
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-12 mb-3">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                            <div class="invalid-feedback">
                                Last name is required.
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-6 col-md-6 col-12 mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($student['email']); ?>" required>
                            <div class="invalid-feedback">
                                Please enter a valid email.
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-12 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-modern w-100 w-md-auto">
                        <i class="fas fa-save me-1"></i>
                        Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Academic Information -->
<div class="row mt-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-graduation-cap"></i>
                        <h3>Academic Information</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Academic Info -->
                <div class="d-none d-lg-block">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Student Number</label>
                            <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Class</label>
                            <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['class_name']); ?></strong></p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Academic Session</label>
                            <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['session_name']); ?></strong></p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Enrollment Date</label>
                            <p class="form-control-plaintext"><strong><?php echo date('d/m/Y', strtotime($student['enrollment_date'])); ?></strong></p>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Date of Birth</label>
                            <p class="form-control-plaintext">
                                <strong><?php echo $student['date_of_birth'] ? date('d/m/Y', strtotime($student['date_of_birth'])) : 'Not specified'; ?></strong>
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Gender</label>
                            <p class="form-control-plaintext">
                                <strong>
                                    <?php 
                                    switch ($student['gender']) {
                                        case 'male': echo 'Male'; break;
                                        case 'female': echo 'Female'; break;
                                        case 'other': echo 'Other'; break;
                                        default: echo 'Not specified';
                                    }
                                    ?>
                                </strong>
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Emergency Contact</label>
                            <p class="form-control-plaintext">
                                <strong><?php echo htmlspecialchars($student['emergency_contact'] ?? 'Not specified'); ?></strong>
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">Status</label>
                            <p class="form-control-plaintext">
                                <span class="badge bg-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Mobile Academic Info -->
                <div class="d-lg-none">
                    <div class="mobile-academic-list">
                        <div class="mobile-academic-item">
                            <div class="academic-label">Student Number</div>
                            <div class="academic-value"><?php echo htmlspecialchars($student['student_id']); ?></div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Class</div>
                            <div class="academic-value"><?php echo htmlspecialchars($student['class_name']); ?></div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Academic Session</div>
                            <div class="academic-value"><?php echo htmlspecialchars($student['session_name']); ?></div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Enrollment Date</div>
                            <div class="academic-value"><?php echo date('d/m/Y', strtotime($student['enrollment_date'])); ?></div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Date of Birth</div>
                            <div class="academic-value">
                                <?php echo $student['date_of_birth'] ? date('d/m/Y', strtotime($student['date_of_birth'])) : 'Not specified'; ?>
                            </div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Gender</div>
                            <div class="academic-value">
                                <?php 
                                switch ($student['gender']) {
                                    case 'male': echo 'Male'; break;
                                    case 'female': echo 'Female'; break;
                                    case 'other': echo 'Other'; break;
                                    default: echo 'Not specified';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Emergency Contact</div>
                            <div class="academic-value">
                                <?php echo htmlspecialchars($student['emergency_contact'] ?? 'Not specified'); ?>
                            </div>
                        </div>
                        <div class="mobile-academic-item">
                            <div class="academic-label">Status</div>
                            <div class="academic-value">
                                <span class="badge bg-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Password -->
<div class="row mt-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-lock"></i>
                        <h3>Change Password</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <form method="POST" class="needs-validation" novalidate>
                    <!-- Desktop Password Form -->
                    <div class="d-none d-lg-block">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="current_password" class="form-label">Current Password *</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <div class="invalid-feedback">
                                    Current password is required.
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="new_password" class="form-label">New Password *</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       minlength="6" required>
                                <div class="invalid-feedback">
                                    New password must be at least 6 characters.
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div class="invalid-feedback">
                                    Please confirm the new password.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mobile Password Form -->
                    <div class="d-lg-none">
                        <div class="mb-3">
                            <label for="current_password_mobile" class="form-label">Current Password *</label>
                            <input type="password" class="form-control" id="current_password_mobile" name="current_password" required>
                            <div class="invalid-feedback">
                                Current password is required.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password_mobile" class="form-label">New Password *</label>
                            <input type="password" class="form-control" id="new_password_mobile" name="new_password" 
                                   minlength="6" required>
                            <div class="invalid-feedback">
                                New password must be at least 6 characters.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password_mobile" class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password_mobile" name="confirm_password" required>
                            <div class="invalid-feedback">
                                Please confirm the new password.
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-modern btn-warning w-100 w-md-auto">
                        <i class="fas fa-key me-1"></i>
                        Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Account Statistics -->
<div class="row mt-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Account Statistics</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card mini" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                            <div class="stats-icon mini">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number mini"><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></div>
                                <div class="stats-label mini">Account Created</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card mini" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
                            <div class="stats-icon mini">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number mini"><?php echo isset($student['last_login']) && $student['last_login'] ? date('d/m/Y', strtotime($student['last_login'])) : 'Never'; ?></div>
                                <div class="stats-label mini">Last Login</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card mini" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
                            <div class="stats-icon mini">
                                <i class="fas fa-edit"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number mini"><?php echo date('d/m/Y', strtotime($student['updated_at'])); ?></div>
                                <div class="stats-label mini">Last Updated</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-6 mb-4">
                        <div class="stats-card mini" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
                            <div class="stats-icon mini">
                                <i class="fas fa-<?php echo $student['is_active'] ? 'check-circle' : 'times-circle'; ?>"></i>
                            </div>
                            <div class="stats-content">
                                <div class="stats-number mini"><?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?></div>
                                <div class="stats-label mini">Account Status</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    var newPassword = document.getElementById('new_password').value;
    var confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    var confirmPassword = document.getElementById('confirm_password').value;
    if (confirmPassword && this.value !== confirmPassword) {
        document.getElementById('confirm_password').setCustomValidity('Passwords do not match');
    } else {
        document.getElementById('confirm_password').setCustomValidity('');
    }
});

// Mobile password validation
document.getElementById('confirm_password_mobile').addEventListener('input', function() {
    var newPassword = document.getElementById('new_password_mobile').value;
    var confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

document.getElementById('new_password_mobile').addEventListener('input', function() {
    var confirmPassword = document.getElementById('confirm_password_mobile').value;
    if (confirmPassword && this.value !== confirmPassword) {
        document.getElementById('confirm_password_mobile').setCustomValidity('Passwords do not match');
    } else {
        document.getElementById('confirm_password_mobile').setCustomValidity('');
    }
});
</script>

<style>
/* Mobile Academic Information */
.mobile-academic-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-academic-item {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.academic-label {
    font-weight: 500;
    color: #6c757d;
    font-size: 0.9rem;
}

.academic-value {
    font-weight: 600;
    color: #495057;
    text-align: right;
    max-width: 60%;
}

.academic-value .badge {
    font-size: 0.8rem;
    padding: 0.25rem 0.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card.mini {
        margin-bottom: 1rem;
    }
    
    .content-card {
        margin-bottom: 1.5rem;
    }
    
    .btn-modern {
        width: 100%;
        margin-bottom: 0.5rem;
    }
    
    .form-control {
        font-size: 16px; /* Prevents zoom on iOS */
    }
}

@media (max-width: 576px) {
    .mobile-academic-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .academic-value {
        max-width: 100%;
        text-align: left;
    }
    
    .stats-card.mini {
        padding: 1rem;
    }
    
    .stats-icon.mini {
        font-size: 1.5rem;
    }
    
    .stats-number.mini {
        font-size: 0.9rem;
    }
    
    .stats-label.mini {
        font-size: 0.8rem;
    }
}

/* Ensure form controls are properly sized on mobile */
@media (max-width: 768px) {
    .form-label {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }
    
    .form-control {
        padding: 0.75rem;
        font-size: 16px;
    }
    
    .btn-modern {
        padding: 0.75rem 1.5rem;
        font-size: 0.9rem;
    }
}

/* Mobile-first button sizing */
@media (max-width: 768px) {
    .w-md-auto {
        width: 100% !important;
    }
}

@media (min-width: 769px) {
    .w-md-auto {
        width: auto !important;
    }
}
</style> 