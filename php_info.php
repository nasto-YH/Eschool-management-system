<?php
/**
 * PHP Configuration Check for Scratch E-School
 * This script will display important PHP settings
 */

echo "<h2>PHP Configuration Check</h2>";
echo "<hr>";

// Check PHP version
echo "<h3>PHP Version</h3>";
echo "Current PHP Version: " . phpversion() . "<br>";
echo "Required PHP Version: 7.4+<br>";
echo "Status: " . (version_compare(phpversion(), '7.4.0', '>=') ? "✅ OK" : "❌ Too old") . "<br><br>";

// Check required extensions
echo "<h3>Required Extensions</h3>";
$required_extensions = [
    'pdo' => 'PDO',
    'pdo_mysql' => 'PDO MySQL',
    'mbstring' => 'Multibyte String',
    'json' => 'JSON',
    'session' => 'Session',
    'openssl' => 'OpenSSL'
];

foreach ($required_extensions as $ext => $name) {
    $loaded = extension_loaded($ext);
    echo "$name: " . ($loaded ? "✅ Loaded" : "❌ Not loaded") . "<br>";
}
echo "<br>";

// Check important PHP settings
echo "<h3>PHP Settings</h3>";
$settings = [
    'max_execution_time' => 'Max Execution Time',
    'memory_limit' => 'Memory Limit',
    'post_max_size' => 'POST Max Size',
    'upload_max_filesize' => 'Upload Max File Size',
    'max_input_vars' => 'Max Input Variables',
    'display_errors' => 'Display Errors',
    'error_reporting' => 'Error Reporting'
];

foreach ($settings as $setting => $name) {
    $value = ini_get($setting);
    echo "$name: $value<br>";
}
echo "<br>";

// Check if we can connect to MySQL
echo "<h3>MySQL Connection Test</h3>";
try {
    $pdo = new PDO("mysql:host=localhost", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    echo "✅ MySQL connection successful<br>";
    
    // Check MySQL version
    $stmt = $pdo->query("SELECT VERSION() as version");
    $version = $stmt->fetch()['version'];
    echo "MySQL Version: $version<br>";
    
} catch (PDOException $e) {
    echo "❌ MySQL connection failed: " . $e->getMessage() . "<br>";
}
echo "<br>";

// Check file permissions
echo "<h3>File System Check</h3>";
$files_to_check = [
    'config/database.php' => 'Database Config',
    'database.sql' => 'Database Schema',
    'setup_demo_users.php' => 'Demo Users Setup',
    'index.php' => 'Main Index'
];

foreach ($files_to_check as $file => $description) {
    $exists = file_exists($file);
    $readable = is_readable($file);
    echo "$description: " . ($exists ? "✅ Exists" : "❌ Missing") . 
         ($readable ? " ✅ Readable" : " ❌ Not readable") . "<br>";
}
echo "<br>";

// Check if we can write to current directory
echo "<h3>Directory Permissions</h3>";
$current_dir = __DIR__;
$writable = is_writable($current_dir);
echo "Current directory ($current_dir): " . ($writable ? "✅ Writable" : "❌ Not writable") . "<br>";

// Check upload directory if it exists
$upload_dir = $current_dir . '/uploads';
if (is_dir($upload_dir)) {
    $upload_writable = is_writable($upload_dir);
    echo "Upload directory: " . ($upload_writable ? "✅ Writable" : "❌ Not writable") . "<br>";
} else {
    echo "Upload directory: ❌ Does not exist<br>";
}
echo "<br>";

// Recommendations
echo "<h3>Recommendations</h3>";
echo "<ul>";

if (version_compare(phpversion(), '7.4.0', '<')) {
    echo "<li>❌ Upgrade PHP to version 7.4 or higher</li>";
}

if (!extension_loaded('pdo_mysql')) {
    echo "<li>❌ Enable PDO MySQL extension in php.ini</li>";
}

if (ini_get('max_execution_time') < 30) {
    echo "<li>⚠️ Consider increasing max_execution_time to 30+ seconds</li>";
}

if (ini_get('memory_limit') < '128M') {
    echo "<li>⚠️ Consider increasing memory_limit to 128M or higher</li>";
}

if (ini_get('upload_max_filesize') < '10M') {
    echo "<li>⚠️ Consider increasing upload_max_filesize for file uploads</li>";
}

echo "</ul>";

echo "<hr>";
echo "<h3>Quick Actions</h3>";
echo "<ul>";
echo "<li><a href='test_db_connection.php'>Run Database Connection Test</a></li>";
echo "<li><a href='setup_database.php'>Setup Database</a></li>";
echo "<li><a href='index.php'>Go to Homepage</a></li>";
echo "</ul>";

// Hide this file from production
if (isset($_GET['hide']) && $_GET['hide'] === 'true') {
    echo "<p><strong>Security Note:</strong> Remember to delete or rename this file in production!</p>";
}
?> 