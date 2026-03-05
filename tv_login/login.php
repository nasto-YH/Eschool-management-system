<?php
/**
 * TV QR Code Login - Teacher Login Page
 * Handles teacher login and automatically links tokens when accessed with a token parameter
 */

require_once '../config/database.php';

session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // If there's a token in the URL, try to link it
    if (isset($_GET['token']) && !empty($_GET['token'])) {
        $token = trim($_GET['token']);
        
        try {
            $db = getDB();
            
            // Verify user is a teacher
            $userSql = "SELECT u.*, ur.name as role_name 
                        FROM users u 
                        JOIN user_role_assignments ura ON u.id = ura.user_id 
                        JOIN user_roles ur ON ura.role_id = ur.id 
                        WHERE u.id = ? AND u.is_active = 1";
            $userStmt = $db->getConnection()->prepare($userSql);
            $userStmt->execute([$_SESSION['user_id']]);
            $user = $userStmt->fetch();
            
            if ($user && $user['role_name'] === 'teacher') {
                // Check if token is valid and waiting
                $tokenSql = "SELECT * FROM tv_tokens WHERE token = ? AND status = 'waiting'";
                $tokenStmt = $db->getConnection()->prepare($tokenSql);
                $tokenStmt->execute([$token]);
                $tokenData = $tokenStmt->fetch();
                
                if ($tokenData && strtotime($tokenData['expires_at']) > time()) {
                    // Generate a new token for API use (24 hours)
                    $newToken = bin2hex(random_bytes(16));
                    $newExpiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

                    // Insert the new API token as a linked token for this teacher
                    $newTokenSql = "INSERT INTO tv_tokens (token, status, expires_at, user_id) VALUES (?, 'linked', ?, ?)";
                    $newTokenStmt = $db->getConnection()->prepare($newTokenSql);
                    $newTokenStmt->execute([$newToken, $newExpiresAt, $_SESSION['user_id']]);

                    // Mark the QR token as used and attach the generated API token for TV polling
                    $updateSql = "UPDATE tv_tokens SET status = 'expired', user_id = ?, linked_api_token = ? WHERE token = ?";
                    $updateStmt = $db->getConnection()->prepare($updateSql);
                    $updateStmt->execute([$_SESSION['user_id'], $newToken, $token]);

                    // Store the new token in session for display
                    $_SESSION['api_token'] = $newToken;

                    $success_message = "Your account has been linked successfully! You may now return to the TV.";
                } else {
                    $error_message = "Invalid or expired QR token.";
                }
            } else {
                $error_message = "Only teachers can link tokens.";
            }
        } catch (Exception $e) {
            $error_message = "Error linking token: " . $e->getMessage();
        }
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = trim($_POST['token'] ?? '');
    
    if (empty($email) || empty($password)) {
        $error_message = "Email and password are required.";
    } else {
        try {
            $db = getDB();
            
            // Get user with role information
            $sql = "SELECT u.*, ur.name as role_name 
                    FROM users u 
                    JOIN user_role_assignments ura ON u.id = ura.user_id 
                    JOIN user_roles ur ON ura.role_id = ur.id 
                    WHERE u.email = ? AND u.is_active = 1";
            $stmt = $db->getConnection()->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if user is a teacher
                if ($user['role_name'] === 'teacher') {
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['role'] = $user['role_name'];
                    
                    // If there's a token, try to link it and generate new token
                    if (!empty($token)) {
                        $tokenSql = "SELECT * FROM tv_tokens WHERE token = ? AND status = 'waiting'";
                        $tokenStmt = $db->getConnection()->prepare($tokenSql);
                        $tokenStmt->execute([$token]);
                        $tokenData = $tokenStmt->fetch();
                        
                        if ($tokenData && strtotime($tokenData['expires_at']) > time()) {
                            // Generate a new token for API use (24 hours)
                            $newToken = bin2hex(random_bytes(16));
                            $newExpiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

                            // Insert the new API token as a linked token for this teacher
                            $newTokenSql = "INSERT INTO tv_tokens (token, status, expires_at, user_id) VALUES (?, 'linked', ?, ?)";
                            $newTokenStmt = $db->getConnection()->prepare($newTokenSql);
                            $newTokenStmt->execute([$newToken, $newExpiresAt, $user['id']]);

                            // Mark the QR token as used and attach the generated API token for TV polling
                            $updateSql = "UPDATE tv_tokens SET status = 'expired', user_id = ?, linked_api_token = ? WHERE token = ?";
                            $updateStmt = $db->getConnection()->prepare($updateSql);
                            $updateStmt->execute([$user['id'], $newToken, $token]);

                            // Store the new token in session for display
                            $_SESSION['api_token'] = $newToken;

                            $success_message = "Login successful! Your account has been linked. You may now return to the TV.";
                        } else {
                            $success_message = "Login successful! However, the QR token is invalid or expired.";
                        }
                    } else {
                        $success_message = "Login successful!";
                    }
                } else {
                    $error_message = "Only teachers can access this login page.";
                }
            } else {
                $error_message = "Invalid email or password.";
            }
        } catch (Exception $e) {
            $error_message = "Login error: " . $e->getMessage();
        }
    }
}

// Get token from URL if present
$url_token = isset($_GET['token']) ? trim($_GET['token']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TV Login - Scratch E-School</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo h1 {
            color: #333;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .logo p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>TV Login</h1>
            <p>Scratch E-School Teacher Portal</p>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="message success">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php elseif (isset($error_message)): ?>
            <div class="message error">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php elseif (!empty($url_token) && !isset($_SESSION['user_id'])): ?>
            <div class="message info">
                <strong>QR Code Detected!</strong><br>
                Please log in to link your account to the TV.
            </div>
        <?php endif; ?>
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <?php if (!empty($url_token)): ?>
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($url_token); ?>">
                <?php endif; ?>
                
                <button type="submit" class="btn">Login</button>
            </form>
        <?php else: ?>
            <div class="message success">
                <strong>Welcome, <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?>!</strong><br>
                You are logged in as a teacher.
            </div>
            
            <?php if (!empty($url_token) && isset($_SESSION['user_id'])): ?>
                <div class="message success">
                    <strong>Account Linked!</strong><br>
                    You may now return to the TV.
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['api_token'])): ?>
                <div class="message info">
                    <strong>API Token Generated!</strong><br>
                    Use this token for your Android app:<br>
                    <code style="background: #f8f9fa; padding: 5px; border-radius: 3px; font-family: monospace; word-break: break-all; display: block; margin: 10px 0;">
                        <?php echo htmlspecialchars($_SESSION['api_token']); ?>
                    </code>
                    <small>This token expires in 24 hours and can be used for API calls.</small>
                </div>
            <?php endif; ?>
            
            <a href="../teacher/" class="btn" style="text-decoration: none; display: inline-block; text-align: center;">
                Go to Teacher Dashboard
            </a>
        <?php endif; ?>
    </div>
</body>
</html> 