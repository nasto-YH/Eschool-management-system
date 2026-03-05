<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email, u.phone FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    header('Location: ../login.php');
    exit();
}

$teacher_id = $teacher['id'];

// Get statistics for profile
$class_count = 0;
$student_count = 0;
$materials_count = 0;
$attendance_rate = 0;

if ($teacher_id) {
    // Count classes assigned to this teacher
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT class_id) as cnt FROM teacher_classes WHERE teacher_id = ?');
    $stmt->execute([$teacher_id]);
    $class_count = $stmt->fetchColumn();

    // Count unique students in teacher's classes
    $stmt = $conn->prepare('SELECT COUNT(DISTINCT s.id) as cnt FROM teacher_classes tc JOIN students s ON tc.class_id = s.class_id WHERE tc.teacher_id = ? AND s.is_active = 1');
    $stmt->execute([$teacher_id]);
    $student_count = $stmt->fetchColumn();

    // Count course materials
    $stmt = $conn->prepare('SELECT COUNT(*) as cnt FROM courses WHERE teacher_id = ?');
    $stmt->execute([$teacher_id]);
    $materials_count = $stmt->fetchColumn();

    // Calculate attendance rate for this month
    $month_start = date('Y-m-01');
    $month_end = date('Y-m-t');
    $stmt = $conn->prepare('SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_count
        FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        JOIN teacher_classes tc ON s.class_id = tc.class_id 
        WHERE tc.teacher_id = ? AND sa.date BETWEEN ? AND ?');
    $stmt->execute([$teacher_id, $month_start, $month_end]);
    $attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($attendance_data && $attendance_data['total_records'] > 0) {
        $attendance_rate = round(($attendance_data['present_count'] / $attendance_data['total_records']) * 100, 1);
    }
}

// Get recent activities
$recent_activities = [];
if ($teacher_id) {
    $stmt = $conn->prepare('SELECT 
        "attendance" as type,
        sa.date,
        CONCAT(u.first_name, " ", u.last_name) as student_name,
        sa.status,
        c.name as class_name
        FROM student_attendance sa 
        JOIN students s ON sa.student_id = s.id 
        JOIN users u ON s.user_id = u.id
        JOIN classes c ON s.class_id = c.id 
        JOIN teacher_classes tc ON c.id = tc.class_id 
        WHERE tc.teacher_id = ? 
        ORDER BY sa.date DESC, sa.id DESC 
        LIMIT 5');
    $stmt->execute([$teacher_id]);
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get upcoming classes for today
$weekday = strtolower(date('l'));
$today = date('Y-m-d');
$todays_classes = [];
if ($teacher_id) {
    $stmt = $conn->prepare('SELECT cs.*, c.name as class_name, s.name as subject_name, ts.start_time, ts.end_time FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN subjects s ON cs.subject_id = s.id JOIN time_slots ts ON cs.time_slot_id = ts.id WHERE cs.teacher_id = ? AND ts.day_of_week = ? AND cs.schedule_date = ? ORDER BY ts.start_time');
    $stmt->execute([$teacher_id, $weekday, $today]);
    $todays_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Profile';
$active_page = 'profile';

require_once 'includes/header.php';
?>

<!-- Statistics Cards Row -->
<div class="row">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $class_count; ?></div>
                <div class="stats-label">Active Classes</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Teaching</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $student_count; ?></div>
                <div class="stats-label">Total Students</div>
                <div class="stats-trend">
                    <i class="fas fa-users"></i>
                    <span>Enrolled</span>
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
                <div class="stats-number"><?php echo $materials_count; ?></div>
                <div class="stats-label">Course Materials</div>
                <div class="stats-trend">
                    <i class="fas fa-upload"></i>
                    <span>Created</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $attendance_rate; ?>%</div>
                <div class="stats-label">Attendance Rate</div>
                <div class="stats-trend">
                    <i class="fas fa-trending-up"></i>
                    <span>This Month</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="row">
    <!-- Profile Information -->
    <div class="col-lg-8 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-user"></i>
                        <h3>Profile Information</h3>
                    </div>
                    <div class="header-right">
                        <button class="btn-modern" onclick="editProfile()">
                            <i class="fas fa-edit"></i>
                            Edit Profile
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="profile-details">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="profile-icon me-3">
                                    <i class="fas fa-user-circle fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h5>
                                    <p class="text-muted mb-0">Professional Educator</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-stats text-end">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="h5 text-primary mb-1"><?php echo $class_count; ?></div>
                                        <small class="text-muted">Classes</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="h5 text-success mb-1"><?php echo $student_count; ?></div>
                                        <small class="text-muted">Students</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="h5 text-info mb-1"><?php echo $materials_count; ?></div>
                                        <small class="text-muted">Materials</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <strong>Email:</strong> <?php echo htmlspecialchars($teacher['email']); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <i class="fas fa-phone text-success me-2"></i>
                                <strong>Phone:</strong> <?php echo htmlspecialchars($teacher['phone'] ?? 'Not provided'); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="info-item">
                                <i class="fas fa-graduation-cap text-warning me-2"></i>
                                <strong>Role:</strong> Teacher
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <i class="fas fa-calendar-alt text-info me-2"></i>
                                <strong>Member Since:</strong> <?php echo date('M Y', strtotime($teacher['created_at'] ?? 'now')); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-bolt"></i>
                        <h3>Quick Actions</h3>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="quick-actions">
                    <a href="classes.php" class="action-btn" style="background: <?php echo $card_gradients[0]; ?>; color: white;">
                        <i class="fas fa-chalkboard"></i>
                        <span>Manage Classes</span>
                    </a>
                    <a href="attendance.php" class="action-btn" style="background: <?php echo $card_gradients[1]; ?>; color: white;">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Take Attendance</span>
                    </a>
                    <a href="courses.php" class="action-btn" style="background: <?php echo $card_gradients[2]; ?>; color: white;">
                        <i class="fas fa-book"></i>
                        <span>Course Materials</span>
                    </a>
                    <a href="grades.php" class="action-btn" style="background: <?php echo $card_gradients[3]; ?>; color: white;">
                        <i class="fas fa-chart-line"></i>
                        <span>Enter Grades</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Profile Summary Row -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-user-circle"></i>
                        <h3>Profile Summary</h3>
                    </div>
                    <div class="header-right">
                        <button class="btn-modern" onclick="editProfile()">
                            <i class="fas fa-edit"></i>
                            Edit Profile
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <div class="profile-summary">
                    <div class="profile-avatar">
                        <i class="fas fa-user-tie fa-3x text-primary"></i>
                    </div>
                    <div class="profile-info">
                        <h4><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h4>
                        <p class="profile-role">Professional Educator</p>
                        <div class="profile-details">
                            <div class="detail-item">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($teacher['email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-graduation-cap"></i>
                                <span><?php echo $class_count; ?> Classes • <?php echo $student_count; ?> Students</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Member since <?php echo date('M Y', strtotime($teacher['created_at'] ?? 'now')); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-gradient-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-user-edit me-2"></i>Edit Profile
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="profileForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_first_name" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="edit_first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($teacher['first_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_last_name" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="edit_last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($teacher['last_name']); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" 
                                       value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone" 
                                       value="<?php echo htmlspecialchars($teacher['phone'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h6 class="mb-3">Change Password (Optional)</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" onclick="saveProfile()">
                    <i class="fas fa-save me-2"></i>Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function editProfile() {
    const modal = new bootstrap.Modal(document.getElementById('editProfileModal'));
    modal.show();
}

function saveProfile() {
    // Get form data
    const formData = new FormData(document.getElementById('profileForm'));
    
    // Show loading state
    const saveBtn = document.querySelector('#editProfileModal .btn-primary');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    saveBtn.disabled = true;
    
    // Simulate API call (replace with actual API endpoint)
    setTimeout(() => {
        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Profile Updated!',
            text: 'Your profile has been successfully updated.',
            timer: 2000,
            showConfirmButton: false
        });
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('editProfileModal'));
        modal.hide();
        
        // Reset button
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
        
        // Reload page to show updated info
        setTimeout(() => {
            location.reload();
        }, 2000);
    }, 1500);
}

// Password strength indicator
document.getElementById('new_password')?.addEventListener('input', function() {
    const password = this.value;
    const strength = calculatePasswordStrength(password);
    updatePasswordStrengthIndicator(strength);
});

function calculatePasswordStrength(password) {
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    return strength;
}

function updatePasswordStrengthIndicator(strength) {
    const colors = ['#dc3545', '#ffc107', '#28a745'];
    const labels = ['Weak', 'Medium', 'Strong'];
    const color = colors[Math.min(Math.floor(strength / 2), 2)];
    const label = labels[Math.min(Math.floor(strength / 2), 2)];
    
    // Create or update strength indicator
    let indicator = document.getElementById('password-strength');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.className = 'mt-2';
        document.getElementById('new_password').parentNode.appendChild(indicator);
    }
    
    indicator.innerHTML = `
        <small class="text-${color === '#dc3545' ? 'danger' : color === '#ffc107' ? 'warning' : 'success'}">
            <i class="fas fa-shield-alt me-1"></i>${label}
        </small>
    `;
}
</script>

<style>
/* Profile Page Responsive Styles */

/* Profile Details */
.profile-details {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid rgba(0,0,0,0.05);
}

.profile-details .info-item {
    padding: 0.75rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    margin-bottom: 0.5rem;
}

.profile-details .info-item:hover {
    background: rgba(255,255,255,0.8);
    transform: translateX(5px);
}

.profile-icon {
    width: 60px;
    height: 60px;
    background: rgba(13, 110, 253, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Profile Summary */
.profile-summary {
    display: flex;
    align-items: center;
    gap: 2rem;
    padding: 1rem;
}

.profile-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid #2196f3;
}

.profile-info h4 {
    margin-bottom: 0.5rem;
    color: #2d3748;
}

.profile-role {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.profile-details .detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    color: #495057;
}

.profile-details .detail-item i {
    color: #6c757d;
    width: 16px;
}

/* Activities List */
.activities-list {
    max-height: 300px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    border-bottom: 1px solid #e9ecef;
}

.activity-item:hover {
    background: rgba(0,0,0,0.02);
    transform: translateX(5px);
}

.activity-icon {
    width: 40px;
    height: 40px;
    background: rgba(40, 167, 69, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.25rem;
}

.activity-time {
    font-size: 0.8rem;
    color: #6c757d;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .profile-summary {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    .profile-avatar {
        width: 60px;
        height: 60px;
    }
    
    .profile-stats {
        text-align: center !important;
        margin-top: 1rem;
    }
    
    .profile-details .info-item {
        margin-bottom: 1rem;
    }
    
    .activity-item {
        padding: 0.75rem;
    }
    
    .activity-icon {
        width: 35px;
        height: 35px;
    }
}

@media (max-width: 576px) {
    .profile-details {
        padding: 1rem;
    }
    
    .profile-summary {
        padding: 0.5rem;
    }
    
    .profile-avatar {
        width: 50px;
        height: 50px;
    }
    
    .profile-avatar i {
        font-size: 1.5rem !important;
    }
    
    .activity-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .activity-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
}

/* Modal Responsive */
@media (max-width: 768px) {
    .modal-dialog {
        margin: 1rem;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .modal-footer {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .modal-footer .btn {
        width: 100%;
    }
}

/* Form Responsive */
@media (max-width: 576px) {
    .form-label {
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }
    
    .form-control {
        padding: 0.5rem 0.75rem;
        font-size: 0.9rem;
    }
    
    .btn {
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
    }
}

/* Stats Cards Responsive */
@media (max-width: 1199px) {
    .col-xl-3 {
        width: 50%;
    }
}

@media (max-width: 767px) {
    .col-md-6 {
        width: 50%;
    }
}

@media (max-width: 575px) {
    .col-6 {
        width: 100%;
    }
}

/* Statistics Cards Mobile Optimization */
@media (max-width: 768px) {
    .stats-card {
        height: 120px;
        padding: 15px;
        margin-bottom: 1rem;
    }
    
    .stats-icon {
        width: 40px;
        height: 40px;
        font-size: 16px;
        margin-right: 12px;
    }
    
    .stats-number {
        font-size: 24px;
        margin-bottom: 4px;
    }
    
    .stats-label {
        font-size: 12px;
        margin-bottom: 4px;
    }
    
    .stats-trend {
        font-size: 10px;
    }
    
    .stats-trend i {
        font-size: 9px;
    }
}

@media (max-width: 576px) {
    .stats-card {
        height: 110px;
        padding: 12px;
    }
    
    .stats-icon {
        width: 35px;
        height: 35px;
        font-size: 14px;
        margin-right: 10px;
    }
    
    .stats-number {
        font-size: 20px;
        margin-bottom: 3px;
    }
    
    .stats-label {
        font-size: 11px;
        margin-bottom: 3px;
    }
    
    .stats-trend {
        font-size: 9px;
    }
    
    .stats-trend span {
        display: none;
    }
}

/* Content Cards Responsive */
@media (max-width: 768px) {
    .content-card {
        margin-bottom: 1rem;
    }
    
    .card-header-modern {
        padding: 1rem;
    }
    
    .card-body-modern {
        padding: 1rem;
    }
}

@media (max-width: 576px) {
    .card-header-modern {
        padding: 0.75rem;
    }
    
    .card-body-modern {
        padding: 0.75rem;
    }
    
    .header-content {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .header-left {
        text-align: center;
    }
    
    .header-right {
        display: flex;
        justify-content: center;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
