<?php
// Update logo URL to use PHP script
require_once 'config/database.php';

echo "<h2>Updating Logo URL to Use PHP Script</h2>";

// Get current database setting
$stmt = $pdo->prepare("SELECT logo_url FROM platform_settings WHERE id = 1");
$stmt->execute();
$settings = $stmt->fetch();

echo "Current logo URL: " . ($settings['logo_url'] ?? 'NULL') . "<br>";

// Extract filename from current URL
$current_url = $settings['logo_url'] ?? '';
$filename = '';

if (preg_match('/\/assets\/images\/(logo_\d+\.\w+)$/', $current_url, $matches)) {
    $filename = $matches[1];
    echo "Extracted filename: " . $filename . "<br>";
} else {
    // Get the latest logo file
    $assets_dir = 'assets/images/';
    if (is_dir($assets_dir)) {
        $files = scandir($assets_dir);
        $logo_files = [];
        foreach ($files as $file) {
            if ($file != '.' && $file != '..' && strpos($file, 'logo_') === 0) {
                $logo_files[] = $file;
            }
        }
        
        if (!empty($logo_files)) {
            // Sort by modification time (newest first)
            usort($logo_files, function($a, $b) use ($assets_dir) {
                return filemtime($assets_dir . $b) - filemtime($assets_dir . $a);
            });
            $filename = $logo_files[0];
            echo "Using latest logo file: " . $filename . "<br>";
        }
    }
}

if ($filename) {
    // Create new URL using PHP script
    $new_logo_url = '/Scratch_Eschoo/serve_logo.php?file=' . urlencode($filename);
    
    echo "New logo URL: " . $new_logo_url . "<br>";
    
    // Update the database
    $stmt = $pdo->prepare("UPDATE platform_settings SET logo_url = ? WHERE id = 1");
    if ($stmt->execute([$new_logo_url])) {
        echo "✅ Database updated successfully!<br>";
        echo "The logo should now work correctly.<br>";
        
        // Test the new URL
        $test_url = 'http://' . $_SERVER['HTTP_HOST'] . $new_logo_url;
        echo "Testing new URL: <a href='" . $test_url . "' target='_blank'>" . $test_url . "</a><br>";
        
        $headers = @get_headers($test_url);
        if ($headers && strpos($headers[0], '200') !== false) {
            echo "✅ New logo URL is working!<br>";
        } else {
            echo "❌ New logo URL is not working yet.<br>";
        }
    } else {
        echo "❌ Failed to update database.<br>";
    }
} else {
    echo "❌ No logo file found.<br>";
}

echo "<br><a href='admin/settings.php'>Go to Settings Page</a>";
?> 