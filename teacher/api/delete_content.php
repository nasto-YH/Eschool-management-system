<?php
session_start();
require_once '../../config/database.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    echo json_encode(['success' => false, 'message' => 'غير مصرح بالوصول']);
    exit();
}

// التحقق من وجود معرف المحتوى
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'معرف المحتوى غير صالح']);
    exit();
}

$content_id = intval($_POST['id']);
$teacher_id = $_SESSION['user_id'];

try {
    // بدء المعاملة
    $pdo->beginTransaction();
    
    // التحقق من ملكية المحتوى للمعلم
    $stmt = $pdo->prepare("
        SELECT c.id, c.content_url 
        FROM courses c
        JOIN teachers t ON c.teacher_id = t.id
        WHERE c.id = ? AND t.user_id = ?
    ");
    
    $stmt->execute([$content_id, $teacher_id]);
    $content = $stmt->fetch();
    
    if (!$content) {
        throw new Exception('لم يتم العثور على المحتوى أو ليس لديك صلاحية حذفه');
    }
    
    // حذف الملف من الخادم إذا كان موجودًا
    $file_path = '../../' . $content['content_url'];
    if (file_exists($file_path)) {
        if (!unlink($file_path)) {
            throw new Exception('فشل في حذف الملف من الخادم');
        }
    }
    
    // حذف السجل من قاعدة البيانات
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$content_id]);
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('فشل في حذف المحتوى من قاعدة البيانات');
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'تم حذف المحتوى بنجاح'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء حذف المحتوى: ' . $e->getMessage()
    ]);
}
?>
