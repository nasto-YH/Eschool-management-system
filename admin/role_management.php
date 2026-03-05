<?php
$page_title = "Role Management";
require_once 'includes/header.php';

// Check if user has admin role
$is_admin = in_array('admin', $user_role_names);
if (!$is_admin) {
    echo '<div class="alert alert-danger">Access denied. Admin privileges required.</div>';
    require_once 'includes/footer.php';
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_role':
                $role_name = trim($_POST['role_name']);
                $role_description = trim($_POST['role_description']);
                $nav_links = isset($_POST['nav_links']) ? $_POST['nav_links'] : [];
                
                if (empty($role_name)) {
                    $error_message = "Role name is required.";
                } else {
                    $pdo->beginTransaction();
                    try {
                        $stmt = $pdo->prepare("INSERT INTO user_roles (name, description) VALUES (?, ?)");
                        if ($stmt->execute([$role_name, $role_description])) {
                            $role_id = $pdo->lastInsertId();
                            
                            // Insert navigation links for this role
                            if (!empty($nav_links)) {
                                $stmt = $pdo->prepare("INSERT INTO role_nav_links (role_id, nav_link) VALUES (?, ?)");
                                foreach ($nav_links as $nav_link) {
                                    $stmt->execute([$role_id, $nav_link]);
                                }
                            }
                            
                            $pdo->commit();
                            $success_message = "Role added successfully!";
                        } else {
                            throw new Exception("Error adding role.");
                        }
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = $e->getMessage();
                    }
                }
                break;
                
            case 'edit_role':
                $role_id = $_POST['role_id'];
                $role_name = trim($_POST['role_name']);
                $role_description = trim($_POST['role_description']);
                $nav_links = isset($_POST['nav_links']) ? $_POST['nav_links'] : [];
                
                if (empty($role_name)) {
                    $error_message = "Role name is required.";
                } else {
                    $pdo->beginTransaction();
                    try {
                        $stmt = $pdo->prepare("UPDATE user_roles SET name = ?, description = ? WHERE id = ?");
                        if ($stmt->execute([$role_name, $role_description, $role_id])) {
                            // Remove existing navigation links for this role
                            $stmt = $pdo->prepare("DELETE FROM role_nav_links WHERE role_id = ?");
                            $stmt->execute([$role_id]);
                            
                            // Insert new navigation links for this role
                            if (!empty($nav_links)) {
                                $stmt = $pdo->prepare("INSERT INTO role_nav_links (role_id, nav_link) VALUES (?, ?)");
                                foreach ($nav_links as $nav_link) {
                                    $stmt->execute([$role_id, $nav_link]);
                                }
                            }
                            
                            $pdo->commit();
                            $success_message = "Role updated successfully!";
                        } else {
                            throw new Exception("Error updating role.");
                        }
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error_message = $e->getMessage();
                    }
                }
                break;
                
            case 'delete_role':
                $role_id = $_POST['role_id'];
                
                // Check if role is assigned to any users (excluding system roles)
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM user_role_assignments ura 
    JOIN user_roles ur ON ura.role_id = ur.id 
    WHERE ura.role_id = ? AND ur.name NOT IN ('super_admin', 'student', 'teacher')
");
$stmt->execute([$role_id]);
$user_count = $stmt->fetchColumn();
                
                if ($user_count > 0) {
                    $error_message = "Cannot delete role. It is assigned to $user_count user(s).";
                } else {
                    $stmt = $pdo->prepare("DELETE FROM user_roles WHERE id = ?");
                    if ($stmt->execute([$role_id])) {
                        $success_message = "Role deleted successfully!";
                    } else {
                        $error_message = "Error deleting role.";
                    }
                }
                break;
                
            case 'assign_role':
                $user_id = $_POST['user_id'];
                $role_id = $_POST['role_id'];
                
                // Check if assignment already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_role_assignments WHERE user_id = ? AND role_id = ?");
                $stmt->execute([$user_id, $role_id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "User already has this role.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                    if ($stmt->execute([$user_id, $role_id])) {
                        $success_message = "Role assigned successfully!";
                    } else {
                        $error_message = "Error assigning role.";
                    }
                }
                break;
                
            case 'remove_role':
                $user_id = $_POST['user_id'];
                $role_id = $_POST['role_id'];
                
                $stmt = $pdo->prepare("DELETE FROM user_role_assignments WHERE user_id = ? AND role_id = ?");
                if ($stmt->execute([$user_id, $role_id])) {
                    $success_message = "Role removed successfully!";
                } else {
                    $error_message = "Error removing role.";
                }
                break;
        }
    }
}

// Get all roles (excluding system roles)
$stmt = $pdo->query("SELECT * FROM user_roles WHERE name NOT IN ('super_admin', 'student', 'teacher') ORDER BY name");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all users with their roles (excluding system roles and users with only system roles)
$stmt = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, u.email, 
           GROUP_CONCAT(CASE WHEN ur.name NOT IN ('super_admin', 'student', 'teacher') THEN ur.name END SEPARATOR ', ') as roles
    FROM users u
    LEFT JOIN user_role_assignments ura ON u.id = ura.user_id
    LEFT JOIN user_roles ur ON ura.role_id = ur.id
    GROUP BY u.id
    HAVING GROUP_CONCAT(CASE WHEN ur.name NOT IN ('super_admin', 'student', 'teacher') THEN ur.name END) IS NOT NULL 
       AND GROUP_CONCAT(CASE WHEN ur.name NOT IN ('super_admin', 'student', 'teacher') THEN ur.name END) != ''
    ORDER BY u.first_name, u.last_name
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all available nav links for role assignment
$stmt = $pdo->query("SELECT DISTINCT nav_link FROM role_nav_links ORDER BY nav_link");
$available_nav_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '<?php echo htmlspecialchars($success_message); ?>',
                    confirmButtonColor: 'var(--primary-color)'
                });
            } else {
                alert('<?php echo htmlspecialchars($success_message); ?>');
            }
        });
    </script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: '<?php echo htmlspecialchars($error_message); ?>',
                    confirmButtonColor: 'var(--primary-color)'
                });
            } else {
                alert('<?php echo htmlspecialchars($error_message); ?>');
            }
        });
    </script>
<?php endif; ?>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-users-cog me-2 text-primary"></i>Role Management
            </h4>
            <button class="btn btn-primary btn-lg-md" data-bs-toggle="modal" data-bs-target="#addRoleModal">
                <i class="fas fa-plus me-2"></i>
                <span class="d-none d-sm-inline">Add New Role</span>
                <span class="d-sm-none">Add Role</span>
            </button>
        </div>
    </div>
    
    <!-- Enhanced Responsive Roles Section -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-user-tag me-2"></i>User Roles</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                    <?php foreach ($roles as $role): ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="card role-card h-100 shadow-sm">
                                <div class="card-body p-3 p-md-4">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h6 class="card-title mb-0 fw-bold text-primary"><?php echo htmlspecialchars($role['name']); ?></h6>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-primary btn-sm" 
                                                    onclick="editRole(<?php echo $role['id']; ?>, '<?php echo htmlspecialchars($role['name']); ?>', '<?php echo htmlspecialchars($role['description']); ?>')"
                                                    title="Edit Role">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm" 
                                                    onclick="deleteRole(<?php echo $role['id']; ?>, '<?php echo htmlspecialchars($role['name']); ?>')"
                                                    title="Delete Role">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <p class="card-text small text-muted mb-3">
                                        <?php echo htmlspecialchars($role['description'] ?: 'No description'); ?>
                                    </p>
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="fas fa-users me-2 text-muted"></i>
                                        <small class="text-muted">
                                            <?php 
                                            $stmt = $pdo->prepare("
                                                SELECT COUNT(*) 
                                                FROM user_role_assignments ura 
                                                JOIN user_roles ur ON ura.role_id = ur.id 
                                                WHERE ura.role_id = ? AND ur.name NOT IN ('super_admin', 'student', 'teacher')
                                            ");
                                            $stmt->execute([$role['id']]);
                                            echo $stmt->fetchColumn();
                                            ?> users
                                        </small>
                                    </div>
                                    <?php
                                    // Get role's navigation links
                                    $stmt = $pdo->prepare("SELECT nav_link FROM role_nav_links WHERE role_id = ? ORDER BY nav_link");
                                    $stmt->execute([$role['id']]);
                                    $role_nav_links = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                    if (!empty($role_nav_links)):
                                    ?>
                                    <div class="mt-3">
                                        <small class="text-muted d-block mb-2 fw-bold">
                                            <i class="fas fa-link me-1"></i>Access to:
                                        </small>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($role_nav_links as $nav_link): ?>
                                                <span class="badge bg-light text-dark nav-link-item"><?php echo htmlspecialchars($nav_link); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Responsive Users and Role Assignments Section -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4">
                <h5 class="mb-0 fw-bold"><i class="fas fa-user-friends me-2"></i>User Role Assignments</h5>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="px-3">User</th>
                                <th class="px-3 d-none d-md-table-cell">Email</th>
                                <th class="px-3">Current Roles</th>
                                <th class="px-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex flex-column">
                                            <strong class="text-primary"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                            <small class="text-muted d-md-none">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td class="px-3 d-none d-md-table-cell"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="px-3">
                                        <?php if ($user['roles']): ?>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach (explode(', ', $user['roles']) as $role): ?>
                                                    <span class="badge bg-primary user-role-badge"><?php echo htmlspecialchars($role); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">No roles assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button class="btn btn-primary btn-sm" 
                                                    onclick="assignRole(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')"
                                                    title="Assign Role">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                            <?php if ($user['roles']): ?>
                                                <button class="btn btn-danger btn-sm" 
                                                        onclick="removeRole(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')"
                                                        title="Remove Role">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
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

<!-- Add Role Modal -->
<div class="modal fade" id="addRoleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Add New Role</span>
                    <span class="d-sm-none">Add Role</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_role">
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="role_name" class="form-label fw-bold">Role Name</label>
                            <input type="text" class="form-control" id="role_name" name="role_name" required 
                                   placeholder="Enter role name">
                        </div>
                        <div class="col-12">
                            <label for="role_description" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="role_description" name="role_description" rows="3" 
                                      placeholder="Enter role description"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Navigation Links Access</label>
                            <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <?php foreach ($available_nav_links as $nav_link): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="nav_links[]" value="<?php echo htmlspecialchars($nav_link); ?>" id="nav_<?php echo htmlspecialchars($nav_link); ?>">
                                        <label class="form-check-label" for="nav_<?php echo htmlspecialchars($nav_link); ?>">
                                            <?php echo htmlspecialchars($nav_link); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Select which pages this role can access</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg-md">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Add Role</span>
                        <span class="d-sm-none">Save</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Role Modal -->
<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-edit me-2"></i>
                    <span class="d-none d-sm-inline">Edit Role</span>
                    <span class="d-sm-none">Edit</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_role">
                <input type="hidden" name="role_id" id="edit_role_id">
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="edit_role_name" class="form-label fw-bold">Role Name</label>
                            <input type="text" class="form-control" id="edit_role_name" name="role_name" required 
                                   placeholder="Enter role name">
                        </div>
                        <div class="col-12">
                            <label for="edit_role_description" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="edit_role_description" name="role_description" rows="3" 
                                      placeholder="Enter role description"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Navigation Links Access</label>
                            <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <?php foreach ($available_nav_links as $nav_link): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="nav_links[]" value="<?php echo htmlspecialchars($nav_link); ?>" id="edit_nav_<?php echo htmlspecialchars($nav_link); ?>">
                                        <label class="form-check-label" for="edit_nav_<?php echo htmlspecialchars($nav_link); ?>">
                                            <?php echo htmlspecialchars($nav_link); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Select which pages this role can access</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg-md">
                        <i class="fas fa-save me-2"></i>
                        <span class="d-none d-sm-inline">Update Role</span>
                        <span class="d-sm-none">Update</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Role Modal -->
<div class="modal fade" id="assignRoleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus me-2"></i>
                    <span class="d-none d-sm-inline">Assign Role</span>
                    <span class="d-sm-none">Assign</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="assign_role">
                <input type="hidden" name="user_id" id="assign_user_id">
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <p class="mb-3 fw-bold">Assign role to: <span class="text-primary" id="assign_user_name"></span></p>
                        </div>
                        <div class="col-12">
                            <label for="assign_role_id" class="form-label fw-bold">Select Role</label>
                            <select class="form-control" id="assign_role_id" name="role_id" required>
                                <option value="">Choose a role...</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg-md">
                        <i class="fas fa-check me-2"></i>
                        <span class="d-none d-sm-inline">Assign Role</span>
                        <span class="d-sm-none">Assign</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Remove Role Modal -->
<div class="modal fade" id="removeRoleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-minus me-2"></i>
                    <span class="d-none d-sm-inline">Remove Role</span>
                    <span class="d-sm-none">Remove</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="remove_role">
                <input type="hidden" name="user_id" id="remove_user_id">
                <input type="hidden" name="role_id" id="remove_role_id">
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <p class="mb-3 fw-bold">Remove role from: <span class="text-primary" id="remove_user_name"></span></p>
                        </div>
                        <div class="col-12">
                            <label for="remove_role_select" class="form-label fw-bold">Select Role to Remove</label>
                            <select class="form-control" id="remove_role_select" required>
                                <option value="">Choose a role...</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-3 p-md-4">
                    <button type="button" class="btn btn-secondary btn-lg-md" data-bs-dismiss="modal">
                        <i class="fas fa-times-circle me-2"></i>
                        <span class="d-none d-sm-inline">Cancel</span>
                        <span class="d-sm-none">Close</span>
                    </button>
                    <button type="submit" class="btn btn-danger btn-lg-md">
                        <i class="fas fa-trash me-2"></i>
                        <span class="d-none d-sm-inline">Remove Role</span>
                        <span class="d-sm-none">Remove</span>
                    </button>
                </div>
            </form>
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
    
    /* Enhanced responsive styles for role management */
    .table th {
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #dee2e6;
        white-space: nowrap;
    }
    
    .table td {
        vertical-align: middle;
        border-bottom: 1px solid #dee2e6;
    }
    
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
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
        
        /* Show mobile-friendly content */
        .d-md-none {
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
    
    /* Form controls */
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
    
    /* Modal enhancements */
    .modal-content {
        border-radius: 0.75rem;
        border: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        border-bottom: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    .modal-footer {
        border-top: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }
    
    /* Role card specific styles */
    .role-card {
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.125);
    }
    
    .role-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    .user-role-badge {
        font-size: 0.75rem;
        margin: 0.1rem;
    }
    
    .nav-link-item {
        padding: 0.25rem 0.5rem;
        margin: 0.1rem;
        border-radius: var(--border-radius-sm);
        background-color: var(--background-light);
        font-size: 0.8rem;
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
            font-size: 0.875rem;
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
    
    /* Role cards responsive grid */
    @media (max-width: 767.98px) {
        .col-12.col-sm-6.col-lg-4 {
            margin-bottom: 1rem;
        }
        
        .role-card .card-body {
            padding: 1rem !important;
        }
    }
    
    @media (max-width: 575.98px) {
        .role-card .card-body {
            padding: 0.75rem !important;
        }
        
        .role-card h6 {
            font-size: 1rem;
        }
        
        .role-card p {
            font-size: 0.85rem;
        }
    }
</style>

<script>
function editRole(roleId, roleName, roleDescription) {
    document.getElementById('edit_role_id').value = roleId;
    document.getElementById('edit_role_name').value = roleName;
    document.getElementById('edit_role_description').value = roleDescription;
    
    // Get role's current navigation links
    fetch(`get_role_nav_links.php?role_id=${roleId}`)
        .then(response => response.json())
        .then(data => {
            // Reset all checkboxes
            const checkboxes = document.querySelectorAll('#editRoleModal input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            
            // Check the boxes for current navigation links
            data.nav_links.forEach(nav_link => {
                const checkbox = document.getElementById(`edit_nav_${nav_link}`);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
            
            new bootstrap.Modal(document.getElementById('editRoleModal')).show();
        });
}

function deleteRole(roleId, roleName) {
    Swal.fire({
        title: 'Delete Role?',
        text: `Are you sure you want to delete the role "${roleName}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_role">
                <input type="hidden" name="role_id" value="${roleId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function assignRole(userId, userName) {
    document.getElementById('assign_user_id').value = userId;
    document.getElementById('assign_user_name').textContent = userName;
    new bootstrap.Modal(document.getElementById('assignRoleModal')).show();
}

function removeRole(userId, userName) {
    document.getElementById('remove_user_id').value = userId;
    document.getElementById('remove_user_name').textContent = userName;
    
    // Get user's current roles
    fetch(`get_user_roles.php?user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('remove_role_select');
            select.innerHTML = '<option value="">Choose a role...</option>';
            data.roles.forEach(role => {
                const option = document.createElement('option');
                option.value = role.id;
                option.textContent = role.name;
                select.appendChild(option);
            });
            
            // Update hidden input when selection changes
            select.addEventListener('change', function() {
                document.getElementById('remove_role_id').value = this.value;
            });
            
            new bootstrap.Modal(document.getElementById('removeRoleModal')).show();
        });
}
</script>

<?php require_once 'includes/footer.php'; ?>

