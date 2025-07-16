-- E-School Management System Database Schema
-- Created for Scratch_Eschool

-- Drop database if exists and create new one
DROP DATABASE IF EXISTS scratch_eschool;
CREATE DATABASE scratch_eschool;
USE scratch_eschool;

-- =====================================================
-- CORE TABLES
-- =====================================================

-- Platform Settings
CREATE TABLE platform_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    logo_url VARCHAR(255),
    primary_color VARCHAR(7) DEFAULT '#007bff',
    secondary_color VARCHAR(7) DEFAULT '#6c757d',
    home_page_content TEXT,
    about_us_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Academic Sessions (Study Years)
CREATE TABLE academic_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL, -- e.g., "2025/2026"
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Academic Sub-sessions (Semesters/Trimesters)
CREATE TABLE academic_subsessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT NOT NULL,
    name VARCHAR(50) NOT NULL, -- e.g., "S1", "S2", "S3"
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE
);

-- =====================================================
-- USER MANAGEMENT
-- =====================================================

-- User Roles
CREATE TABLE user_roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE, -- 'student', 'teacher', 'admin', 'super_admin'
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users (Base table for all users)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_picture VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User Role Assignments
CREATE TABLE user_role_assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES user_roles(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_role (user_id, role_id)
);

-- =====================================================
-- ACADEMIC STRUCTURE
-- =====================================================

-- Classes (Academic Levels)
CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "2eme science", "1ere math", "3eme info"
    description TEXT,
    capacity INT DEFAULT 30,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Salles (Physical Classrooms)
CREATE TABLE salles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL, -- e.g., "Salle 204", "Salle 105", "Lab 1"
    capacity INT DEFAULT 30,
    room_type ENUM('classroom', 'laboratory', 'computer_lab', 'auditorium', 'other') DEFAULT 'classroom',
    building VARCHAR(50),
    floor VARCHAR(10),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Subjects
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "Mathematics", "Physics"
    code VARCHAR(20) UNIQUE NOT NULL, -- e.g., "MATH101"
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Class-Subject Assignments
CREATE TABLE class_subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_class_subject (class_id, subject_id)
);

-- =====================================================
-- TEACHER MANAGEMENT
-- =====================================================

-- Teachers (Extended user info)
CREATE TABLE teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    hire_date DATE NOT NULL,
    qualification TEXT,
    specialization TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Teacher-Subject Assignments
CREATE TABLE teacher_subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id INT NOT NULL,
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_teacher_subject (teacher_id, subject_id)
);

-- Teacher-Class Assignments
CREATE TABLE teacher_classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_teacher_class_subject_session (teacher_id, class_id, subject_id, academic_session_id)
);

-- =====================================================
-- STUDENT MANAGEMENT
-- =====================================================

-- Students (Extended user info)
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    class_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    emergency_contact VARCHAR(20),
    emergency_contact_name VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE
);

-- =====================================================
-- SCHEDULE MANAGEMENT
-- =====================================================

-- Time Slots
CREATE TABLE time_slots (
    id INT PRIMARY KEY AUTO_INCREMENT,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Class Schedule (Emploi de temps)
CREATE TABLE class_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    salle_id INT NOT NULL,
    time_slot_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (salle_id) REFERENCES salles(id) ON DELETE CASCADE,
    FOREIGN KEY (time_slot_id) REFERENCES time_slots(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_schedule (class_id, time_slot_id, academic_session_id)
);

-- =====================================================
-- COURSES AND CONTENT
-- =====================================================

-- Courses
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    academic_subsession_id INT NOT NULL,
    content_url VARCHAR(255),
    file_type ENUM('pdf', 'doc', 'ppt', 'video', 'link', 'other'),
    is_published BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_subsession_id) REFERENCES academic_subsessions(id) ON DELETE CASCADE
);

-- =====================================================
-- EXAMINATIONS AND GRADES
-- =====================================================

-- Exam Types
CREATE TABLE exam_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "Mid-term", "Final", "Quiz"
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Exam Schedule
CREATE TABLE exam_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    salle_id INT NOT NULL,
    exam_type_id INT NOT NULL,
    academic_session_id INT NOT NULL,
    academic_subsession_id INT NOT NULL,
    exam_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    total_marks DECIMAL(5,2) NOT NULL,
    passing_marks DECIMAL(5,2) NOT NULL,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (salle_id) REFERENCES salles(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_type_id) REFERENCES exam_types(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_subsession_id) REFERENCES academic_subsessions(id) ON DELETE CASCADE
);

-- Student Grades/Results
CREATE TABLE student_grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    exam_schedule_id INT NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    percentage DECIMAL(5,2) NULL,
    grade VARCHAR(2),
    remarks TEXT,
    created_by INT NOT NULL, -- teacher_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_schedule_id) REFERENCES exam_schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_exam (student_id, exam_schedule_id)
);

-- =====================================================
-- ATTENDANCE
-- =====================================================

-- Student Attendance
CREATE TABLE student_attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    remarks TEXT,
    created_by INT NOT NULL, -- teacher_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (student_id, class_id, subject_id, date)
);

-- =====================================================
-- PAYMENTS
-- =====================================================

-- Payment Categories
CREATE TABLE payment_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "Tuition Fee", "Exam Fee", "Library Fee"
    description TEXT,
    amount DECIMAL(10,2) NOT NULL,
    is_recurring BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student Payments
CREATE TABLE student_payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    payment_category_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cash', 'bank_transfer', 'online', 'check') DEFAULT 'cash',
    transaction_id VARCHAR(100),
    receipt_url VARCHAR(255),
    remarks TEXT,
    created_by INT NOT NULL, -- admin_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_category_id) REFERENCES payment_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- EVENTS
-- =====================================================

-- Events
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    location VARCHAR(255),
    event_type ENUM('academic', 'sports', 'cultural', 'meeting', 'other'),
    target_audience ENUM('all', 'students', 'teachers', 'specific_class'),
    class_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL, -- admin_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- TICKETS/SERVICES
-- =====================================================

-- Ticket Categories
CREATE TABLE ticket_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "Technical Issue", "Academic Query", "Payment Issue"
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tickets
CREATE TABLE tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_number VARCHAR(20) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category_id INT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    created_by INT NOT NULL, -- user_id
    assigned_to INT NULL, -- admin_id or teacher_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES ticket_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- Ticket Responses
CREATE TABLE ticket_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    response TEXT NOT NULL,
    created_by INT NOT NULL, -- user_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- CHAT SYSTEM
-- =====================================================

-- Chat Rooms
CREATE TABLE chat_rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_name VARCHAR(255),
    room_type ENUM('student_teacher', 'admin_user') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Chat Room Participants
CREATE TABLE chat_room_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_room_participant (room_id, user_id)
);

-- Chat Messages
CREATE TABLE chat_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    message_type ENUM('text', 'file', 'image') DEFAULT 'text',
    file_url VARCHAR(255) NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- NOTIFICATIONS
-- =====================================================

-- Notification Types
CREATE TABLE notification_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL, -- e.g., "grade_update", "course_update", "attendance_update"
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_entity_type ENUM('grade', 'course', 'attendance', 'schedule', 'exam', 'chat', 'ticket', 'payment', 'event') NULL,
    related_entity_id INT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (type_id) REFERENCES notification_types(id) ON DELETE CASCADE
);

-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Insert default user roles
INSERT INTO user_roles (name, description) VALUES
('super_admin', 'Super Administrator with full system access'),
('admin', 'Administrator with limited system access'),
('teacher', 'Teacher with class and subject management access'),
('student', 'Student with limited access to their own data');

-- Insert default platform settings
INSERT INTO platform_settings (logo_url, primary_color, secondary_color, home_page_content, about_us_content) VALUES
('/assets/images/logo.png', '#007bff', '#6c757d', 'Welcome to Scratch E-School', 'About Scratch E-School');

-- Insert default exam types
INSERT INTO exam_types (name, description) VALUES
('Quiz', 'Short assessment test'),
('Mid-term', 'Mid-semester examination'),
('Final', 'End of semester examination'),
('Assignment', 'Project or assignment evaluation');

-- Insert default ticket categories
INSERT INTO ticket_categories (name, description) VALUES
('Technical Issue', 'Problems with system access or functionality'),
('Academic Query', 'Questions about courses, grades, or academic matters'),
('Payment Issue', 'Problems with payments or billing'),
('General Inquiry', 'General questions and information requests');

-- Insert default notification types
INSERT INTO notification_types (name, description) VALUES
('grade_update', 'Notification when grades are updated'),
('course_update', 'Notification when new courses are added'),
('attendance_update', 'Notification when attendance is marked'),
('schedule_update', 'Notification when schedule changes'),
('exam_update', 'Notification when exam schedule changes'),
('chat_message', 'Notification for new chat messages'),
('ticket_update', 'Notification for ticket status changes'),
('payment_update', 'Notification for payment status changes'),
('event_update', 'Notification for new events');

-- Insert default time slots (example for a typical school day)
INSERT INTO time_slots (start_time, end_time, day_of_week) VALUES
('08:00:00', '09:00:00', 'monday'),
('09:00:00', '10:00:00', 'monday'),
('10:00:00', '11:00:00', 'monday'),
('11:00:00', '12:00:00', 'monday'),
('14:00:00', '15:00:00', 'monday'),
('15:00:00', '16:00:00', 'monday'),
('08:00:00', '09:00:00', 'tuesday'),
('09:00:00', '10:00:00', 'tuesday'),
('10:00:00', '11:00:00', 'tuesday'),
('11:00:00', '12:00:00', 'tuesday'),
('14:00:00', '15:00:00', 'tuesday'),
('15:00:00', '16:00:00', 'tuesday'),
('08:00:00', '09:00:00', 'wednesday'),
('09:00:00', '10:00:00', 'wednesday'),
('10:00:00', '11:00:00', 'wednesday'),
('11:00:00', '12:00:00', 'wednesday'),
('14:00:00', '15:00:00', 'wednesday'),
('15:00:00', '16:00:00', 'wednesday'),
('08:00:00', '09:00:00', 'thursday'),
('09:00:00', '10:00:00', 'thursday'),
('10:00:00', '11:00:00', 'thursday'),
('11:00:00', '12:00:00', 'thursday'),
('14:00:00', '15:00:00', 'thursday'),
('15:00:00', '16:00:00', 'thursday'),
('08:00:00', '09:00:00', 'friday'),
('09:00:00', '10:00:00', 'friday'),
('10:00:00', '11:00:00', 'friday'),
('11:00:00', '12:00:00', 'friday'),
('14:00:00', '15:00:00', 'friday'),
('15:00:00', '16:00:00', 'friday');

-- Insert default payment categories
INSERT INTO payment_categories (name, description, amount, is_recurring) VALUES
('Tuition Fee', 'Monthly tuition fee', 500.00, TRUE),
('Exam Fee', 'Examination fee per semester', 100.00, FALSE),
('Library Fee', 'Annual library membership fee', 50.00, FALSE),
('Sports Fee', 'Annual sports facility fee', 75.00, FALSE);

-- Insert sample classes
INSERT INTO classes (name, description, capacity) VALUES
('2eme science', 'Second year science class', 30),
('1ere math', 'First year mathematics class', 25),
('3eme info', 'Third year computer science class', 20),
('2eme math', 'Second year mathematics class', 28);

-- Insert sample salles
INSERT INTO salles (name, capacity, room_type, building, floor) VALUES
('Salle 204', 30, 'classroom', 'Building A', '2'),
('Salle 105', 25, 'classroom', 'Building A', '1'),
('Lab 1', 20, 'laboratory', 'Building B', '1'),
('Salle 301', 35, 'classroom', 'Building A', '3'),
('Computer Lab', 15, 'computer_lab', 'Building C', '1');

-- =====================================================
-- CREATE INDEXES FOR PERFORMANCE
-- =====================================================

-- User indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_active ON users(is_active);

-- Student indexes
CREATE INDEX idx_students_student_id ON students(student_id);
CREATE INDEX idx_students_class ON students(class_id);
CREATE INDEX idx_students_session ON students(academic_session_id);

-- Teacher indexes
CREATE INDEX idx_teachers_employee_id ON teachers(employee_id);
CREATE INDEX idx_teachers_user_id ON teachers(user_id);

-- Schedule indexes
CREATE INDEX idx_class_schedules_class ON class_schedules(class_id);
CREATE INDEX idx_class_schedules_teacher ON class_schedules(teacher_id);
CREATE INDEX idx_class_schedules_session ON class_schedules(academic_session_id);
CREATE INDEX idx_class_schedules_salle ON class_schedules(salle_id);

-- Grade indexes
CREATE INDEX idx_student_grades_student ON student_grades(student_id);
CREATE INDEX idx_student_grades_exam ON student_grades(exam_schedule_id);

-- Attendance indexes
CREATE INDEX idx_attendance_student ON student_attendance(student_id);
CREATE INDEX idx_attendance_date ON student_attendance(date);
CREATE INDEX idx_attendance_class_subject ON student_attendance(class_id, subject_id);

-- Payment indexes
CREATE INDEX idx_payments_student ON student_payments(student_id);
CREATE INDEX idx_payments_status ON student_payments(status);
CREATE INDEX idx_payments_date ON student_payments(payment_date);

-- Ticket indexes
CREATE INDEX idx_tickets_created_by ON tickets(created_by);
CREATE INDEX idx_tickets_status ON tickets(status);
CREATE INDEX idx_tickets_assigned_to ON tickets(assigned_to);

-- Notification indexes
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(is_read);

-- Chat indexes
CREATE INDEX idx_chat_messages_room ON chat_messages(room_id);
CREATE INDEX idx_chat_messages_sender ON chat_messages(sender_id);
CREATE INDEX idx_chat_messages_read ON chat_messages(is_read);

-- =====================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- =====================================================

-- View for student information with class and session
CREATE VIEW student_info_view AS
SELECT 
    s.id,
    s.student_id,
    u.first_name,
    u.last_name,
    u.email,
    u.phone,
    c.name as class_name,
    acs.name as session_name,
    s.enrollment_date,
    s.is_active
FROM students s
JOIN users u ON s.user_id = u.id
JOIN classes c ON s.class_id = c.id
JOIN academic_sessions acs ON s.academic_session_id = acs.id;

-- View for teacher information with subjects
CREATE VIEW teacher_info_view AS
SELECT 
    t.id,
    t.employee_id,
    u.first_name,
    u.last_name,
    u.email,
    u.phone,
    t.hire_date,
    t.qualification,
    t.specialization,
    GROUP_CONCAT(s.name SEPARATOR ', ') as subjects
FROM teachers t
JOIN users u ON t.user_id = u.id
LEFT JOIN teacher_subjects ts ON t.id = ts.teacher_id
LEFT JOIN subjects s ON ts.subject_id = s.id
GROUP BY t.id;

-- View for class schedule with details
CREATE VIEW class_schedule_view AS
SELECT 
    cs.id,
    c.name as class_name,
    s.name as subject_name,
    CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
    sal.name as salle_name,
    ts.start_time,
    ts.end_time,
    ts.day_of_week,
    acs.name as session_name
FROM class_schedules cs
JOIN classes c ON cs.class_id = c.id
JOIN subjects s ON cs.subject_id = s.id
JOIN teachers t ON cs.teacher_id = t.id
JOIN users u ON t.user_id = u.id
JOIN salles sal ON cs.salle_id = sal.id
JOIN time_slots ts ON cs.time_slot_id = ts.id
JOIN academic_sessions acs ON cs.academic_session_id = acs.id;

-- View for student grades with details
CREATE VIEW student_grades_view AS
SELECT 
    sg.id,
    s.student_id,
    CONCAT(u.first_name, ' ', u.last_name) as student_name,
    sub.name as subject_name,
    c.name as class_name,
    et.name as exam_type,
    es.title as exam_title,
    sg.marks_obtained,
    es.total_marks,
    CASE 
        WHEN sg.percentage IS NOT NULL THEN sg.percentage
        ELSE ROUND((sg.marks_obtained / es.total_marks) * 100, 2)
    END as percentage,
    sg.grade,
    es.exam_date,
    CONCAT(tu.first_name, ' ', tu.last_name) as teacher_name
FROM student_grades sg
JOIN students s ON sg.student_id = s.id
JOIN users u ON s.user_id = u.id
JOIN exam_schedules es ON sg.exam_schedule_id = es.id
JOIN subjects sub ON es.subject_id = sub.id
JOIN classes c ON es.class_id = c.id
JOIN exam_types et ON es.exam_type_id = et.id
JOIN teachers t ON sg.created_by = t.id
JOIN users tu ON t.user_id = tu.id;

-- View for attendance summary
CREATE VIEW attendance_summary_view AS
SELECT 
    sa.student_id,
    CONCAT(u.first_name, ' ', u.last_name) as student_name,
    c.name as class_name,
    sub.name as subject_name,
    sa.date,
    COUNT(CASE WHEN sa.status = 'present' THEN 1 END) as present_count,
    COUNT(CASE WHEN sa.status = 'absent' THEN 1 END) as absent_count,
    COUNT(CASE WHEN sa.status = 'late' THEN 1 END) as late_count,
    COUNT(CASE WHEN sa.status = 'excused' THEN 1 END) as excused_count,
    COUNT(*) as total_sessions
FROM student_attendance sa
JOIN students s ON sa.student_id = s.id
JOIN users u ON s.user_id = u.id
JOIN classes c ON sa.class_id = c.id
JOIN subjects sub ON sa.subject_id = sub.id
GROUP BY sa.student_id, sa.class_id, sa.subject_id, sa.date;

-- =====================================================
-- STORED PROCEDURES
-- =====================================================

DELIMITER //

-- Procedure to create a new student with user account
CREATE PROCEDURE CreateStudent(
    IN p_username VARCHAR(50),
    IN p_email VARCHAR(100),
    IN p_password_hash VARCHAR(255),
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_phone VARCHAR(20),
    IN p_student_id VARCHAR(20),
    IN p_class_id INT,
    IN p_session_id INT,
    IN p_enrollment_date DATE,
    IN p_date_of_birth DATE,
    IN p_gender ENUM('male', 'female', 'other')
)
BEGIN
    DECLARE v_user_id INT;
    DECLARE v_student_role_id INT;
    
    -- Start transaction
    START TRANSACTION;
    
    -- Create user account
    INSERT INTO users (username, email, password_hash, first_name, last_name, phone)
    VALUES (p_username, p_email, p_password_hash, p_first_name, p_last_name, p_phone);
    
    SET v_user_id = LAST_INSERT_ID();
    
    -- Assign student role
    SELECT id INTO v_student_role_id FROM user_roles WHERE name = 'student';
    INSERT INTO user_role_assignments (user_id, role_id) VALUES (v_user_id, v_student_role_id);
    
    -- Create student record
    INSERT INTO students (user_id, student_id, class_id, academic_session_id, enrollment_date, date_of_birth, gender)
    VALUES (v_user_id, p_student_id, p_class_id, p_session_id, p_enrollment_date, p_date_of_birth, p_gender);
    
    COMMIT;
END //

-- Procedure to create a new teacher with user account
CREATE PROCEDURE CreateTeacher(
    IN p_username VARCHAR(50),
    IN p_email VARCHAR(100),
    IN p_password_hash VARCHAR(255),
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_phone VARCHAR(20),
    IN p_employee_id VARCHAR(20),
    IN p_hire_date DATE,
    IN p_qualification TEXT,
    IN p_specialization TEXT
)
BEGIN
    DECLARE v_user_id INT;
    DECLARE v_teacher_role_id INT;
    
    -- Start transaction
    START TRANSACTION;
    
    -- Create user account
    INSERT INTO users (username, email, password_hash, first_name, last_name, phone)
    VALUES (p_username, p_email, p_password_hash, p_first_name, p_last_name, p_phone);
    
    SET v_user_id = LAST_INSERT_ID();
    
    -- Assign teacher role
    SELECT id INTO v_teacher_role_id FROM user_roles WHERE name = 'teacher';
    INSERT INTO user_role_assignments (user_id, role_id) VALUES (v_user_id, v_teacher_role_id);
    
    -- Create teacher record
    INSERT INTO teachers (user_id, employee_id, hire_date, qualification, specialization)
    VALUES (v_user_id, p_employee_id, p_hire_date, p_qualification, p_specialization);
    
    COMMIT;
END //

-- Procedure to mark attendance for a class
CREATE PROCEDURE MarkAttendance(
    IN p_class_id INT,
    IN p_subject_id INT,
    IN p_teacher_id INT,
    IN p_date DATE,
    IN p_attendance_data JSON
)
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE v_student_id INT;
    DECLARE v_status VARCHAR(20);
    DECLARE v_remarks TEXT;
    
    -- Start transaction
    START TRANSACTION;
    
    -- Loop through attendance data
    WHILE i < JSON_LENGTH(p_attendance_data) DO
        SET v_student_id = JSON_EXTRACT(p_attendance_data, CONCAT('$[', i, '].student_id'));
        SET v_status = JSON_EXTRACT(p_attendance_data, CONCAT('$[', i, '].status'));
        SET v_remarks = JSON_EXTRACT(p_attendance_data, CONCAT('$[', i, '].remarks'));
        
        -- Insert or update attendance record
        INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by)
        VALUES (v_student_id, p_class_id, p_subject_id, p_teacher_id, p_date, v_status, v_remarks, p_teacher_id)
        ON DUPLICATE KEY UPDATE
        status = v_status,
        remarks = v_remarks,
        updated_at = CURRENT_TIMESTAMP;
        
        SET i = i + 1;
    END WHILE;
    
    COMMIT;
END //

DELIMITER ;

-- =====================================================
-- TRIGGERS
-- =====================================================

DELIMITER //

-- Trigger to automatically generate ticket number
CREATE TRIGGER before_ticket_insert
BEFORE INSERT ON tickets
FOR EACH ROW
BEGIN
    IF NEW.ticket_number IS NULL OR NEW.ticket_number = '' THEN
        SET NEW.ticket_number = CONCAT('TKT-', YEAR(CURRENT_DATE), '-', LPAD((SELECT COUNT(*) + 1 FROM tickets WHERE YEAR(created_at) = YEAR(CURRENT_DATE)), 4, '0'));
    END IF;
END //

-- Trigger to update notification when grade is added/updated
CREATE TRIGGER after_grade_insert
AFTER INSERT ON student_grades
FOR EACH ROW
BEGIN
    DECLARE v_notification_type_id INT;
    DECLARE v_student_user_id INT;
    
    -- Get notification type ID for grade updates
    SELECT id INTO v_notification_type_id FROM notification_types WHERE name = 'grade_update';
    
    -- Get student's user ID
    SELECT user_id INTO v_student_user_id FROM students WHERE id = NEW.student_id;
    
    -- Create notification for student
    INSERT INTO notifications (user_id, type_id, title, message, related_entity_type, related_entity_id)
    VALUES (v_student_user_id, v_notification_type_id, 'Grade Updated', 'Your grade has been updated for an exam.', 'grade', NEW.id);
END //

-- Trigger to update notification when course is added
CREATE TRIGGER after_course_insert
AFTER INSERT ON courses
FOR EACH ROW
BEGIN
    DECLARE v_notification_type_id INT;
    DECLARE v_student_user_id INT;
    DECLARE done INT DEFAULT FALSE;
    DECLARE student_cursor CURSOR FOR
        SELECT s.user_id FROM students s WHERE s.class_id = NEW.class_id AND s.is_active = TRUE;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    -- Get notification type ID for course updates
    SELECT id INTO v_notification_type_id FROM notification_types WHERE name = 'course_update';
    
    -- Create notifications for all students in the class
    OPEN student_cursor;
    read_loop: LOOP
        FETCH student_cursor INTO v_student_user_id;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        INSERT INTO notifications (user_id, type_id, title, message, related_entity_type, related_entity_id)
        VALUES (v_student_user_id, v_notification_type_id, 'New Course Available', 'A new course has been added to your class.', 'course', NEW.id);
    END LOOP;
    CLOSE student_cursor;
END //

DELIMITER ;

-- =====================================================
-- FINAL COMMENTS
-- =====================================================

/*
This database schema provides a comprehensive foundation for the Scratch E-School management system.

Key Features:
1. Multi-role user management (Super Admin, Admin, Teacher, Student)
2. Academic session and subsession management
3. Class (academic level) and Salle (physical classroom) management
4. Comprehensive schedule management
5. Course content management
6. Examination and grading system
7. Attendance tracking
8. Payment management
9. Event management
10. Ticket/Service system
11. Real-time chat system
12. Notification system

The schema includes:
- 25 main tables
- 5 views for common queries
- 3 stored procedures for common operations
- 4 triggers for automation
- Comprehensive indexing for performance
- Default data for system initialization

To use this database:
1. Run this SQL script to create the database and all tables
2. The system will be ready with default roles, settings, and categories
3. Create your first super admin user manually or through your application
4. Start adding academic sessions, classes, salles, subjects, and other data through your application

Security considerations:
- All passwords should be hashed before storing
- Implement proper authentication and authorization
- Use prepared statements to prevent SQL injection
- Implement proper session management
- Regular database backups are recommended
*/ 