# TV QR Code Login System

A complete backend system for TV app QR code login using plain PHP. This system allows teachers to log in to a TV app by scanning a QR code with their phone.

## Features

- **Secure Token Generation**: Creates unique 32-character tokens
- **Automatic Expiration**: Tokens expire after 3 minutes if not used
- **Teacher-Only Access**: Only users with 'Teacher' role can link tokens
- **Real-time Status Checking**: TV app can poll token status every 2 seconds
- **Clean Database Management**: Automatic cleanup of expired tokens

## Database Setup

### 1. Create the tv_tokens table

Run this SQL in your phpMyAdmin:

```sql
-- Create tv_tokens table for QR code login system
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

## API Endpoints

### 1. Create Token
**URL**: `tv_login/create_token.php`  
**Method**: GET  
**Response**: JSON with token and expiration time

```json
{
  "success": true,
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6",
  "expires_at": "2024-01-15 14:30:00",
  "message": "Token created successfully"
}
```

### 2. Check Token Status
**URL**: `tv_login/check_token.php?token=TOKEN_HERE`  
**Method**: GET  
**Response**: JSON with token status and teacher data if linked

```json
{
  "success": true,
  "status": "linked",
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6",
  "created_at": "2024-01-15 14:27:00",
  "expires_at": "2024-01-15 14:30:00",
     "teacher": {
     "id": 123,
     "first_name": "John",
     "last_name": "Doe",
     "email": "john.doe@school.com",
     "username": "johndoe",
     "role": "teacher"
   }
}
```

### 3. Link Token
**URL**: `tv_login/link_token.php`  
**Method**: POST  
**Body**: JSON with token

```json
{
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"
}
```

**Response**:
```json
{
  "success": true,
  "message": "Token linked successfully",
  "teacher": {
    "id": 123,
    "first_name": "John",
    "last_name": "Doe",
    "email": "john.doe@school.com",
    "username": "johndoe"
  }
}
```

### 4. Logout Token
**URL**: `tv_login/logout_token.php`  
**Method**: POST  
**Body**: JSON with token

```json
{
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"
}
```

**Response**:
```json
{
  "success": true,
  "message": "Token logged out successfully",
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"
}
```

## Login Page

**URL**: `tv_login/login.php?token=TOKEN_HERE`

The login page automatically handles:
- Teacher authentication
- Token linking after successful login
- Session management
- User-friendly messages

## Usage Flow

### 1. TV App Flow
1. TV app calls `create_token.php` to get a new token
2. TV displays QR code with the token (e.g., `https://yoursite.com/tv_login/login.php?token=TOKEN`)
3. TV polls `check_token.php` every 2 seconds
4. When status becomes "linked", TV logs in automatically
5. Teacher can logout using `logout_token.php`

### 2. Teacher Phone Flow
1. Teacher scans QR code with phone
2. Phone opens login page with token in URL
3. Teacher logs in (or is already logged in)
4. Account is automatically linked to token
5. Success message is displayed

## JavaScript Example for TV App

```javascript
// Generate token and create QR code
async function generateToken() {
    try {
        const response = await fetch('tv_login/create_token.php');
        const data = await response.json();
        
        if (data.success) {
            const qrUrl = `https://yoursite.com/tv_login/login.php?token=${data.token}`;
            // Generate QR code with qrUrl
            // Display QR code on TV
            
            // Start polling for token status
            pollTokenStatus(data.token);
        }
    } catch (error) {
        console.error('Error generating token:', error);
    }
}

// Poll token status every 2 seconds
async function pollTokenStatus(token) {
    const interval = setInterval(async () => {
        try {
            const response = await fetch(`tv_login/check_token.php?token=${token}`);
            const data = await response.json();
            
            if (data.success) {
                switch (data.status) {
                    case 'linked':
                        clearInterval(interval);
                        // Teacher is logged in, proceed with TV login
                        console.log('Teacher logged in:', data.teacher);
                        break;
                    case 'expired':
                        clearInterval(interval);
                        // Token expired, generate new one
                        console.log('Token expired');
                        generateToken();
                        break;
                    case 'waiting':
                        // Still waiting for teacher to scan
                        console.log('Waiting for teacher...');
                        break;
                }
            }
        } catch (error) {
            console.error('Error checking token:', error);
        }
    }, 2000); // Poll every 2 seconds
}

// Logout function
async function logoutToken(token) {
    try {
        const response = await fetch('tv_login/logout_token.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ token: token })
        });
        const data = await response.json();
        
        if (data.success) {
            console.log('Logged out successfully');
        }
    } catch (error) {
        console.error('Error logging out:', error);
    }
}
```

## Security Features

- **SQL Injection Protection**: All queries use prepared statements
- **Token Expiration**: Automatic 3-minute expiration
- **Role Verification**: Only teachers can link tokens
- **Session Management**: Secure session handling
- **Input Sanitization**: All inputs are properly sanitized

## Maintenance

### Cleanup Expired Tokens

Run the cleanup script periodically to maintain database performance:

```bash
php tv_login/cleanup_expired_tokens.php
```

You can set up a cron job to run this every hour:

```bash
0 * * * * /usr/bin/php /path/to/your/project/tv_login/cleanup_expired_tokens.php
```

## File Structure

```
tv_login/
├── create_token.php          # Generate new tokens
├── check_token.php           # Check token status
├── link_token.php            # Link token to teacher
├── logout_token.php          # Logout/invalidate token
├── login.php                 # Teacher login page
├── cleanup_expired_tokens.php # Database cleanup utility
└── README.md                 # This file
```

## Requirements

- PHP 7.4 or higher
- MySQL/MariaDB database
- PDO extension enabled
- Existing users table with user_role_assignments relationship
- Teachers must have role_id = 3 (teacher role)

## Troubleshooting

### Common Issues

1. **Token not found**: Check if token exists in database
2. **Permission denied**: Ensure user has 'Teacher' role
3. **Token expired**: Generate new token
4. **Database connection**: Verify database configuration in `../config/database.php`

### Debug Mode

Add error reporting to debug issues:

```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Support

For issues or questions, check the database logs and ensure all requirements are met. The system is designed to be self-contained and secure. 