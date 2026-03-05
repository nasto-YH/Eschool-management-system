<?php
$page_title = "My Profile";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $email = trim($_POST['email']);
                $phone = trim($_POST['phone']);
                $address = trim($_POST['address']);
                
                // Check if email already exists for another user
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    $error_message = "Email already exists for another user.";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ? 
                        WHERE id = ?
                    ");
                    if ($stmt->execute([$first_name, $last_name, $email, $phone, $address, $_SESSION['user_id']])) {
                        $success_message = "Profile updated successfully!";
                        // Update session data
                        $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                    } else {
                        $error_message = "Error updating profile.";
                    }
                }
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Verify current password
                $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user_data = $stmt->fetch(); // Renamed to avoid conflict with $user below
                
                if (!$user_data || !password_verify($current_password, $user_data['password_hash'])) {
                    $error_message = "Current password is incorrect.";
                } elseif ($new_password !== $confirm_password) {
                    $error_message = "New passwords do not match.";
                } elseif (strlen($new_password) < 6) {
                    $error_message = "New password must be at least 6 characters long.";
                } else {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    if ($stmt->execute([$new_password_hash, $_SESSION['user_id']])) {
                        $success_message = "Password changed successfully!";
                    } else {
                        $error_message = "Error changing password.";
                    }
                }
                break;
        }
    }
}

// Get current user data
$stmt = $pdo->prepare("
    SELECT u.*, GROUP_CONCAT(DISTINCT ur.name) as roles
    FROM users u 
    LEFT JOIN user_role_assignments ura ON u.id = ura.user_id
    LEFT JOIN user_roles ur ON ura.role_id = ur.id
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get user activity (last login, etc.)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_logins, MAX(created_at) as last_login
    FROM user_logs 
    WHERE user_id = ? AND action = 'login'
");
$stmt->execute([$_SESSION['user_id']]);
$activity = $stmt->fetch();

// If no login logs found, set total_logins to 0
if (!$activity['total_logins']) {
    $activity['total_logins'] = 0;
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
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-user-circle me-2 text-primary"></i>My Profile
            </h4>
        </div>
    </div>
    
    <div class="col-12 col-lg-4">
        <!-- Enhanced Responsive Profile Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header profile-card-header text-center p-3 p-md-4">
                <h5 class="mb-0 fw-bold">Your Profile</h5>
            </div>
            <div class="card-body text-center pt-0 p-3 p-md-4">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['first_name'] . ' ' . $user['last_name']); ?>&background=<?php echo substr($primary_color, 1); ?>&color=fff&size=120&bold=true" 
                     class="rounded-circle profile-avatar" alt="Profile Picture">
                <h5 class="card-title mt-3 mb-1 fw-bold text-primary"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></p>
                <div class="mb-3">
                    <?php 
                    $roles = explode(',', $user['roles']);
                    foreach ($roles as $role): ?>
                        <span class="badge bg-primary me-1 mb-1"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></span>
                    <?php endforeach; ?>
                </div>
                <small class="text-muted">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></small>
            </div>
        </div>
        
        <!-- Enhanced Responsive Activity Card -->
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h6 class="mb-0 fw-bold"><i class="fas fa-chart-line me-2"></i>Account Activity</h6>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="activity-stat-box">
                            <h5 class="text-primary fw-bold"><?php echo $activity['total_logins']; ?></h5>
                            <small>Total Logins</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="activity-stat-box">
                            <h5 class="text-success fw-bold"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></h5>
                            <small>Status</small>
                        </div>
                    </div>
                </div>
                <hr class="my-3">
                <div class="text-center">
                    <small class="text-muted">
                        Last login: <?php echo $activity['last_login'] ? date('M j, Y g:i A', strtotime($activity['last_login'])) : 'Never'; ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-lg-8">
        <!-- Enhanced Responsive Profile Information -->
        <div class="card shadow-sm mb-4">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-user-circle me-2"></i>Profile Information</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label for="first_name" class="form-label fw-bold">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                   placeholder="Enter first name" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="last_name" class="form-label fw-bold">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                   placeholder="Enter last name" required>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label fw-bold">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   placeholder="Enter email address" required>
                        </div>
                        <div class="col-12">
                            <label for="phone" class="form-label fw-bold">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?: ''); ?>" 
                                   placeholder="Enter phone number">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label fw-bold">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" 
                                      placeholder="Enter your address"><?php echo htmlspecialchars($user['address'] ?: ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg-md">
                            <i class="fas fa-save me-2"></i>
                            <span class="d-none d-sm-inline">Update Profile</span>
                            <span class="d-sm-none">Update</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Enhanced Responsive Change Password -->
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-key me-2"></i>Change Password</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="current_password" class="form-label fw-bold">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" 
                                   placeholder="Enter current password" required>
                        </div>
                        
                        <div class="col-12">
                            <label for="new_password" class="form-label fw-bold">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" 
                                   minlength="6" placeholder="Enter new password" required>
                            <div class="form-text">Password must be at least 6 characters long.</div>
                        </div>
                        
                        <div class="col-12">
                            <label for="confirm_password" class="form-label fw-bold">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   minlength="6" placeholder="Confirm new password" required>
                        </div>
                    </div>
                    
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-warning btn-lg-md">
                            <i class="fas fa-exchange-alt me-2"></i>
                            <span class="d-none d-sm-inline">Change Password</span>
                            <span class="d-sm-none">Change</span>
                        </button>
                    </div>
                </form>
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
    
    /* Profile card header styling */
    .profile-card-header {
        background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        color: white;
        padding: 1.5rem 1rem;
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
    }
    
    /* Profile avatar styling */
    .profile-avatar {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border: 4px solid var(--background-light);
        box-shadow: var(--shadow-medium);
        margin-top: -60px; /* Pull up into the header */
        background-color: white;
    }
    
    /* Activity stat box styling */
    .activity-stat-box {
        padding: 0.75rem 0.5rem;
        text-align: center;
        border-radius: var(--border-radius-sm);
        background-color: var(--background-light);
        box-shadow: var(--shadow-light);
        margin-bottom: 0.5rem;
        transition: all 0.2s ease;
    }
    
    .activity-stat-box:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-medium);
    }
    
    .activity-stat-box h5 {
        margin-bottom: 0.2rem;
        font-size: 1.1rem;
    }
    
    .activity-stat-box small {
        font-size: 0.75rem;
        color: var(--text-muted);
    }
    
    /* Enhanced responsive styles for profile management */
    .form-control {
        border-radius: 0.5rem;
        border: 1px solid #dee2e6;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.5rem;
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
    
    /* Enhanced mobile experience */
    @media (max-width: 767.98px) {
        .profile-avatar {
            width: 100px;
            height: 100px;
            margin-top: -50px;
        }
        
        .card-header, .card-body {
            padding: 1rem !important;
        }
        
        .activity-stat-box {
            padding: 0.5rem 0.25rem;
        }
        
        .activity-stat-box h5 {
            font-size: 1rem;
        }
        
        .activity-stat-box small {
            font-size: 0.7rem;
        }
        
        /* Stack profile and main content on mobile */
        .col-12.col-lg-4 {
            margin-bottom: 1.5rem;
        }
    }
    
    /* Extra Small Mobile Optimizations */
    @media (max-width: 575.98px) {
        .profile-avatar {
            width: 80px;
            height: 80px;
            margin-top: -40px;
        }
        
        .card-header, .card-body {
            padding: 0.75rem !important;
        }
        
        .activity-stat-box {
            padding: 0.4rem 0.2rem;
        }
        
        .activity-stat-box h5 {
            font-size: 0.9rem;
        }
        
        .activity-stat-box small {
            font-size: 0.65rem;
        }
        
        /* Reduce spacing between cards on mobile */
        .row.g-3.g-md-4 {
            margin-bottom: 1rem !important;
        }
        
        .row.g-3.g-md-4 > [class*="col-"] {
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
    
    /* Text utilities for mobile */
    .text-muted {
        color: #6c757d !important;
    }
    
    .fw-bold {
        font-weight: 600 !important;
    }
    
    /* Gap utilities */
    .g-3 {
        --bs-gutter-x: 1rem;
        --bs-gutter-y: 1rem;
    }
    
    .g-md-4 {
        --bs-gutter-x: 1rem;
        --bs-gutter-y: 1rem;
    }
    
    @media (min-width: 768px) {
        .g-md-4 {
            --bs-gutter-x: 1.5rem;
            --bs-gutter-y: 1.5rem;
        }
    }
    
    /* Enhanced Typography - Matching other admin files */
    .text-primary {
        color: var(--primary-color) !important;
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
    
    /* Profile specific responsive adjustments */
    @media (max-width: 991.98px) {
        /* On tablets and mobile, stack profile and main content */
        .col-12.col-lg-4 {
            order: 1;
        }
        
        .col-12.col-lg-8 {
            order: 2;
        }
        
        /* Adjust profile card for smaller screens */
        .profile-card-header {
            padding: 1rem 0.75rem;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            margin-top: -50px;
        }
    }
    
    /* Enhanced form layout for mobile */
    @media (max-width: 575.98px) {
        .row.g-3 > [class*="col-"] {
            margin-bottom: 0.5rem;
        }
        
        /* Make form fields full width on very small screens */
        .col-12.col-sm-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    
    /* Profile information responsive layout */
    @media (max-width: 767.98px) {
        .profile-card-header h5 {
            font-size: 1.1rem;
        }
        
        .card-title {
            font-size: 1.2rem;
        }
        
        .text-muted {
            font-size: 0.9rem;
        }
    }
    
    /* Activity stats responsive */
    @media (max-width: 575.98px) {
        .activity-stat-box {
            margin-bottom: 0.25rem;
        }
        
        .col-6 {
            padding: 0 0.25rem;
        }
    }
</style>

<script>
// Password confirmation validation
document.addEventListener('DOMContentLoaded', function() {
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');

    function validatePasswordMatch() {
        if (newPasswordInput.value !== confirmPasswordInput.value) {
            confirmPasswordInput.setCustomValidity('Passwords do not match');
        } else {
            confirmPasswordInput.setCustomValidity('');
        }
    }

    if (newPasswordInput && confirmPasswordInput) {
        newPasswordInput.addEventListener('input', validatePasswordMatch);
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 