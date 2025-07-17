-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 17, 2025 at 02:23 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `scratch_eschool`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `CreateStudent` (IN `p_username` VARCHAR(50), IN `p_email` VARCHAR(100), IN `p_password_hash` VARCHAR(255), IN `p_first_name` VARCHAR(50), IN `p_last_name` VARCHAR(50), IN `p_phone` VARCHAR(20), IN `p_student_id` VARCHAR(20), IN `p_class_id` INT, IN `p_session_id` INT, IN `p_enrollment_date` DATE, IN `p_date_of_birth` DATE, IN `p_gender` ENUM('male','female','other'))   BEGIN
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
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `CreateTeacher` (IN `p_username` VARCHAR(50), IN `p_email` VARCHAR(100), IN `p_password_hash` VARCHAR(255), IN `p_first_name` VARCHAR(50), IN `p_last_name` VARCHAR(50), IN `p_phone` VARCHAR(20), IN `p_employee_id` VARCHAR(20), IN `p_hire_date` DATE, IN `p_qualification` TEXT, IN `p_specialization` TEXT)   BEGIN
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
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `MarkAttendance` (IN `p_class_id` INT, IN `p_subject_id` INT, IN `p_teacher_id` INT, IN `p_date` DATE, IN `p_attendance_data` JSON)   BEGIN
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
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `academic_sessions`
--

CREATE TABLE `academic_sessions` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_sessions`
--

INSERT INTO `academic_sessions` (`id`, `name`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, '2025/2026', '2025-09-01', '2026-06-30', 1, '2025-07-16 23:53:19', '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `academic_subsessions`
--

CREATE TABLE `academic_subsessions` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `attendance_summary_view`
-- (See below for the actual view)
--
CREATE TABLE `attendance_summary_view` (
`student_id` int(11)
,`student_name` varchar(101)
,`class_name` varchar(50)
,`subject_name` varchar(100)
,`date` date
,`present_count` bigint(21)
,`absent_count` bigint(21)
,`late_count` bigint(21)
,`excused_count` bigint(21)
,`total_sessions` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `message_type` enum('text','file','image') DEFAULT 'text',
  `file_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_rooms`
--

CREATE TABLE `chat_rooms` (
  `id` int(11) NOT NULL,
  `room_name` varchar(255) DEFAULT NULL,
  `room_type` enum('student_teacher','parent_teacher','admin_user') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_room_participants`
--

CREATE TABLE `chat_room_participants` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(11) DEFAULT 30,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `name`, `description`, `capacity`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Class 10A', 'Default Demo Class', 30, 1, '2025-07-16 23:53:19', '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `time_slot_id` int(11) NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `academic_session_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `salle_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `class_schedule_view`
-- (See below for the actual view)
--
CREATE TABLE `class_schedule_view` (
`id` int(11)
,`class_name` varchar(50)
,`subject_name` varchar(100)
,`teacher_name` varchar(101)
,`start_time` time
,`end_time` time
,`day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday')
,`room` varchar(50)
,`session_name` varchar(50)
);

-- --------------------------------------------------------

--
-- Table structure for table `class_subjects`
--

CREATE TABLE `class_subjects` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `academic_subsession_id` int(11) NOT NULL,
  `content_url` varchar(255) DEFAULT NULL,
  `file_type` enum('pdf','doc','ppt','video','link','other') DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `courses`
--
DELIMITER $$
CREATE TRIGGER `after_course_insert` AFTER INSERT ON `courses` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `event_type` enum('academic','sports','cultural','meeting','other') DEFAULT NULL,
  `target_audience` enum('all','students','teachers','parents','specific_class') DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `exam_type_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `academic_subsession_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `total_marks` decimal(5,2) NOT NULL,
  `passing_marks` decimal(5,2) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `salle_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_types`
--

CREATE TABLE `exam_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_types`
--

INSERT INTO `exam_types` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Quiz', 'Short assessment test', '2025-07-16 23:52:49'),
(2, 'Mid-term', 'Mid-semester examination', '2025-07-16 23:52:49'),
(3, 'Final', 'End of semester examination', '2025-07-16 23:52:49'),
(4, 'Assignment', 'Project or assignment evaluation', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_entity_type` enum('grade','course','attendance','schedule','exam','chat','ticket','payment','event') DEFAULT NULL,
  `related_entity_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_types`
--

CREATE TABLE `notification_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification_types`
--

INSERT INTO `notification_types` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'grade_update', 'Notification when grades are updated', '2025-07-16 23:52:49'),
(2, 'course_update', 'Notification when new courses are added', '2025-07-16 23:52:49'),
(3, 'attendance_update', 'Notification when attendance is marked', '2025-07-16 23:52:49'),
(4, 'schedule_update', 'Notification when schedule changes', '2025-07-16 23:52:49'),
(5, 'exam_update', 'Notification when exam schedule changes', '2025-07-16 23:52:49'),
(6, 'chat_message', 'Notification for new chat messages', '2025-07-16 23:52:49'),
(7, 'ticket_update', 'Notification for ticket status changes', '2025-07-16 23:52:49'),
(8, 'payment_update', 'Notification for payment status changes', '2025-07-16 23:52:49'),
(9, 'event_update', 'Notification for new events', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `parent_student_relationships`
--

CREATE TABLE `parent_student_relationships` (
  `id` int(11) NOT NULL,
  `parent_user_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `relationship_type` enum('father','mother','guardian','other') DEFAULT NULL,
  `is_primary_contact` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parent_student_relationships`
--

INSERT INTO `parent_student_relationships` (`id`, `parent_user_id`, `student_id`, `relationship_type`, `is_primary_contact`, `created_at`) VALUES
(1, 4, 1, 'father', 1, '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `payment_categories`
--

CREATE TABLE `payment_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `is_recurring` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_categories`
--

INSERT INTO `payment_categories` (`id`, `name`, `description`, `amount`, `is_recurring`, `created_at`) VALUES
(1, 'Tuition Fee', 'Monthly tuition fee', 500.00, 1, '2025-07-16 23:52:49'),
(2, 'Exam Fee', 'Examination fee per semester', 100.00, 0, '2025-07-16 23:52:49'),
(3, 'Library Fee', 'Annual library membership fee', 50.00, 0, '2025-07-16 23:52:49'),
(4, 'Sports Fee', 'Annual sports facility fee', 75.00, 0, '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `platform_settings`
--

CREATE TABLE `platform_settings` (
  `id` int(11) NOT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `primary_color` varchar(7) DEFAULT '#007bff',
  `secondary_color` varchar(7) DEFAULT '#6c757d',
  `home_page_content` text DEFAULT NULL,
  `about_us_content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `platform_settings`
--

INSERT INTO `platform_settings` (`id`, `logo_url`, `primary_color`, `secondary_color`, `home_page_content`, `about_us_content`, `created_at`, `updated_at`) VALUES
(1, '/assets/images/logo.png', '#007bff', '#6c757d', 'Welcome to Scratch E-School', 'About Scratch E-School', '2025-07-16 23:52:49', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `salles`
--

CREATE TABLE `salles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `capacity` int(11) DEFAULT 30,
  `room_type` enum('classroom','laboratory','computer_lab','auditorium','other') DEFAULT 'classroom',
  `building` varchar(50) DEFAULT NULL,
  `floor` varchar(10) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salles`
--

INSERT INTO `salles` (`id`, `name`, `capacity`, `room_type`, `building`, `floor`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Salle 204', 30, 'classroom', 'Building A', '2', 1, '2025-07-17 00:19:27', '2025-07-17 00:19:27'),
(2, 'Salle 105', 25, 'classroom', 'Building A', '1', 1, '2025-07-17 00:19:27', '2025-07-17 00:19:27'),
(3, 'Lab 1', 20, 'laboratory', 'Building B', '1', 1, '2025-07-17 00:19:27', '2025-07-17 00:19:27'),
(4, 'Salle 301', 35, 'computer_lab', 'Building A', '3', 1, '2025-07-17 00:19:27', '2025-07-17 00:19:27'),
(5, 'Computer Lab', 15, 'computer_lab', 'Building C', '1', 1, '2025-07-17 00:19:27', '2025-07-17 00:19:27');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `class_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `student_id`, `class_id`, `academic_session_id`, `enrollment_date`, `date_of_birth`, `gender`, `emergency_contact`, `emergency_contact_name`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 3, 'STU0003', 1, 1, '2025-07-17', NULL, NULL, NULL, NULL, 1, '2025-07-16 23:53:19', '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `student_attendance`
--

CREATE TABLE `student_attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late','excused') NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_grades`
--

CREATE TABLE `student_grades` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `exam_schedule_id` int(11) NOT NULL,
  `marks_obtained` decimal(5,2) NOT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `grade` varchar(2) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `student_grades`
--
DELIMITER $$
CREATE TRIGGER `after_grade_insert` AFTER INSERT ON `student_grades` FOR EACH ROW BEGIN
    DECLARE v_notification_type_id INT;
    DECLARE v_student_user_id INT;
    
    -- Get notification type ID for grade updates
    SELECT id INTO v_notification_type_id FROM notification_types WHERE name = 'grade_update';
    
    -- Get student's user ID
    SELECT user_id INTO v_student_user_id FROM students WHERE id = NEW.student_id;
    
    -- Create notification for student
    INSERT INTO notifications (user_id, type_id, title, message, related_entity_type, related_entity_id)
    VALUES (v_student_user_id, v_notification_type_id, 'Grade Updated', 'Your grade has been updated for an exam.', 'grade', NEW.id);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `student_grades_view`
-- (See below for the actual view)
--
CREATE TABLE `student_grades_view` (
`id` int(11)
,`student_id` varchar(20)
,`student_name` varchar(101)
,`subject_name` varchar(100)
,`class_name` varchar(50)
,`exam_type` varchar(100)
,`exam_title` varchar(255)
,`marks_obtained` decimal(5,2)
,`total_marks` decimal(5,2)
,`percentage` decimal(11,2)
,`grade` varchar(2)
,`exam_date` date
,`teacher_name` varchar(101)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `student_info_view`
-- (See below for the actual view)
--
CREATE TABLE `student_info_view` (
`id` int(11)
,`student_id` varchar(20)
,`first_name` varchar(50)
,`last_name` varchar(50)
,`email` varchar(100)
,`phone` varchar(20)
,`class_name` varchar(50)
,`session_name` varchar(50)
,`enrollment_date` date
,`is_active` tinyint(1)
);

-- --------------------------------------------------------

--
-- Table structure for table `student_payments`
--

CREATE TABLE `student_payments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `payment_category_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('pending','paid','overdue','cancelled') DEFAULT 'pending',
  `payment_method` enum('cash','bank_transfer','online','check') DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `receipt_url` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `employee_id` varchar(20) NOT NULL,
  `hire_date` date NOT NULL,
  `qualification` text DEFAULT NULL,
  `specialization` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `user_id`, `employee_id`, `hire_date`, `qualification`, `specialization`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 'EMP0002', '2025-07-17', 'Master of Education', 'Mathematics', 1, '2025-07-16 23:53:19', '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_classes`
--

CREATE TABLE `teacher_classes` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `teacher_info_view`
-- (See below for the actual view)
--
CREATE TABLE `teacher_info_view` (
`id` int(11)
,`employee_id` varchar(20)
,`first_name` varchar(50)
,`last_name` varchar(50)
,`email` varchar(100)
,`phone` varchar(20)
,`hire_date` date
,`qualification` text
,`specialization` text
,`subjects` mediumtext
);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_subjects`
--

CREATE TABLE `teacher_subjects` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL,
  `ticket_number` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `category_id` int(11) NOT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('open','in_progress','resolved','closed') DEFAULT 'open',
  `created_by` int(11) NOT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `tickets`
--
DELIMITER $$
CREATE TRIGGER `before_ticket_insert` BEFORE INSERT ON `tickets` FOR EACH ROW BEGIN
    IF NEW.ticket_number IS NULL OR NEW.ticket_number = '' THEN
        SET NEW.ticket_number = CONCAT('TKT-', YEAR(CURRENT_DATE), '-', LPAD((SELECT COUNT(*) + 1 FROM tickets WHERE YEAR(created_at) = YEAR(CURRENT_DATE)), 4, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ticket_categories`
--

CREATE TABLE `ticket_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ticket_categories`
--

INSERT INTO `ticket_categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Technical Issue', 'Problems with system access or functionality', '2025-07-16 23:52:49'),
(2, 'Academic Query', 'Questions about courses, grades, or academic matters', '2025-07-16 23:52:49'),
(3, 'Payment Issue', 'Problems with payments or billing', '2025-07-16 23:52:49'),
(4, 'General Inquiry', 'General questions and information requests', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_responses`
--

CREATE TABLE `ticket_responses` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `response` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `time_slots`
--

CREATE TABLE `time_slots` (
  `id` int(11) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `time_slots`
--

INSERT INTO `time_slots` (`id`, `start_time`, `end_time`, `day_of_week`, `created_at`) VALUES
(1, '08:00:00', '09:00:00', 'monday', '2025-07-16 23:52:49'),
(2, '09:00:00', '10:00:00', 'monday', '2025-07-16 23:52:49'),
(3, '10:00:00', '11:00:00', 'monday', '2025-07-16 23:52:49'),
(4, '11:00:00', '12:00:00', 'monday', '2025-07-16 23:52:49'),
(5, '14:00:00', '15:00:00', 'monday', '2025-07-16 23:52:49'),
(6, '15:00:00', '16:00:00', 'monday', '2025-07-16 23:52:49'),
(7, '08:00:00', '09:00:00', 'tuesday', '2025-07-16 23:52:49'),
(8, '09:00:00', '10:00:00', 'tuesday', '2025-07-16 23:52:49'),
(9, '10:00:00', '11:00:00', 'tuesday', '2025-07-16 23:52:49'),
(10, '11:00:00', '12:00:00', 'tuesday', '2025-07-16 23:52:49'),
(11, '14:00:00', '15:00:00', 'tuesday', '2025-07-16 23:52:49'),
(12, '15:00:00', '16:00:00', 'tuesday', '2025-07-16 23:52:49'),
(13, '08:00:00', '09:00:00', 'wednesday', '2025-07-16 23:52:49'),
(14, '09:00:00', '10:00:00', 'wednesday', '2025-07-16 23:52:49'),
(15, '10:00:00', '11:00:00', 'wednesday', '2025-07-16 23:52:49'),
(16, '11:00:00', '12:00:00', 'wednesday', '2025-07-16 23:52:49'),
(17, '14:00:00', '15:00:00', 'wednesday', '2025-07-16 23:52:49'),
(18, '15:00:00', '16:00:00', 'wednesday', '2025-07-16 23:52:49'),
(19, '08:00:00', '09:00:00', 'thursday', '2025-07-16 23:52:49'),
(20, '09:00:00', '10:00:00', 'thursday', '2025-07-16 23:52:49'),
(21, '10:00:00', '11:00:00', 'thursday', '2025-07-16 23:52:49'),
(22, '11:00:00', '12:00:00', 'thursday', '2025-07-16 23:52:49'),
(23, '14:00:00', '15:00:00', 'thursday', '2025-07-16 23:52:49'),
(24, '15:00:00', '16:00:00', 'thursday', '2025-07-16 23:52:49'),
(25, '08:00:00', '09:00:00', 'friday', '2025-07-16 23:52:49'),
(26, '09:00:00', '10:00:00', 'friday', '2025-07-16 23:52:49'),
(27, '10:00:00', '11:00:00', 'friday', '2025-07-16 23:52:49'),
(28, '11:00:00', '12:00:00', 'friday', '2025-07-16 23:52:49'),
(29, '14:00:00', '15:00:00', 'friday', '2025-07-16 23:52:49'),
(30, '15:00:00', '16:00:00', 'friday', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `phone`, `address`, `profile_picture`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@scratcheschool.com', '$2y$10$ZZ1tQ/F5oc5oUNnNylq3.ueZh0wAw7lLcYNARylqI3TgikMu/u/7G', 'Super', 'Admin', '+1 (555) 123-4567', NULL, NULL, 1, '2025-07-16 23:53:39', '2025-07-16 23:53:18', '2025-07-16 23:53:39'),
(2, 'teacher', 'teacher@scratcheschool.com', '$2y$10$84CHLdPdDBFBbVLDz/Ufy.ctkuwgNJkEBWSq9PzpLLx1BI4jhPEpO', 'John', 'Smith', '+1 (555) 234-5678', NULL, NULL, 1, NULL, '2025-07-16 23:53:19', '2025-07-16 23:53:19'),
(3, 'student', 'student@scratcheschool.com', '$2y$10$JGL2bWQnjLzPFknCHc8rM.BVXCAxt5yaDZhJbhtJobUHrIYtMsdtm', 'Alice', 'Johnson', '+1 (555) 345-6789', NULL, NULL, 1, NULL, '2025-07-16 23:53:19', '2025-07-16 23:53:19'),
(4, 'parent', 'parent@scratcheschool.com', '$2y$10$YUs2f24O63W1cBjBEFVG7e7U4kpbkeKU9n62421WLbPhXgCJ.8SpC', 'Michael', 'Johnson', '+1 (555) 456-7890', NULL, NULL, 1, NULL, '2025-07-16 23:53:19', '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'super_admin', 'Super Administrator with full system access', '2025-07-16 23:52:49'),
(2, 'admin', 'Administrator with limited system access', '2025-07-16 23:52:49'),
(3, 'teacher', 'Teacher with class and subject management access', '2025-07-16 23:52:49'),
(4, 'student', 'Student with limited access to their own data', '2025-07-16 23:52:49'),
(5, 'parent', 'Parent with access to their children data', '2025-07-16 23:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `user_role_assignments`
--

CREATE TABLE `user_role_assignments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_role_assignments`
--

INSERT INTO `user_role_assignments` (`id`, `user_id`, `role_id`, `created_at`) VALUES
(1, 1, 1, '2025-07-16 23:53:18'),
(2, 2, 3, '2025-07-16 23:53:19'),
(3, 3, 4, '2025-07-16 23:53:19'),
(4, 4, 5, '2025-07-16 23:53:19');

-- --------------------------------------------------------

--
-- Structure for view `attendance_summary_view`
--
DROP TABLE IF EXISTS `attendance_summary_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `attendance_summary_view`  AS SELECT `sa`.`student_id` AS `student_id`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `student_name`, `c`.`name` AS `class_name`, `sub`.`name` AS `subject_name`, `sa`.`date` AS `date`, count(case when `sa`.`status` = 'present' then 1 end) AS `present_count`, count(case when `sa`.`status` = 'absent' then 1 end) AS `absent_count`, count(case when `sa`.`status` = 'late' then 1 end) AS `late_count`, count(case when `sa`.`status` = 'excused' then 1 end) AS `excused_count`, count(0) AS `total_sessions` FROM ((((`student_attendance` `sa` join `students` `s` on(`sa`.`student_id` = `s`.`id`)) join `users` `u` on(`s`.`user_id` = `u`.`id`)) join `classes` `c` on(`sa`.`class_id` = `c`.`id`)) join `subjects` `sub` on(`sa`.`subject_id` = `sub`.`id`)) GROUP BY `sa`.`student_id`, `sa`.`class_id`, `sa`.`subject_id`, `sa`.`date` ;

-- --------------------------------------------------------

--
-- Structure for view `class_schedule_view`
--
DROP TABLE IF EXISTS `class_schedule_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `class_schedule_view`  AS SELECT `cs`.`id` AS `id`, `c`.`name` AS `class_name`, `s`.`name` AS `subject_name`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `teacher_name`, `ts`.`start_time` AS `start_time`, `ts`.`end_time` AS `end_time`, `ts`.`day_of_week` AS `day_of_week`, `cs`.`room` AS `room`, `acs`.`name` AS `session_name` FROM ((((((`class_schedules` `cs` join `classes` `c` on(`cs`.`class_id` = `c`.`id`)) join `subjects` `s` on(`cs`.`subject_id` = `s`.`id`)) join `teachers` `t` on(`cs`.`teacher_id` = `t`.`id`)) join `users` `u` on(`t`.`user_id` = `u`.`id`)) join `time_slots` `ts` on(`cs`.`time_slot_id` = `ts`.`id`)) join `academic_sessions` `acs` on(`cs`.`academic_session_id` = `acs`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `student_grades_view`
--
DROP TABLE IF EXISTS `student_grades_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `student_grades_view`  AS SELECT `sg`.`id` AS `id`, `s`.`student_id` AS `student_id`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `student_name`, `sub`.`name` AS `subject_name`, `c`.`name` AS `class_name`, `et`.`name` AS `exam_type`, `es`.`title` AS `exam_title`, `sg`.`marks_obtained` AS `marks_obtained`, `es`.`total_marks` AS `total_marks`, CASE WHEN `sg`.`percentage` is not null THEN `sg`.`percentage` ELSE round(`sg`.`marks_obtained` / `es`.`total_marks` * 100,2) END AS `percentage`, `sg`.`grade` AS `grade`, `es`.`exam_date` AS `exam_date`, concat(`tu`.`first_name`,' ',`tu`.`last_name`) AS `teacher_name` FROM ((((((((`student_grades` `sg` join `students` `s` on(`sg`.`student_id` = `s`.`id`)) join `users` `u` on(`s`.`user_id` = `u`.`id`)) join `exam_schedules` `es` on(`sg`.`exam_schedule_id` = `es`.`id`)) join `subjects` `sub` on(`es`.`subject_id` = `sub`.`id`)) join `classes` `c` on(`es`.`class_id` = `c`.`id`)) join `exam_types` `et` on(`es`.`exam_type_id` = `et`.`id`)) join `teachers` `t` on(`sg`.`created_by` = `t`.`id`)) join `users` `tu` on(`t`.`user_id` = `tu`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `student_info_view`
--
DROP TABLE IF EXISTS `student_info_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `student_info_view`  AS SELECT `s`.`id` AS `id`, `s`.`student_id` AS `student_id`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `c`.`name` AS `class_name`, `acs`.`name` AS `session_name`, `s`.`enrollment_date` AS `enrollment_date`, `s`.`is_active` AS `is_active` FROM (((`students` `s` join `users` `u` on(`s`.`user_id` = `u`.`id`)) join `classes` `c` on(`s`.`class_id` = `c`.`id`)) join `academic_sessions` `acs` on(`s`.`academic_session_id` = `acs`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `teacher_info_view`
--
DROP TABLE IF EXISTS `teacher_info_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `teacher_info_view`  AS SELECT `t`.`id` AS `id`, `t`.`employee_id` AS `employee_id`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `t`.`hire_date` AS `hire_date`, `t`.`qualification` AS `qualification`, `t`.`specialization` AS `specialization`, group_concat(`s`.`name` separator ', ') AS `subjects` FROM (((`teachers` `t` join `users` `u` on(`t`.`user_id` = `u`.`id`)) left join `teacher_subjects` `ts` on(`t`.`id` = `ts`.`teacher_id`)) left join `subjects` `s` on(`ts`.`subject_id` = `s`.`id`)) GROUP BY `t`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `academic_subsessions`
--
ALTER TABLE `academic_subsessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat_messages_room` (`room_id`),
  ADD KEY `idx_chat_messages_sender` (`sender_id`),
  ADD KEY `idx_chat_messages_read` (`is_read`);

--
-- Indexes for table `chat_rooms`
--
ALTER TABLE `chat_rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_room_participants`
--
ALTER TABLE `chat_room_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_room_participant` (`room_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_schedule` (`class_id`,`time_slot_id`,`academic_session_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `time_slot_id` (`time_slot_id`),
  ADD KEY `idx_class_schedules_class` (`class_id`),
  ADD KEY `idx_class_schedules_teacher` (`teacher_id`),
  ADD KEY `idx_class_schedules_session` (`academic_session_id`),
  ADD KEY `fk_class_salle` (`salle_id`);

--
-- Indexes for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_class_subject` (`class_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `academic_session_id` (`academic_session_id`),
  ADD KEY `academic_subsession_id` (`academic_subsession_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `exam_type_id` (`exam_type_id`),
  ADD KEY `academic_session_id` (`academic_session_id`),
  ADD KEY `academic_subsession_id` (`academic_subsession_id`),
  ADD KEY `fk_exam_salle` (`salle_id`);

--
-- Indexes for table `exam_types`
--
ALTER TABLE `exam_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `type_id` (`type_id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`);

--
-- Indexes for table `notification_types`
--
ALTER TABLE `notification_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `parent_student_relationships`
--
ALTER TABLE `parent_student_relationships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_parent_student` (`parent_user_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `payment_categories`
--
ALTER TABLE `payment_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `platform_settings`
--
ALTER TABLE `platform_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `salles`
--
ALTER TABLE `salles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_students_student_id` (`student_id`),
  ADD KEY `idx_students_class` (`class_id`),
  ADD KEY `idx_students_session` (`academic_session_id`);

--
-- Indexes for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`student_id`,`class_id`,`subject_id`,`date`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_attendance_student` (`student_id`),
  ADD KEY `idx_attendance_date` (`date`),
  ADD KEY `idx_attendance_class_subject` (`class_id`,`subject_id`);

--
-- Indexes for table `student_grades`
--
ALTER TABLE `student_grades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_exam` (`student_id`,`exam_schedule_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_student_grades_student` (`student_id`),
  ADD KEY `idx_student_grades_exam` (`exam_schedule_id`);

--
-- Indexes for table `student_payments`
--
ALTER TABLE `student_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_category_id` (`payment_category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_payments_student` (`student_id`),
  ADD KEY `idx_payments_status` (`status`),
  ADD KEY `idx_payments_date` (`payment_date`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD KEY `idx_teachers_employee_id` (`employee_id`),
  ADD KEY `idx_teachers_user_id` (`user_id`);

--
-- Indexes for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_class_subject_session` (`teacher_id`,`class_id`,`subject_id`,`academic_session_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `academic_session_id` (`academic_session_id`);

--
-- Indexes for table `teacher_subjects`
--
ALTER TABLE `teacher_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_subject` (`teacher_id`,`subject_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_tickets_created_by` (`created_by`),
  ADD KEY `idx_tickets_status` (`status`),
  ADD KEY `idx_tickets_assigned_to` (`assigned_to`);

--
-- Indexes for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ticket_responses`
--
ALTER TABLE `ticket_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `time_slots`
--
ALTER TABLE `time_slots`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_username` (`username`),
  ADD KEY `idx_users_active` (`is_active`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `user_role_assignments`
--
ALTER TABLE `user_role_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_role` (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `academic_subsessions`
--
ALTER TABLE `academic_subsessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_rooms`
--
ALTER TABLE `chat_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat_room_participants`
--
ALTER TABLE `chat_room_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_types`
--
ALTER TABLE `exam_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notification_types`
--
ALTER TABLE `notification_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `parent_student_relationships`
--
ALTER TABLE `parent_student_relationships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payment_categories`
--
ALTER TABLE `payment_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `platform_settings`
--
ALTER TABLE `platform_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `salles`
--
ALTER TABLE `salles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_attendance`
--
ALTER TABLE `student_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_grades`
--
ALTER TABLE `student_grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_payments`
--
ALTER TABLE `student_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_subjects`
--
ALTER TABLE `teacher_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ticket_categories`
--
ALTER TABLE `ticket_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ticket_responses`
--
ALTER TABLE `ticket_responses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `time_slots`
--
ALTER TABLE `time_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_role_assignments`
--
ALTER TABLE `user_role_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_subsessions`
--
ALTER TABLE `academic_subsessions`
  ADD CONSTRAINT `academic_subsessions_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_room_participants`
--
ALTER TABLE `chat_room_participants`
  ADD CONSTRAINT `chat_room_participants_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_room_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD CONSTRAINT `class_schedules_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_4` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_5` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_class_salle` FOREIGN KEY (`salle_id`) REFERENCES `salles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `class_subjects`
--
ALTER TABLE `class_subjects`
  ADD CONSTRAINT `class_subjects_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_subjects_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `courses_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `courses_ibfk_4` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `courses_ibfk_5` FOREIGN KEY (`academic_subsession_id`) REFERENCES `academic_subsessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD CONSTRAINT `exam_schedules_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_3` FOREIGN KEY (`exam_type_id`) REFERENCES `exam_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_4` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_5` FOREIGN KEY (`academic_subsession_id`) REFERENCES `academic_subsessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_salle` FOREIGN KEY (`salle_id`) REFERENCES `salles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`type_id`) REFERENCES `notification_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parent_student_relationships`
--
ALTER TABLE `parent_student_relationships`
  ADD CONSTRAINT `parent_student_relationships_ibfk_1` FOREIGN KEY (`parent_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `parent_student_relationships_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_3` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_attendance`
--
ALTER TABLE `student_attendance`
  ADD CONSTRAINT `student_attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_attendance_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_attendance_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_attendance_ibfk_4` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_attendance_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `teachers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_grades`
--
ALTER TABLE `student_grades`
  ADD CONSTRAINT `student_grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_grades_ibfk_2` FOREIGN KEY (`exam_schedule_id`) REFERENCES `exam_schedules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_grades_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `teachers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_payments`
--
ALTER TABLE `student_payments`
  ADD CONSTRAINT `student_payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_payments_ibfk_2` FOREIGN KEY (`payment_category_id`) REFERENCES `payment_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_payments_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teachers`
--
ALTER TABLE `teachers`
  ADD CONSTRAINT `teachers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  ADD CONSTRAINT `teacher_classes_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_classes_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_classes_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_classes_ibfk_4` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_subjects`
--
ALTER TABLE `teacher_subjects`
  ADD CONSTRAINT `teacher_subjects_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_subjects_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `ticket_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_responses`
--
ALTER TABLE `ticket_responses`
  ADD CONSTRAINT `ticket_responses_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_responses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_role_assignments`
--
ALTER TABLE `user_role_assignments`
  ADD CONSTRAINT `user_role_assignments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_role_assignments_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `user_roles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
