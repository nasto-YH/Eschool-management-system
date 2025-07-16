<?php
require_once 'config/database.php';

echo "<h2>Database Connection Test</h2>";

// Test 1: Check if PDO variable exists
if (isset($pdo)) {
    echo "✅ PDO variable is set<br>";
} else {
    echo "❌ PDO variable is not set<br>";
    exit;
}

// Test 2: Check database connection
try {
    $pdo->query("SELECT 1");
    echo "✅ Database connection successful<br>";
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3: Check if database exists
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ Database exists. Found " . count($tables) . " tables<br>";
    
    if (count($tables) > 0) {
        echo "<h3>Tables found:</h3>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    }
} catch (PDOException $e) {
    echo "❌ Error checking tables: " . $e->getMessage() . "<br>";
}

// Test 4: Check if required tables exist
$required_tables = [
    'users',
    'user_roles',
    'user_role_assignments',
    'academic_sessions',
    'classes',
    'subjects',
    'teachers',
    'students',
    'platform_settings'
];

echo "<h3>Required Tables Check:</h3>";
foreach ($required_tables as $table) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' missing<br>";
        }
    } catch (PDOException $e) {
        echo "❌ Error checking table '$table': " . $e->getMessage() . "<br>";
    }
}

// Test 5: Check if default data exists
echo "<h3>Default Data Check:</h3>";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM user_roles");
    $result = $stmt->fetch();
    echo "User roles: " . $result['count'] . " records<br>";
} catch (PDOException $e) {
    echo "Error checking user_roles: " . $e->getMessage() . "<br>";
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM platform_settings");
    $result = $stmt->fetch();
    echo "Platform settings: " . $result['count'] . " records<br>";
} catch (PDOException $e) {
    echo "Error checking platform_settings: " . $e->getMessage() . "<br>";
}

echo "<br><strong>If you see any ❌ errors above, please:</strong><br>";
echo "1. Make sure XAMPP is running (Apache and MySQL)<br>";
echo "2. Import the database.sql file into phpMyAdmin<br>";
echo "3. Check the database credentials in config/database.php<br>";
?> 