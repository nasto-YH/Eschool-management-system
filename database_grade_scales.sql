-- Create grade_scales table
CREATE TABLE `grade_scales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `min_percentage` decimal(5,2) NOT NULL,
  `max_percentage` decimal(5,2) NOT NULL,
  `grade` varchar(2) NOT NULL,
  `description` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade` (`grade`),
  KEY `idx_grade_scales_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default grade scales
INSERT INTO `grade_scales` (`min_percentage`, `max_percentage`, `grade`, `description`, `is_active`) VALUES
(90.00, 100.00, 'A+', 'Excellent', 1),
(80.00, 89.99, 'A', 'Very Good', 1),
(70.00, 79.99, 'B+', 'Good', 1),
(60.00, 69.99, 'B', 'Above Average', 1),
(50.00, 59.99, 'C', 'Average', 1),
(40.00, 49.99, 'D', 'Below Average', 1),
(0.00, 39.99, 'F', 'Fail', 1); 