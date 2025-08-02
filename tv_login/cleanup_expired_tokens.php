<?php
/**
 * TV QR Code Login - Cleanup Expired Tokens
 * Utility script to clean up expired tokens from the database
 * Can be run manually or via cron job
 */

require_once '../config/database.php';

try {
    $db = getDB();
    
    // Update expired tokens
    $sql = "UPDATE tv_tokens SET status = 'expired' WHERE expires_at < NOW() AND status = 'waiting'";
    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute();
    
    $affected = $stmt->rowCount();
    
    echo "Cleanup completed. {$affected} expired tokens updated.\n";
    
    // Optional: Delete very old expired tokens (older than 24 hours)
    $deleteSql = "DELETE FROM tv_tokens WHERE status = 'expired' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $deleteStmt = $db->getConnection()->prepare($deleteSql);
    $deleteStmt->execute();
    
    $deleted = $deleteStmt->rowCount();
    
    if ($deleted > 0) {
        echo "Deleted {$deleted} old expired tokens.\n";
    }
    
} catch (Exception $e) {
    echo "Error during cleanup: " . $e->getMessage() . "\n";
    exit(1);
}
?> 