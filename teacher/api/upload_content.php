<?php
session_start();
require_once '../../config/database.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح بالوصول']);
    exit();
}

// التحقق من البيانات المرسلة
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['content_file'])) {
    echo json_encode(['success' => false, 'message' => 'طلب غير صالح']);
    exit();
}

// الحصول على بيانات النموذج
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$subject_id = intval($_POST['subject_id']);
$academic_subsession_id = intval($_POST['academic_subsession_id']);
$content_type = in_array($_POST['content_type'], ['lesson', 'exercises']) ? $_POST['content_type'] : 'lesson';
$teacher_id = $_SESSION['user_id'];

// التحقق من البيانات المطلوبة
if (empty($title) || $subject_id <= 0 || $academic_subsession_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'الرجاء إدخال جميع الحقول المطلوبة']);
    exit();
}

// معالجة الملف المرفوع
$file = $_FILES['content_file'];
$file_name = $file['name'];
$file_tmp = $file['tmp_name'];
$file_size = $file['size'];
$file_error = $file['error'];

// التحقق من أخطاء الرفع
if ($file_error !== UPLOAD_ERR_OK) {
    $error_messages = [
        UPLOAD_ERR_INI_SIZE => 'حجم الملف يتجاوز الحد المسموح به',
        UPLOAD_ERR_FORM_SIZE => 'حجم الملف يتجاوز الحد المسموح به في النموذج',
        UPLOAD_ERR_PARTIAL => 'تم رفع جزء من الملف فقط',
        UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف',
        UPLOAD_ERR_NO_TMP_DIR => 'مجلد التخزين المؤقت غير موجود',
        UPLOAD_ERR_CANT_WRITE => 'فشل في كتابة الملف على القرص',
        UPLOAD_ERR_EXTENSION => 'تم إيقاف الرفع بواسطة امتداد PHP'
    ];
    
    echo json_encode([
        'success' => false, 
        'message' => $error_messages[$file_error] ?? 'حدث خطأ غير معروف أثناء رفع الملف'
    ]);
    exit();
}

// التحقق من حجم الملف (الحد الأقصى 50 ميجابايت)
$max_file_size = 50 * 1024 * 1024; // 50MB
if ($file_size > $max_file_size) {
    echo json_encode(['success' => false, 'message' => 'حجم الملف يتجاوز الحد الأقصى المسموح به (50 ميجابايت)']);
    exit();
}

// التحقق من نوع الملف
$allowed_extensions = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'mp4' => 'video/mp4',
    'mp3' => 'audio/mpeg',
    'zip' => 'application/zip'
];

$file_info = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($file_info, $file_tmp);
finfo_close($file_info);

$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

if (!in_array($mime_type, $allowed_extensions) || !array_key_exists($file_extension, $allowed_extensions)) {
    echo json_encode(['success' => false, 'message' => 'نوع الملف غير مسموح به']);
    exit();
}

// إنشاء مجلد التخزين إذا لم يكن موجودًا
$upload_dir = '../../uploads/courses/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// إنشاء اسم فريد للملف
$new_file_name = uniqid('content_') . '_' . preg_replace('/[^A-Za-z0-9\.]/', '_', $file_name);
$destination = $upload_dir . $new_file_name;

// نقل الملف المرفوع
if (!move_uploaded_file($file_tmp, $destination)) {
    echo json_encode(['success' => false, 'message' => 'فشل في حفظ الملف']);
    exit();
}

try {
    // بدء المعاملة
    $pdo->beginTransaction();
    
    // الحصول على معرف المعلم
    $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
    
    if (!$teacher) {
        throw new Exception('لم يتم العثور على بيانات المعلم');
    }
    
    // إدخال البيانات في قاعدة البيانات
    $stmt = $pdo->prepare("
        INSERT INTO courses (
            title, description, subject_id, class_id, teacher_id, 
            academic_session_id, academic_subsession_id, 
            content_url, file_type, content_type, is_published
        ) VALUES (?, ?, ?, (
            SELECT class_id FROM teacher_classes 
            WHERE teacher_id = ? AND subject_id = ? 
            LIMIT 1
        ), ?, 1, ?, ?, ?, ?, 1)
    ");
    
    $stmt->execute([
        $title,
        $description,
        $subject_id,
        $teacher['id'],
        $subject_id,
        $teacher['id'],
        $academic_subsession_id,
        'uploads/courses/' . $new_file_name,
        $file_extension,
        $content_type
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'تم رفع المحتوى بنجاح',
        'file_path' => 'uploads/courses/' . $new_file_name
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    // حذف الملف المرفوع في حالة حدوث خطأ
    if (file_exists($destination)) {
        unlink($destination);
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء حفظ البيانات: ' . $e->getMessage()
    ]);
}
?>
