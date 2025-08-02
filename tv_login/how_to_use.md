# TV QR Code Login System - Integration Guide

## 📋 Overview

This document provides complete integration instructions for the TV QR Code Login System. This system allows teachers to log into a TV app by scanning a QR code with their phone.

## 🏗️ System Architecture

### **Backend Components:**
- **Token Generation**: `create_token.php` - Creates unique login tokens
- **Token Validation**: `check_token.php` - Checks token status and teacher data
- **Token Linking**: `link_token.php` - Links tokens to authenticated teachers
- **Token Logout**: `logout_token.php` - Invalidates tokens
- **Teacher Login**: `login.php` - Web interface for teacher authentication

### **Database Requirements:**
```sql
CREATE TABLE `tv_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(64) NOT NULL,
  `status` enum('waiting','linked','expired') NOT NULL DEFAULT 'waiting',
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `tv_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

## 🔧 API Endpoints

### **1. Create Token**
**Endpoint:** `POST /tv_login/create_token.php`

**Response:**
```json
{
  "success": true,
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6",
  "expires_at": "2025-08-02 12:33:52",
  "message": "Token created successfully"
}
```

### **2. Check Token Status**
**Endpoint:** `GET /tv_login/check_token.php?token=TOKEN_VALUE`

**Response (Waiting):**
```json
{
  "success": true,
  "status": "waiting",
  "message": "Token is waiting for teacher login"
}
```

**Response (Linked):**
```json
{
  "success": true,
  "status": "linked",
  "teacher": {
    "user_id": 3,
    "first_name": "Sarah",
    "last_name": "Wilson",
    "email": "teacher@scratcheschool.com",
    "username": "teacher",
    "role_name": "teacher"
  },
  "message": "Teacher is logged in"
}
```

**Response (Expired/Invalid):**
```json
{
  "success": true,
  "status": "expired",
  "message": "Token has expired"
}
```

### **3. Link Token (Internal)**
**Endpoint:** `POST /tv_login/link_token.php`
**Body:** `{"token": "TOKEN_VALUE", "user_id": USER_ID}`

**Response:**
```json
{
  "success": true,
  "message": "Token linked successfully"
}
```

### **4. Logout Token**
**Endpoint:** `POST /tv_login/logout_token.php`
**Body:** `{"token": "TOKEN_VALUE"}`

**Response:**
```json
{
  "success": true,
  "message": "Token logged out successfully"
}
```

## 📱 TV App Integration

### **JavaScript Implementation:**

```javascript
class TVLoginSystem {
    constructor() {
        this.currentToken = null;
        this.pollingInterval = null;
        this.isLoggedIn = false;
        this.onLoginCallback = null;
        this.onLogoutCallback = null;
    }

    // Set callbacks for login/logout events
    setCallbacks(onLogin, onLogout) {
        this.onLoginCallback = onLogin;
        this.onLogoutCallback = onLogout;
    }

    // Generate a new login token
    async generateToken() {
        try {
            const response = await fetch('/tv_login/create_token.php');
            const data = await response.json();
            
            if (data.success) {
                this.currentToken = data.token;
                this.startPolling(data.token);
                return data.token;
            } else {
                throw new Error('Failed to generate token');
            }
        } catch (error) {
            console.error('Error generating token:', error);
            throw error;
        }
    }

    // Start polling for token status
    startPolling(token) {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
        
        this.pollingInterval = setInterval(async () => {
            try {
                const response = await fetch(`/tv_login/check_token.php?token=${token}`);
                const data = await response.json();
                
                if (data.success) {
                    switch (data.status) {
                        case 'waiting':
                            this.updateStatus('Waiting for teacher...', 'QR code is ready');
                            break;
                        case 'linked':
                            if (!this.isLoggedIn) {
                                this.isLoggedIn = true;
                                this.updateStatus('Teacher logged in!', 'Welcome to the TV system');
                                if (this.onLoginCallback) {
                                    this.onLoginCallback(data.teacher);
                                }
                            }
                            break;
                        case 'expired':
                        case 'invalid':
                            this.updateStatus('Token expired', 'Generating new token...');
                            clearInterval(this.pollingInterval);
                            setTimeout(() => this.generateToken(), 2000);
                            break;
                    }
                }
            } catch (error) {
                console.error('Error checking token:', error);
            }
        }, 2000); // Poll every 2 seconds
    }

    // Logout current teacher
    async logoutTeacher() {
        if (!this.currentToken) return;
        
        try {
            const response = await fetch('/tv_login/logout_token.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ token: this.currentToken })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.isLoggedIn = false;
                this.updateStatus('Teacher logged out', 'Ready for new login');
                if (this.onLogoutCallback) {
                    this.onLogoutCallback();
                }
                
                // Generate new token after logout
                setTimeout(() => this.generateToken(), 2000);
            }
        } catch (error) {
            console.error('Error logging out:', error);
        }
    }

    // Update TV status display (implement based on your UI)
    updateStatus(text, details) {
        // Implement this based on your TV app's UI
        console.log(`Status: ${text} - ${details}`);
    }

    // Stop polling and cleanup
    stop() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
    }
}
```

### **Usage Example:**

```javascript
// Initialize the TV login system
const tvLogin = new TVLoginSystem();

// Set up callbacks
tvLogin.setCallbacks(
    // On login callback
    (teacher) => {
        console.log('Teacher logged in:', teacher);
        // Update your TV app UI here
        // Example: show teacher name, enable features, etc.
    },
    // On logout callback
    () => {
        console.log('Teacher logged out');
        // Update your TV app UI here
        // Example: hide teacher info, disable features, etc.
    }
);

// Start the system
async function startTVLogin() {
    try {
        await tvLogin.generateToken();
        console.log('TV login system started');
    } catch (error) {
        console.error('Failed to start TV login system:', error);
    }
}

// Stop the system
function stopTVLogin() {
    tvLogin.stop();
}

// Manual logout
function logoutTeacher() {
    tvLogin.logoutTeacher();
}
```

## 🔄 Complete Flow

### **1. TV App Initialization:**
1. TV app calls `create_token.php`
2. Receives unique token
3. Generates QR code with URL: `https://yoursite.com/tv_login/login.php?token=TOKEN`
4. Displays QR code on TV screen
5. Starts polling `check_token.php` every 2 seconds

### **2. Teacher Login Process:**
1. Teacher scans QR code with phone
2. Phone opens login page with token in URL
3. Teacher enters credentials (email/password)
4. System verifies teacher role and links token to account
5. Teacher sees success message

### **3. TV App Response:**
1. TV polling detects token status changed to "linked"
2. TV displays teacher information
3. TV enables teacher-specific features
4. Teacher can now control the TV app

### **4. Logout Process:**
1. Teacher clicks logout on TV or TV app calls `logout_token.php`
2. Token status changes to "expired"
3. TV app resets to waiting state
4. New QR code is generated for next login

## 🎨 QR Code Generation

### **QR Code URL Format:**
```
https://yoursite.com/tv_login/login.php?token=TOKEN_VALUE
```

### **QR Code Implementation:**
```javascript
// Using qrcode.js library
function generateQRCode(token) {
    const qrUrl = `https://yoursite.com/tv_login/login.php?token=${token}`;
    
    QRCode.toCanvas(document.getElementById('qrCode'), qrUrl, {
        width: 200,
        margin: 2,
        color: {
            dark: '#000000',
            light: '#FFFFFF'
        }
    });
}
```

## 🔒 Security Features

### **Token Security:**
- Tokens are 32-character random strings
- Tokens expire after 3 minutes if not used
- Tokens can only be used once
- Only teachers can link tokens to accounts

### **Authentication:**
- Teachers must have 'teacher' role in database
- Passwords are hashed using PHP's `password_hash()`
- Session-based authentication for web interface

### **Database Protection:**
- All queries use prepared statements
- Input sanitization prevents SQL injection
- Foreign key constraints maintain data integrity

## 🛠️ Maintenance

### **Cleanup Script:**
```bash
# Run this as a cron job to clean expired tokens
0 * * * * /usr/bin/php /path/to/your/project/tv_login/cleanup_expired_tokens.php
```

### **Database Maintenance:**
```sql
-- Clean up expired tokens manually
DELETE FROM tv_tokens WHERE expires_at < NOW();

-- Check token status
SELECT * FROM tv_tokens WHERE status = 'waiting' AND expires_at > NOW();
```

## 🧪 Testing

### **Test Endpoints:**
- **TV Test Page**: `http://yoursite.com/tv_login/tv_test.php`
- **Login Test**: `http://yoursite.com/tv_login/login.php?token=TEST_TOKEN`
- **API Test**: `http://yoursite.com/tv_login/test_fixed_system.php`

### **Test Credentials:**
- **Email**: `teacher@scratcheschool.com`
- **Password**: `password`

## 📞 Support & Troubleshooting

### **Common Issues:**

1. **Token not found:**
   - Check if `tv_tokens` table exists
   - Verify database connection

2. **Permission denied:**
   - Ensure user has 'teacher' role
   - Check user is active in database

3. **QR code not working:**
   - Verify URL format is correct
   - Test login page directly

4. **Polling not working:**
   - Check browser console for errors
   - Verify `check_token.php` is accessible

### **Debug Information:**
```javascript
// Enable debug logging
const DEBUG = true;

if (DEBUG) {
    console.log('Token generated:', token);
    console.log('Polling response:', data);
    console.log('Teacher data:', teacher);
}
```

## 📋 Integration Checklist

- [ ] Database table `tv_tokens` created
- [ ] All PHP files uploaded to server
- [ ] Teacher accounts exist with 'teacher' role
- [ ] QR code generation implemented in TV app
- [ ] Polling system implemented in TV app
- [ ] Login/logout callbacks implemented
- [ ] Error handling implemented
- [ ] Testing completed with real devices
- [ ] Cleanup script scheduled

## 🚀 Production Deployment

### **File Structure:**
```
/tv_login/
├── create_token.php
├── check_token.php
├── link_token.php
├── logout_token.php
├── login.php
├── cleanup_expired_tokens.php
└── how_to_use.md
```

### **Server Requirements:**
- PHP 7.4+ with PDO extension
- MySQL/MariaDB database
- HTTPS for secure QR code URLs
- Cron job for cleanup script

### **Security Checklist:**
- [ ] HTTPS enabled
- [ ] Database credentials secured
- [ ] Input validation implemented
- [ ] Error logging configured
- [ ] Rate limiting considered
- [ ] Backup strategy in place

---

**For technical support or questions, refer to the test files and API documentation provided.** 