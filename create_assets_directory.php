<?php
// Script to create assets directory structure
$assets_dir = 'assets/images/';

// Create directories if they don't exist
if (!is_dir($assets_dir)) {
    if (mkdir($assets_dir, 0755, true)) {
        echo "✅ Created assets/images directory successfully<br>";
    } else {
        echo "❌ Failed to create assets/images directory<br>";
    }
} else {
    echo "✅ assets/images directory already exists<br>";
}

// Set proper permissions
if (is_dir($assets_dir)) {
    if (chmod($assets_dir, 0755)) {
        echo "✅ Set proper permissions on assets/images directory<br>";
    } else {
        echo "❌ Failed to set permissions on assets/images directory<br>";
    }
}

// Create a test file to verify write permissions
$test_file = $assets_dir . 'test.txt';
if (file_put_contents($test_file, 'test')) {
    echo "✅ Write permissions working correctly<br>";
    unlink($test_file); // Clean up test file
} else {
    echo "❌ Write permissions not working<br>";
}

echo "<br>Directory setup complete!";
?> 