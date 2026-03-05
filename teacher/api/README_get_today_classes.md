# Get Today's Classes API Documentation

## Overview
The `get_today_classes.php` API endpoint allows teachers to retrieve all their classes scheduled for today with comprehensive details and statistics.

## Endpoint
```
GET /teacher/api/get_today_classes.php
```

## Authentication
- Requires teacher login session
- User must have role 'teacher'
- Session must contain `user_id` and `role`

## Request Parameters
This API does not accept any query parameters. It automatically uses the current date and the authenticated teacher's ID.

## Response Format

### Success Response (200)
```json
{
  "success": true,
  "data": {
    "classes": [
      {
        "schedule_id": 4,
        "schedule_date": "2025-09-02",
        "class_name": "Class 9A",
        "class_id": 2,
        "class_description": "Grade 9 Section A",
        "class_capacity": 30,
        "subject_name": "Mathematics",
        "subject_id": 4,
        "salle_name": "Room 101",
        "salle_id": 1,
        "start_time": "11:00:00",
        "end_time": "12:00:00",
        "day_of_week": "wednesday",
        "teacher_name": "John Smith",
        "subsession_name": "First Quarter",
        "subsession_id": 1,
        "session_name": "2025-2026",
        "session_id": 1,
        "student_count": 28
      }
    ],
    "summary": {
      "total_classes": 3,
      "total_students": 84,
      "unique_subjects": 2,
      "unique_classes": 2,
      "date": "2025-09-02",
      "day_of_week": "Tuesday"
    }
  },
  "message": "Today's classes retrieved successfully",
  "count": 3
}
```

### Error Responses

#### Unauthorized (401)
```json
{
  "success": false,
  "message": "Unauthorized access"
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
  "message": "Failed to retrieve today's classes: [error details]"
}
```

## Features

### 1. Comprehensive Class Data
- **Schedule information**: ID, date, time slots
- **Class details**: Name, ID, description, capacity
- **Subject information**: Name and ID
- **Room details**: Salle name and ID
- **Time information**: Start time, end time, day of week
- **Academic session**: Session and subsession details
- **Student count**: Number of active students in each class

### 2. Summary Statistics
- **Total classes**: Number of classes scheduled for today
- **Total students**: Sum of all students across all classes
- **Unique subjects**: Number of different subjects taught today
- **Unique classes**: Number of different classes taught today
- **Date information**: Current date and day of week

### 3. Automatic Date Handling
- **Current date**: Automatically uses today's date
- **Day of week**: Calculates and formats the day name
- **Time ordering**: Classes are ordered by start time

### 4. Teacher-Specific Data
- **Filtered by teacher**: Only returns classes for the authenticated teacher
- **Active schedules**: Only includes active class schedules
- **Student counts**: Only counts active students

## Usage Examples

### Get Today's Classes
```javascript
fetch('/teacher/api/get_today_classes.php', {
  method: 'GET',
  credentials: 'include'
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('Total classes today:', data.count);
    console.log('Classes:', data.data.classes);
    console.log('Summary:', data.data.summary);
  }
});
```

### Display Today's Schedule
```javascript
fetch('/teacher/api/get_today_classes.php', {
  method: 'GET',
  credentials: 'include'
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    const classes = data.data.classes;
    const summary = data.data.summary;
    
    // Display summary
    document.getElementById('today-summary').innerHTML = `
      <h3>Today's Schedule (${summary.date})</h3>
      <p>${summary.total_classes} classes, ${summary.total_students} students</p>
    `;
    
    // Display classes
    const scheduleContainer = document.getElementById('today-schedule');
    scheduleContainer.innerHTML = classes.map(cls => `
      <div class="class-card">
        <h4>${cls.subject_name}</h4>
        <p><strong>Class:</strong> ${cls.class_name}</p>
        <p><strong>Time:</strong> ${cls.start_time} - ${cls.end_time}</p>
        <p><strong>Room:</strong> ${cls.salle_name}</p>
        <p><strong>Students:</strong> ${cls.student_count}</p>
      </div>
    `).join('');
  }
});
```

### Check if Teacher Has Classes Today
```javascript
fetch('/teacher/api/get_today_classes.php', {
  method: 'GET',
  credentials: 'include'
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    if (data.count > 0) {
      console.log('You have classes today!');
      // Show schedule
    } else {
      console.log('No classes scheduled for today');
      // Show free day message
    }
  }
});
```

## Database Schema

The API queries the following tables:
- `class_schedules` - Main schedule data with dates
- `classes` - Class information
- `subjects` - Subject information
- `salles` - Room information
- `time_slots` - Time slot data
- `teachers` - Teacher information
- `users` - User details
- `academic_sessions` - Academic session data
- `academic_subsessions` - Academic subsession data
- `students` - Student enrollment data

## Security Features

1. **Authentication Check**: Verifies user is logged in and has teacher role
2. **Teacher Validation**: Ensures the teacher record exists in the database
3. **Data Isolation**: Only returns classes belonging to the authenticated teacher
4. **Date Validation**: Uses server's current date to prevent manipulation
5. **Error Handling**: Comprehensive error handling with appropriate HTTP status codes

## Performance Considerations

1. **Indexed Queries**: Uses database indexes for efficient date and teacher filtering
2. **Single Query**: Retrieves all data in one optimized query
3. **Minimal Data Transfer**: Only returns necessary fields
4. **Caching Friendly**: Response format is suitable for client-side caching

## Integration Notes

- Compatible with existing teacher authentication system
- Follows the same patterns as other teacher API endpoints
- Returns comprehensive data for dashboard and schedule interfaces
- Supports real-time schedule checking for teachers
- Can be used for mobile apps and web interfaces

## Use Cases

1. **Teacher Dashboard**: Display today's schedule on teacher dashboard
2. **Mobile Apps**: Show upcoming classes on mobile devices
3. **Notifications**: Check if teacher has classes for notification systems
4. **Attendance Tracking**: Get class list for attendance management
5. **Schedule Management**: Verify today's schedule before making changes

## Error Handling

The API includes comprehensive error handling:
- **401 Unauthorized**: User not logged in or not a teacher
- **403 Forbidden**: Teacher record not found
- **500 Internal Server Error**: Database or server errors
- **Detailed error messages**: Helpful error descriptions for debugging

## Logging

The API includes detailed logging for debugging:
- Session data logging
- Request parameter logging
- Query execution logging
- Response data logging
- Error logging with stack traces 