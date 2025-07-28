<?php
$file = 'C:\\xampp\\htdocs\\Scratch_Eschoo\\uploads\\course_materials\\2025\\07\\mat_6882536d0128e_522118412_1449550166048883_8683034137206933695_n.png';

echo "File: " . $file . "\n";
echo "Exists: " . (file_exists($file) ? 'Yes' : 'No') . "\n";
echo "Readable: " . (is_readable($file) ? 'Yes' : 'No') . "\n";
echo "Size: " . (file_exists($file) ? filesize($file) : 'N/A') . " bytes\n";

$dir = dirname($file);
echo "\nDirectory: " . $dir . "\n";
echo "Exists: " . (is_dir($dir) ? 'Yes' : 'No') . "\n";
echo "Contents: " . print_r(glob($dir . '/*'), true) . "\n";
?>
