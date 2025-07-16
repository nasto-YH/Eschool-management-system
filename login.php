<?php
session_start();
require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    switch ($role) {
        case 'super_admin':
        case 'admin':
            header('Location: admin/');
            break;
        case 'teacher':
            header('Location: teacher/');
            break;
        case 'student':
            header('Location: student/');
            break;
        case 'parent':
            header('Location: student/'); // Parents access student portal
            break;
        default:
            header('Location: index.php');
    }
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    
    // Validate input
    if (empty($username) || empty($password) || empty($role)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $db = getDB();
            
            // Get user with role
            $sql = "SELECT u.*, ur.name as role_name 
                    FROM users u 
                    JOIN user_role_assignments ura ON u.id = ura.user_id 
                    JOIN user_roles ur ON ura.role_id = ur.id 
                    WHERE u.username = ? AND ur.name = ? AND u.is_active = 1";
            
            $user = $db->fetch($sql, [$username, $role]);
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role_name'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                // Update last login
                $db->query("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?", [$user['id']]);
                
                // Redirect based on role
                switch ($user['role_name']) {
                    case 'super_admin':
                    case 'admin':
                        header('Location: admin/');
                        break;
                    case 'teacher':
                        header('Location: teacher/');
                        break;
                    case 'student':
                        header('Location: student/');
                        break;
                    case 'parent':
                        header('Location: student/'); // Parents access student portal
                        break;
                    default:
                        header('Location: index.php');
                }
                exit();
            } else {
                $error = 'Invalid username, password, or role.';
            }
        } catch (Exception $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}

// Get platform settings
$db = getDB();
$settings = $db->fetch("SELECT * FROM platform_settings LIMIT 1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Scratch E-School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $settings['primary_color'] ?? '#007bff'; ?>;
            --secondary-color: <?php echo $settings['secondary_color'] ?? '#6c757d'; ?>;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .login-form {
            padding: 40px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .role-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        
        .role-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .role-card.selected {
            border-color: var(--primary-color);
            background-color: rgba(0, 123, 255, 0.1);
        }
        
        .role-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .back-link {
            color: white;
            text-decoration: none;
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 1.2rem;
        }
        
        .back-link:hover {
            color: rgba(255,255,255,0.8);
        }
        
        .demo-credentials {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .demo-credentials h6 {
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .demo-item {
            margin-bottom: 10px;
            font-size: 0.9rem;
        }
        
        .demo-item strong {
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
    
    <div class="login-container">
        <div class="row g-0">
            <div class="col-lg-6">
                <div class="login-header">
                    <h2 class="mb-3">
                        <?php if ($settings['logo_url']): ?>
                            <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" alt="Logo" height="50" class="me-2">
                        <?php endif; ?>
                        Scratch E-School
                    </h2>
                    <p class="mb-0">Welcome back! Please sign in to your account.</p>
                </div>
                
                <div class="login-form">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="loginForm">
                        <div class="mb-4">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Select Role</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="role-card" data-role="student">
                                        <i class="fas fa-user-graduate role-icon"></i>
                                        <h6>Student</h6>
                                        <small class="text-muted">Access courses, grades, and schedule</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="role-card" data-role="teacher">
                                        <i class="fas fa-chalkboard-teacher role-icon"></i>
                                        <h6>Teacher</h6>
                                        <small class="text-muted">Manage classes and grades</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="role-card" data-role="parent">
                                        <i class="fas fa-users role-icon"></i>
                                        <h6>Parent</h6>
                                        <small class="text-muted">Monitor child's progress</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="role-card" data-role="super_admin">
                                        <i class="fas fa-user-shield role-icon"></i>
                                        <h6>Admin</h6>
                                        <small class="text-muted">System administration</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="role" id="selectedRole" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-login">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Sign In
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-4">
                        <p class="text-muted mb-0">
                            Don't have an account? 
                            <a href="#" class="text-decoration-none">Contact your administrator</a>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6 d-none d-lg-block">
                <div class="p-5 h-100 d-flex flex-column justify-content-center" 
                     style="background: linear-gradient(135deg, rgba(0,123,255,0.1), rgba(108,117,125,0.1));">
                    <div class="text-center">
                        <i class="fas fa-graduation-cap" style="font-size: 4rem; color: var(--primary-color); margin-bottom: 2rem;"></i>
                        <h3 class="mb-4">Welcome to Digital Learning</h3>
                        <p class="lead text-muted mb-4">
                            Experience the future of education with our comprehensive e-learning platform.
                        </p>
                        
                        <div class="demo-credentials">
                            <h6><i class="fas fa-info-circle me-2"></i>Demo Credentials</h6>
                            <div class="demo-item">
                                <strong>Student:</strong> student / password123
                            </div>
                            <div class="demo-item">
                                <strong>Teacher:</strong> teacher / password123
                            </div>
                            <div class="demo-item">
                                <strong>Admin:</strong> admin / password123
                            </div>
                            <div class="demo-item">
                                <strong>Parent:</strong> parent / password123
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Role selection
        document.querySelectorAll('.role-card').forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
                
                // Add selected class to clicked card
                this.classList.add('selected');
                
                // Set the hidden input value
                document.getElementById('selectedRole').value = this.dataset.role;
            });
        });
        
        // Password toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const selectedRole = document.getElementById('selectedRole').value;
            
            if (!selectedRole) {
                e.preventDefault();
                alert('Please select a role.');
                return false;
            }
        });
        
        // Auto-select role if provided in URL
        const urlParams = new URLSearchParams(window.location.search);
        const role = urlParams.get('role');
        if (role) {
            const roleCard = document.querySelector(`[data-role="${role}"]`);
            if (roleCard) {
                roleCard.click();
            }
        }
    </script>
</body>
</html>
