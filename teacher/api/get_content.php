<?php
session_start();
require_once '../../config/database.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    echo '<div class="alert alert-danger">غير مصرح بالوصول</div>';
    exit();
}

// معلمات التصفية
$content_type = isset($_GET['content_type']) ? $_GET['content_type'] : '';
$subsession_id = isset($_GET['subsession_id']) ? intval($_GET['subsession_id']) : 0;
$teacher_id = $_SESSION['user_id'];

try {
    // بناء استعلام SQL مع التصفية
    $sql = "
        SELECT 
            c.id, c.title, c.description, c.content_url, c.file_type, c.content_type,
            c.created_at, c.updated_at,
            s.name AS subject_name,
            ass.name AS subsession_name
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN academic_subsessions ass ON c.academic_subsession_id = ass.id
        JOIN teachers t ON c.teacher_id = t.id
        WHERE t.user_id = :teacher_id
    ";
    
    $params = [':teacher_id' => $teacher_id];
    
    // إضافة شروط التصفية
    if (!empty($content_type)) {
        $sql .= " AND c.content_type = :content_type";
        $params[':content_type'] = $content_type;
    }
    
    if ($subsession_id > 0) {
        $sql .= " AND c.academic_subsession_id = :subsession_id";
        $params[':subsession_id'] = $subsession_id;
    }
    
    $sql .= " ORDER BY c.created_at DESC";
    
    // تنفيذ الاستعلام
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contents = $stmt->fetchAll();
    
    if (empty($contents)) {
        echo '<div class="col-12"><div class="alert alert-info">لا يوجد محتوى متوفر</div></div>';
        exit();
    }
    
    // عرض النتائج
    foreach ($contents as $content) {
        $icon = '';
        $badge_class = $content['content_type'] === 'lesson' ? 'bg-primary' : 'bg-success';
        $type_label = $content['content_type'] === 'lesson' ? 'درس' : 'تمارين';
        
        // تحديد الأيقونة المناسبة لنوع الملف
        switch ($content['file_type']) {
            case 'pdf':
                $icon = 'fa-file-pdf';
                break;
            case 'doc':
            case 'docx':
                $icon = 'fa-file-word';
                break;
            case 'ppt':
            case 'pptx':
                $icon = 'fa-file-powerpoint';
                break;
            case 'mp4':
                $icon = 'fa-file-video';
                break;
            case 'mp3':
                $icon = 'fa-file-audio';
                break;
            case 'zip':
                $icon = 'fa-file-archive';
                break;
            default:
                $icon = 'fa-file';
        }
        
        $file_size = '';
        $file_path = '../../' . $content['content_url'];
        if (file_exists($file_path)) {
            $file_size = filesize($file_path);
            $file_size = round($file_size / (1024 * 1024), 2) . ' ميجابايت';
        }
        
        echo "
        <div class='col-md-6 col-lg-4 mb-4'>
            <div class='card h-100'>
                <div class='card-body'>
                    <div class='d-flex justify-content-between align-items-start mb-2'>
                        <h5 class='card-title mb-0'>" . htmlspecialchars($content['title']) . "</h5>
                        <span class='badge {$badge_class}'>" . $type_label . "</span>
                    </div>
                    <p class='card-text text-muted small mb-2'>" . 
                        nl2br(htmlspecialchars(mb_substr($content['description'], 0, 100) . 
                        (mb_strlen($content['description']) > 100 ? '...' : ''))) . 
                    "</p>
                    <div class='d-flex align-items-center text-muted small mb-3'>
                        <i class='fas {$icon} me-2'></i>
                        <span>" . strtoupper($content['file_type']) . " • " . $file_size . "</span>
                    </div>
                    <div class='d-flex justify-content-between align-items-center'>
                        <small class='text-muted'>" . 
                            date('Y-m-d', strtotime($content['created_at'])) . 
                        "</small>
                        <div class='btn-group'>
                            <a href='../../" . $content['content_url'] . "' 
                               class='btn btn-sm btn-outline-primary' 
                               target='_blank' 
                               download>
                                <i class='fas fa-download'></i>
                            </a>
                            <button class='btn btn-sm btn-outline-secondary edit-content' 
                                    data-id='" . $content['id'] . "'>
                                <i class='fas fa-edit'></i>
                            </button>
                            <button class='btn btn-sm btn-outline-danger delete-content' 
                                    data-id='" . $content['id'] . "'
                                    data-title='" . htmlspecialchars($content['title']) . "'>
                                <i class='fas fa-trash'></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class='card-footer bg-transparent border-top-0'>
                    <small class='text-muted'>
                        <i class='fas fa-book me-1'></i> " . 
                        htmlspecialchars($content['subject_name']) . 
                    "</small>
                    <small class='text-muted ms-2'>
                        <i class='fas fa-calendar-alt me-1'></i> " . 
                        htmlspecialchars($content['subsession_name']) . 
                    "</small>
                </div>
            </div>
        </div>";
    }
    
} catch (Exception $e) {
    echo '<div class="col-12"><div class="alert alert-danger">حدث خطأ أثناء جلب البيانات: ' . 
         htmlspecialchars($e->getMessage()) . '</div></div>';
}
?>
