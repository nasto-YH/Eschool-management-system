-- Monthly Payment System Setup for Scratch E-School
-- This file adds monthly payment tracking functionality

-- Create monthly payment tracking table
CREATE TABLE IF NOT EXISTS `monthly_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `payment_category_id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `month` int(2) NOT NULL COMMENT '1-12 for January-December',
  `year` int(4) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('paid','pending','overdue','cancelled') DEFAULT 'pending',
  `payment_date` date DEFAULT NULL,
  `due_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','online','check') DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_monthly_payment` (`student_id`, `payment_category_id`, `academic_session_id`, `month`, `year`),
  KEY `student_id` (`student_id`),
  KEY `payment_category_id` (`payment_category_id`),
  KEY `academic_session_id` (`academic_session_id`),
  KEY `month_year` (`month`, `year`),
  KEY `status` (`status`),
  CONSTRAINT `monthly_payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `monthly_payments_ibfk_2` FOREIGN KEY (`payment_category_id`) REFERENCES `payment_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `monthly_payments_ibfk_3` FOREIGN KEY (`academic_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `monthly_payments_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add monthly payment categories
INSERT IGNORE INTO `payment_categories` (`id`, `name`, `description`, `amount`, `is_recurring`, `created_at`) VALUES
(5, 'Monthly Tuition', 'Monthly tuition fee payment', 500.00, 1, NOW()),
(6, 'Monthly Transport', 'Monthly transportation fee', 150.00, 1, NOW()),
(7, 'Monthly Meal', 'Monthly meal plan fee', 200.00, 1, NOW()),
(8, 'Monthly Activities', 'Monthly extracurricular activities fee', 100.00, 1, NOW());

-- Create view for monthly payment summary
CREATE OR REPLACE VIEW `monthly_payment_summary` AS
SELECT 
    mp.student_id,
    s.student_id as student_number,
    CONCAT(u.first_name, ' ', u.last_name) as student_name,
    c.name as class_name,
    mp.academic_session_id,
    acs.name as session_name,
    mp.payment_category_id,
    pc.name as category_name,
    mp.month,
    mp.year,
    mp.amount,
    mp.status,
    mp.payment_date,
    mp.due_date,
    mp.payment_method,
    mp.transaction_id,
    mp.remarks,
    CONCAT(admin.first_name, ' ', admin.last_name) as admin_name,
    mp.created_at
FROM monthly_payments mp
JOIN students s ON mp.student_id = s.id
JOIN users u ON s.user_id = u.id
JOIN classes c ON s.class_id = c.id
JOIN academic_sessions acs ON mp.academic_session_id = acs.id
JOIN payment_categories pc ON mp.payment_category_id = pc.id
JOIN users admin ON mp.created_by = admin.id;

-- Create view for monthly payment statistics
CREATE OR REPLACE VIEW `monthly_payment_stats` AS
SELECT 
    mp.academic_session_id,
    acs.name as session_name,
    mp.month,
    mp.year,
    pc.name as category_name,
    COUNT(*) as total_payments,
    COUNT(CASE WHEN mp.status = 'paid' THEN 1 END) as paid_count,
    COUNT(CASE WHEN mp.status = 'pending' THEN 1 END) as pending_count,
    COUNT(CASE WHEN mp.status = 'overdue' THEN 1 END) as overdue_count,
    SUM(mp.amount) as total_amount,
    SUM(CASE WHEN mp.status = 'paid' THEN mp.amount ELSE 0 END) as paid_amount,
    SUM(CASE WHEN mp.status = 'pending' THEN mp.amount ELSE 0 END) as pending_amount,
    SUM(CASE WHEN mp.status = 'overdue' THEN mp.amount ELSE 0 END) as overdue_amount
FROM monthly_payments mp
JOIN academic_sessions acs ON mp.academic_session_id = acs.id
JOIN payment_categories pc ON mp.payment_category_id = pc.id
GROUP BY mp.academic_session_id, mp.month, mp.year, mp.payment_category_id;

-- Add indexes for better performance
ALTER TABLE `monthly_payments` ADD INDEX `idx_monthly_payment_lookup` (`student_id`, `academic_session_id`, `month`, `year`);
ALTER TABLE `monthly_payments` ADD INDEX `idx_monthly_payment_status_date` (`status`, `due_date`); 