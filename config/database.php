<?php
/**
 * Database Configuration for Scratch E-School
 */

// Database connection settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'scratch_eschool');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Connection timeout settings
define('DB_TIMEOUT', 10); // 10 seconds timeout

// Database connection class
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => DB_TIMEOUT,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // More detailed error message
            $error_msg = "Database connection failed: " . $e->getMessage();
            if (strpos($e->getMessage(), 'Unknown database') !== false) {
                $error_msg .= "\n\nPlease make sure:\n";
                $error_msg .= "1. The database 'scratch_eschool' exists\n";
                $error_msg .= "2. You have imported the database.sql file\n";
                $error_msg .= "3. MySQL service is running\n";
            } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
                $error_msg .= "\n\nPlease check your database credentials in config/database.php";
            } elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
                $error_msg .= "\n\nPlease make sure MySQL service is running";
            }
            die($error_msg);
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            die("Query failed: " . $e->getMessage());
        }
    }
    
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }
    
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

// Helper function to get database instance
function getDB() {
    return Database::getInstance();
}

// Helper function to get database connection
function getConnection() {
    return Database::getInstance()->getConnection();
}

// Create direct PDO connection for compatibility with admin files
// Only create if not already created to avoid duplicate connections
if (!isset($pdo)) {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => DB_TIMEOUT,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // More detailed error message
        $error_msg = "Database connection failed: " . $e->getMessage();
        if (strpos($e->getMessage(), 'Unknown database') !== false) {
            $error_msg .= "\n\nPlease make sure:\n";
            $error_msg .= "1. The database 'scratch_eschool' exists\n";
            $error_msg .= "2. You have imported the database.sql file\n";
            $error_msg .= "3. MySQL service is running\n";
        } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
            $error_msg .= "\n\nPlease check your database credentials in config/database.php";
        } elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
            $error_msg .= "\n\nPlease make sure MySQL service is running";
        }
        die($error_msg);
    }
}
?> 