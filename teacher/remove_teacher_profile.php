<?php
// Script to remove teacher profile section from all PHP files in the teacher directory
$teacherDir = __DIR__;
$pattern = '/<div class="teacher-profile">[\s\S]*?<\/div>\s*<\/div>/m';

// Get all PHP files in the teacher directory
$files = glob($teacherDir . '/*.php');

foreach ($files as $file) {
    // Skip this script file
    if (basename($file) === 'remove_teacher_profile.php') {
        continue;
    }
    
    // Read the file content
    $content = file_get_contents($file);
    
    // Remove the teacher profile section
    $newContent = preg_replace($pattern, '', $content);
    
    // If content was changed, save the file
    if ($newContent !== $content) {
        file_put_contents($file, $newContent);
        echo "Updated: " . basename($file) . "\n";
    }
}

echo "Teacher profile section has been removed from all files.\n";
?>
