<?php
/**
 * TV Test Page - Simulates TV App Interface
 * This page simulates what the TV would display for QR code login
 */

require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TV Test - Scratch E-School</title>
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
            color: white;
        }
        
        .tv-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 600px;
            width: 100%;
        }
        
        .tv-header {
            margin-bottom: 2rem;
        }
        
        .tv-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .tv-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .status-display {
            background: rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .status-text {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        
        .status-details {
            font-size: 1rem;
            opacity: 0.8;
        }
        
        .token-display {
            background: rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .token-text {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .token-value {
            font-family: monospace;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.1);
            padding: 0.5rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            word-break: break-all;
        }
        
        .login-link {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 500;
            margin: 1rem 0;
            transition: transform 0.2s ease;
        }
        
        .login-link:hover {
            transform: translateY(-2px);
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s ease;
            margin: 0.5rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .teacher-info {
            background: rgba(255, 255, 255, 0.2);
            padding: 1.5rem;
            border-radius: 15px;
            margin-top: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .teacher-name {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .teacher-email {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="tv-container">
        <div class="tv-header">
            <h1>TV Login System</h1>
            <p>Scratch E-School Teacher Portal</p>
        </div>
        
        <div class="status-display">
            <div class="status-text" id="statusText">Initializing...</div>
            <div class="status-details" id="statusDetails">Please wait while we generate a login token.</div>
        </div>
        
        <div id="tokenSection" class="hidden">
            <div class="token-display">
                <div class="token-text">Login Token Generated</div>
                <div class="token-value" id="tokenValue"></div>
                <div class="status-details">Click the button below to simulate teacher login</div>
                <a href="#" class="login-link" id="loginLink" target="_blank">Simulate Teacher Login</a>
            </div>
        </div>
        
        <div id="teacherSection" class="hidden">
            <div class="teacher-info">
                <div class="teacher-name" id="teacherName"></div>
                <div class="teacher-email" id="teacherEmail"></div>
            </div>
        </div>
        
        <div class="btn-container">
            <button class="btn" id="generateBtn" onclick="generateToken()">Generate New Token</button>
            <button class="btn" id="logoutBtn" onclick="logoutToken()" style="display: none;">Logout Teacher</button>
        </div>
    </div>

    <script>
        let currentToken = null;
        let pollingInterval = null;
        let isLoggedIn = false;

        // Initialize the TV
        window.onload = function() {
            generateToken();
        };

        // Generate a new token
        async function generateToken() {
            try {
                updateStatus('Generating token...', 'Please wait...');
                
                const response = await fetch('create_token.php');
                const data = await response.json();
                
                if (data.success) {
                    currentToken = data.token;
                    updateStatus('Waiting for teacher...', 'Token is ready for login');
                    showToken(data.token);
                    startPolling(data.token);
                } else {
                    updateStatus('Error', 'Failed to generate token');
                }
            } catch (error) {
                console.error('Error generating token:', error);
                updateStatus('Error', 'Failed to generate token');
            }
        }

        // Show token and login link
        function showToken(token) {
            document.getElementById('tokenValue').textContent = token;
            document.getElementById('loginLink').href = `login.php?token=${token}`;
            document.getElementById('tokenSection').classList.remove('hidden');
        }

        // Start polling for token status
        function startPolling(token) {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
            
            pollingInterval = setInterval(async () => {
                try {
                    const response = await fetch(`check_token.php?token=${token}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        switch (data.status) {
                            case 'waiting':
                                updateStatus('Waiting for teacher...', 'Token is ready for login');
                                break;
                            case 'linked':
                                if (!isLoggedIn) {
                                    isLoggedIn = true;
                                    updateStatus('Teacher logged in!', 'Welcome to the TV system');
                                    showTeacherInfo(data.teacher);
                                    document.getElementById('logoutBtn').style.display = 'inline-block';
                                    document.getElementById('tokenSection').classList.add('hidden');
                                }
                                break;
                            case 'expired':
                                updateStatus('Token expired', 'Generating new token...');
                                clearInterval(pollingInterval);
                                setTimeout(() => generateToken(), 2000);
                                break;
                            case 'invalid':
                                updateStatus('Invalid token', 'Generating new token...');
                                clearInterval(pollingInterval);
                                setTimeout(() => generateToken(), 2000);
                                break;
                        }
                    }
                } catch (error) {
                    console.error('Error checking token:', error);
                }
            }, 2000); // Poll every 2 seconds
        }

        // Show teacher information
        function showTeacherInfo(teacher) {
            document.getElementById('teacherName').textContent = `${teacher.first_name} ${teacher.last_name}`;
            document.getElementById('teacherEmail').textContent = teacher.email;
            document.getElementById('teacherSection').classList.remove('hidden');
        }

        // Logout teacher
        async function logoutToken() {
            if (!currentToken) return;
            
            try {
                const response = await fetch('logout_token.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ token: currentToken })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    isLoggedIn = false;
                    updateStatus('Teacher logged out', 'Ready for new login');
                    document.getElementById('teacherSection').classList.add('hidden');
                    document.getElementById('logoutBtn').style.display = 'none';
                    document.getElementById('tokenSection').classList.add('hidden');
                    
                    // Generate new token after logout
                    setTimeout(() => generateToken(), 2000);
                }
            } catch (error) {
                console.error('Error logging out:', error);
            }
        }

        // Update status display
        function updateStatus(text, details) {
            document.getElementById('statusText').textContent = text;
            document.getElementById('statusDetails').textContent = details;
        }
    </script>
</body>
</html> 