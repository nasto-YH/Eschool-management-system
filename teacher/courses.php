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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'Course Materials';
$active_page = 'courses';

require_once 'includes/header.php';
?>

<!-- Page Header -->
 <style>
    .action-btn i{
        margin-right: 0px !important;
    }
    .notsize{
        width: auto !important;
        height: auto !important;
        }
    
    /* Small Action Buttons for Course Materials */
    .action-btn-small {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0.4rem;
        border-radius: 6px;
        border: none;
        font-size: 0.75rem;
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .action-btn-small:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .action-btn-small.download-btn {
        background: #3498db;
        color: white;
    }
    
    .action-btn-small.download-btn:hover {
        background: #2980b9;
        color: white;
    }
    
    .action-btn-small.view-btn {
        background: #6c757d;
        color: white;
    }
    
    .action-btn-small.view-btn:hover {
        background: #5a6268;
        color: white;
    }
    
    .action-btn-small.edit-btn {
        background: #ffc107;
        color: #212529;
    }
    
    .action-btn-small.edit-btn:hover {
        background: #e0a800;
        color: #212529;
    }
    
    .action-btn-small.delete-btn {
        background: #dc3545;
        color: white;
    }
    
    .action-btn-small.delete-btn:hover {
        background: #c82333;
        color: white;
    }
    
    .action-btn-small i {
        font-size: 0.8rem;
        margin: 0;
    }
    </style>
<div class="content-card">
    <div class="card-header-modern">
            <div class="header-content">
            <div class="header-left">
                            <i class="fas fa-book"></i>
                <h3>Course Materials Management</h3>
            </div>
                        <div class="header-right">
                            <!-- Desktop Button Group -->
                            <div class="btn-group-modern d-none d-md-flex">
                                <button class="action-btn outline notsize" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                                    <i class="fas fa-folder"></i>
                                    <span>Manage Chapters</span>
                                </button>
                                <button class="action-btn primary notsize" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
                                    <i class="fas fa-plus"></i>
                                    <span>Add New Material</span>
                                </button>
                            </div>
                            
                            <!-- Mobile Button Group -->
                            <div class="d-md-none">
                                <div class="d-flex flex-column gap-2">
                                    <button class="action-btn outline notsize w-100" data-bs-toggle="modal" data-bs-target="#manageChaptersModal">
                                        <i class="fas fa-folder"></i>
                                        <span>Manage Chapters</span>
                                    </button>
                                    <button class="action-btn primary notsize w-100" data-bs-toggle="modal" data-bs-target="#addMaterialModal">
                                        <i class="fas fa-plus"></i>
                                        <span>Add New Material</span>
                                    </button>
                                </div>
                            </div>
                        </div>
            </div>
        </div>
    </div>

<!-- Filters Section -->
            <div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-filter"></i>
                <h3>Filter Options</h3>
                </div>
        </div>
    </div>
    <div class="card-body-modern">
        <form id="filterForm" class="row g-3 align-items-end">
                        <div class="col-lg-3 col-md-6 col-12 mb-3">
                            <label for="contentType" class="form-label">Content Type</label>
                            <select class="form-select" id="contentType" name="content_type">
                                <option value="">All Types</option>
                                <option value="lesson">Lesson</option>
                                <option value="exercises">Exercises</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12 mb-3">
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
                        <div class="col-lg-3 col-md-6 col-12 mb-3">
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
                        <div class="col-lg-3 col-md-6 col-12 mb-3">
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" class="action-btn outline notsize w-100 w-sm-auto">
                                    <i class="fas fa-filter"></i>
                                    <span>Apply</span>
                                </button>
                                <button type="reset" class="action-btn secondary notsize w-100 w-sm-auto" id="resetFilters">
                                    <i class="fas fa-undo"></i>
                                    <span>Reset</span>
                                </button>
                            </div>
                        </div>
                    </form>
        </div>
    </div>

    <!-- Materials List -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-list"></i>
                <h3>Course Materials</h3>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
            <div id="contentList">
                <!-- Materials will be loaded here by JavaScript -->
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
            </div>
                <p class="mt-3">Loading course materials...</p>
        </div>
    </div>
    </div>
</div>

<!-- Add Material Modal -->
<div class="modal fade" id="addMaterialModal" tabindex="-1" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMaterialModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Add New Course Material
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                        <div class="col-lg-6 col-md-12 mb-3">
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
                        <div class="col-lg-6 col-md-12 mb-3">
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
                        <div class="col-lg-6 col-md-12 mb-3">
                            <label for="content_type" class="form-label">Content Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="content_type" name="content_type" required>
                                <option value="lesson">Lesson Material</option>
                                <option value="exercises">Exercises/Assignment</option>
                            </select>
                        </div>
                        
                        <!-- Row 6: File Upload -->
                        <div class="col-12 mb-3">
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
                    <div class="d-flex flex-column flex-sm-row gap-2 w-100">
                        <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Material Modal -->
<div class="modal fade" id="viewMaterialModal" tabindex="-1" aria-labelledby="viewMaterialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewMaterialModalLabel">
                    <i class="fas fa-file-alt me-2"></i>Material Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                <div class="d-flex flex-column flex-sm-row gap-2 w-100">
                    <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Close
                    </button>
                    <a href="#" class="btn btn-primary w-100 w-sm-auto" id="downloadMaterialBtn" target="_blank">
                        <i class="fas fa-download me-1"></i> Download
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Manage Chapters Modal -->
<div class="modal fade" id="manageChaptersModal" tabindex="-1" aria-labelledby="manageChaptersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="manageChaptersModalLabel">
                    <i class="fas fa-folder me-2"></i>Manage Chapters
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                                    <div class="row g-3">
                                        <div class="col-lg-5 col-md-6 col-12">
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
                                        <div class="col-lg-5 col-md-6 col-12">
                                            <label for="chapter_title" class="form-label">Chapter Title <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="chapter_title" name="title" required>
                                        </div>
                                        <div class="col-lg-2 col-md-12 d-flex align-items-end">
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
                <div class="d-flex justify-content-center w-100">
                    <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Chapter Modal -->
<div class="modal fade" id="editChapterModal" tabindex="-1" aria-labelledby="editChapterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editChapterModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Chapter
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                    <div class="d-flex flex-column flex-sm-row gap-2 w-100">
                        <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this material? This action cannot be undone.</p>
                <p class="mb-0 fw-bold">Title: <span id="materialToDeleteTitle"></span></p>
                <input type="hidden" id="materialToDeleteId">
            </div>
            <div class="modal-footer">
                <div class="d-flex flex-column flex-sm-row gap-2 w-100">
                    <button type="button" class="btn btn-secondary w-100 w-sm-auto" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-danger w-100 w-sm-auto" id="confirmDeleteBtn">
                        <i class="fas fa-trash-alt me-1"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Container -->
<div id="alertsContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1100;">
    <!-- Alerts will be inserted here -->
</div>

<style>
/* Courses Page Responsive Styles */

/* Filter Section Styles */
.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Modal Responsive Styles */
.modal-dialog {
    margin: 1rem;
}

@media (min-width: 576px) {
    .modal-dialog {
        margin: 1.75rem auto;
    }
}

.modal-footer .btn {
    min-height: 44px; /* Touch-friendly height */
}

/* Form Control Responsive Styles */
.form-control {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Button Responsive Styles */
.action-btn {
    min-height: 44px; /* Touch-friendly height */
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    cursor: pointer;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.action-btn.primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.action-btn.primary:hover {
    background: #0056b3;
    border-color: #0056b3;
}

.action-btn.outline {
    background: transparent;
    color: #6c757d;
    border-color: #6c757d;
}

.action-btn.outline:hover {
    background: #6c757d;
    color: white;
}

.action-btn.secondary {
    background: #6c757d;
    color: white;
    border-color: #6c757d;
}

.action-btn.secondary:hover {
    background: #545b62;
    border-color: #545b62;
}

/* Input Group Responsive Styles */
.input-group {
    flex-wrap: wrap;
}

.input-group .form-control {
    flex: 1 1 auto;
    min-width: 0;
}

.input-group .btn {
    flex-shrink: 0;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .form-select, .form-control {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .action-btn {
        padding: 8px 16px;
        font-size: 0.9rem;
        min-height: 40px;
    }
    
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-footer .btn {
        min-height: 40px;
    }
    
    .btn-group-modern {
        flex-direction: column;
        gap: 8px;
    }
    
    .btn-group-modern .action-btn {
        width: 100%;
    }
}

@media (max-width: 576px) {
    .form-select, .form-control {
        padding: 6px 10px;
        font-size: 0.85rem;
    }
    
    .action-btn {
        padding: 6px 12px;
        font-size: 0.85rem;
        min-height: 36px;
    }
    
    .modal-dialog {
        margin: 0.25rem;
    }
    
    .modal-footer .btn {
        min-height: 36px;
    }
    
    .input-group {
        flex-direction: column;
    }
    
    .input-group .form-control,
    .input-group .btn,
    .input-group .input-group-text {
        border-radius: 8px !important;
        margin-bottom: 8px;
    }
    
    .input-group .form-control:last-child,
    .input-group .btn:last-child,
    .input-group .input-group-text:last-child {
        margin-bottom: 0;
    }
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-flex {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Modal Content Responsive */
.modal-body {
    padding: 1rem;
}

@media (min-width: 576px) {
    .modal-body {
        padding: 1.5rem;
    }
}

/* Form Row Responsive */
.row.g-3 > [class*="col-"] {
    margin-bottom: 1rem;
}

.row.g-3 > [class*="col-"]:last-child {
    margin-bottom: 0;
}

/* Button Group Modern Responsive */
.btn-group-modern {
    display: flex;
    gap: 12px;
    align-items: center;
}

@media (max-width: 767px) {
    .btn-group-modern {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-group-modern .action-btn {
        width: 100%;
        justify-content: center;
    }
}

/* Content Card Responsive */
.content-card {
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .content-card {
        margin-bottom: 1rem;
    }
}

/* Header Content Responsive */
.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

@media (max-width: 767px) {

    
    .header-left {
        text-align: center;
    }
    
    .header-right {
        display: flex;
        justify-content: center;
    }
}

/* Filter Form Responsive */
#filterForm {
    align-items: stretch;
}

#filterForm .col-12 {
    display: flex;
    flex-direction: column;
}

#filterForm .d-flex {
    flex-direction: column;
    gap: 8px;
}

@media (min-width: 576px) {
    #filterForm .d-flex {
        flex-direction: row;
    }
}

/* Modal Title Responsive */
.modal-title {
    font-size: 1.1rem;
    font-weight: 600;
}

@media (max-width: 576px) {
    .modal-title {
        font-size: 1rem;
    }
}

/* Form Text Responsive */
.form-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin-top: 4px;
}

@media (max-width: 576px) {
    .form-text {
        font-size: 0.8rem;
    }
}

/* Input Group Text Responsive */
.input-group-text {
    font-size: 0.9rem;
    padding: 10px 15px;
}

@media (max-width: 576px) {
    .input-group-text {
        font-size: 0.85rem;
        padding: 8px 12px;
    }
}

/* Select2 Responsive (if using Select2 plugin) */
.select2-container {
    width: 100% !important;
}

.select2-container .select2-selection--single {
    height: 44px;
    display: flex;
    align-items: center;
}

@media (max-width: 576px) {
    .select2-container .select2-selection--single {
        height: 36px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>