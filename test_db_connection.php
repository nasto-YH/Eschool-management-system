<?php
/**
 * Database Connection Test Script
 * This script will help diagnose database connection issues
 */

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

// Test 1: Check if MySQL is running
echo "<h3>1. Testing MySQL Service</h3>";
$mysql_running = false;

// Try to connect without specifying a database
try {
    $test_pdo = new PDO("mysql:host=localhost", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    echo "✅ MySQL service is running<br>";
    $mysql_running = true;
} catch (PDOException $e) {
    echo "❌ MySQL service is not running or not accessible<br>";
    echo "Error: " . $e->getMessage() . "<br>";
    echo "<strong>Solution:</strong> Start MySQL service in XAMPP Control Panel<br><br>";
}

if ($mysql_running) {
    // Test 2: Check if database exists
    echo "<h3>2. Testing Database Existence</h3>";
    try {
        $stmt = $test_pdo->query("SHOW DATABASES LIKE 'scratch_eschool'");
        $database_exists = $stmt->rowCount() > 0;
        
        if ($database_exists) {
            echo "✅ Database 'scratch_eschool' exists<br>";
        } else {
            echo "❌ Database 'scratch_eschool' does not exist<br>";
            echo "<strong>Solution:</strong> Import the database.sql file<br><br>";
        }
    } catch (PDOException $e) {
        echo "❌ Error checking database: " . $e->getMessage() . "<br>";
    }
    
    // Test 3: Try to connect to the specific database
    echo "<h3>3. Testing Database Connection</h3>";
    try {
        $db_pdo = new PDO("mysql:host=localhost;dbname=scratch_eschool;charset=utf8mb4", "root", "", [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ]);
        echo "✅ Successfully connected to 'scratch_eschool' database<br>";
        
        // Test 4: Check if tables exist
        echo "<h3>4. Testing Table Structure</h3>";
        $stmt = $db_pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($tables) > 0) {
            echo "✅ Database has " . count($tables) . " tables<br>";
            echo "Tables found: " . implode(", ", $tables) . "<br>";
        } else {
            echo "❌ Database exists but has no tables<br>";
            echo "<strong>Solution:</strong> Import the database.sql file<br><br>";
        }
        
    } catch (PDOException $e) {
        echo "❌ Failed to connect to 'scratch_eschool' database<br>";
        echo "Error: " . $e->getMessage() . "<br>";
        
        if (strpos($e->getMessage(), 'Unknown database') !== false) {
            echo "<strong>Solution:</strong> Create the database and import database.sql<br>";
        } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
            echo "<strong>Solution:</strong> Check database credentials in config/database.php<br>";
        }
    }
}

// Test 5: Check PHP configuration
echo "<h3>5. PHP Configuration Check</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PDO MySQL Extension: " . (extension_loaded('pdo_mysql') ? "✅ Loaded" : "❌ Not loaded") . "<br>";
echo "Max Execution Time: " . ini_get('max_execution_time') . " seconds<br>";
echo "Memory Limit: " . ini_get('memory_limit') . "<br>";

// Test 6: Check file permissions
echo "<h3>6. File System Check</h3>";
$config_file = __DIR__ . '/config/database.php';
echo "Config file exists: " . (file_exists($config_file) ? "✅ Yes" : "❌ No") . "<br>";
echo "Config file readable: " . (is_readable($config_file) ? "✅ Yes" : "❌ No") . "<br>";

echo "<hr>";
echo "<h3>Quick Fix Instructions:</h3>";
echo "<ol>";
echo "<li>Open XAMPP Control Panel</li>";
echo "<li>Start Apache and MySQL services</li>";
echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
echo "<li>Create a new database named 'scratch_eschool'</li>";
echo "<li>Import the database.sql file into the new database</li>";
echo "<li>Run setup_demo_users.php to create demo users</li>";
echo "</ol>";

echo "<p><strong>If you still have issues, try:</strong></p>";
echo "<ul>";
echo "<li>Restart XAMPP completely</li>";
echo "<li>Check if port 3306 is available for MySQL</li>";
echo "<li>Verify database credentials in config/database.php</li>";
echo "<li>Check XAMPP error logs</li>";
echo "</ul>";
?> 