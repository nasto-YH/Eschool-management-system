-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 26, 2025 at 02:33 AM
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

--
-- Structure de la table `chapters`
--

CREATE TABLE IF NOT EXISTS `chapters` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `chapters_subject_id_foreign` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Contraintes pour la table `chapters`
--
ALTER TABLE `chapters`
  ADD CONSTRAINT `chapters_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Ajout de la colonne chapter_id à la table courses si elle n'existe pas
--
SET @dbname = DATABASE();
SET @tablename = 'courses';
SET @columnname = 'chapter_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE `', @tablename, '` ADD COLUMN `', @columnname, '` bigint(20) UNSIGNED DEFAULT NULL AFTER `subject_id`;')
));

PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

--
-- Ajout de la clé étrangère pour chapter_id dans la table courses
--
ALTER TABLE `courses` 
ADD CONSTRAINT `courses_chapter_id_foreign` 
FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) 
ON DELETE SET NULL;

--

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
(1, '2024/2025', '2024-09-01', '2025-12-30', 1, '2025-07-16 23:56:22', '2025-07-23 10:48:54');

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

--
-- Dumping data for table `academic_subsessions`
--

INSERT INTO `academic_subsessions` (`id`, `session_id`, `name`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'S1', '2025-09-01', '2026-01-01', 1, '2025-07-18 00:39:08', '2025-07-18 00:39:53'),
(2, 1, 'S2', '2026-01-02', '2026-06-30', 0, '2025-07-18 00:39:45', '2025-07-18 00:39:53');

-- --------------------------------------------------------

--
-- Stand-in structure for view `attendance_summary_view`
-- (See below for the actual view)
--
CREATE TABLE `attendance_summary_view` (
`student_id` int(11)
,`student_name` varchar(101)
,`class_name` varchar(100)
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
-- Table structure for table `chapters`
--

CREATE TABLE `chapters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subject_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chapters`
--

INSERT INTO `chapters` (`id`, `subject_id`, `title`, `description`, `order`, `created_at`, `updated_at`) VALUES
(1, 3, 'ch1', NULL, 0, '2025-07-25 15:51:48', '2025-07-25 15:51:48');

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
  `room_type` enum('student_teacher','admin_user') NOT NULL,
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
  `name` varchar(100) NOT NULL,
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
(1, '2eme science', 'Second year science class', 30, 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(2, '1ere math', 'First year mathematics class', 25, 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(3, '3eme info', 'Third year computer science class', 20, 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(4, '2eme math', 'Second year mathematics class', 28, 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(5, 'Class 9A', 'Grade 9 Section A', 30, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(6, 'Class 9B', 'Grade 9 Section B', 28, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(7, 'Class 10B', 'Grade 10 Section B', 32, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(8, 'Class 11A', 'Grade 11 Section A', 25, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(9, 'Class 11B', 'Grade 11 Section B', 27, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(10, 'Class 12A', 'Grade 12 Section A', 30, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(11, 'Class 12B', 'Grade 12 Section B', 29, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(12, 'sdfs', 'sdf', 30, 0, '2025-07-18 16:58:18', '2025-07-18 16:58:18'),
(13, 'NaSto', 'قثقفثقف', 30, 1, '2025-07-18 17:19:00', '2025-07-18 17:19:00'),
(14, 'NaSto', 'قثقفثقف', 30, 1, '2025-07-18 17:19:43', '2025-07-18 17:19:43'),
(15, 'NaSto', 'قثقفثقف', 30, 1, '2025-07-18 17:19:48', '2025-07-18 17:19:48'),
(16, 'NaSto', 'قثقفثقف', 30, 1, '2025-07-18 17:20:31', '2025-07-18 17:20:31'),
(17, 'Home', 'يليبل', 30, 1, '2025-07-18 17:21:13', '2025-07-18 17:21:13');

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `salle_id` int(11) NOT NULL,
  `time_slot_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `schedule_date` date DEFAULT NULL,
  `academic_subsession_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_schedules`
--

INSERT INTO `class_schedules` (`id`, `class_id`, `subject_id`, `teacher_id`, `salle_id`, `time_slot_id`, `academic_session_id`, `schedule_date`, `academic_subsession_id`, `created_at`, `updated_at`) VALUES
(85, 2, 3, 2, 6, 26, 1, '2025-07-22', NULL, '2025-07-23 10:51:47', '2025-07-23 10:51:47'),
(86, 2, 3, 2, 3, 25, 1, '2025-07-23', NULL, '2025-07-23 10:51:56', '2025-07-23 10:51:56'),
(87, 2, 7, 6, 5, 15, 1, '2025-07-23', NULL, '2025-07-23 10:53:36', '2025-07-23 10:53:36'),
(88, 2, 3, 2, 3, 27, 1, '2025-07-22', NULL, '2025-07-23 11:03:24', '2025-07-23 11:03:24');

-- --------------------------------------------------------

--
-- Stand-in structure for view `class_schedule_view`
-- (See below for the actual view)
--
CREATE TABLE `class_schedule_view` (
`id` int(11)
,`class_name` varchar(100)
,`subject_name` varchar(100)
,`teacher_name` varchar(101)
,`salle_name` varchar(50)
,`start_time` time
,`end_time` time
,`day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday')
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

--
-- Dumping data for table `class_subjects`
--

INSERT INTO `class_subjects` (`id`, `class_id`, `subject_id`, `created_at`) VALUES
(1, 13, 17, '2025-07-18 17:19:00'),
(2, 14, 17, '2025-07-18 17:19:43'),
(3, 15, 17, '2025-07-18 17:19:48'),
(4, 16, 17, '2025-07-18 17:20:31'),
(5, 17, 17, '2025-07-18 17:21:13'),
(6, 17, 7, '2025-07-18 17:21:13'),
(9, 2, 17, '2025-07-22 12:23:31'),
(10, 2, 8, '2025-07-22 12:23:31'),
(11, 2, 3, '2025-07-22 12:23:31');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `subject_id` int(11) NOT NULL,
  `chapter_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `academic_subsession_id` int(11) NOT NULL,
  `content_url` varchar(255) DEFAULT NULL,
  `file_type` enum('pdf','doc','ppt','video','link','other') DEFAULT NULL,
  `content_type` enum('lesson','exercises') NOT NULL DEFAULT 'lesson',
  `is_published` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_content_type` (`content_type`),
  KEY `idx_subsession_content` (`academic_subsession_id`,`content_type`),
  KEY `id` (`id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `subject_id` (`subject_id`),
  KEY `class_id` (`class_id`),
  KEY `academic_session_id` (`academic_session_id`),
  KEY `academic_subsession_id` (`academic_subsession_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `course_downloads`
--

CREATE TABLE `course_downloads` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `downloaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_download_date` (`downloaded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Structure de la table `course_views`
--

CREATE TABLE `course_views` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_view_date` (`viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `title`, `description`, `subject_id`, `chapter_id`, `class_id`, `teacher_id`, `academic_session_id`, `academic_subsession_id`, `content_url`, `file_type`, `content_type`, `is_published`, `created_at`, `updated_at`) VALUES
(1, 'sdfsdf', 'sdfsdf', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6882536d0128e_522118412_1449550166048883_8683034137206933695_n.png', '', 'exercises', 1, '2025-07-24 15:38:21', '2025-07-24 15:38:21'),
(2, 'qqsdf', 'qsdfqsdf', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6882d2814ca23_61e51a5643278_PGCD.pdf', 'pdf', 'lesson', 1, '2025-07-25 00:40:33', '2025-07-25 00:40:33'),
(3, 'waa', 'waaa', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6882da7cf36dd_TD-Listes-doublement-chainees.pdf', 'pdf', 'exercises', 1, '2025-07-25 01:14:36', '2025-07-25 01:14:36'),
(4, 'qdqSD', 'QsdqSDQsd', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6882dadc3a303_15104ff0_6fd3_43c2_926d_42797a9d8592_V1.mp4', '', 'lesson', 1, '2025-07-25 01:16:12', '2025-07-25 01:16:12'),
(5, 'dffg', 'sdfgsdfg', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6882daf4dd9ff_Michael_Jackson_-_Billie_Jean__Official_Video___Zi_XLOBDo_Y_.mp3', '', 'lesson', 1, '2025-07-25 01:16:36', '2025-07-25 01:16:36'),
(11, 'text', '', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6883ac39c180b_message__22_.txt', '', 'lesson', 1, '2025-07-25 16:09:29', '2025-07-25 16:09:29'),
(12, 'ئض', '', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6883b21a16ab7_image-removebg-preview__22_.png', '', 'exercises', 1, '2025-07-25 16:34:34', '2025-07-25 16:34:34'),
(13, 'ssd', '', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_6883b4be33713_Pile_File__1_.pptx', '', 'exercises', 1, '2025-07-25 16:45:50', '2025-07-25 16:45:50'),
(14, 'wa', 'wa', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_688416132f162_exemple_pdf.pdf', 'pdf', 'lesson', 1, '2025-07-25 23:41:07', '2025-07-25 23:41:07'),
(15, 'all classes', '', 3, NULL, 2, 2, 1, 1, 'uploads/course_materials/2025/07/mat_68841d35ed4eb_image-removebg-preview__22_.png', '', 'exercises', 1, '2025-07-26 00:11:33', '2025-07-26 01:14:33'),
(17, '1', '', 3, NULL, NULL, 2, 1, 1, 'uploads/course_materials/2025/07/mat_68841f68e0c01_minilogo.png', '', 'lesson', 1, '2025-07-26 00:20:56', '2025-07-26 00:20:56');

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
-- Table structure for table `course_downloads`
--

CREATE TABLE `course_downloads` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `downloaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_views`
--

CREATE TABLE `course_views` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_views`
--

INSERT INTO `course_views` (`id`, `course_id`, `user_id`, `viewed_at`, `ip_address`, `user_agent`) VALUES
(1, 14, 5, '2025-07-26 00:21:14', NULL, NULL),
(2, 13, 5, '2025-07-26 00:10:31', NULL, NULL),
(3, 12, 5, '2025-07-25 23:48:14', NULL, NULL),
(4, 15, 5, '2025-07-26 00:21:04', NULL, NULL),
(5, 17, 5, '2025-07-26 00:23:57', NULL, NULL),
(6, 11, 5, '2025-07-26 00:21:17', NULL, NULL);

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
  `target_audience` enum('all','students','teachers','specific_class') DEFAULT NULL,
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
  `teacher_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `salle_id` int(11) NOT NULL,
  `exam_type_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `academic_subsession_id` int(11) NOT NULL,
  `exam_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `total_marks` decimal(5,2) NOT NULL,
  `passing_marks` decimal(5,2) NOT NULL,
  `instructions` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_schedules`
--

INSERT INTO `exam_schedules` (`id`, `title`, `subject_id`, `teacher_id`, `class_id`, `salle_id`, `exam_type_id`, `academic_session_id`, `academic_subsession_id`, `exam_date`, `start_time`, `end_time`, `total_marks`, `passing_marks`, `instructions`, `created_at`, `updated_at`) VALUES
(1, 'ds', 3, NULL, 7, 5, 3, 1, 1, '2025-07-23', '07:59:00', '13:42:00', 20.00, 10.00, 'waa', '2025-07-23 11:11:53', '2025-07-23 11:11:53'),
(2, 'ds', 3, NULL, 10, 8, 4, 1, 1, '2025-07-23', '12:33:00', '14:33:00', 20.00, 10.00, '', '2025-07-23 11:34:01', '2025-07-23 11:34:01'),
(3, 'controle1', 3, 2, 2, 8, 2, 1, 1, '2025-07-22', '12:33:00', '14:33:00', 20.00, 10.00, '', '2025-07-23 11:39:08', '2025-07-23 12:41:11');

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
(1, 'Pratique', 'Short assessment test', '2025-07-16 23:56:18'),
(2, 'Controle', 'Mid-semester examination', '2025-07-16 23:56:18'),
(3, 'Synthese', 'End of semester examination', '2025-07-16 23:56:18'),
(4, 'Tp', 'Project or assignment evaluation', '2025-07-16 23:56:18');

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

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type_id`, `title`, `message`, `related_entity_type`, `related_entity_id`, `is_read`, `created_at`) VALUES
(1, 15, 1, 'Grade Updated', 'Your grade has been updated for an exam.', 'grade', 1, 0, '2025-07-23 12:46:55'),
(2, 23, 1, 'Grade Updated', 'Your grade has been updated for an exam.', 'grade', 2, 0, '2025-07-23 12:46:55'),
(3, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 1, 0, '2025-07-24 15:38:21'),
(4, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 1, 0, '2025-07-24 15:38:21'),
(5, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 2, 0, '2025-07-25 00:40:33'),
(6, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 2, 0, '2025-07-25 00:40:33'),
(7, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 3, 0, '2025-07-25 01:14:36'),
(8, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 3, 0, '2025-07-25 01:14:36'),
(9, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 4, 0, '2025-07-25 01:16:12'),
(10, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 4, 0, '2025-07-25 01:16:12'),
(11, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 5, 0, '2025-07-25 01:16:36'),
(12, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 5, 0, '2025-07-25 01:16:36'),
(13, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 11, 0, '2025-07-25 16:09:29'),
(14, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 11, 0, '2025-07-25 16:09:29'),
(15, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 12, 0, '2025-07-25 16:34:34'),
(16, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 12, 0, '2025-07-25 16:34:34'),
(17, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 13, 0, '2025-07-25 16:45:50'),
(18, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 13, 0, '2025-07-25 16:45:50'),
(19, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 14, 0, '2025-07-25 23:41:07'),
(20, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 14, 0, '2025-07-25 23:41:07'),
(21, 15, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 15, 0, '2025-07-26 00:11:33'),
(22, 23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 15, 0, '2025-07-26 00:11:33');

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
(1, 'grade_update', 'Notification when grades are updated', '2025-07-16 23:56:18'),
(2, 'course_update', 'Notification when new courses are added', '2025-07-16 23:56:18'),
(3, 'attendance_update', 'Notification when attendance is marked', '2025-07-16 23:56:18'),
(4, 'schedule_update', 'Notification when schedule changes', '2025-07-16 23:56:18'),
(5, 'exam_update', 'Notification when exam schedule changes', '2025-07-16 23:56:18'),
(6, 'chat_message', 'Notification for new chat messages', '2025-07-16 23:56:18'),
(7, 'ticket_update', 'Notification for ticket status changes', '2025-07-16 23:56:18'),
(8, 'payment_update', 'Notification for payment status changes', '2025-07-16 23:56:18'),
(9, 'event_update', 'Notification for new events', '2025-07-16 23:56:18');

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
(1, 'Tuition Fee', 'Monthly tuition fee', 500.00, 1, '2025-07-16 23:56:18'),
(2, 'Exam Fee', 'Examination fee per semester', 100.00, 0, '2025-07-16 23:56:18'),
(3, 'Library Fee', 'Annual library membership fee', 50.00, 0, '2025-07-16 23:56:18'),
(4, 'Sports Fee', 'Annual sports facility fee', 75.00, 0, '2025-07-16 23:56:18');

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
(1, '/assets/images/logo.png', '#3fff0a', '#6c757d', 'Welcome to Scratch E-School', 'About Scratch E-School', '2025-07-16 23:56:18', '2025-07-22 12:21:26');

-- --------------------------------------------------------

--
-- Table structure for table `role_nav_links`
--

CREATE TABLE `role_nav_links` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `nav_link` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_nav_links`
--

INSERT INTO `role_nav_links` (`id`, `role_id`, `nav_link`) VALUES
(193, 1, 'academic_sessions.php'),
(202, 1, 'attendance.php'),
(194, 1, 'classes.php'),
(204, 1, 'events.php'),
(200, 1, 'exams.php'),
(201, 1, 'grades.php'),
(192, 1, 'index.php'),
(203, 1, 'payments.php'),
(207, 1, 'profile.php'),
(195, 1, 'salles.php'),
(199, 1, 'schedules.php'),
(206, 1, 'settings.php'),
(198, 1, 'students.php'),
(196, 1, 'subjects.php'),
(197, 1, 'teachers.php'),
(205, 1, 'tickets.php'),
(161, 2, 'academic_sessions.php'),
(170, 2, 'attendance.php'),
(162, 2, 'classes.php'),
(172, 2, 'events.php'),
(168, 2, 'exams.php'),
(169, 2, 'grades.php'),
(160, 2, 'index.php'),
(171, 2, 'payments.php'),
(175, 2, 'profile.php'),
(163, 2, 'salles.php'),
(167, 2, 'schedules.php'),
(174, 2, 'settings.php'),
(166, 2, 'students.php'),
(164, 2, 'subjects.php'),
(165, 2, 'teachers.php'),
(173, 2, 'tickets.php'),
(213, 5, 'attendance.php'),
(211, 5, 'exams.php'),
(212, 5, 'grades.php'),
(214, 5, 'payments.php'),
(210, 5, 'subjects.php'),
(215, 5, 'tickets.php');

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
(1, 'Salle 204', 30, 'classroom', 'Building A', '2', 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(2, 'Salle 105', 25, 'classroom', 'Building A', '1', 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(3, 'Lab 1', 20, 'laboratory', 'Building B', '1', 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(4, 'Salle 301', 35, 'classroom', 'Building A', '3', 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(5, 'Computer Lab', 15, 'computer_lab', 'Building C', '1', 1, '2025-07-16 23:56:18', '2025-07-16 23:56:18'),
(6, 'Salle 204', 30, 'classroom', 'Building A', '2', 1, '2025-07-17 00:20:59', '2025-07-17 00:20:59'),
(7, 'Salle 105', 25, 'classroom', 'Building A', '1', 1, '2025-07-17 00:20:59', '2025-07-17 00:20:59'),
(8, 'Lab 1', 20, 'laboratory', 'Building B', '1', 1, '2025-07-17 00:20:59', '2025-07-17 00:20:59'),
(9, 'Salle 301', 35, 'computer_lab', 'Building A', '3', 1, '2025-07-17 00:20:59', '2025-07-17 00:20:59'),
(10, 'Computer Lab', 15, 'computer_lab', 'Building C', '1', 1, '2025-07-17 00:20:59', '2025-07-17 00:20:59');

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
(1, 3, 'STU0003', 1, 1, '2025-07-17', NULL, NULL, NULL, NULL, 1, '2025-07-16 23:56:22', '2025-07-16 23:56:22'),
(2, 14, 'STU0004', 1, 1, '2025-07-17', '2010-06-03', 'female', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(3, 15, 'STU0005', 2, 1, '2025-07-17', '2010-07-07', 'male', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(4, 16, 'STU0006', 3, 1, '2025-07-17', '2010-08-12', 'female', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(5, 17, 'STU0007', 4, 1, '2025-07-17', '2010-09-15', 'male', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(6, 18, 'STU0008', 5, 1, '2025-07-17', '2010-10-20', 'female', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(7, 19, 'STU0009', 6, 1, '2025-07-17', '2010-11-25', 'male', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(8, 20, 'STU0010', 7, 1, '2025-07-17', '2010-12-30', 'female', NULL, NULL, 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(9, 23, 'STU5588', 2, 1, '2025-07-25', '2025-07-24', 'male', '97888311', 'MABROUK', 1, '2025-07-20 11:55:03', '2025-07-20 11:58:33');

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
-- Dumping data for table `student_grades`
--

INSERT INTO `student_grades` (`id`, `student_id`, `exam_schedule_id`, `marks_obtained`, `percentage`, `grade`, `remarks`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 10.00, NULL, NULL, 'bien', 2, '2025-07-23 12:46:55', '2025-07-23 12:46:55'),
(2, 9, 3, 10.00, NULL, NULL, 'bien', 2, '2025-07-23 12:46:55', '2025-07-23 12:46:55');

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
,`class_name` varchar(100)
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
,`class_name` varchar(100)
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

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Mathematics', 'MATH101', 'Advanced mathematics including algebra, calculus, and geometry', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(2, 'English Literature', 'ENG101', 'Study of English literature and composition', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(3, 'Physics', 'PHYS101', 'Fundamental principles of physics and mechanics', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(4, 'Chemistry', 'CHEM101', 'Study of chemical reactions and molecular structures', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(5, 'Biology', 'BIO101', 'Study of living organisms and biological systems', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(6, 'History', 'HIST101', 'World history and historical analysis', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(7, 'Computer Science', 'CS101', 'Programming and computer fundamentals', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(8, 'Art', 'ART101', 'Creative arts and design principles', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(9, 'Physical Education', 'PE101', 'Physical fitness and sports activities', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(10, 'French', 'FRENCH101', 'French language and culture', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(16, 'French', 'FRE101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08'),
(17, 'Arabic', 'ARB101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08'),
(19, 'Geography', 'GEO101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08'),
(23, 'Music', 'MUS101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08'),
(24, 'Economics', 'ECO101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08'),
(25, 'Philosophy', 'PHIL101', 'Sample subject for timetable testing', 1, '2025-07-17 23:40:08', '2025-07-17 23:40:08');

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
(1, 2, 'EMP0002', '2025-07-17', 'Master of Education', 'Mathematics', 1, '2025-07-16 23:56:22', '2025-07-16 23:56:22'),
(2, 5, 'EMP0003', '2025-08-01', 'Master of Arts', 'English Literature', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(3, 6, 'EMP0004', '2025-08-01', 'Master of Science', 'Physics', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(4, 7, 'EMP0005', '2025-08-01', 'Master of Science', 'Chemistry', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(5, 8, 'EMP0006', '2025-08-01', 'Master of Science', 'Biology', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(6, 9, 'EMP0007', '2025-08-01', 'Master of Arts', 'History', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(7, 10, 'EMP0008', '2025-08-01', 'Master of Science', 'Computer Science', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(8, 11, 'EMP0009', '2025-08-01', 'Master of Fine Arts', 'Art', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(9, 12, 'EMP0010', '2025-08-01', 'Master of Education', 'Physical Education', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(10, 13, 'EMP0011', '2025-08-01', 'Master of Arts', 'French Literature', 1, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(11, 21, 'EMP0017', '2025-07-18', 'testnasto testnastotestnasto', '', 1, '2025-07-18 00:23:09', '2025-07-18 00:23:09');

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

--
-- Dumping data for table `teacher_classes`
--

INSERT INTO `teacher_classes` (`id`, `teacher_id`, `class_id`, `subject_id`, `academic_session_id`, `created_at`) VALUES
(3, 11, 17, 17, 1, '2025-07-18 17:21:13'),
(4, 6, 17, 7, 1, '2025-07-18 17:21:13'),
(7, 11, 2, 17, 1, '2025-07-22 12:23:31'),
(8, 7, 2, 8, 1, '2025-07-22 12:23:31'),
(9, 2, 2, 3, 1, '2025-07-22 12:23:31');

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

--
-- Dumping data for table `teacher_subjects`
--

INSERT INTO `teacher_subjects` (`id`, `teacher_id`, `subject_id`, `created_at`) VALUES
(1, 1, 1, '2025-07-17 01:38:49'),
(2, 2, 3, '2025-07-17 01:38:49'),
(3, 3, 4, '2025-07-17 01:38:49'),
(4, 4, 5, '2025-07-17 01:38:49'),
(5, 5, 6, '2025-07-17 01:38:49'),
(6, 6, 7, '2025-07-17 01:38:49'),
(7, 7, 8, '2025-07-17 01:38:49'),
(8, 8, 9, '2025-07-17 01:38:49'),
(9, 9, 10, '2025-07-17 01:38:49'),
(11, 11, 17, '2025-07-18 00:23:09'),
(12, 11, 8, '2025-07-18 00:23:09'),
(13, 11, 5, '2025-07-18 00:23:09'),
(14, 11, 25, '2025-07-18 00:23:09');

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
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `ticket_number`, `title`, `description`, `category_id`, `priority`, `status`, `created_by`, `assigned_to`, `created_at`, `updated_at`, `resolved_at`) VALUES
(1, 'TCKT-687A769F60C6D', 'sdfgsfgsdfg', 'ghdgfh', 4, 'urgent', 'open', 2, NULL, '2025-07-18 16:30:23', '2025-07-18 16:34:35', NULL);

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
(1, 'Technical Issue', 'Problems with system access or functionality', '2025-07-16 23:56:18'),
(2, 'Academic Query', 'Questions about courses, grades, or academic matters', '2025-07-16 23:56:18'),
(3, 'Payment Issue', 'Problems with payments or billing', '2025-07-16 23:56:18'),
(4, 'General Inquiry', 'General questions and information requests', '2025-07-16 23:56:18');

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
(1, '08:00:00', '09:00:00', 'monday', '2025-07-18 02:06:48'),
(2, '08:00:00', '09:00:00', 'tuesday', '2025-07-18 02:35:54'),
(3, '11:00:00', '12:00:00', 'wednesday', '2025-07-18 02:44:57'),
(4, '10:00:00', '11:00:00', 'tuesday', '2025-07-18 13:16:31'),
(5, '09:15:00', '10:00:00', 'thursday', '2025-07-18 14:20:31'),
(6, '09:00:00', '10:00:00', 'thursday', '2025-07-18 14:20:48'),
(7, '08:15:00', '09:00:00', 'monday', '2025-07-18 14:21:09'),
(8, '08:15:00', '09:15:00', 'monday', '2025-07-18 14:21:31'),
(9, '08:15:00', '09:45:00', 'friday', '2025-07-18 14:26:53'),
(10, '08:15:00', '10:00:00', 'friday', '2025-07-18 14:38:14'),
(11, '08:15:00', '10:15:00', 'friday', '2025-07-18 14:39:20'),
(12, '08:15:00', '10:30:00', 'friday', '2025-07-18 14:39:26'),
(13, '08:15:00', '13:00:00', 'friday', '2025-07-18 14:39:33'),
(14, '08:15:00', '12:00:00', 'friday', '2025-07-18 14:48:22'),
(15, '10:00:00', '11:00:00', 'thursday', '2025-07-18 16:09:59'),
(16, '10:00:00', '11:15:00', 'thursday', '2025-07-18 16:10:03'),
(17, '10:00:00', '11:30:00', 'thursday', '2025-07-18 16:10:06'),
(18, '10:00:00', '11:45:00', 'thursday', '2025-07-18 16:10:22'),
(19, '13:00:00', '14:00:00', 'monday', '2025-07-18 16:10:30'),
(20, '11:00:00', '12:00:00', 'tuesday', '2025-07-18 16:10:42'),
(21, '09:00:00', '10:00:00', 'monday', '2025-07-18 16:12:16'),
(22, '09:00:00', '10:00:00', 'tuesday', '2025-07-22 12:24:16'),
(23, '10:00:00', '11:00:00', 'thursday', '2025-07-22 12:24:47'),
(24, '09:00:00', '10:00:00', 'wednesday', '2025-07-22 12:25:03'),
(25, '11:00:00', '12:30:00', 'thursday', '2025-07-23 10:42:17'),
(26, '10:00:00', '11:00:00', 'wednesday', '2025-07-23 10:51:47'),
(27, '12:00:00', '13:00:00', 'wednesday', '2025-07-23 11:03:24');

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
(1, 'admin', 'admin@scratcheschool.com', '$2y$10$zcICj7RYrS4t90KKdpQWUezj9ynCocXoKF2uqHb6OsbWTtj13etci', 'Super', 'Admin', '+1 (555) 123-4567', NULL, NULL, 1, '2025-07-24 12:27:53', '2025-07-16 23:56:22', '2025-07-24 12:27:53'),
(2, 'teacher', 'teacher@scratcheschool.com', '$2y$10$FuLSFx8Lu4iHv48XIufBxO3WcGO2XE/OZJnVYloZgRyEhd/fzg/CK', 'John', 'Smith', '+1 (555) 234-5678', NULL, NULL, 1, '2025-07-22 12:20:46', '2025-07-16 23:56:22', '2025-07-22 12:20:46'),
(3, 'student', 'student@scratcheschool.com', '$2y$10$hC4boY3391yvjxCBQCq6Z.rjPd/LrPqjP/UAY4aQul9YkEdeOsSB2', 'Alice', 'Johnson', '+1 (555) 345-6789', NULL, NULL, 1, '2025-07-17 00:12:27', '2025-07-16 23:56:22', '2025-07-17 00:12:27'),
(5, 'sarah.wilson', 'sarah.wilson@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Sarah', 'Wilson', '+1 (555) 111-1111', NULL, NULL, 1, '2025-07-25 22:53:39', '2025-07-17 01:38:49', '2025-07-25 22:53:39'),
(6, 'mike.chen', 'mike.chen@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Mike', 'Chen', '+1 (555) 222-2222', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(7, 'emma.davis', 'emma.davis@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Emma', 'Davis', '+1 (555) 333-3333', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(8, 'david.brown', 'david.brown@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'David', 'Brown', '+1 (555) 444-4444', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(9, 'lisa.garcia', 'lisa.garcia@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Lisa', 'Garcia', '+1 (555) 555-5555', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(10, 'james.lee', 'james.lee@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'James', 'Lee', '+1 (555) 666-6666', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(11, 'anna.martinez', 'anna.martinez@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Anna', 'Martinez', '+1 (555) 777-7777', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(12, 'robert.taylor', 'robert.taylor@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Robert', 'Taylor', '+1 (555) 888-8888', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(13, 'marie.dubois', 'marie.dubois@school.com', '$2y$10$e6qjb410bNcHJKaI91ED..AASmvtHloN4/ZtluOlxPa7MTcjwfHF.', 'Marie', 'Dubois', '+1 (555) 999-9999', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(14, 'emma.thompson', 'emma.thompson@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Emma', 'Thompson', '+1 (555) 100-0001', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(15, 'alex.rodriguez', 'alex.rodriguez@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Alex', 'Rodriguez', '+1 (555) 100-0002', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(16, 'sophia.kim', 'sophia.kim@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Sophia', 'Kim', '+1 (555) 100-0003', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(17, 'michael.nguyen', 'michael.nguyen@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Michael', 'Nguyen', '+1 (555) 100-0004', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(18, 'olivia.patel', 'olivia.patel@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Olivia', 'Patel', '+1 (555) 100-0005', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(19, 'william.anderson', 'william.anderson@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'William', 'Anderson', '+1 (555) 100-0006', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(20, 'ava.thomas', 'ava.thomas@student.com', '$2y$10$kROGyEyFP0nIPTPM2.Bdr.lfYTkknpCXy79QfpAFXSuRFdi5OQxcG', 'Ava', 'Thomas', '+1 (555) 100-0007', NULL, NULL, 1, NULL, '2025-07-17 01:38:49', '2025-07-17 01:38:49'),
(21, 'testnasto', 'testnasto@gmail.com', '$2y$10$4IWRIS8Qqz9joLdOPSQAjeESQk0qYgycnvfJl9h1G7bOh30xso9v2', 'testnasto', 'testnasto', '321321321', NULL, NULL, 1, NULL, '2025-07-18 00:23:09', '2025-07-18 00:23:09'),
(23, 'hamdi', 'hamdi@hamdi.com', '$2y$10$EEaqVLQxJnU1vaCDNnFYo.etkEVnkWAXu.mFb2QDxDRQzWi14npGq', 'hamdi', 'hamdi', '28198999', NULL, NULL, 1, '2025-07-20 11:58:43', '2025-07-20 11:55:03', '2025-07-20 11:58:43'),
(25, 'modern1', '', '$2y$10$kXc4JRs5CoSfnYe0BRVpwep3WSQhYuBsL3iNNZwIz06Djy4biWo7i', '', '', NULL, NULL, NULL, 1, NULL, '2025-07-20 13:09:25', '2025-07-20 13:09:25'),
(27, 'modern', 'modern@modern.com', '$2y$10$eok21038gLc2Xx2799ZXE.0hxCmMWGWNjvUYIwFic2YomlHOHrJxC', '', '', NULL, NULL, NULL, 1, '2025-07-20 15:09:23', '2025-07-20 13:32:35', '2025-07-20 15:09:23');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `nav_links` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`id`, `name`, `description`, `created_at`, `nav_links`) VALUES
(1, 'super_admin', 'Super Administrator with full system access', '2025-07-16 23:56:18', NULL),
(2, 'admin', 'Administrator with limited system access', '2025-07-16 23:56:18', NULL),
(3, 'teacher', 'Teacher with class and subject management access', '2025-07-16 23:56:18', NULL),
(4, 'student', 'Student with limited access to their own data', '2025-07-16 23:56:18', NULL),
(5, 'modern', NULL, '2025-07-20 12:25:10', NULL);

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
(1, 1, 1, '2025-07-16 23:56:22'),
(2, 2, 3, '2025-07-16 23:56:22'),
(3, 3, 4, '2025-07-16 23:56:22'),
(4, 5, 3, '2025-07-17 01:38:49'),
(5, 6, 3, '2025-07-17 01:38:49'),
(6, 7, 3, '2025-07-17 01:38:49'),
(7, 8, 3, '2025-07-17 01:38:49'),
(8, 9, 3, '2025-07-17 01:38:49'),
(9, 10, 3, '2025-07-17 01:38:49'),
(10, 11, 3, '2025-07-17 01:38:49'),
(11, 12, 3, '2025-07-17 01:38:49'),
(12, 13, 3, '2025-07-17 01:38:49'),
(13, 14, 4, '2025-07-17 01:38:49'),
(14, 15, 4, '2025-07-17 01:38:49'),
(15, 16, 4, '2025-07-17 01:38:49'),
(16, 17, 4, '2025-07-17 01:38:49'),
(17, 18, 4, '2025-07-17 01:38:49'),
(18, 19, 4, '2025-07-17 01:38:49'),
(19, 20, 4, '2025-07-17 01:38:49'),
(20, 21, 3, '2025-07-18 00:23:09'),
(21, 23, 4, '2025-07-20 11:55:03'),
(23, 1, 2, '2025-07-20 12:52:42'),
(26, 25, 3, '2025-07-20 13:29:35'),
(29, 27, 5, '2025-07-20 13:32:35');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_templates`
--

CREATE TABLE `weekly_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `class_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `academic_subsession_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `weekly_template_schedules`
--

CREATE TABLE `weekly_template_schedules` (
  `id` int(11) NOT NULL,
  `template_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `salle_id` int(11) NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `class_schedule_view`  AS SELECT `cs`.`id` AS `id`, `c`.`name` AS `class_name`, `s`.`name` AS `subject_name`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `teacher_name`, `sal`.`name` AS `salle_name`, `ts`.`start_time` AS `start_time`, `ts`.`end_time` AS `end_time`, `ts`.`day_of_week` AS `day_of_week`, `acs`.`name` AS `session_name` FROM (((((((`class_schedules` `cs` join `classes` `c` on(`cs`.`class_id` = `c`.`id`)) join `subjects` `s` on(`cs`.`subject_id` = `s`.`id`)) join `teachers` `t` on(`cs`.`teacher_id` = `t`.`id`)) join `users` `u` on(`t`.`user_id` = `u`.`id`)) join `salles` `sal` on(`cs`.`salle_id` = `sal`.`id`)) join `time_slots` `ts` on(`cs`.`time_slot_id` = `ts`.`id`)) join `academic_sessions` `acs` on(`cs`.`academic_session_id` = `acs`.`id`)) ;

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
-- Indexes for table `chapters`
--
ALTER TABLE `chapters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chapters_subject_id_foreign` (`subject_id`);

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
  ADD UNIQUE KEY `unique_schedule` (`class_id`,`time_slot_id`,`academic_session_id`,`schedule_date`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `time_slot_id` (`time_slot_id`),
  ADD KEY `idx_class_schedules_class` (`class_id`),
  ADD KEY `idx_class_schedules_teacher` (`teacher_id`),
  ADD KEY `idx_class_schedules_session` (`academic_session_id`),
  ADD KEY `idx_class_schedules_salle` (`salle_id`),
  ADD KEY `fk_class_schedules_subsession` (`academic_subsession_id`);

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
  ADD KEY `academic_subsession_id` (`academic_subsession_id`),
  ADD KEY `idx_content_type` (`content_type`),
  ADD KEY `idx_subsession_content` (`academic_subsession_id`,`content_type`),
  ADD KEY `fk_courses_chapter` (`chapter_id`);

--
-- Indexes for table `course_downloads`
--
ALTER TABLE `course_downloads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_download_date` (`downloaded_at`);

--
-- Indexes for table `course_views`
--
ALTER TABLE `course_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_view_date` (`viewed_at`);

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
  ADD KEY `salle_id` (`salle_id`),
  ADD KEY `exam_type_id` (`exam_type_id`),
  ADD KEY `academic_session_id` (`academic_session_id`),
  ADD KEY `academic_subsession_id` (`academic_subsession_id`),
  ADD KEY `teacher_id` (`teacher_id`);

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
-- Indexes for table `role_nav_links`
--
ALTER TABLE `role_nav_links`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_id` (`role_id`,`nav_link`);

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
-- Indexes for table `weekly_templates`
--
ALTER TABLE `weekly_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `academic_session_id` (`academic_session_id`),
  ADD KEY `academic_subsession_id` (`academic_subsession_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `weekly_template_schedules`
--
ALTER TABLE `weekly_template_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `template_id` (`template_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `salle_id` (`salle_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chapters`
--
ALTER TABLE `chapters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `class_subjects`
--
ALTER TABLE `class_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `course_downloads`
--
ALTER TABLE `course_downloads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_views`
--
ALTER TABLE `course_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `exam_types`
--
ALTER TABLE `exam_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `notification_types`
--
ALTER TABLE `notification_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
-- AUTO_INCREMENT for table `role_nav_links`
--
ALTER TABLE `role_nav_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=216;

--
-- AUTO_INCREMENT for table `salles`
--
ALTER TABLE `salles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `student_attendance`
--
ALTER TABLE `student_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_grades`
--
ALTER TABLE `student_grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_payments`
--
ALTER TABLE `student_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `teacher_classes`
--
ALTER TABLE `teacher_classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `teacher_subjects`
--
ALTER TABLE `teacher_subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_role_assignments`
--
ALTER TABLE `user_role_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `weekly_templates`
--
ALTER TABLE `weekly_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `weekly_template_schedules`
--
ALTER TABLE `weekly_template_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_subsessions`
--
ALTER TABLE `academic_subsessions`
  ADD CONSTRAINT `academic_subsessions_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chapters`
--
ALTER TABLE `chapters`
  ADD CONSTRAINT `chapters_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `class_schedules_ibfk_4` FOREIGN KEY (`salle_id`) REFERENCES `salles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_5` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_schedules_ibfk_6` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_class_schedules_subsession` FOREIGN KEY (`academic_subsession_id`) REFERENCES `academic_subsessions` (`id`) ON DELETE SET NULL;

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
<<<<<<< HEAD
-- Constraints for table `course_downloads`
=======
-- Contraintes pour la table `course_downloads`
>>>>>>> 1329b133d4d9d05c33ec57f82eee4019b34a0e06
--
ALTER TABLE `course_downloads`
  ADD CONSTRAINT `course_downloads_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_downloads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
<<<<<<< HEAD
-- Constraints for table `course_views`
=======
-- Contraintes pour la table `course_views`
>>>>>>> 1329b133d4d9d05c33ec57f82eee4019b34a0e06
--
ALTER TABLE `course_views`
  ADD CONSTRAINT `course_views_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_views_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
<<<<<<< HEAD
-- Constraints for table `events`
=======
-- Contraintes pour la table `events`
>>>>>>> 1329b133d4d9d05c33ec57f82eee4019b34a0e06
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
  ADD CONSTRAINT `exam_schedules_ibfk_3` FOREIGN KEY (`salle_id`) REFERENCES `salles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_4` FOREIGN KEY (`exam_type_id`) REFERENCES `exam_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_5` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_6` FOREIGN KEY (`academic_subsession_id`) REFERENCES `academic_subsessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`type_id`) REFERENCES `notification_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_nav_links`
--
ALTER TABLE `role_nav_links`
  ADD CONSTRAINT `role_nav_links_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `user_roles` (`id`) ON DELETE CASCADE;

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

--
-- Constraints for table `weekly_templates`
--
ALTER TABLE `weekly_templates`
  ADD CONSTRAINT `weekly_templates_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_templates_ibfk_2` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_templates_ibfk_3` FOREIGN KEY (`academic_subsession_id`) REFERENCES `academic_subsessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_templates_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_template_schedules`
--
ALTER TABLE `weekly_template_schedules`
  ADD CONSTRAINT `weekly_template_schedules_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `weekly_templates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_template_schedules_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_template_schedules_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weekly_template_schedules_ibfk_4` FOREIGN KEY (`salle_id`) REFERENCES `salles` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
