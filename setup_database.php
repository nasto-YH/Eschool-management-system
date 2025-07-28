<?php
/**
 * Database Setup Script for Scratch E-School
 * This script will create the database and import the schema
 */

echo "<h2>Scratch E-School Database Setup</h2>";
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
            echo "Tables: " . implode(", ", $tables) . "<br>";
            echo "<strong>Database is already set up!</strong><br><br>";
            
            echo "<h3>Next Steps:</h3>";
            echo "<ol>";
            echo "<li><a href='setup_demo_users.php'>Create Demo Users</a></li>";
            echo "<li><a href='index.php'>Go to Homepage</a></li>";
            echo "<li><a href='admin/'>Access Admin Panel</a></li>";
            echo "</ol>";
            exit();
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
    
    // Step 4: Import database schema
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
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
    $total_statements = count($statements);
    
    echo "Found $total_statements SQL statements to execute<br>";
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
    
    echo "<br><h3>Import Results:</h3>";
    echo "✅ Successful statements: $successful_statements<br>";
    echo "❌ Failed statements: $failed_statements<br>";
    
    if ($failed_statements == 0) {
        echo "<br><strong>🎉 Database setup completed successfully!</strong><br><br>";
        
        // Verify tables were created
        $stmt = $pdo_db->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Created " . count($tables) . " tables: " . implode(", ", $tables) . "<br><br>";
        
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
        
    } else {
        echo "<br><strong>⚠️ Database setup completed with errors.</strong><br>";
        echo "Some tables may not have been created properly.<br>";
        echo "Please check the error messages above and try again.<br>";
    }
    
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