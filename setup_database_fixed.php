<?php
/**
 * Fixed Database Setup Script for Scratch E-School
 * This script properly handles the foreign key constraint issue
 */

echo "<h2>Scratch E-School Database Setup (Fixed)</h2>";
echo "<hr>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database_name = 'scratch_eschool';

try {
    // Step 1: Connect to MySQL without specifying database
    echo "<h3>Step 1: Connecting to MySQL</h3>";
    $pdo = new PDO("mysql:host=$host", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    echo "✅ Successfully connected to MySQL<br><br>";
    
    // Step 2: Check if database exists
    echo "<h3>Step 2: Checking Database</h3>";
    $stmt = $pdo->query("SHOW DATABASES LIKE '$database_name'");
    $database_exists = $stmt->rowCount() > 0;
    
    if ($database_exists) {
        echo "✅ Database '$database_name' already exists<br>";
        
        // Check if it has tables
        $pdo_db = new PDO("mysql:host=$host;dbname=$database_name;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $stmt = $pdo_db->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($tables) > 0) {
            echo "✅ Database has " . count($tables) . " tables<br>";
            
            // Check if role_nav_links table exists and has data
            $stmt = $pdo_db->query("SHOW TABLES LIKE 'role_nav_links'");
            $role_nav_links_exists = $stmt->rowCount() > 0;
            
            if ($role_nav_links_exists) {
                $stmt = $pdo_db->query("SELECT COUNT(*) as count FROM role_nav_links");
                $nav_links_count = $stmt->fetch()['count'];
                
                if ($nav_links_count > 0) {
                    echo "✅ role_nav_links table exists with $nav_links_count records<br>";
                    echo "<strong>Database is already properly set up!</strong><br><br>";
                    
                    echo "<h3>Next Steps:</h3>";
                    echo "<ol>";
                    echo "<li><a href='setup_demo_users.php'>Create Demo Users</a></li>";
                    echo "<li><a href='index.php'>Go to Homepage</a></li>";
                    echo "<li><a href='admin/'>Access Admin Panel</a></li>";
                    echo "</ol>";
                    exit();
                } else {
                    echo "⚠️ role_nav_links table exists but has no data<br>";
                    echo "Will add navigation links...<br><br>";
                }
            } else {
                echo "⚠️ role_nav_links table is missing<br>";
                echo "Will create it with proper data...<br><br>";
            }
        } else {
            echo "⚠️ Database exists but has no tables<br>";
            echo "Will import schema...<br><br>";
        }
    } else {
        echo "❌ Database '$database_name' does not exist<br>";
        echo "Creating database...<br>";
        
        // Create database
        $pdo->exec("CREATE DATABASE `$database_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        echo "✅ Database '$database_name' created successfully<br><br>";
    }
    
    // Step 3: Connect to the specific database
    echo "<h3>Step 3: Connecting to Database</h3>";
    $pdo_db = new PDO("mysql:host=$host;dbname=$database_name;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 30,
    ]);
    echo "✅ Connected to '$database_name' database<br><br>";
    
    // Step 4: Import database schema (excluding role_nav_links)
    echo "<h3>Step 4: Importing Database Schema</h3>";
    $sql_file = __DIR__ . '/database.sql';
    
    if (!file_exists($sql_file)) {
        die("❌ Error: database.sql file not found in the project root directory<br>");
    }
    
    echo "Reading database.sql file...<br>";
    $sql_content = file_get_contents($sql_file);
    
    if (empty($sql_content)) {
        die("❌ Error: database.sql file is empty<br>");
    }
    
    echo "File size: " . number_format(strlen($sql_content)) . " bytes<br>";
    
    // Remove the role_nav_links table creation from the SQL
    $sql_content = preg_replace('/-- --------------------------------------------------------\s*-- Structure de la table `role_nav_links`\s*--\s*CREATE TABLE `role_nav_links`.*?COMMIT;/s', 'COMMIT;', $sql_content);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
    $total_statements = count($statements);
    
    echo "Found $total_statements SQL statements to execute (excluding role_nav_links)<br>";
    echo "Starting import...<br><br>";
    
    $successful_statements = 0;
    $failed_statements = 0;
    
    foreach ($statements as $index => $statement) {
        if (empty($statement) || strpos($statement, '--') === 0) {
            continue; // Skip comments and empty lines
        }
        
        try {
            $pdo_db->exec($statement);
            $successful_statements++;
            
            if ($successful_statements % 10 == 0) {
                echo "✅ Executed " . $successful_statements . " statements...<br>";
            }
        } catch (PDOException $e) {
            $failed_statements++;
            echo "❌ Error in statement " . ($index + 1) . ": " . $e->getMessage() . "<br>";
            
            // Continue with other statements
        }
    }
    
    echo "<br><h3>Schema Import Results:</h3>";
    echo "✅ Successful statements: $successful_statements<br>";
    echo "❌ Failed statements: $failed_statements<br>";
    
    // Step 5: Create role_nav_links table and add data
    echo "<h3>Step 5: Setting up Navigation Links</h3>";
    
    try {
        // Create role_nav_links table
        $create_table_sql = "
        CREATE TABLE IF NOT EXISTS `role_nav_links` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `role_id` int(11) NOT NULL,
          `nav_link` varchar(255) NOT NULL,
          PRIMARY KEY (`id`),
          KEY `role_id` (`role_id`),
          CONSTRAINT `role_nav_links_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `user_roles` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ";
        
        $pdo_db->exec($create_table_sql);
        echo "✅ role_nav_links table created successfully<br>";
        
        // Add parent role if it doesn't exist
        $stmt = $pdo_db->prepare("INSERT IGNORE INTO user_roles (id, name, description, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([5, 'parent', 'Parent with access to student information']);
        echo "✅ Parent role added<br>";
        
        // Insert navigation links for each role
        $nav_links = [
            // Super Admin (role_id = 1) - gets everything
            1 => ['index.php', 'academic_sessions.php', 'academic_subsessions.php', 'classes.php', 'salles.php', 'subjects.php', 'teachers.php', 'students.php', 'schedules.php', 'exams.php', 'grades.php', 'attendance.php', 'payments.php', 'events.php', 'tickets.php', 'settings.php', 'profile.php', 'role_management.php'],
            
            // Admin (role_id = 2) - gets most access but not role management
            2 => ['index.php', 'academic_sessions.php', 'academic_subsessions.php', 'classes.php', 'salles.php', 'subjects.php', 'teachers.php', 'students.php', 'schedules.php', 'exams.php', 'grades.php', 'attendance.php', 'payments.php', 'events.php', 'tickets.php', 'settings.php', 'profile.php'],
            
            // Teacher (role_id = 3) - limited access
            3 => ['index.php', 'classes.php', 'schedules.php', 'exams.php', 'grades.php', 'attendance.php', 'events.php', 'tickets.php', 'profile.php'],
            
            // Student (role_id = 4) - very limited access
            4 => ['index.php', 'schedules.php', 'exams.php', 'grades.php', 'attendance.php', 'events.php', 'tickets.php', 'profile.php'],
            
            // Parent (role_id = 5) - student-related features
            5 => ['index.php', 'schedules.php', 'exams.php', 'grades.php', 'attendance.php', 'events.php', 'tickets.php', 'profile.php']
        ];
        
        $insert_stmt = $pdo_db->prepare("INSERT INTO role_nav_links (role_id, nav_link) VALUES (?, ?)");
        $total_links = 0;
        
        foreach ($nav_links as $role_id => $links) {
            foreach ($links as $link) {
                try {
                    $insert_stmt->execute([$role_id, $link]);
                    $total_links++;
                } catch (PDOException $e) {
                    // Ignore duplicate key errors
                    if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                        echo "⚠️ Warning: Could not insert nav link for role $role_id: " . $e->getMessage() . "<br>";
                    }
                }
            }
        }
        
        echo "✅ Added $total_links navigation links<br>";
        
        // Update AUTO_INCREMENT for user_roles
        $pdo_db->exec("ALTER TABLE user_roles MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6");
        echo "✅ Updated user_roles AUTO_INCREMENT<br>";
        
    } catch (PDOException $e) {
        echo "❌ Error setting up navigation links: " . $e->getMessage() . "<br>";
    }
    
    // Step 6: Verify setup
    echo "<h3>Step 6: Verifying Setup</h3>";
    $stmt = $pdo_db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ Database has " . count($tables) . " tables<br>";
    
    $stmt = $pdo_db->query("SELECT COUNT(*) as count FROM role_nav_links");
    $nav_links_count = $stmt->fetch()['count'];
    echo "✅ role_nav_links table has $nav_links_count records<br>";
    
    $stmt = $pdo_db->query("SELECT COUNT(*) as count FROM user_roles");
    $roles_count = $stmt->fetch()['count'];
    echo "✅ user_roles table has $roles_count records<br>";
    
    echo "<br><strong>🎉 Database setup completed successfully!</strong><br><br>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li><a href='setup_demo_users.php'>Create Demo Users</a></li>";
    echo "<li><a href='index.php'>Go to Homepage</a></li>";
    echo "<li><a href='admin/'>Access Admin Panel</a></li>";
    echo "</ol>";
    
    echo "<h3>Demo Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> username: admin, password: password123</li>";
    echo "<li><strong>Teacher:</strong> username: teacher, password: password123</li>";
    echo "<li><strong>Student:</strong> username: student, password: password123</li>";
    echo "<li><strong>Parent:</strong> username: parent, password: password123</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<br><strong>❌ Database Setup Failed</strong><br>";
    echo "Error: " . $e->getMessage() . "<br><br>";
    
    echo "<h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure XAMPP is running and MySQL service is started</li>";
    echo "<li>Check if port 3306 is available</li>";
    echo "<li>Verify database credentials</li>";
    echo "<li>Check XAMPP error logs</li>";
    echo "</ul>";
    
    echo "<p><a href='test_db_connection.php'>Run Database Connection Test</a></p>";
}
?> 