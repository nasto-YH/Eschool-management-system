# Scratch E-School Management System

A comprehensive e-school management system with support for students, teachers, parents, and administrators.

## Features

### Student Features
- **Emploi de temps** (Class Schedule)
- **Planning examen** (Exam Schedule)
- **Notes et résultats** (Grades and Results)
- **Cours** (Courses)
- **Chat with teacher** (Real-time messaging)
- **Services** (Tickets/Support)
- **Profile** management
- **Payment** tracking
- **Events** calendar
- **Attendance** tracking
- **Notifications** for updates

### Teacher Features
- **Chat with parents** (Real-time messaging)
- **View students** (Profile, schedule, grades) based on assigned classes
- **CRUD notes** based on assigned classes and subjects
- **CRUD cours** based on assigned classes and subjects
- **View own schedule** (Emploi de temps)
- **Ticket system** with administration
- **Profile** management
- **CRUD student attendance** for assigned classes
- **Notifications** for updates

### Super Admin Features
- **CRUD academic sessions** (Study years)
- **CRUD academic subsessions** (Semesters/Trimesters)
- **CRUD teachers**
- **Student accounts** management (with parent account support)
- **CRUD student payments**
- **CRUD administration accounts** and privileges
- **CRUD class schedules** for each class, teacher, and hall
- **CRUD events**
- **CRUD tickets**
- **CRUD platform settings** (logo, colors, content)
- **CRUD student attendance**
- **CRUD grades and results**

## Database Setup

### Prerequisites
- XAMPP (or similar local server with MySQL)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Installation Steps

1. **Start XAMPP**
   - Start Apache and MySQL services

2. **Create Database**
   ```bash
   # Open phpMyAdmin (http://localhost/phpmyadmin)
   # Or use MySQL command line:
   mysql -u root -p
   ```

3. **Import Database Schema**
   ```bash
   # Method 1: Using phpMyAdmin
   # - Go to phpMyAdmin
   # - Create new database named 'scratch_eschool'
   # - Import the database.sql file

   # Method 2: Using command line
   mysql -u root -p scratch_eschool < database.sql
   ```

4. **Configure Database Connection**
   - Edit `config/database.php`
   - Update database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'scratch_eschool');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

5. **Set Up Project**
   - Place project files in your XAMPP htdocs directory
   - Access via: `http://localhost/Scratch_Eschool`

## Database Structure

### Core Tables
- `platform_settings` - System configuration
- `academic_sessions` - Study years (2025/2026)
- `academic_subsessions` - Semesters/Trimesters

### User Management
- `users` - Base user table
- `user_roles` - Role definitions
- `user_role_assignments` - User-role relationships
- `teachers` - Teacher-specific data
- `students` - Student-specific data
- `parent_student_relationships` - Parent-child relationships

### Academic Structure
- `classes` - Class definitions
- `subjects` - Subject definitions
- `class_subjects` - Class-subject assignments
- `teacher_subjects` - Teacher-subject assignments
- `teacher_classes` - Teacher-class assignments

### Schedule Management
- `time_slots` - Time periods
- `class_schedules` - Class timetables

### Academic Content
- `courses` - Course materials
- `exam_types` - Types of examinations
- `exam_schedules` - Exam timetables
- `student_grades` - Student results

### Attendance & Payments
- `student_attendance` - Attendance records
- `payment_categories` - Payment types
- `student_payments` - Payment records

### Communication & Support
- `events` - School events
- `ticket_categories` - Support categories
- `tickets` - Support tickets
- `ticket_responses` - Ticket responses
- `chat_rooms` - Chat rooms
- `chat_room_participants` - Chat participants
- `chat_messages` - Chat messages

### Notifications
- `notification_types` - Notification categories
- `notifications` - User notifications

## Database Views

The system includes several views for common queries:
- `student_info_view` - Student information with class and session
- `teacher_info_view` - Teacher information with subjects
- `class_schedule_view` - Class schedules with details
- `student_grades_view` - Student grades with details
- `attendance_summary_view` - Attendance summaries

## Stored Procedures

- `CreateStudent()` - Creates student with user account
- `CreateTeacher()` - Creates teacher with user account
- `MarkAttendance()` - Marks attendance for a class

## Triggers

- `before_ticket_insert` - Auto-generates ticket numbers
- `after_grade_insert` - Creates notifications for grade updates
- `after_course_insert` - Creates notifications for new courses

## Security Features

- Password hashing (use password_hash() function)
- Prepared statements to prevent SQL injection
- Role-based access control
- Session management
- Input validation and sanitization

## File Structure

```
Scratch_Eschool/
├── admin/           # Admin panel files
├── student/         # Student portal files
├── teacher/         # Teacher portal files
├── config/
│   └── database.php # Database configuration
├── database.sql     # Database schema
├── index.php        # Main entry point
├── login.php        # Login page
└── README.md        # This file
```

## Getting Started

1. **Create First Super Admin**
   ```sql
   -- Insert super admin user (password: admin123)
   INSERT INTO users (username, email, password_hash, first_name, last_name)
   VALUES ('admin', 'admin@school.com', '$2y$10$...', 'Super', 'Admin');
   
   -- Assign super admin role
   INSERT INTO user_role_assignments (user_id, role_id)
   VALUES (1, 1); -- Assuming role_id 1 is super_admin
   ```

2. **Add Academic Session**
   ```sql
   INSERT INTO academic_sessions (name, start_date, end_date, is_active)
   VALUES ('2025/2026', '2025-09-01', '2026-06-30', TRUE);
   ```

3. **Add Classes and Subjects**
   ```sql
   INSERT INTO classes (name) VALUES ('Class 10A'), ('Class 10B');
   INSERT INTO subjects (name, code) VALUES ('Mathematics', 'MATH101'), ('Physics', 'PHY101');
   ```

## API Endpoints (Future Implementation)

The system is designed to support RESTful API endpoints for:
- User authentication
- CRUD operations for all entities
- Real-time notifications
- Chat functionality
- File uploads

## Contributing

1. Follow the existing code structure
2. Use prepared statements for all database queries
3. Implement proper error handling
4. Add appropriate comments and documentation
5. Test thoroughly before committing

## License

This project is for educational purposes.

## Support

For technical support or questions, please create an issue in the project repository. 