<?php
// Handle user deletion (must be at the very top, before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    require_once '../config/database.php';
    $delete_user_id = intval($_POST['delete_user_id']);
    $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ?");
    $stmt->execute([$delete_user_id]);
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$delete_user_id]);
    header('Location: role_management.php');
    exit;
}

// Handle user update (edit)
$edit_user = null;
$all_roles = [];
$user_role_ids = [];
if (isset($_GET['edit_user'])) {
    require_once '../config/database.php';
    $edit_user_id = intval($_GET['edit_user']);
    // Fetch user info
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$edit_user_id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
    // Fetch all roles
    $all_roles = [];
    $stmt2 = $pdo->prepare("SELECT id, name FROM user_roles ORDER BY name");
    $stmt2->execute();
    $all_roles = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    // Fetch user's current roles
    $stmt = $pdo->prepare("SELECT role_id FROM user_role_assignments WHERE user_id = ?");
    $stmt->execute([$edit_user_id]);
    $user_role_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
        $new_username = trim($_POST['edit_username']);
        $new_roles = isset($_POST['edit_roles']) ? $_POST['edit_roles'] : [];
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$new_username, $edit_user_id]);
        $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ?");
        $stmt->execute([$edit_user_id]);
        foreach ($new_roles as $role_id) {
            $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
            $stmt->execute([$edit_user_id, $role_id]);
        }
        header('Location: role_management.php');
        exit;
    }
}

require_once 'includes/header.php';

// Helper: Get all roles
function getAllRoles($pdo) {
    $stmt = $pdo->prepare("SELECT id, name FROM user_roles ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Helper: Get all admin nav links
function getAdminNavLinks() {
    return [
        'index.php' => 'Dashboard',
        'academic_sessions.php' => 'Academic Sessions',
        'classes.php' => 'Classes',
        'salles.php' => 'Salles',
        'subjects.php' => 'Subjects',
        'teachers.php' => 'Teachers',
        'students.php' => 'Students',
        'schedules.php' => 'Schedules',
        'exams.php' => 'Exams',
        'grades.php' => 'Grades',
        'attendance.php' => 'Attendance',
        'payments.php' => 'Payments',
        'events.php' => 'Events',
        'tickets.php' => 'Tickets',
        'settings.php' => 'Settings',
        'profile.php' => 'Profile',
    ];
}

// Handle role creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_role'])) {
    $role_name = trim($_POST['role_name']);
    if ($role_name !== '') {
        $stmt = $pdo->prepare("INSERT INTO user_roles (name) VALUES (?)");
        $stmt->execute([$role_name]);
        $success_message = "Role created successfully.";
    } else {
        $error_message = "Role name cannot be empty.";
    }
}

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role_id = $_POST['role_id'];
    if ($username && $email && $password && $role_id) {
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error_message = "Username or email already exists.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $password_hash]);
            $user_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $role_id]);
            $success_message = "User created and assigned to role.";
        }
    } else {
        $error_message = "All fields are required for user creation.";
    }
}

// Handle nav link assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_nav_links'])) {
    $role_id = $_POST['assign_role_id'];
    $nav_links = isset($_POST['nav_links']) ? $_POST['nav_links'] : [];
    // Remove old assignments
    $stmt = $pdo->prepare("DELETE FROM role_nav_links WHERE role_id = ?");
    $stmt->execute([$role_id]);
    // Insert new assignments
    foreach ($nav_links as $link) {
        $stmt = $pdo->prepare("INSERT INTO role_nav_links (role_id, nav_link) VALUES (?, ?)");
        $stmt->execute([$role_id, $link]);
    }
    $success_message = "Navigation links assigned to role.";
}

// Fetch for forms
$roles = getAllRoles($pdo);
$admin_nav_links = getAdminNavLinks();

// For nav link assignment form: get current links for selected role
$selected_role_id = isset($_POST['assign_role_id']) ? $_POST['assign_role_id'] : ($roles[0]['id'] ?? null);
$current_links = [];
if ($selected_role_id) {
    $stmt = $pdo->prepare("SELECT nav_link FROM role_nav_links WHERE role_id = ?");
    $stmt->execute([$selected_role_id]);
    $current_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Fetch all users who do NOT have any system roles
$system_roles = ['super_admin', 'admin', 'teacher', 'student', 'parent'];
$placeholders = str_repeat('?,', count($system_roles) - 1) . '?';
$users_stmt = $pdo->prepare("
    SELECT u.id, u.username, u.created_at, GROUP_CONCAT(ur.name SEPARATOR ', ') as roles
    FROM users u
    LEFT JOIN user_role_assignments ura ON u.id = ura.user_id
    LEFT JOIN user_roles ur ON ura.role_id = ur.id
    GROUP BY u.id
    HAVING COUNT(CASE WHEN ur.name IN ($placeholders) THEN 1 END) = 0
    ORDER BY u.created_at DESC
");
$users_stmt->execute($system_roles);
$all_users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container py-4">
    <h2 class="mb-4">Role Management</h2>
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"> <?= htmlspecialchars($success_message) ?> </div>
    <?php endif; ?>
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"> <?= htmlspecialchars($error_message) ?> </div>
    <?php endif; ?>
    <?php if (isset($edit_user)): ?>
    <div class="card mb-4 border-primary shadow" style="max-width: 500px; margin: 0 auto;">
        <div class="card-header bg-primary text-white d-flex align-items-center">
            <i class="fas fa-user-edit me-2"></i>
            <span>Edit User: <?= htmlspecialchars($edit_user['username']) ?></span>
        </div>
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user me-1"></i> Username</label>
                    <input type="text" name="edit_username" class="form-control" value="<?= htmlspecialchars($edit_user['username']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user-tag me-1"></i> Roles</label>
                    <select name="edit_roles[]" class="form-select" multiple required>
                        <?php foreach ($all_roles as $role): ?>
                            <option value="<?= $role['id'] ?>" <?= in_array($role['id'], $user_role_ids) ? 'selected' : '' ?>><?= htmlspecialchars($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Hold Ctrl (Windows) or Cmd (Mac) to select multiple roles.</small>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="submit" name="update_user" class="btn btn-success px-4">
                        <i class="fas fa-save me-1"></i> Update User
                    </button>
                    <a href="role_management.php" class="btn btn-outline-secondary px-4">
                        <i class="fas fa-times me-1"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">Create Role</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Role Name</label>
                            <input type="text" name="role_name" class="form-control" required>
                        </div>
                        <button type="submit" name="create_role" class="btn btn-primary">Create Role</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">Create User & Assign Role</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="role_id" class="form-select" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= $role['id'] ?>"><?= htmlspecialchars($role['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="create_user" class="btn btn-primary">Create User</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">Assign Navigation Links to Role</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select name="assign_role_id" class="form-select" onchange="this.form.submit()">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= $role['id'] ?>" <?= $selected_role_id == $role['id'] ? 'selected' : '' ?>><?= htmlspecialchars($role['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Navigation Links</label>
                            <div class="form-check">
                                <?php foreach ($admin_nav_links as $file => $label): ?>
                                    <div>
                                        <input class="form-check-input" type="checkbox" name="nav_links[]" value="<?= $file ?>" id="nav_<?= $file ?>" <?= in_array($file, $current_links) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="nav_<?= $file ?>"> <?= htmlspecialchars($label) ?> </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="submit" name="assign_nav_links" class="btn btn-primary">Save Links</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="card mt-4">
        <div class="card-header">Custom User Accounts</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-light">
                        <tr>
                            <th><i class="fas fa-user"></i> Username</th>
                            <th><i class="fas fa-user-tag"></i> Roles</th>
                            <th><i class="fas fa-calendar-plus"></i> Created At</th>
                            <th><i class="fas fa-cogs"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['roles']) ?></td>
                            <td><?= htmlspecialchars($user['created_at']) ?></td>
                            <td>
                                <a href="role_management.php?edit_user=<?= $user['id'] ?>" class="btn btn-sm btn-warning me-1" data-bs-toggle="tooltip" title="Edit User">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="post" action="" style="display:inline-block" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                    <input type="hidden" name="delete_user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="delete_user" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete User">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
        new bootstrap.Tooltip(tooltipTriggerEl);
    });
</script>
<?php require_once 'includes/footer.php'; ?>

