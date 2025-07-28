<?php
header('Content-Type: text/plain');

$file_path = 'C:/xampp/htdocs/Scratch_Eschoo/uploads/course_materials/2025/07/mat_6882536d0128e_522118412_1449550166048883_8683034137206933695_n.png';

// Check if file exists
if (!file_exists($file_path)) {
    die("File does not exist at: " . $file_path);
}

// Check if file is readable
if (!is_readable($file_path)) {
    die("File exists but is not readable: " . $file_path);
}

// Try to get file contents
$content = @file_get_contents($file_path);
if ($content === false) {
    die("Failed to read file contents. Error: " . error_get_last()['message']);
}

echo "File access successful! File size: " . filesize($file_path) . " bytes";
?>
