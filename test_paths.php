<?php
header('Content-Type: text/plain');

echo "Testing file access...\n\n";

$base_dir = realpath(dirname(__DIR__));
$file_path = $base_dir . '/uploads/course_materials/2025/07/mat_6882536d0128e_522118412_1449550166048883_8683034137206933695_n.png';

// Normalize path separators
$file_path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file_path);

echo "Base directory: " . $base_dir . "\n";
echo "File path: " . $file_path . "\n";
echo "File exists: " . (file_exists($file_path) ? 'Yes' : 'No') . "\n";
echo "Is readable: " . (is_readable($file_path) ? 'Yes' : 'No') . "\n";

if (file_exists($file_path)) {
    echo "File size: " . filesize($file_path) . " bytes\n";
    echo "MIME type: " . mime_content_type($file_path) . "\n";
} else {
    echo "\nDirectory contents:\n";
    $dir = dirname($file_path);
    echo "Directory exists: " . (is_dir($dir) ? 'Yes' : 'No') . "\n";
    if (is_dir($dir)) {
        echo "Contents: " . print_r(scandir($dir), true) . "\n";
    }
    
    echo "\nTrying alternative path...\n";
    $alt_path = 'C:/xampp/htdocs/Scratch_Eschoo/uploads/course_materials/2025/07/mat_6882536d0128e_522118412_1449550166048883_8683034137206933695_n.png';
    echo "Alternative path: " . $alt_path . "\n";
    echo "File exists: " . (file_exists($alt_path) ? 'Yes' : 'No') . "\n";
    echo "Is readable: " . (is_readable($alt_path) ? 'Yes' : 'No') . "\n";
    
    if (file_exists($alt_path)) {
        echo "File size: " . filesize($alt_path) . " bytes\n";
    }
}

// Test web server user
if (function_exists('posix_getpwuid')) {
    $processUser = posix_getpwuid(posix_geteuid());
    echo "\nWeb server user: " . $processUser['name'] . "\n";
}

// Test file permissions
echo "\nFile permissions: " . substr(sprintf('%o', fileperms($file_path)), -4) . "\n";
?>
