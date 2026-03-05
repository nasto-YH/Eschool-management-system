<?php
require_once '../config/database.php';

// Check if super admin already exists
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM user_role_assignments ura 
    JOIN user_roles ur ON ura.role_id = ur.id 
    WHERE ur.name = 'super_admin'
");
$stmt->execute();
$admin_count = $stmt->fetch()['count'];

if ($admin_count > 0) {
    die("Super admin already exists. This setup script can only be run once.");
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
        $error_message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error_message = "Username or email already exists.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Create user account
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $password_hash, $first_name, $last_name]);
                $user_id = $pdo->lastInsertId();
                
                // Assign super admin role
                $stmt = $pdo->prepare("SELECT id FROM user_roles WHERE name = 'super_admin'");
                $stmt->execute();
                $role_id = $stmt->fetch()['id'];
                
                $stmt = $pdo->prepare("INSERT INTO user_role_assignments (user_id, role_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $role_id]);
                
                $pdo->commit();
                $success_message = "Super admin account created successfully! You can now login with your credentials.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error_message = "Error creating super admin: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Super Admin - Scratch E-School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Mobile-First Responsive Design */
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 1rem 0;
        }
        
        .setup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
            max-width: 100%;
        }
        
        .setup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            text-align: center;
        }
        
        .setup-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .setup-header p {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Enhanced Form Styling */
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .form-text {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        /* Enhanced Button Styling */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        /* Enhanced Alert Styling */
        .alert {
            border: none;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .alert i {
            margin-right: 0.5rem;
        }
        
        /* Enhanced Info Text */
        .info-text {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 1.5rem;
            text-align: center;
        }
        
        .info-text small {
            color: #6c757d;
            font-size: 0.85rem;
            line-height: 1.4;
        }
        
        .info-text i {
            color: #667eea;
            margin-right: 0.5rem;
        }
        
        /* Responsive Typography */
        @media (max-width: 767.98px) {
            .setup-header {
                padding: 1rem;
            }
            
            .setup-header h2 {
                font-size: 1.25rem;
            }
            
            .setup-header p {
                font-size: 0.8rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .form-control {
                padding: 0.625rem;
                font-size: 0.9rem;
            }
            
            .btn-primary {
                padding: 0.625rem 1.25rem;
                font-size: 0.9rem;
            }
        }
        
        /* Enhanced Container Responsiveness */
        @media (max-width: 575.98px) {
            .container {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }
            
            .setup-card {
                border-radius: 10px;
            }
            
            .setup-header {
                border-radius: 10px 10px 0 0;
            }
        }
        
        /* Enhanced Form Layout */
        .form-row {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        @media (min-width: 768px) {
            .form-row {
                flex-direction: row;
            }
            
            .form-row .mb-3 {
                flex: 1;
                margin-bottom: 0 !important;
            }
        }
        
        /* Enhanced Success State */
        .success-actions {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .success-actions .btn {
            padding: 0.75rem 2rem;
            font-size: 1rem;
        }
        
        @media (max-width: 767.98px) {
            .success-actions .btn {
                padding: 0.625rem 1.5rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
                <div class="setup-card">
                    <div class="setup-header">
                        <h2>
                            <i class="fas fa-user-shield me-2"></i>
                            <span class="d-none d-sm-inline">Setup Super Admin</span>
                            <span class="d-sm-none">Setup Admin</span>
                        </h2>
                        <p class="mb-0">
                            <span class="d-none d-sm-inline">Create the first super administrator account</span>
                            <span class="d-sm-none">Create first admin account</span>
                        </p>
                    </div>
                    
                    <div class="card-body">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success_message); ?>
                            </div>
                            <div class="success-actions">
                                <a href="../login.php" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    <span class="d-none d-sm-inline">Go to Login</span>
                                    <span class="d-sm-none">Login</span>
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if ($error_message): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error_message); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="form-row">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">
                                            <i class="fas fa-user me-1"></i>Username
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               placeholder="Enter username" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>Email
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="Enter email address" required>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">
                                            <i class="fas fa-id-card me-1"></i>First Name
                                        </label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               placeholder="Enter first name" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="last_name" class="form-label">
                                            <i class="fas fa-id-card me-1"></i>Last Name
                                        </label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" 
                                               placeholder="Enter last name" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-lock me-1"></i>Password
                                    </label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Enter password" required>
                                    <small class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Minimum 6 characters
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock me-1"></i>Confirm Password
                                    </label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirm your password" required>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-2"></i>
                                        <span class="d-none d-sm-inline">Create Super Admin</span>
                                        <span class="d-sm-none">Create Admin</span>
                                    </button>
                                </div>
                            </form>
                            
                            <div class="info-text">
                                <small>
                                    <i class="fas fa-shield-alt me-1"></i>
                                    <span class="d-none d-sm-inline">This script can only be run once. After creating the super admin, delete this file for security.</span>
                                    <span class="d-sm-none">Run once only. Delete file after setup for security.</span>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 