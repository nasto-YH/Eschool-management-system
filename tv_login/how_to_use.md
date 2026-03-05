# TV QR Code Login System - Integration Guide

## 📋 Overview

This document provides complete integration instructions for the TV QR Code Login System with **NEW TOKEN GENERATION**. This system allows teachers to log into a TV app by scanning a QR code with their phone, and then generates a fresh API token for Android app usage.

## 🏗️ System Architecture

### **Backend Components:**
- **Token Generation**: `create_token.php` - Creates unique login tokens for QR codes
- **Token Validation**: `check_token.php` - Checks token status and teacher data
- **Token Linking**: `link_token.php` - Links tokens to authenticated teachers
- **Token Logout**: `logout_token.php` - Invalidates tokens
- **Teacher Login**: `login.php` - Web interface for teacher authentication with NEW token generation
- **API Authentication**: `get_courses.php` - Uses NEW tokens for API access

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

## 🔄 NEW TOKEN FLOW

### **Step 1: TV App Setup**
```javascript
// TV app generates QR token
const response = await fetch('/tv_login/create_token.php');
const data = await response.json();
const qrToken = data.token;

// TV displays QR code with URL
const qrUrl = `https://yoursite.com/tv_login/login.php?token=${qrToken}`;
```

### **Step 2: Teacher Login Process**
1. Teacher scans QR code with phone
2. Phone opens login page with QR token in URL
3. Teacher enters credentials (email/password)
4. **QR token gets expired** (marked as used)
5. **NEW API token is generated** (24-hour expiration)
6. Teacher sees NEW token displayed on success page

### **Step 3: TV App Polling**
```javascript
// TV polls every 2 seconds
setInterval(async () => {
    const response = await fetch(`/tv_login/check_token.php?token=${qrToken}`);
    const data = await response.json();
    
    if (data.status === 'expired') {
        // Teacher has logged in, QR token expired
        console.log('Teacher logged in, QR token expired');
        // Enable TV features
    }
}, 2000);
```

### **Step 4: Android App Integration**
```java
// Android app uses NEW token from login page
String newToken = "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"; // NEW token from login
String url = "https://yoursite.com/teacher/api/get_courses.php?token=" + newToken;

// Make API call
// Response includes teacher info and courses
```

## 🔧 API Endpoints

### **1. Create QR Token**
**Endpoint:** `POST /tv_login/create_token.php`

**Response:**
```json
{
  "success": true,
  "token": "ee7cd64095765a41b52a5eaac008c462",
  "expires_at": "2025-08-02 12:33:52",
  "message": "Token created successfully"
}
```

### **2. Check QR Token Status**
**Endpoint:** `GET /tv_login/check_token.php?token=QR_TOKEN_VALUE`

**Response (Waiting):**
```json
{
  "success": true,
  "status": "waiting",
  "message": "QR token is waiting for teacher login"
}
```

**Response (Expired - Teacher Logged In):**
```json
{
  "success": true,
  "status": "expired",
  "message": "QR token expired - teacher has logged in"
}
```

### **3. Teacher Login Page**
**URL:** `https://yoursite.com/tv_login/login.php?token=QR_TOKEN_VALUE`

**After Successful Login:**
- QR token expires
- NEW API token generated (24-hour expiration)
- NEW token displayed to teacher
- Teacher can copy NEW token for Android app

### **4. Get Courses API (Uses NEW Token)**
**Endpoint:** `GET /teacher/api/get_courses.php?token=NEW_API_TOKEN`

**Response:**
```json
{
  "success": true,
  "data": {
    "courses": [...],
    "summary": {...},
    "filters": {...}
  },
  "teacher": {
    "id": 2,
    "first_name": "John",
    "last_name": "Smith",
    "email": "teacher@scratcheschool.com",
    "username": "teacher"
  },
  "message": "Courses retrieved successfully",
  "count": 25
}
```

### **5. Logout Token**
**Endpoint:** `POST /tv_login/logout_token.php`
**Body:** `{"token": "NEW_API_TOKEN"}`

**Response:**
```json
{
  "success": true,
  "message": "Token logged out successfully",
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"
}
```

## 📱 TV App Integration

### **JavaScript Implementation:**

```javascript
class TVLoginSystem {
    constructor() {
        this.currentQRToken = null;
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

    // Generate a new QR login token
    async generateQRToken() {
        try {
            const response = await fetch('/tv_login/create_token.php');
            const data = await response.json();
            
            if (data.success) {
                this.currentQRToken = data.token;
                this.startPolling(data.token);
                return data.token;
            } else {
                throw new Error('Failed to generate QR token');
            }
        } catch (error) {
            console.error('Error generating QR token:', error);
            throw error;
        }
    }

    // Start polling for QR token status
    startPolling(qrToken) {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
        }
        
        this.pollingInterval = setInterval(async () => {
            try {
                const response = await fetch(`/tv_login/check_token.php?token=${qrToken}`);
                const data = await response.json();
                
                if (data.success) {
                    switch (data.status) {
                        case 'waiting':
                            this.updateStatus('Waiting for teacher...', 'QR code is ready');
                            break;
                        case 'expired':
                            if (!this.isLoggedIn) {
                                this.isLoggedIn = true;
                                this.updateStatus('Teacher logged in!', 'QR token expired - teacher authenticated');
                                if (this.onLoginCallback) {
                                    this.onLoginCallback();
                                }
                            }
                            break;
                        case 'invalid':
                            this.updateStatus('QR token invalid', 'Generating new QR token...');
                            clearInterval(this.pollingInterval);
                            setTimeout(() => this.generateQRToken(), 2000);
                            break;
                    }
                }
            } catch (error) {
                console.error('Error checking QR token:', error);
            }
        }, 2000); // Poll every 2 seconds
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
    () => {
        console.log('Teacher logged in via QR code');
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
        await tvLogin.generateQRToken();
        console.log('TV login system started');
    } catch (error) {
        console.error('Failed to start TV login system:', error);
    }
}

// Stop the system
function stopTVLogin() {
    tvLogin.stop();
}
```

## 📱 Android App Integration

### **Getting the NEW Token:**

1. **Teacher scans QR code** → Opens login page
2. **Teacher logs in** → NEW API token generated
3. **Teacher sees NEW token** → Copies token for Android app
4. **Android app uses NEW token** → Calls API successfully

### **Android Implementation:**

```java
// Android app gets NEW token from teacher
String newToken = "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"; // From login page

// Use NEW token for API calls
String url = "https://yoursite.com/teacher/api/get_courses.php?token=" + newToken;

// Make HTTP request
HttpURLConnection connection = (HttpURLConnection) new URL(url).openConnection();
connection.setRequestMethod("GET");
connection.setRequestProperty("Content-Type", "application/json");

// Parse JSON response
BufferedReader reader = new BufferedReader(new InputStreamReader(connection.getInputStream()));
StringBuilder response = new StringBuilder();
String line;
while ((line = reader.readLine()) != null) {
    response.append(line);
}

// Parse JSON
JSONObject jsonResponse = new JSONObject(response.toString());
if (jsonResponse.getBoolean("success")) {
    // Success - teacher data and courses available
    JSONObject teacher = jsonResponse.getJSONObject("teacher");
    JSONArray courses = jsonResponse.getJSONObject("data").getJSONArray("courses");
    
    System.out.println("Teacher: " + teacher.getString("first_name") + " " + teacher.getString("last_name"));
    System.out.println("Courses count: " + courses.length());
} else {
    // Handle error
    String message = jsonResponse.getString("message");
    System.out.println("Error: " + message);
}
```

### **Error Handling:**

```java
// Handle authentication errors
if (!jsonResponse.getBoolean("success")) {
    String message = jsonResponse.getString("message");
    
    if (message.contains("expired")) {
        // Token expired, need to get new token from teacher
        System.out.println("Token expired - ask teacher to login again");
    } else if (message.contains("Invalid token")) {
        // Invalid token, need to get correct token
        System.out.println("Invalid token - check token value");
    } else if (message.contains("Token not linked")) {
        // Token not linked to teacher
        System.out.println("Token not linked - teacher needs to login");
    }
}
```

## 🔄 Complete Flow

### **1. TV App Initialization:**
1. TV app calls `create_token.php`
2. Receives QR token
3. Generates QR code with URL: `https://yoursite.com/tv_login/login.php?token=QR_TOKEN`
4. Displays QR code on TV screen
5. Starts polling `check_token.php` every 2 seconds

### **2. Teacher Login Process:**
1. Teacher scans QR code with phone
2. Phone opens login page with QR token in URL
3. Teacher enters credentials (email/password)
4. System verifies teacher role
5. **QR token gets expired** (marked as used)
6. **NEW API token generated** (24-hour expiration)
7. Teacher sees success message with NEW token displayed

### **3. TV App Response:**
1. TV polling detects QR token status changed to "expired"
2. TV displays teacher login confirmation
3. TV enables teacher-specific features
4. Teacher can now control the TV app

### **4. Android App Usage:**
1. Teacher copies NEW token from login success page
2. Android app uses NEW token for API calls
3. API validates NEW token and returns teacher's data
4. Android app displays courses and teacher information

### **5. Logout Process:**
1. Teacher clicks logout on TV or calls `logout_token.php`
2. NEW API token status changes to "expired"
3. TV app resets to waiting state
4. New QR code is generated for next login

## 🎨 QR Code Generation

### **QR Code URL Format:**
```
https://yoursite.com/tv_login/login.php?token=QR_TOKEN_VALUE
```

### **QR Code Implementation:**
```javascript
// Using qrcode.js library
function generateQRCode(qrToken) {
    const qrUrl = `https://yoursite.com/tv_login/login.php?token=${qrToken}`;
    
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
- **QR tokens** are 32-character random strings with 3-minute expiration
- **API tokens** are 32-character random strings with 24-hour expiration
- QR tokens are single-use (expired after login)
- API tokens can be used multiple times until expiration
- Only teachers can link tokens to accounts

### **Authentication:**
- Teachers must have 'teacher' role in database
- Passwords are hashed using PHP's `password_hash()`
- Session-based authentication for web interface
- Token-based authentication for API calls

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

-- Check linked tokens
SELECT * FROM tv_tokens WHERE status = 'linked' AND expires_at > NOW();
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

1. **QR token not found:**
   - Check if `tv_tokens` table exists
   - Verify database connection

2. **Permission denied:**
   - Ensure user has 'teacher' role
   - Check user is active in database

3. **QR code not working:**
   - Verify URL format is correct
   - Test login page directly

4. **NEW token not generated:**
   - Check if teacher login was successful
   - Verify QR token was valid and not expired
   - Check session storage for `api_token`

5. **API calls failing:**
   - Ensure using NEW token (not QR token)
   - Check NEW token hasn't expired
   - Verify NEW token is linked to teacher

### **Debug Information:**
```javascript
// Enable debug logging
const DEBUG = true;

if (DEBUG) {
    console.log('QR Token generated:', qrToken);
    console.log('QR Token status:', data.status);
    console.log('NEW API Token:', newToken);
}
```

## 📋 Integration Checklist

- [ ] Database table `tv_tokens` created
- [ ] All PHP files uploaded to server
- [ ] Teacher accounts exist with 'teacher' role
- [ ] QR code generation implemented in TV app
- [ ] Polling system implemented in TV app
- [ ] Login/logout callbacks implemented
- [ ] NEW token display implemented on login page
- [ ] Android app configured to use NEW tokens
- [ ] Error handling implemented
- [ ] Testing completed with real devices
- [ ] Cleanup script scheduled

## 🚀 Production Deployment

### **File Structure:**
```
/tv_login/
├── create_token.php          # Generate QR tokens
├── check_token.php           # Check QR token status
├── link_token.php            # Link tokens to teachers
├── logout_token.php          # Logout/invalidate tokens
├── login.php                 # Teacher login page with NEW token generation
├── cleanup_expired_tokens.php # Database cleanup utility
├── tv_test.php              # Interactive TV test page
├── test_system.php          # System validation tests
├── test_fixed_system.php    # Fixed system tests
├── how_to_use.md            # This file
└── README.md                # Basic documentation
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

## 🔄 NEW TOKEN FLOW SUMMARY

### **Token Lifecycle:**
1. **QR Token Created** → TV displays QR code (3 min expiry)
2. **Teacher Scans** → Opens login page with QR token
3. **Teacher Logs In** → QR token expires, NEW API token generated
4. **NEW Token Displayed** → Teacher sees new token for Android app
5. **Android Uses NEW Token** → Calls API with new token (24 hour expiry)
6. **Token Expires** → Teacher logs out or 24 hours pass

### **Key Benefits:**
- ✅ **Better Security**: QR tokens single-use, API tokens separate
- ✅ **Longer Validity**: API tokens last 24 hours vs 3 minutes
- ✅ **Clear Separation**: QR tokens for login, API tokens for data access
- ✅ **User-Friendly**: Teacher sees the new token clearly displayed
- ✅ **Flexible**: API tokens can be refreshed without new QR codes

---

**For technical support or questions, refer to the test files and API documentation provided.** 