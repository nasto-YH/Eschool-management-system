# Get Courses API Documentation

## Overview
The `get_courses.php` API endpoint allows teachers to retrieve all their courses and classes with comprehensive filtering and statistics. **Uses token-based authentication via tv_tokens table.**

## Endpoint
```
GET /teacher/api/get_courses.php?token=TOKEN_VALUE
```

## Authentication
- **Token-based authentication** using `tv_tokens` table
- Token must be provided as a GET parameter
- Token must be in 'linked' status and not expired
- User must have role 'teacher'

## Request Parameters

### Required Parameters
- `token` (string): Valid token from tv_tokens table

### Optional Query Parameters
- `subject_id` (int): Filter by specific subject
- `class_id` (int): Filter by specific class
- `academic_session_id` (int): Filter by academic session
- `academic_subsession_id` (int): Filter by academic subsession
- `content_type` (string): Filter by content type ('lesson' or 'exercises')

## Response Format

### Success Response (200)
```json
{
  "success": true,
  "data": {
    "courses": [
      {
        "id": 1,
        "title": "Introduction to Mathematics",
        "description": "Basic mathematical concepts",
        "content_url": "/uploads/courses/math_intro.pdf",
        "file_type": "pdf",
        "content_type": "lesson",
        "is_published": true,
        "created_at": "2025-08-03 10:30:00",
        "updated_at": "2025-08-03 10:30:00",
        "subject_name": "Mathematics",
        "subject_id": 1,
        "class_name": "Class 9A",
        "class_id": 5,
        "class_description": "Grade 9 Section A",
        "class_capacity": 30,
        "subsession_name": "First Quarter",
        "subsession_id": 1,
        "session_name": "2025-2026",
        "session_id": 1,
        "teacher_name": "John Smith",
        "download_count": 15,
        "view_count": 45,
        "student_count": 28
      }
    ],
    "summary": {
      "total_courses": 25,
      "lesson_count": 18,
      "exercises_count": 7,
      "published_count": 20,
      "unique_classes": 5,
      "unique_subjects": 8
    },
    "filters": {
      "classes": [
        {
          "id": 5,
          "name": "Class 9A",
          "description": "Grade 9 Section A",
          "capacity": 30,
          "student_count": 28
        }
      ],
      "subjects": [
        {
          "id": 1,
          "name": "Mathematics",
          "description": "Mathematical concepts and problem solving"
        }
      ]
    }
  },
  "message": "Courses retrieved successfully",
  "count": 25,
  "teacher": {
    "id": 2,
    "first_name": "John",
    "last_name": "Smith",
    "email": "teacher@scratcheschool.com",
    "username": "teacher"
  }
}
```

### Error Responses

#### Missing Token (400)
```json
{
  "success": false,
  "message": "Token parameter is required"
}
```

#### Invalid Token (401)
```json
{
  "success": false,
  "message": "Invalid token"
}
```

#### Token Not Linked (401)
```json
{
  "success": false,
  "message": "Token not linked to user"
}
```

#### Token Expired (401)
```json
{
  "success": false,
  "message": "Token has expired"
}
```

#### Access Denied (403)
```json
{
  "success": false,
  "message": "Access denied. Only teachers can access this API"
}
```

#### Teacher Not Found (403)
```json
{
  "success": false,
  "message": "Teacher not found"
}
```

#### Server Error (500)
```json
{
  "success": false,
  "message": "Failed to retrieve courses: [error details]"
}
```

## Features

### 1. Comprehensive Course Data
- Course details (title, description, content URL, file type)
- Content type classification (lesson/exercises)
- Publication status
- Creation and update timestamps

### 2. Related Information
- Subject and class details
- Academic session and subsession information
- Teacher information
- Student count per class

### 3. Statistics
- Download and view counts for each course
- Summary statistics for all teacher's courses
- Breakdown by content type and publication status

### 4. Filtering Options
- Filter by subject, class, academic session/subsession
- Filter by content type (lesson or exercises)
- All filters are optional and can be combined

### 5. Filter Data
- Returns available classes and subjects for filtering
- Includes student counts for each class
- Sorted alphabetically for easy selection

### 6. Teacher Information
- Returns authenticated teacher details in response
- Includes teacher ID, name, email, and username

## Usage Examples

### Get All Courses
```javascript
fetch('/teacher/api/get_courses.php?token=YOUR_TOKEN_HERE', {
  method: 'GET',
  headers: {
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('Total courses:', data.count);
    console.log('Courses:', data.data.courses);
    console.log('Teacher:', data.teacher);
  }
});
```

### Filter by Subject
```javascript
fetch('/teacher/api/get_courses.php?token=YOUR_TOKEN_HERE&subject_id=1', {
  method: 'GET',
  headers: {
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('Filtered courses:', data.data.courses);
  }
});
```

### Filter by Content Type
```javascript
fetch('/teacher/api/get_courses.php?token=YOUR_TOKEN_HERE&content_type=lesson', {
  method: 'GET',
  headers: {
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('Lesson courses:', data.data.courses);
  }
});
```

### Multiple Filters
```javascript
fetch('/teacher/api/get_courses.php?token=YOUR_TOKEN_HERE&subject_id=1&class_id=5&content_type=exercises', {
  method: 'GET',
  headers: {
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('Filtered courses:', data.data.courses);
  }
});
```

## Token Authentication Flow

### 1. Teacher Login Process
1. Teacher scans QR code with phone
2. Phone opens login page with token in URL
3. Teacher logs in with credentials
4. System links token to teacher account
5. Token status changes from 'waiting' to 'linked'

### 2. API Authentication
1. Android app includes token in API requests
2. API validates token exists and is linked
3. API checks token hasn't expired
4. API verifies user has teacher role
5. API returns teacher's courses and data

### 3. Token Management
- Tokens expire after 3 minutes if not used
- Linked tokens remain active until manual logout
- Expired tokens are automatically cleaned up

## Database Schema

The API queries the following tables:
- `tv_tokens` - Token authentication and validation
- `courses` - Main course data
- `subjects` - Subject information
- `classes` - Class information
- `academic_sessions` - Academic session data
- `academic_subsessions` - Academic subsession data
- `teachers` - Teacher information
- `users` - User details
- `course_downloads` - Download statistics
- `course_views` - View statistics
- `students` - Student enrollment data

## Security Features

1. **Token Validation**: Verifies token exists and is linked to a user
2. **Expiration Check**: Ensures token hasn't expired
3. **Role Verification**: Only teachers can access the API
4. **Data Isolation**: Only returns courses belonging to the authenticated teacher
5. **Input Validation**: Validates and sanitizes all filter parameters
6. **Error Handling**: Comprehensive error handling with appropriate HTTP status codes

## Performance Considerations

1. **Indexed Queries**: Uses database indexes for efficient filtering
2. **Subquery Optimization**: Uses subqueries for statistics to avoid multiple queries
3. **Pagination Ready**: Can be easily extended with pagination parameters
4. **Caching Friendly**: Response format is suitable for client-side caching

## Integration Notes

- **Compatible with TV Login System**: Uses same token system as TV QR code login
- **Android App Ready**: Token-based authentication perfect for mobile apps
- **No Session Dependencies**: Stateless authentication using tokens
- **Secure**: Tokens are time-limited and role-verified
- **Scalable**: Can handle multiple concurrent teacher sessions

## Android App Integration

### Getting a Token
1. Teacher scans QR code on TV
2. Teacher logs in via web interface
3. Token is linked to teacher account
4. Android app receives token from TV system

### Using the API
```java
// Android example
String token = "your_token_here";
String url = "https://yoursite.com/teacher/api/get_courses.php?token=" + token;

// Make HTTP request and parse JSON response
// Response includes teacher info and courses data
```

### Error Handling
```java
// Handle authentication errors
if (response.get("success") == false) {
    String message = response.get("message");
    if (message.contains("expired")) {
        // Token expired, need to get new token
    } else if (message.contains("Invalid token")) {
        // Invalid token, need to re-authenticate
    }
}
``` 