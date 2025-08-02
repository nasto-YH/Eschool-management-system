<?php
/**
 * TV QR Code Login - System Test
 * Test script to verify all endpoints work correctly
 */

require_once '../config/database.php';

echo "<h1>TV QR Code Login System Test</h1>\n";

// Test 1: Create Token
echo "<h2>Test 1: Creating Token</h2>\n";
try {
    $db = getDB();
    
    // Generate a test token
    $token = bin2hex(random_bytes(16));
    $expires_at = date('Y-m-d H:i:s', strtotime('+3 minutes'));
    
    $sql = "INSERT INTO tv_tokens (token, status, expires_at) VALUES (?, 'waiting', ?)";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token, $expires_at]);
    
    echo "✅ Token created successfully: {$token}<br>\n";
    echo "Expires at: {$expires_at}<br><br>\n";
    
} catch (Exception $e) {
    echo "❌ Error creating token: " . $e->getMessage() . "<br><br>\n";
    exit;
}

// Test 2: Check Token Status
echo "<h2>Test 2: Checking Token Status</h2>\n";
try {
    $sql = "SELECT * FROM tv_tokens WHERE token = ?";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();
    
    if ($tokenData) {
        echo "✅ Token found in database<br>\n";
        echo "Status: {$tokenData['status']}<br>\n";
        echo "Created: {$tokenData['created_at']}<br>\n";
        echo "Expires: {$tokenData['expires_at']}<br><br>\n";
    } else {
        echo "❌ Token not found in database<br><br>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking token: " . $e->getMessage() . "<br><br>\n";
}

// Test 3: Check Database Structure
echo "<h2>Test 3: Database Structure Check</h2>\n";
try {
    // Check if tv_tokens table exists
    $sql = "SHOW TABLES LIKE 'tv_tokens'";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "✅ tv_tokens table exists<br>\n";
        
        // Check table structure
        $sql = "DESCRIBE tv_tokens";
        $stmt = $db->getConnection()->prepare($sql);
        $stmt->execute();
        $columns = $stmt->fetchAll();
        
        echo "Table structure:<br>\n";
        echo "<ul>\n";
        foreach ($columns as $column) {
            echo "<li>{$column['Field']} - {$column['Type']} - {$column['Null']} - {$column['Key']}</li>\n";
        }
        echo "</ul><br>\n";
        
    } else {
        echo "❌ tv_tokens table does not exist<br><br>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking database structure: " . $e->getMessage() . "<br><br>\n";
}

// Test 4: Check Users Table
echo "<h2>Test 4: Users Table Check</h2>\n";
try {
    // Check if users table exists and has teacher role
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email, ur.name as role_name 
            FROM users u 
            JOIN user_role_assignments ura ON u.id = ura.user_id 
            JOIN user_roles ur ON ura.role_id = ur.id 
            WHERE ur.name = 'teacher' AND u.is_active = 1 
            LIMIT 1";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute();
    $teacher = $stmt->fetch();
    
    if ($teacher) {
        echo "✅ Found teacher user: {$teacher['first_name']} {$teacher['last_name']} ({$teacher['email']})<br>\n";
        echo "Role: {$teacher['role_name']}<br><br>\n";
    } else {
        echo "⚠️ No active teacher users found<br><br>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking users table: " . $e->getMessage() . "<br><br>\n";
}

// Test 5: Cleanup Test Token
echo "<h2>Test 5: Cleanup Test Token</h2>\n";
try {
    $sql = "DELETE FROM tv_tokens WHERE token = ?";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    
    echo "✅ Test token cleaned up<br><br>\n";
    
} catch (Exception $e) {
    echo "❌ Error cleaning up test token: " . $e->getMessage() . "<br><br>\n";
}

// Test 6: API Endpoint Test
echo "<h2>Test 6: API Endpoint Test</h2>\n";
echo "Testing create_token.php endpoint:<br>\n";

// Simulate API call
ob_start();
include 'create_token.php';
$apiResponse = ob_get_clean();

echo "API Response:<br>\n";
echo "<pre>" . htmlspecialchars($apiResponse) . "</pre><br>\n";

// Parse JSON response
$responseData = json_decode($apiResponse, true);
if ($responseData && isset($responseData['success']) && $responseData['success']) {
    echo "✅ API endpoint working correctly<br>\n";
    echo "Generated token: {$responseData['token']}<br><br>\n";
    
    // Clean up the generated token
    $sql = "DELETE FROM tv_tokens WHERE token = ?";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$responseData['token']]);
    echo "✅ Cleaned up generated token<br><br>\n";
    
} else {
    echo "❌ API endpoint not working correctly<br><br>\n";
}

echo "<h2>Test Summary</h2>\n";
echo "If all tests show ✅, your TV QR Code Login system is ready to use!<br>\n";
echo "<br>\n";
echo "<strong>Next Steps:</strong><br>\n";
echo "1. Add the SQL table to your database<br>\n";
echo "2. Test the login page: <a href='login.php'>tv_login/login.php</a><br>\n";
echo "3. Integrate with your TV app using the provided JavaScript examples<br>\n";
echo "4. Set up the cleanup script as a cron job<br>\n";
?> 