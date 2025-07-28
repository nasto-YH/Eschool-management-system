-- Fix for role_nav_links table foreign key constraint issue
-- Run this script to properly create the role_nav_links table

-- First, ensure user_roles table exists and has proper structure
-- If user_roles table doesn't exist, create it first
CREATE TABLE IF NOT EXISTS `user_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default roles if they don't exist
INSERT IGNORE INTO `user_roles` (`id`, `role_name`, `description`) VALUES
(1, 'Super Admin', 'Full system access'),
(2, 'Admin', 'Administrative access'),
(3, 'Teacher', 'Teacher access'),
(4, 'Student', 'Student access'),
(5, 'Parent', 'Parent access');

-- Now create the role_nav_links table
DROP TABLE IF EXISTS `role_nav_links`;
CREATE TABLE `role_nav_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `nav_link` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `role_nav_links_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `user_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert navigation links for each role
INSERT INTO `role_nav_links` (`role_id`, `nav_link`) VALUES
-- Super Admin (role_id = 1)
(1, 'index.php'),
(1, 'academic.php'),
(1, 'students.php'),
(1, 'teachers.php'),
(1, 'schedules.php'),
(1, 'exams.php'),
(1, 'attendance.php'),
(1, 'payments.php'),
(1, 'events.php'),
(1, 'tickets.php'),
(1, 'settings.php'),

-- Admin (role_id = 2)
(2, 'index.php'),
(2, 'academic.php'),
(2, 'students.php'),
(2, 'teachers.php'),
(2, 'schedules.php'),
(2, 'exams.php'),
(2, 'attendance.php'),
(2, 'payments.php'),
(2, 'events.php'),
(2, 'tickets.php'),
(2, 'settings.php'),

-- Teacher (role_id = 3)
(3, 'index.php'),
(3, 'attendance.php'),
(3, 'grades.php'),
(3, 'schedule.php'),
(3, 'students.php'),

-- Student (role_id = 4)
(4, 'index.php'),
(4, 'dashboard.php'),
(4, 'grades.php'),
(4, 'schedule.php'),
(4, 'attendance.php'),
(4, 'assignments.php'),
(4, 'events.php'),

-- Parent (role_id = 5)
(5, 'index.php'),
(5, 'dashboard.php'),
(5, 'child_grades.php'),
(5, 'child_attendance.php'),
(5, 'payments.php'),
(5, 'events.php');

-- Verify the tables were created successfully
SELECT 'role_nav_links table created successfully' as status;
SELECT COUNT(*) as total_nav_links FROM role_nav_links; 