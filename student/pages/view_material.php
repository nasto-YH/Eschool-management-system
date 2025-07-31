<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../../login.php');
    exit();
}

// Get student information for the portal
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           c.name as class_name, acs.name as session_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    JOIN academic_sessions acs ON s.academic_session_id = acs.id
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: ../../logout.php');
    exit();
}

// Check if material ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?page=courses');
    exit();
}

$material_id = (int)$_GET['id'];
$pdo = getConnection();

// Get student info
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.address, c.name as class_name
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    WHERE s.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

try {
    // Get material details - students can view materials for their class
    $sql = "
        SELECT c.*, s.name as subject_name, ss.name as subsession_name, 
               u.first_name, u.last_name, t.id as teacher_id
        FROM courses c
        LEFT JOIN subjects s ON c.subject_id = s.id
        LEFT JOIN academic_subsessions ss ON c.academic_subsession_id = ss.id
        LEFT JOIN teachers t ON c.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE c.id = ? AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id, $student['class_id'], $student['academic_session_id']]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$material) {
        throw new Exception('Material not found or access denied');
    }
    
    // Log this view for analytics
    try {
        $viewStmt = $pdo->prepare("
            INSERT INTO course_views (course_id, user_id, viewed_at) 
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE viewed_at = NOW()
        ");
        $viewStmt->execute([$material_id, $_SESSION['user_id']]);
    } catch (PDOException $e) {
        // Log the error but don't stop execution
        error_log("Error logging view: " . $e->getMessage());
    }
    
    // Get file URL from the database
    $file_url = $material['content_url'] ?? '';
    
    if (empty($file_url)) {
        throw new Exception('No file associated with this material');
    }
    
    // Ensure the URL is properly formatted
    $web_path = '/' . ltrim($file_url, '/');
    
    // Verify the URL is within the uploads directory for security
    if (strpos($web_path, '/uploads/') !== 0) {
        error_log("Security violation: Attempted to access file outside uploads directory: " . $web_path);
        throw new Exception('Invalid file location');
    }
    
    // For display purposes, get the file extension
    $file_extension = strtolower(pathinfo($web_path, PATHINFO_EXTENSION));
    $file_type = getMimeType($file_extension);
    $file_icon = getFileIcon($file_extension);
    
    // Set page title and other variables
    $page_title = htmlspecialchars($material['title'] ?? '') . ' - ' . 
                 htmlspecialchars($material['subject_name'] ?? '') . ' - Scratch E-School';
    
    // Get teacher's name with fallback
    $teacher_name = 'Unknown Teacher';
    if (!empty($material['first_name']) || !empty($material['last_name'])) {
        $teacher_name = htmlspecialchars(trim(($material['first_name'] ?? '') . ' ' . ($material['last_name'] ?? '')));
    }
    
    // Set default values for view count
    $view_count = $material['view_count'] ?? 0;
    $created_at = $material['created_at'] ?? date('Y-m-d H:i:s');
    
} catch (Exception $e) {
    $error = $e->getMessage();
}

/**
 * Format file size to human readable format
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

/**
 * Get appropriate icon for file type
 */
function getFileIcon($extension) {
    $extension = strtolower($extension);
    $icon_map = [
        'pdf' => 'fa-file-pdf',
        'doc' => 'fa-file-word',
        'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel',
        'xlsx' => 'fa-file-excel',
        'ppt' => 'fa-file-powerpoint',
        'pptx' => 'fa-file-powerpoint',
        'jpg' => 'fa-file-image',
        'jpeg' => 'fa-file-image',
        'png' => 'fa-file-image',
        'gif' => 'fa-file-image',
        'txt' => 'fa-file-alt',
        'zip' => 'fa-file-archive',
        'rar' => 'fa-file-archive',
        'mp3' => 'fa-file-audio',
        'mp4' => 'fa-file-video',
    ];
    
    return $icon_map[$extension] ?? 'fa-file';
}

/**
 * Function to get MIME type based on file extension
 */
function getMimeType($extension) {
    $mime_types = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'txt' => 'text/plain',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
    ];
    
    return $mime_types[$extension] ?? 'application/octet-stream';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'View Material'); ?> - Scratch E-School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .material-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 2rem;
            margin: 1rem 0;
        }
        .material-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .material-preview {
            min-height: 60vh;
            border: 1px solid #eee;
            border-radius: 5px;
            margin: 1rem 0;
            padding: 1rem;
            background: #f9f9f9;
        }
        .file-embed {
            width: 100%;
            height: 100%;
            border: none;
            min-height: 60vh;
        }
        .teacher-info {
            display: flex;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        .teacher-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 1rem;
        }
        .file-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #6c757d;
        }
        
        @media (max-width: 768px) {
            .material-container {
                padding: 1rem;
            }
            .material-header h2 {
                font-size: 1.5rem;
            }
            .material-preview {
                min-height: 50vh;
                padding: 0.5rem;
            }
            .file-icon {
                font-size: 2rem;
            }
            .teacher-info {
                flex-direction: column;
                text-align: center;
            }
            .teacher-avatar {
                margin-right: 0;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Main Container -->
    <div class="container-fluid">
        <div class="row">
            <!-- Main Content -->
            <main class="col-12 px-md-4">
                <div class="pt-3">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                        <a href="index.php?page=courses" class="alert-link">Retour aux cours</a>
                    </div>
                <?php else: ?>
                    <div class="material-container">
                        <div class="material-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h2><?php echo htmlspecialchars($material['title']); ?></h2>
                                <?php 
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                ?>
                            </div>
                            <p class="text-muted mb-0">
                                <i class="fas fa-book me-1"></i> <?php echo htmlspecialchars($material['subject_name']); ?> • 
                                <i class="fas fa-calendar-alt me-1"></i> <?php echo htmlspecialchars($material['subsession_name']); ?>
                            </p>
                            <p class="text-muted small mb-0">
                                <i class="far fa-eye me-1"></i> 
                                <?php echo $view_count; ?> views • 
                                <i class="far fa-calendar-alt me-1"></i> Uploaded on <?php echo date('F j, Y', strtotime($created_at)); ?>
                            </p>
                        </div>
                        
                        <?php if (!empty($material['description'])): ?>
                            <div class="alert alert-light">
                                <?php echo nl2br(htmlspecialchars($material['description'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="material-preview text-center">
                            <?php if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <?php 
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                    $headers = @get_headers($full_web_path);
                                    $file_exists = $headers && strpos($headers[0], '200') !== false;
                                ?>
                                <div class="mb-3">
                                    <?php if (!$file_exists): ?>
                                        <div class="alert alert-warning small">
                                            <strong>Note:</strong> The image file could not be loaded from: <?php echo htmlspecialchars($full_web_path); ?>
                                        </div>
                                    <?php endif; ?>
                                    <img src="<?php echo htmlspecialchars($full_web_path); ?>" 
                                         alt="Material Preview" 
                                         class="img-fluid rounded border"
                                         style="max-height: 600px; object-fit: contain;"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='block';">
                                    <div class="text-center py-4" style="display: none;">
                                        <i class="fas fa-image fa-3x text-muted mb-2"></i>
                                        <p class="text-muted">Unable to load image preview</p>
                                        <a href="<?php echo htmlspecialchars($full_web_path); ?>" 
                                           class="btn btn-sm btn-outline-primary" 
                                           download>
                                            <i class="fas fa-download me-1"></i> Download Image
                                        </a>
                                    </div>
                                </div>
                            <?php elseif (in_array($file_extension, ['pdf'])): ?>
                                <?php 
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                ?>
                                <div class="pdf-viewer-container border rounded">
                                    <div class="pdf-toolbar bg-light p-2 d-flex justify-content-between align-items-center">
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-secondary" id="prev-page">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" id="next-page">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </button>
                                        </div>
                                        <div class="page-info">
                                            Page <span id="page-num">1</span> of <span id="page-count">0</span>
                                        </div>
                                        <div>
                                            <a href="<?php echo htmlspecialchars($full_web_path); ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               download>
                                                <i class="fas fa-download me-1"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                    <div class="pdf-viewer-wrapper">
                                        <canvas id="pdf-canvas" class="w-100"></canvas>
                                    </div>
                                </div>
                                
                                <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.11.338/pdf.min.js"></script>
                                <script>
                                    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.11.338/pdf.worker.min.js';
                                    
                                    let pdfDoc = null,
                                        pageNum = 1,
                                        pageRendering = false,
                                        pageNumPending = null;
                                    
                                    const url = '<?php echo htmlspecialchars($full_web_path); ?>';
                                    const canvas = document.getElementById('pdf-canvas');
                                    const ctx = canvas.getContext('2d');
                                    
                                    function renderPage(num) {
                                        pageRendering = true;
                                        
                                        pdfDoc.getPage(num).then(function(page) {
                                            const viewport = page.getViewport({ scale: 1.5 });
                                            canvas.height = viewport.height;
                                            canvas.width = viewport.width;
                                            
                                            const renderContext = {
                                                canvasContext: ctx,
                                                viewport: viewport
                                            };
                                            
                                            const renderTask = page.render(renderContext);
                                            
                                            document.getElementById('page-num').textContent = num;
                                            
                                            renderTask.promise.then(function() {
                                                pageRendering = false;
                                                if (pageNumPending !== null) {
                                                    renderPage(pageNumPending);
                                                    pageNumPending = null;
                                                }
                                            });
                                        });
                                    }
                                    
                                    document.getElementById('prev-page').addEventListener('click', function() {
                                        if (pageNum <= 1) {
                                            return;
                                        }
                                        pageNum--;
                                        queueRenderPage(pageNum);
                                    });
                                    
                                    document.getElementById('next-page').addEventListener('click', function() {
                                        if (pageNum >= pdfDoc.numPages) {
                                            return;
                                        }
                                        pageNum++;
                                        queueRenderPage(pageNum);
                                    });
                                    
                                    function queueRenderPage(num) {
                                        if (pageRendering) {
                                            pageNumPending = num;
                                        } else {
                                            renderPage(num);
                                        }
                                    }
                                    
                                    pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
                                        pdfDoc = pdfDoc_;
                                        document.getElementById('page-count').textContent = pdfDoc.numPages;
                                        renderPage(pageNum);
                                    });
                                </script>
                            <?php elseif (in_array($file_extension, ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'])): ?>
                                <?php 
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                    $encoded_url = urlencode($full_web_path);
                                ?>
                                <div class="office-viewer-container border rounded">
                                    <div class="office-toolbar bg-light p-2 d-flex justify-content-between align-items-center">
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-secondary" id="office-prev">
                                                <i class="fas fa-chevron-left"></i> Previous
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" id="office-next">
                                                Next <i class="fas fa-chevron-right"></i>
                                            </button>
                                        </div>
                                        <div>
                                            <a href="<?php echo htmlspecialchars($full_web_path); ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               download>
                                                <i class="fas fa-download me-1"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                    <div class="office-viewer-wrapper" style="height: 70vh;">
                                        <iframe id="office-frame" 
                                                src="https://view.officeapps.live.com/op/embed.aspx?src=<?php echo $encoded_url; ?>" 
                                                class="w-100 h-100"
                                                frameborder="0">
                                            Your browser does not support embedded documents.
                                        </iframe>
                                    </div>
                                </div>
                                
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        let currentSlide = 0;
                                        const totalSlides = 10;
                                        
                                        function updateButtons() {
                                            document.getElementById('office-prev').disabled = (currentSlide <= 0);
                                            document.getElementById('office-next').disabled = (currentSlide >= totalSlides - 1);
                                            
                                            const iframe = document.getElementById('office-frame');
                                            if (iframe && iframe.contentWindow) {
                                                iframe.contentWindow.scrollTo(0, currentSlide * 500);
                                            }
                                        }
                                        
                                        document.getElementById('office-prev').addEventListener('click', function() {
                                            if (currentSlide > 0) {
                                                currentSlide--;
                                                updateButtons();
                                            }
                                        });
                                        
                                        document.getElementById('office-next').addEventListener('click', function() {
                                            if (currentSlide < totalSlides - 1) {
                                                currentSlide++;
                                                updateButtons();
                                            }
                                        });
                                        
                                        updateButtons();
                                        
                                        const officeViewer = document.querySelector('.office-viewer-wrapper');
                                        officeViewer.addEventListener('wheel', function(e) {
                                            e.preventDefault();
                                            if (e.deltaY > 0 && currentSlide < totalSlides - 1) {
                                                currentSlide++;
                                            } else if (e.deltaY < 0 && currentSlide > 0) {
                                                currentSlide--;
                                            }
                                            updateButtons();
                                        }, { passive: false });
                                    });
                                </script>
                            <?php elseif ($file_extension === 'txt'): ?>
                                <?php 
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                ?>
                                <div class="border rounded">
                                    <div class="bg-light p-2 d-flex justify-content-end">
                                        <a href="<?php echo htmlspecialchars($full_web_path); ?>" 
                                           class="btn btn-sm btn-outline-primary" 
                                           download>
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                    </div>
                                    <div class="file-embed">
                                        <iframe src="<?php echo htmlspecialchars($full_web_path); ?>" 
                                                class="w-100" 
                                                style="height: 60vh; border: none; border-top: 1px solid #dee2e6;">
                                        </iframe>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="d-flex flex-column align-items-center justify-content-center" style="height: 60vh;">
                                    <i class="far <?php echo $file_icon; ?> file-icon"></i>
                                    <p class="mb-4">This file type cannot be previewed.</p>
                                    <a href="<?php echo htmlspecialchars($web_path); ?>" 
                                       class="btn btn-primary" 
                                       download>
                                        <i class="fas fa-download me-1"></i> Download File
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <a href="../../student/index.php?page=courses" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Retour aux cours
                            </a>
                            <div class="text-muted small">
                                File type: .<?php echo strtoupper($file_extension); ?>
                            </div>
                        </div>
                        
                        <div class="teacher-info">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; margin-right: 1rem;">
                                <i class="fas fa-user" style="font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars(($material['first_name'] ?? '') . ' ' . ($material['last_name'] ?? '')); ?></h6>
                                <p class="text-muted small mb-0">Teacher</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/script.js"></script>
</body>
</html> 