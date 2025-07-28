<?php
/**
 * Monthly Payment System Setup Script
 * This script adds monthly payment tracking functionality to the database
 */

echo "<h2>Monthly Payment System Setup</h2>";
echo "<hr>";

require_once 'config/database.php';

try {
    $pdo = getConnection();
    
    echo "<h3>Step 1: Creating Monthly Payments Table</h3>";
    
    // Create monthly payment tracking table
    $create_table_sql = "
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
    ";
    
    $pdo->exec($create_table_sql);
    echo "✅ Monthly payments table created successfully<br><br>";
    
    echo "<h3>Step 2: Adding Monthly Payment Categories</h3>";
    
    // Add monthly payment categories
    $monthly_categories = [
        ['name' => 'Monthly Tuition', 'description' => 'Monthly tuition fee payment', 'amount' => 500.00, 'is_recurring' => 1],
        ['name' => 'Monthly Transport', 'description' => 'Monthly transportation fee', 'amount' => 150.00, 'is_recurring' => 1],
        ['name' => 'Monthly Meal', 'description' => 'Monthly meal plan fee', 'amount' => 200.00, 'is_recurring' => 1],
        ['name' => 'Monthly Activities', 'description' => 'Monthly extracurricular activities fee', 'amount' => 100.00, 'is_recurring' => 1]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO payment_categories (name, description, amount, is_recurring, created_at) VALUES (?, ?, ?, ?, NOW())");
    
    foreach ($monthly_categories as $category) {
        try {
            $stmt->execute([$category['name'], $category['description'], $category['amount'], $category['is_recurring']]);
            echo "✅ Added category: " . $category['name'] . "<br>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                echo "⚠️ Category already exists: " . $category['name'] . "<br>";
            } else {
                echo "❌ Error adding category " . $category['name'] . ": " . $e->getMessage() . "<br>";
            }
        }
    }
    echo "<br>";
    
    echo "<h3>Step 3: Creating Database Views</h3>";
    
    // Create view for monthly payment summary
    $summary_view_sql = "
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
    ";
    
    $pdo->exec($summary_view_sql);
    echo "✅ Monthly payment summary view created<br>";
    
    // Create view for monthly payment statistics
    $stats_view_sql = "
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
    ";
    
    $pdo->exec($stats_view_sql);
    echo "✅ Monthly payment statistics view created<br><br>";
    
    echo "<h3>Step 4: Adding Database Indexes</h3>";
    
    // Add indexes for better performance
    try {
        $pdo->exec("ALTER TABLE `monthly_payments` ADD INDEX `idx_monthly_payment_lookup` (`student_id`, `academic_session_id`, `month`, `year`)");
        echo "✅ Added lookup index<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "⚠️ Lookup index already exists<br>";
        } else {
            echo "❌ Error adding lookup index: " . $e->getMessage() . "<br>";
        }
    }
    
    try {
        $pdo->exec("ALTER TABLE `monthly_payments` ADD INDEX `idx_monthly_payment_status_date` (`status`, `due_date`)");
        echo "✅ Added status/date index<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "⚠️ Status/date index already exists<br>";
        } else {
            echo "❌ Error adding status/date index: " . $e->getMessage() . "<br>";
        }
    }
    echo "<br>";
    
    echo "<h3>Step 5: Verification</h3>";
    
    // Verify the setup
    $stmt = $pdo->query("SHOW TABLES LIKE 'monthly_payments'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Monthly payments table exists<br>";
    } else {
        echo "❌ Monthly payments table not found<br>";
    }
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM payment_categories WHERE is_recurring = 1");
    $recurring_count = $stmt->fetch()['count'];
    echo "✅ Found $recurring_count recurring payment categories<br>";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'monthly_payment_summary'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Monthly payment summary view exists<br>";
    } else {
        echo "❌ Monthly payment summary view not found<br>";
    }
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'monthly_payment_stats'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Monthly payment stats view exists<br>";
    } else {
        echo "❌ Monthly payment stats view not found<br>";
    }
    
    echo "<br><strong>🎉 Monthly Payment System Setup Completed Successfully!</strong><br><br>";
    
    echo "<h3>What's New:</h3>";
    echo "<ul>";
    echo "<li><strong>Monthly Payments Table:</strong> Tracks payments by month and year</li>";
    echo "<li><strong>Recurring Payment Categories:</strong> Monthly tuition, transport, meals, activities</li>";
    echo "<li><strong>Monthly Payment Statistics:</strong> View payments by month with filters</li>";
    echo "<li><strong>Enhanced Admin Interface:</strong> Separate tabs for regular and monthly payments</li>";
    echo "<li><strong>Payment Tracking:</strong> See which months each student has paid</li>";
    echo "</ul>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li><a href='admin/payments.php'>Go to Payments Management</a></li>";
    echo "<li>Use the 'Monthly Payments' tab to manage monthly payments</li>";
    echo "<li>Filter payments by month, year, and academic session</li>";
    echo "<li>Add monthly payment records for students</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<br><strong>❌ Monthly Payment Setup Failed</strong><br>";
    echo "Error: " . $e->getMessage() . "<br><br>";
    
    echo "<h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure the database connection is working</li>";
    echo "<li>Check if you have proper database permissions</li>";
    echo "<li>Verify that the required tables exist (students, payment_categories, academic_sessions, users)</li>";
    echo "<li>Check the database error logs</li>";
    echo "</ul>";
}
?> 