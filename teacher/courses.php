<?php
session_start();
require_once '../config/database.php';

// Robust session and teacher check (from profile.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.address
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

$page_title = 'Course Materials';
$active_page = 'courses';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.125rem 0.5rem;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid rgba(0,0,0,.125);
            border-radius: 0.5rem;
            overflow: hidden;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        .card-title {
            color: #2c3e50;
            font-weight: 600;
        }
        .badge {
            font-weight: 500;
            padding: 0.4em 0.6em;
        }
        .btn-group .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        /* File type badge colors */
        .text-purple {
            color: #6f42c1 !important;
        }
        .text-orange {
            color: #fd7e14 !important;
        }
        
        /* File type badge styling */
        #fileTypeBadge {
            min-width: 140px;
            text-align: center;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        
        /* Make sure the file input and badge align properly */
        .input-group > .form-control:not(:last-child),
        .input-group > .form-select:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }
        
        .input-group > .input-group-text:last-child {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .spinner-container {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .file-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
            color: #6c757d;
        }
        .alert {
            border-radius: 0.5rem;
        }
        .modal-content {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .modal-header {
            border-bottom: 1px solid #e9ecef;
            background-color: #f8f9fa;
            border-radius: 0.5rem 0.5rem 0 0;
        }
        .form-control, .form-select {
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <div class="text-center mb-4">
                    <h4 class="text-white mb-0">
                        <i class="fas fa-chalkboard-teacher me-2"></i>
                        Scratch E-School
                    </h4>
                    <small class="text-white-50">Teacher Panel</small>
                    <p class="text-white-50 mt-2">Welcome, <?php echo htmlspecialchars($teacher['first_name']); ?></p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='dashboard') echo ' active'; ?>" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='classes') echo ' active'; ?>" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='schedule') echo ' active'; ?>" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='attendance') echo ' active'; ?>" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='grades') echo ' active'; ?>" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='exams') echo ' active'; ?>" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='courses') echo ' active'; ?>" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='chat') echo ' active'; ?>" href="chat.php">
                            <i class="fas fa-comments"></i>
                            Chat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='tickets') echo ' active'; ?>" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?php if($active_page=='profile') echo ' active'; ?>" href="profile.php">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">


<!-- Main Content -->
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h2><i class="fas fa-book me-2"></i>Course Materials Management</h2>
                <div>
                    <button class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                        <i class="fas fa-folder me-1"></i> Manage Chapters
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
                        <i class="fas fa-plus me-1"></i> Add New Material
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form id="filterForm" class="row g-3">
                        <div class="col-md-4">
                            <label for="contentType" class="form-label">Content Type</label>
                            <select class="form-select" id="contentType" name="content_type">
                                <option value="">All Types</option>
                                <option value="lesson">Lesson</option>
                                <option value="exercises">Exercises</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="subjectFilter" class="form-label">Subject</label>
                            <select class="form-select" id="subjectFilter" name="subject_id">
                                <option value="">All Subjects</option>
                                <?php
                                $subjects = $pdo->query("
                                    SELECT DISTINCT s.id, s.name 
                                    FROM subjects s
                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                    WHERE ts.teacher_id = {$teacher['id']}
                                    ORDER BY s.name
                                ")->fetchAll();
                                
                                foreach ($subjects as $subject) {
                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="subsessionFilter" class="form-label">Session</label>
                            <select class="form-select" id="subsessionFilter" name="subsession_id">
                                <option value="">All Sessions</option>
                                <?php
                                $subsessions = $pdo->query("SELECT * FROM academic_subsessions ORDER BY name")->fetchAll();
                                foreach ($subsessions as $sub) {
                                    echo "<option value='{$sub['id']}'>{$sub['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                            <button type="reset" class="btn btn-outline-secondary ms-2" id="resetFilters">
                                <i class="fas fa-undo me-1"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Materials List -->
    <div class="row">
        <div class="col-12">
            <div id="contentList">
                <!-- Materials will be loaded here by JavaScript -->
            </div>
        </div>
    </div>
</div>

        </main>
    </div>
</div>

<!-- Add Material Modal -->
<div class="modal fade" id="addMaterialModal" tabindex="-1" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addMaterialModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Add New Course Material
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addMaterialForm" enctype="multipart/form-data">
                <input type="hidden" id="material_id" name="id" value="">
                <div class="modal-body">
                    <div class="row g-3">
                        <!-- Row 1: Title -->
                        <div class="col-12">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <!-- Row 2: Subject and Session -->
                        <div class="col-md-6">
                            <label for="subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                            <select class="form-select select2" id="subject_id" name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php
                                $subjects = $pdo->query("
                                    SELECT DISTINCT s.id, s.name 
                                    FROM subjects s
                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                    WHERE ts.teacher_id = {$teacher['id']}
                                    ORDER BY s.name
                                ")->fetchAll();
                                
                                foreach ($subjects as $subject) {
                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="academic_subsession_id" class="form-label">Session <span class="text-danger">*</span></label>
                            <select class="form-select select2" id="academic_subsession_id" name="academic_subsession_id" required>
                                <option value="">Select Session</option>
                                <?php
                                $subsessions = $pdo->query("SELECT * FROM academic_subsessions ORDER BY name")->fetchAll();
                                foreach ($subsessions as $sub) {
                                    echo "<option value='{$sub['id']}'>{$sub['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <!-- Row 3: Chapter -->
                        <div class="col-md-12">
                            <label for="chapter_id" class="form-label">Chapter (Optional)</label>
                            <div class="input-group">
                                <select class="form-select" id="chapter_id" name="chapter_id" disabled>
                                    <option value="">First select a subject</option>
                                </select>
                                <button class="btn btn-outline-secondary" type="button" id="refreshChaptersBtn" title="Refresh chapters list">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                                    <i class="fas fa-edit"></i> Manage
                                </button>
                            </div>
                            <div class="form-text">Select a subject first to choose a chapter</div>
                        </div>
                        
                        <!-- Row 4: Class Selection -->
                        <div class="col-md-12">
                            <label for="class_id" class="form-label">Class (Optional)</label>
                            <select class="form-select select2" id="class_id" name="class_id">
                                <option value="">All Classes</option>
                                <?php
                                $classes = $pdo->query("
                                    SELECT c.id, c.name 
                                    FROM classes c
                                    JOIN teacher_classes tc ON c.id = tc.class_id
                                    WHERE tc.teacher_id = {$teacher['id']}
                                    ORDER BY c.name
                                ")->fetchAll();
                                
                                foreach ($classes as $class) {
                                    echo "<option value='{$class['id']}'>{$class['name']}</option>";
                                }
                                ?>
                            </select>
                            <div class="form-text">Select a specific class or leave as 'All Classes' for all classes</div>
                        </div>
                        
                        <!-- Row 5: Content Type -->
                        <div class="col-md-6">
                            <label for="content_type" class="form-label">Content Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="content_type" name="content_type" required>
                                <option value="lesson">Lesson Material</option>
                                <option value="exercises">Exercises/Assignment</option>
                            </select>
                        </div>
                        
                        <!-- Row 5: File Upload -->
                        <div class="col-12">
                            <label for="material_file" class="form-label">File <span class="text-danger">*</span> <small class="text-muted">(Max 50MB)</small></label>
                            <div class="input-group">
                                <input class="form-control" type="file" id="material_file" name="material_file" required>
                                <button class="btn btn-outline-secondary" type="button" id="clearFileBtn" style="display: none;">
                                    <i class="fas fa-times"></i>
                                </button>
                                <span class="input-group-text" id="fileTypeBadge" style="min-width: 160px;">
                                    <i class="fas fa-file"></i> No file selected
                                </span>
                            </div>
                            <div class="form-text">
                                Supported formats: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, GIF, MP3, MP4, ZIP, RAR, TXT
                            </div>
                        </div>
                        
                        <!-- Row 6: Description -->
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter a brief description of this material"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Material Modal -->
<div class="modal fade" id="viewMaterialModal" tabindex="-1" aria-labelledby="viewMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="viewMaterialModalLabel">
                    <i class="fas fa-file-alt me-2"></i>Material Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="materialDetails">
                <!-- Content will be loaded dynamically -->
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading material details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
                <a href="#" class="btn btn-primary" id="downloadMaterialBtn" target="_blank">
                    <i class="fas fa-download me-1"></i> Download
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Manage Chapters Modal -->
<div class="modal fade" id="manageChaptersModal" tabindex="-1" aria-labelledby="manageChaptersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="manageChaptersModalLabel">
                    <i class="fas fa-folder me-2"></i>Manage Chapters
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Add New Chapter</h6>
                            </div>
                            <div class="card-body">
                                <form id="addChapterForm">
                                    <div class="row">
                                        <div class="col-md-5">
                                            <label for="chapter_subject_id" class="form-label">Subject <span class="text-danger">*</span></label>
                                            <select class="form-select" id="chapter_subject_id" name="subject_id" required>
                                                <option value="">Select Subject</option>
                                                <?php
                                                $subjects = $pdo->query("
                                                    SELECT DISTINCT s.id, s.name 
                                                    FROM subjects s
                                                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                                                    WHERE ts.teacher_id = {$teacher['id']}
                                                    ORDER BY s.name
                                                ")->fetchAll();
                                                
                                                foreach ($subjects as $subject) {
                                                    echo "<option value='{$subject['id']}'>{$subject['name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="chapter_title" class="form-label">Chapter Title <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="chapter_title" name="title" required>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-plus me-1"></i> Add
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Your Chapters</h6>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="showAllChapters">
                                    <label class="form-check-label" for="showAllChapters">Show All</label>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="chaptersList" class="list-group">
                                    <!-- Chapters will be loaded here -->
                                    <div class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2">Loading chapters...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Chapter Modal -->
<div class="modal fade" id="editChapterModal" tabindex="-1" aria-labelledby="editChapterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editChapterModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Chapter
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editChapterForm">
                <input type="hidden" id="edit_chapter_id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_chapter_title" class="form-label">Chapter Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_chapter_title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_chapter_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_chapter_description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_chapter_order" class="form-label">Order</label>
                        <input type="number" class="form-control" id="edit_chapter_order" name="order" min="0" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteConfirmModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this material? This action cannot be undone.</p>
                <p class="mb-0 fw-bold">Title: <span id="materialToDeleteTitle"></span></p>
                <input type="hidden" id="materialToDeleteId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-alt me-1"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Container -->
<div id="alertsContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1100;">
    <!-- Alerts will be inserted here -->
</div>

<!-- JavaScript Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Custom Scripts -->
<script src="js/courses_fixed.js"></script>
<script src="js/chapters.js"></script>

<script>
// Initialize Select2 for enhanced dropdowns
// File type icons mapping with more specific icons
const fileTypeIcons = {
    // Documents
    'pdf': 'file-pdf text-danger',
    'doc': 'file-word text-primary',
    'docx': 'file-word text-primary',
    'txt': 'file-alt text-secondary',
    'rtf': 'file-alt text-secondary',
    // Spreadsheets
    'xls': 'file-excel text-success',
    'xlsx': 'file-excel text-success',
    'csv': 'file-csv text-info',
    // Presentations
    'ppt': 'file-powerpoint text-orange',
    'pptx': 'file-powerpoint text-orange',
    // Images
    'jpg': 'file-image text-info',
    'jpeg': 'file-image text-info',
    'png': 'file-image text-info',
    'gif': 'file-image text-info',
    'svg': 'file-image text-info',
    'webp': 'file-image text-info',
    // Audio
    'mp3': 'file-audio text-purple',
    'wav': 'file-audio text-purple',
    'ogg': 'file-audio text-purple',
    'm4a': 'file-audio text-purple',
    // Video
    'mp4': 'file-video text-danger',
    'mov': 'file-video text-danger',
    'avi': 'file-video text-danger',
    'mkv': 'file-video text-danger',
    'webm': 'file-video text-danger',
    // Archives
    'zip': 'file-archive text-warning',
    'rar': 'file-archive text-warning',
    '7z': 'file-archive text-warning',
    'tar': 'file-archive text-warning',
    'gz': 'file-archive text-warning',
    // Code
    'html': 'file-code text-orange',
    'css': 'file-code text-primary',
    'js': 'file-code text-warning',
    'php': 'file-code text-primary',
    'json': 'file-code text-secondary',
    // Default
    'default': 'file text-secondary'
};

// File type display names with more specific names
const fileTypeNames = {
    // Documents
    'pdf': 'PDF Document',
    'doc': 'Word Document',
    'docx': 'Word Document',
    'txt': 'Text File',
    'rtf': 'Rich Text',
    // Spreadsheets
    'xls': 'Excel Spreadsheet',
    'xlsx': 'Excel Spreadsheet',
    'csv': 'CSV File',
    // Presentations
    'ppt': 'PowerPoint',
    'pptx': 'PowerPoint',
    // Images
    'jpg': 'JPEG Image',
    'jpeg': 'JPEG Image',
    'png': 'PNG Image',
    'gif': 'GIF Image',
    'svg': 'SVG Image',
    'webp': 'WebP Image',
    // Audio
    'mp3': 'MP3 Audio',
    'wav': 'WAV Audio',
    'ogg': 'OGG Audio',
    'm4a': 'M4A Audio',
    // Video
    'mp4': 'MP4 Video',
    'mov': 'QuickTime Video',
    'avi': 'AVI Video',
    'mkv': 'MKV Video',
    'webm': 'WebM Video',
    // Archives
    'zip': 'ZIP Archive',
    'rar': 'RAR Archive',
    '7z': '7-Zip Archive',
    'tar': 'TAR Archive',
    'gz': 'GZIP Archive',
    // Code
    'html': 'HTML File',
    'css': 'CSS File',
    'js': 'JavaScript File',
    'php': 'PHP File',
    'json': 'JSON File',
    // Default
    'default': 'File'
};

// Function to get file extension from filename
function getFileExtension(filename) {
    return filename.split('.').pop().toLowerCase();
}

// Function to update file type badge
function updateFileTypeBadge(filename) {
    const badge = $('#fileTypeBadge');
    
    if (!filename) {
        badge.html('<i class="fas fa-file me-1"></i> No file selected');
        return;
    }
    
    const ext = getFileExtension(filename);
    const iconClass = fileTypeIcons[ext] || fileTypeIcons['default'];
    const typeName = fileTypeNames[ext] || (ext ? ext.toUpperCase() + ' File' : 'File');
    
    // Update badge with file type icon and name
    badge.html(`<i class="fas ${iconClass}"></i> ${typeName}`);
    
    // Log for debugging
    console.log('File selected:', {
        filename: filename,
        extension: ext,
        iconClass: iconClass,
        typeName: typeName
    });
}

// Initialize when document is ready
$(document).ready(function() {
    // Initialize file type badge when the modal is shown
    $('#addMaterialModal').on('show.bs.modal', function() {
        const fileInput = document.getElementById('material_file');
        updateFileTypeBadge(fileInput.files[0] ? fileInput.files[0].name : '');
        toggleClearButton();
    });
    
    // Handle file input change to update file type badge
    $(document).on('change', '#material_file', function(e) {
        const file = this.files[0];
        updateFileTypeBadge(file ? file.name : '');
        toggleClearButton();
    });
    
    // Handle clear file button click
    $('#clearFileBtn').on('click', function() {
        const fileInput = $('#material_file');
        fileInput.val('');
        updateFileTypeBadge('');
        toggleClearButton();
    });
    
    // Function to toggle clear button visibility
    function toggleClearButton() {
        const fileInput = document.getElementById('material_file');
        const clearBtn = $('#clearFileBtn');
        if (fileInput.files.length > 0) {
            clearBtn.show();
        } else {
            clearBtn.hide();
        }
    }
    
    // Initialize select2 for all select2 elements
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });
    
    // When subject changes, load its chapters
    $('#subject_id').on('change', function() {
        const subjectId = $(this).val();
        loadChaptersForSubject(subjectId);
    });
    
    // Handle refresh chapters button
    $('#refreshChaptersBtn').on('click', function() {
        const subjectId = $('#subject_id').val();
        if (subjectId) {
            loadChaptersForSubject(subjectId);
        } else {
            $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
        }
    });
    
    // Initialize chapters when the modal is shown
    $('#addMaterialModal').on('shown.bs.modal', function() {
        const subjectId = $('#subject_id').val();
        if (subjectId) {
            loadChaptersForSubject(subjectId);
        } else {
            $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
        }
    });
});
</script>

</body>
</html>