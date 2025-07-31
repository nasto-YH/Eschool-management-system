<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if material ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$material_id = (int)$_GET['id'];
$pdo = getConnection();

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

try {
    // Debug: Log the material ID and teacher ID
    error_log("Material ID: " . $material_id);
    error_log("Teacher User ID: " . $_SESSION['user_id']);
    
    // First, get the teacher's ID from the users table
    $teacherStmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $teacherStmt->execute([$_SESSION['user_id']]);
    $teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        error_log("Teacher not found for user ID: " . $_SESSION['user_id']);
        throw new Exception('Teacher profile not found');
    }
    
    error_log("Teacher ID: " . $teacher['id']);
    
    // Get material details
    $sql = "
        SELECT c.*, s.name as subject_name, ss.name as subsession_name, 
               u.first_name, u.last_name
        FROM courses c
        LEFT JOIN subjects s ON c.subject_id = s.id
        LEFT JOIN academic_subsessions ss ON c.academic_subsession_id = ss.id
        LEFT JOIN teachers t ON c.teacher_id = t.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE c.id = ? AND c.teacher_id = ?
    ";
    
    error_log("SQL Query: " . $sql);
    error_log("Query Params: " . print_r([$material_id, $teacher['id']], true));
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$material_id, $teacher['id']]);
    $material = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$material) {
        // Try to find out why the material wasn't found
        $checkMaterial = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
        $checkMaterial->execute([$material_id]);
        $materialExists = $checkMaterial->fetch();
        
        if (!$materialExists) {
            error_log("Material with ID $material_id does not exist");
            throw new Exception('Material not found');
        } else {
            error_log("Material exists but access denied. Material teacher_id: " . ($materialExists['teacher_id'] ?? 'null') . ", Current teacher ID: " . $teacher['id']);
            throw new Exception('Access denied to this material');
        }
    }
    
    // Check if view_count column exists before trying to update it
    $checkColumn = $pdo->query("SHOW COLUMNS FROM courses LIKE 'view_count'");
    if ($checkColumn->rowCount() > 0) {
        // Column exists, so we can update it
        try {
            $updateStmt = $pdo->prepare("UPDATE courses SET view_count = view_count + 1 WHERE id = ?");
            $updateStmt->execute([$material_id]);
        } catch (PDOException $e) {
            // Log the error but don't stop execution
            error_log("Error updating view count: " . $e->getMessage());
        }
    }
    
    // Debug: Show the material data
    error_log("Material data: " . print_r($material, true));
    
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
    
    // Set page title
    $page_title = htmlspecialchars($material['title'] ?? '') . ' - ' . 
                 htmlspecialchars($material['subject_name'] ?? '') . ' - Scratch E-School';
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Small Header Styles */
        .small-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: white;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
            color: white;
        }
        
        .header-info {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
        }
        
        .current-date {
            font-weight: 500;
        }

        /* Teacher Header */
        .teacher-header {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 15px 16px;
            margin: 20px 16px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .teacher-header .btn-outline-light {
            border-color: rgba(255,255,255,0.3);
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            padding: 6px 12px;
            transition: all 0.3s ease;
        }
        
        .teacher-header .btn-outline-light:hover {
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
            color: white;
            transform: scale(1.05);
        }
        
        .teacher-info h6 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .teacher-info small {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Teacher Header */
        .teacher-header {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 15px 16px;
            margin: 20px 16px;
            border: 1px solid rgba(255,255,255,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .teacher-info {
            display: flex;
            flex-direction: column;
        }
        
        .teacher-info .teacher-name {
            font-size: 16px;
            font-weight: 600;
            color: white;
            margin-bottom: 2px;
        }
        
        .teacher-info .teacher-role {
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }
        
        .teacher-actions .btn {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .teacher-actions .btn:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-1px);
        }

        /* Classic Sidebar Design */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            position: relative;
            border-right: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar .position-sticky {
            position: relative;
            z-index: 1;
        }
        
        
        
        
        
        
        
        
        
        
        
        /* Classic Navigation Links */
        .sidebar .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 14px 20px;
            border-radius: 6px;
            margin: 4px 16px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid transparent;
            background: rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.12);
            border-color: rgba(255,255,255,0.2);
            color: white;
            transform: translateX(4px);
        }
        
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.15);
            border-left: 3px solid white;
            color: white;
            font-weight: 600;
        }
        
        .sidebar .nav-link i {
            width: 24px;
            margin-right: 12px;
            font-size: 16px;
            transition: transform 0.3s ease;
        }
        
        .sidebar .nav-link:hover i {
            transform: scale(1.1);
        }
        
        .sidebar .nav-link span {
            font-size: 14px;
            font-weight: 500;
        }
        

        
        .header-content {
            color: white;
        }
        
        .header-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
            color: white;
        }
        
        .header-subtitle {
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
            margin-bottom: 0;
        }
/* Classic Section Headers */
        .sidebar-heading {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            margin: 25px 16px 8px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.08);
            border-radius: 4px;
            border-left: 3px solid rgba(255,255,255,0.5);
        }


        /* اجعل الصفحة بعرض كامل */
        body, html {
            background: #f8f9fa;
            min-height: 100vh;
            width: 100vw;
            margin: 0;
            padding: 0;
        }
        .container-fluid, .row, .col-md-9, .col-lg-10, .main-content {
            width: 100vw !important;
            max-width: 100vw !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        /* Responsive Design */
        .material-container {
            width: 90vw;
            max-width: 90vw;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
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
        
        .file-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #6c757d;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .material-container {
                width: 95vw;
                max-width: 95vw;
                margin: 1rem auto;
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
            
            .btn {
                font-size: 0.875rem;
                padding: 0.375rem 0.75rem;
            }
        }
        
        /* Tablet Responsive */
        @media (min-width: 769px) and (max-width: 1024px) {
            .material-container {
                width: 92vw;
                max-width: 92vw;
                margin: 1.5rem auto;
                padding: 1.5rem;
            }
            .material-header h2 {
                font-size: 1.75rem;
            }
        }
        
        /* Large Desktop */
        @media (min-width: 1200px) {
            .material-container {
                width: 85vw;
                max-width: 85vw;
            }
        }
        
        /* Extra Small Devices */
        @media (max-width: 576px) {
            .material-container {
                width: 98vw;
                max-width: 98vw;
                margin: 0.5rem auto;
                padding: 0.75rem;
            }
            .material-header h2 {
                font-size: 1.25rem;
            }
            .material-preview {
                min-height: 40vh;
                padding: 0.25rem;
            }
            .file-icon {
                font-size: 1.5rem;
            }
            .btn {
                font-size: 0.8rem;
                padding: 0.25rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Main Content (بدون سايدبار) -->
            <main class="col-12 px-0 py-4">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                        <a href="courses.php" class="alert-link">Return to courses</a>
                    </div>
                <?php else: ?>
                    <div class="material-container">
                        <div class="material-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h2><?php echo htmlspecialchars($material['title']); ?></h2>
                                <?php 
                                    // Get the base URL including the project directory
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
                                    // Get the base URL including the project directory
                                    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                                    $full_web_path = $base_url . '/Scratch_Eschoo/' . ltrim($web_path, '/');
                                    error_log("Attempting to load image from: " . $full_web_path);
                                    
                                    // Test if the file is accessible
                                    $headers = @get_headers($full_web_path);
                                    $file_exists = $headers && strpos($headers[0], '200') !== false;
                                    error_log("File accessible: " . ($file_exists ? 'Yes' : 'No'));
                                    if (!$file_exists) {
                                        error_log("Headers: " . print_r($headers, true));
                                    }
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
                                
                                <!-- PDF.js library -->
                                <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.11.338/pdf.min.js"></script>
                                <script>
                                    // Initialize PDF.js
                                    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.11.338/pdf.worker.min.js';
                                    
                                    let pdfDoc = null,
                                        pageNum = 1,
                                        pageRendering = false,
                                        pageNumPending = null;
                                    
                                    const url = '<?php echo htmlspecialchars($full_web_path); ?>';
                                    const canvas = document.getElementById('pdf-canvas');
                                    const ctx = canvas.getContext('2d');
                                    
                                    // Render the page
                                    function renderPage(num) {
                                        pageRendering = true;
                                        
                                        // Using promise to fetch the page
                                        pdfDoc.getPage(num).then(function(page) {
                                            const viewport = page.getViewport({ scale: 1.5 });
                                            canvas.height = viewport.height;
                                            canvas.width = viewport.width;
                                            
                                            // Render PDF page into canvas context
                                            const renderContext = {
                                                canvasContext: ctx,
                                                viewport: viewport
                                            };
                                            
                                            const renderTask = page.render(renderContext);
                                            
                                            // Update page counters
                                            document.getElementById('page-num').textContent = num;
                                            
                                            renderTask.promise.then(function() {
                                                pageRendering = false;
                                                if (pageNumPending !== null) {
                                                    // New page rendering is pending
                                                    renderPage(pageNumPending);
                                                    pageNumPending = null;
                                                }
                                            });
                                        });
                                    }
                                    
                                    // Go to previous page
                                    document.getElementById('prev-page').addEventListener('click', function() {
                                        if (pageNum <= 1) {
                                            return;
                                        }
                                        pageNum--;
                                        queueRenderPage(pageNum);
                                    });
                                    
                                    // Go to next page
                                    document.getElementById('next-page').addEventListener('click', function() {
                                        if (pageNum >= pdfDoc.numPages) {
                                            return;
                                        }
                                        pageNum++;
                                        queueRenderPage(pageNum);
                                    });
                                    
                                    // Queue rendering of the page
                                    function queueRenderPage(num) {
                                        if (pageRendering) {
                                            pageNumPending = num;
                                        } else {
                                            renderPage(num);
                                        }
                                    }
                                    
                                    // Load the PDF
                                    pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
                                        pdfDoc = pdfDoc_;
                                        document.getElementById('page-count').textContent = pdfDoc.numPages;
                                        
                                        // Initial/first page rendering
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
                                    // Office viewer navigation (simulated since Office Online doesn't provide a direct API)
                                    document.addEventListener('DOMContentLoaded', function() {
                                        let currentSlide = 0;
                                        const totalSlides = 10; // This is an estimate, Office Online doesn't expose the actual count
                                        
                                        // Update navigation buttons
                                        function updateButtons() {
                                            document.getElementById('office-prev').disabled = (currentSlide <= 0);
                                            document.getElementById('office-next').disabled = (currentSlide >= totalSlides - 1);
                                            
                                            // Scroll the iframe (this is a best-effort approach)
                                            const iframe = document.getElementById('office-frame');
                                            if (iframe && iframe.contentWindow) {
                                                iframe.contentWindow.scrollTo(0, currentSlide * 500);
                                            }
                                        }
                                        
                                        // Previous button
                                        document.getElementById('office-prev').addEventListener('click', function() {
                                            if (currentSlide > 0) {
                                                currentSlide--;
                                                updateButtons();
                                            }
                                        });
                                        
                                        // Next button
                                        document.getElementById('office-next').addEventListener('click', function() {
                                            if (currentSlide < totalSlides - 1) {
                                                currentSlide++;
                                                updateButtons();
                                            }
                                        });
                                        
                                        // Initial update
                                        updateButtons();
                                        
                                        // Handle mouse wheel for scrolling through slides
                                        const officeViewer = document.querySelector('.office-viewer-wrapper');
                                        officeViewer.addEventListener('wheel', function(e) {
                                            e.preventDefault();
                                            if (e.deltaY > 0 && currentSlide < totalSlides - 1) {
                                                // Scroll down - go to next slide
                                                currentSlide++;
                                            } else if (e.deltaY < 0 && currentSlide > 0) {
                                                // Scroll up - go to previous slide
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
                            <a href="courses.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back to Materials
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
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add any necessary JavaScript here
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize any required components
        });
    </script>
</body>
</html>
