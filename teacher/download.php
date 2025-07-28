<?php
// download.php?file=uploads/course_materials/2025/07/filename.jpg

if (!isset($_GET['file'])) {
    http_response_code(400);
    exit('No file specified.');
}

$file = $_GET['file'];
$file = ltrim($file, '/'); // أمان إضافي

$full_path = __DIR__ . '/../' . $file;

if (!file_exists($full_path)) {
    http_response_code(404);
    exit('File not found.');
}

// Get file extension and set content type
$ext = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
$mime_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'txt' => 'text/plain',
    'zip' => 'application/zip',
    'rar' => 'application/x-rar-compressed',
    'mp3' => 'audio/mpeg',
    'mp4' => 'video/mp4',
    // أضف المزيد حسب الحاجة
];
$content_type = $mime_types[$ext] ?? 'application/octet-stream';

header('Content-Description: File Transfer');
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . basename($full_path) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($full_path));
readfile($full_path);
exit; 