<?php
// Script to serve logo images
header('Content-Type: image/png');

// Get the logo filename from URL parameter
$logo_file = $_GET['file'] ?? '';

if (empty($logo_file)) {
    // Default to the latest logo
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
            $logo_file = $logo_files[0];
        }
    }
}

// Validate the filename
if (empty($logo_file) || !preg_match('/^logo_\d+\.(png|jpg|jpeg|gif|webp)$/', $logo_file)) {
    http_response_code(404);
    exit('Logo not found');
}

$file_path = 'assets/images/' . $logo_file;

if (!file_exists($file_path)) {
    http_response_code(404);
    exit('Logo file not found');
}

// Set proper headers
$file_info = pathinfo($file_path);
$extension = strtolower($file_info['extension']);

switch ($extension) {
    case 'jpg':
    case 'jpeg':
        header('Content-Type: image/jpeg');
        break;
    case 'png':
        header('Content-Type: image/png');
        break;
    case 'gif':
        header('Content-Type: image/gif');
        break;
    case 'webp':
        header('Content-Type: image/webp');
        break;
    default:
        header('Content-Type: image/png');
}

// Output the file
readfile($file_path);
?> 