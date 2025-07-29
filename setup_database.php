<?php
// Database setup script for Scratch E-School
// This script will help you set up the database if it doesn't exist

echo "<h2>Scratch E-School Database Setup</h2>";

// Database connection settings
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'scratch_eschool';

try {
    // First, connect without specifying database
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "✅ Connected to MySQL server<br>";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE '$dbname'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Database '$dbname' already exists<br>";
    } else {
        echo "❌ Database '$dbname' does not exist. Creating it...<br>";
        
        // Create database
        $pdo->exec("CREATE DATABASE `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✅ Database '$dbname' created successfully<br>";
    }
    
    // Connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "✅ Connected to database '$dbname'<br>";
    
    // Check if tables exist
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) > 0) {
        echo "✅ Database has " . count($tables) . " tables<br>";
        echo "<h3>Existing tables:</h3><ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    } else {
        echo "❌ No tables found in database<br>";
        echo "<p><strong>Please import the database.sql file:</strong></p>";
        echo "<ol>";
        echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
        echo "<li>Select the '$dbname' database</li>";
        echo "<li>Go to the 'Import' tab</li>";
        echo "<li>Choose the 'database.sql' file from your project</li>";
        echo "<li>Click 'Go' to import</li>";
        echo "</ol>";
    }
    
    // Test if we can read the database.sql file
    $sql_file = 'database.sql';
    if (file_exists($sql_file)) {
        echo "✅ database.sql file found<br>";
        $file_size = filesize($sql_file);
        echo "File size: " . round($file_size / 1024, 2) . " KB<br>";
    } else {
        echo "❌ database.sql file not found in the current directory<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    echo "<p><strong>Troubleshooting:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure XAMPP is running (Apache and MySQL)</li>";
    echo "<li>Check if MySQL service is started</li>";
    echo "<li>Verify the database credentials in config/database.php</li>";
    echo "<li>Make sure you have proper permissions</li>";
    echo "</ul>";
}

echo "<br><hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If the database was created, import the database.sql file</li>";
echo "<li>After importing, run <a href='test_connection.php'>test_connection.php</a> to verify everything works</li>";
echo "<li>Then visit <a href='admin/setup_admin.php'>admin/setup_admin.php</a> to create your first super admin</li>";
echo "<li>Finally, access the admin panel at <a href='admin/index.php'>admin/index.php</a></li>";
echo "</ol>";
?> 