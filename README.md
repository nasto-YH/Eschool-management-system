# Scratch E-School Management System

A comprehensive web-based school management system built with PHP, MySQL, and modern web technologies.

## Features

### User Management
- **Multi-role system**: Super Admin, Admin, Teacher, Student
- **Secure authentication** with password hashing
- **Session management** with role-based access control
- **User profile management**

### Academic Structure
- **Academic Sessions**: Manage study years (e.g., "2025/2026")
- **Academic Sub-sessions**: Manage semesters/trimesters (e.g., "S1", "S2", "S3")
- **Classes**: Academic levels (e.g., "2eme science", "1ere math", "3eme info")
- **Salles**: Physical classrooms (e.g., "Salle 204", "Lab 1", "Computer Lab")
- **Subjects**: Course subjects with teacher assignments

### Teacher Management
- **Teacher profiles** with qualifications and specializations
- **Subject assignments** to teachers
- **Class assignments** for specific subjects and sessions
- **Teacher performance tracking**

### Student Management
- **Student registration** with academic details
- **Class enrollment** and session management
- **Emergency contact information**
- **Student status tracking** (active/inactive)

### Schedule Management
- **Class schedules** (Emploi de temps) with time slots
- **Room assignments** to specific salles
- **Teacher-subject-class assignments**
- **Schedule conflicts detection**

### Course Management
- **Course content upload** (PDF, documents, videos, links)
- **Content organization** by subject, class, and session
- **Content publishing** controls

### Examination System
- **Exam scheduling** with room assignments
- **Multiple exam types** (Quiz, Mid-term, Final, Assignment)
- **Grade management** with percentage calculations
- **Grade history** and performance tracking

### Attendance System
- **Daily attendance tracking** by subject and class
- **Attendance status** (Present, Absent, Late, Excused)
- **Attendance reports** and statistics
- **Teacher attendance marking**

### Payment Management
- **Payment categories** (Tuition, Exam, Library, Sports fees)
- **Payment tracking** with status updates
- **Payment history** and receipts
- **Overdue payment management**

### Event Management
- **School events** with date and location
- **Event types** (Academic, Sports, Cultural, Meetings)
- **Target audience** selection
- **Event notifications**

### Communication System
- **Real-time chat** between students and teachers
- **Ticket/Service system** for support requests
- **Notification system** for updates and alerts
- **Message history** and tracking

### Administrative Features
- **Dashboard** with key statistics and metrics
- **Comprehensive reporting** and analytics
- **Data export** capabilities
- **System settings** and configuration
- **Platform customization** (logo, colors, content)

## Technical Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **UI Framework**: Bootstrap 5
- **Icons**: Font Awesome 6
- **Data Tables**: DataTables
- **Alerts**: SweetAlert2
- **Server**: Apache/Nginx (XAMPP recommended)

## Installation

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   git clone <repository-url>
   # or download and extract to your XAMPP htdocs folder
   ```

2. **Start XAMPP**
   - Start Apache and MySQL services
   - Ensure both services are running

3. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `scratch_eschool`
   - Import the `database.sql` file

4. **Configuration**
   - Edit `config/database.php` with your database credentials
   - Update connection settings if needed

5. **Create Super Admin**
   - Run the setup script: `http://localhost/Scratch_Eschoo/setup_demo_users.php`
   - This will create the first super admin user

6. **Access the System**
   - Admin Panel: `http://localhost/Scratch_Eschoo/admin/`
   - Login with the super admin credentials

## Database Structure

### Core Tables
- `users` - Base user accounts
- `user_roles` - Role definitions
- `user_role_assignments` - User-role relationships
- `platform_settings` - System configuration

### Academic Structure
- `academic_sessions` - Study years
- `academic_subsessions` - Semesters/trimesters
- `classes` - Academic levels (2eme science, 1ere math, etc.)
- `salles` - Physical classrooms (Salle 204, Lab 1, etc.)
- `subjects` - Course subjects
- `class_subjects` - Subject-class relationships

### User Management
- `teachers` - Teacher profiles and details
- `students` - Student profiles and academic info
- `teacher_subjects` - Teacher-subject assignments
- `teacher_classes` - Teacher-class-subject assignments

### Academic Operations
- `time_slots` - Schedule time periods
- `class_schedules` - Class timetables
- `courses` - Course content and materials
- `exam_types` - Types of examinations
- `exam_schedules` - Exam scheduling
- `student_grades` - Student grades and results
- `student_attendance` - Attendance records

### Financial Management
- `payment_categories` - Payment types
- `student_payments` - Payment records

### Communication
- `events` - School events
- `ticket_categories` - Support ticket types
- `tickets` - Support tickets
- `ticket_responses` - Ticket responses
- `chat_rooms` - Chat rooms
- `chat_room_participants` - Chat participants
- `chat_messages` - Chat messages
- `notification_types` - Notification categories
- `notifications` - User notifications

## Key Concepts

### Classes vs Salles
- **Classes**: Academic levels (e.g., "2eme science", "1ere math")
- **Salles**: Physical classrooms (e.g., "Salle 204", "Lab 1")

### Academic Sessions
- **Sessions**: Study years (e.g., "2025/2026")
- **Sub-sessions**: Semesters/trimesters within a year (e.g., "S1", "S2", "S3")

### User Roles
- **Super Admin**: Full system access and configuration
- **Admin**: Limited administrative access
- **Teacher**: Class and subject management
- **Student**: Access to own academic data

## Security Features

- **Password hashing** using PHP's password_hash()
- **Session management** with secure session handling
- **Role-based access control** (RBAC)
- **SQL injection prevention** using prepared statements
- **XSS protection** with proper output escaping
- **CSRF protection** for form submissions

## File Structure

```
Scratch_Eschoo/
├── admin/                 # Admin panel
│   ├── includes/         # Admin includes (header, footer)
│   ├── index.php         # Admin dashboard
│   ├── academic_sessions.php
│   ├── classes.php
│   ├── salles.php        # Classroom management
│   ├── subjects.php
│   ├── teachers.php
│   ├── students.php
│   ├── schedules.php
│   ├── exams.php
│   ├── grades.php
│   ├── attendance.php
│   ├── payments.php
│   ├── events.php
│   ├── tickets.php
│   └── settings.php
├── config/
│   └── database.php      # Database configuration
├── student/              # Student portal (future)
├── teacher/              # Teacher portal (future)
├── index.php             # Main landing page
├── login.php             # Login page
├── logout.php            # Logout script
├── database.sql          # Database schema
├── setup_demo_users.php  # Initial setup script
└── README.md
```

## Usage Guide

### For Administrators

1. **Initial Setup**
   - Import database schema
   - Create super admin account
   - Configure platform settings

2. **Academic Year Setup**
   - Create academic sessions
   - Add academic sub-sessions
   - Set up classes and salles
   - Add subjects

3. **User Management**
   - Add teachers with subject assignments
   - Register students with class assignments
   - Manage user roles and permissions

4. **Schedule Management**
   - Create time slots
   - Assign teachers to classes
   - Create class schedules with room assignments

5. **Content Management**
   - Upload course materials
   - Schedule exams
   - Manage events

### For Teachers

1. **View assigned classes and subjects**
2. **Mark student attendance**
3. **Upload course content**
4. **Grade student assignments and exams**
5. **Communicate with students via chat**

### For Students

1. **View class schedules**
2. **Access course materials**
3. **Check grades and attendance**
4. **Submit support tickets**
5. **Chat with teachers**

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check XAMPP is running
   - Verify database credentials in `config/database.php`
   - Ensure database exists

2. **Permission Errors**
   - Check file permissions
   - Ensure web server can write to upload directories

3. **Session Issues**
   - Clear browser cookies
   - Check PHP session configuration

4. **Upload Issues**
   - Check file size limits in PHP configuration
   - Verify upload directory permissions

### Support

For technical support or feature requests, please create an issue in the project repository.

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Version History

- **v1.0.0** - Initial release with core functionality
- **v1.1.0** - Added salles management and removed parent accounts
- **v1.2.0** - Enhanced schedule management and reporting

## Acknowledgments

- Bootstrap for the UI framework
- Font Awesome for icons
- DataTables for table functionality
- SweetAlert2 for enhanced alerts
- All contributors and testers

---

**Note**: This system is designed for educational institutions and should be properly secured before production deployment. 