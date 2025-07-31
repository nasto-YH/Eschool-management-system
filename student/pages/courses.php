<?php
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
        'avi' => 'fa-file-video',
        'mov' => 'fa-file-video',
        'wmv' => 'fa-file-video',
        'flv' => 'fa-file-video',
        'webm' => 'fa-file-video'
    ];
    
    return $icon_map[$extension] ?? 'fa-file';
}

/**
 * Get appropriate color for file type
 */
function getFileColor($extension) {
    $extension = strtolower($extension);
    $color_map = [
        'pdf' => 'danger',
        'doc' => 'primary',
        'docx' => 'primary',
        'xls' => 'success',
        'xlsx' => 'success',
        'ppt' => 'warning',
        'pptx' => 'warning',
        'jpg' => 'info',
        'jpeg' => 'info',
        'png' => 'info',
        'gif' => 'info',
        'txt' => 'secondary',
        'zip' => 'dark',
        'rar' => 'dark',
        'mp3' => 'success',
        'mp4' => 'danger',
        'avi' => 'danger',
        'mov' => 'danger',
        'wmv' => 'danger',
        'flv' => 'danger',
        'webm' => 'danger'
    ];
    
    return $color_map[$extension] ?? 'secondary';
}

// Get subjects for the student's class
$stmt = $pdo->prepare("
    SELECT DISTINCT s.*, 
           COUNT(DISTINCT c.id) as course_count,
           COUNT(DISTINCT ch.id) as chapter_count
    FROM subjects s
    JOIN class_subjects cs ON s.id = cs.subject_id
    LEFT JOIN courses c ON s.id = c.subject_id AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
    LEFT JOIN chapters ch ON s.id = ch.subject_id
    WHERE cs.class_id = ?
    GROUP BY s.id
    ORDER BY s.name ASC
");
$stmt->execute([$student['class_id'], $student['academic_session_id'], $student['class_id']]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get chapters for a specific subject (if requested)
$chapters = [];
if (isset($_GET['subject_id']) && !empty($_GET['subject_id'])) {
    $stmt = $pdo->prepare("
        SELECT ch.*, 
               COUNT(DISTINCT c.id) as course_count,
               COUNT(CASE WHEN c.content_type = 'lesson' THEN 1 END) as lesson_count,
               COUNT(CASE WHEN c.content_type = 'exercises' THEN 1 END) as exercise_count
        FROM chapters ch
        LEFT JOIN courses c ON ch.id = c.chapter_id AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
        WHERE ch.subject_id = ?
        GROUP BY ch.id
        ORDER BY ch.`order` ASC, ch.title ASC
    ");
    $stmt->execute([$student['class_id'], $student['academic_session_id'], $_GET['subject_id']]);
    $chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Also get unassigned courses count for this subject
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT c.id) as unassigned_count,
            COUNT(CASE WHEN c.content_type = 'lesson' THEN 1 END) as unassigned_lesson_count,
            COUNT(CASE WHEN c.content_type = 'exercises' THEN 1 END) as unassigned_exercise_count
        FROM courses c
        WHERE c.subject_id = ? AND c.chapter_id IS NULL AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
    ");
    $stmt->execute([$_GET['subject_id'], $student['class_id'], $student['academic_session_id']]);
    $unassigned_stats = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get courses for a specific chapter (if requested)
$courses = [];
if (isset($_GET['chapter_id']) && !empty($_GET['chapter_id'])) {
    $stmt = $pdo->prepare("
        SELECT c.*, s.name as subject_name, s.code as subject_code,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               acss.name as subsession_name
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN teachers t ON c.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN academic_subsessions acss ON c.academic_subsession_id = acss.id
        WHERE c.chapter_id = ? AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_GET['chapter_id'], $student['class_id'], $student['academic_session_id']]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get unassigned courses for a subject (if requested)
if (isset($_GET['subject_id']) && !empty($_GET['subject_id']) && isset($_GET['unassigned']) && $_GET['unassigned'] == '1') {
    $stmt = $pdo->prepare("
        SELECT c.*, s.name as subject_name, s.code as subject_code,
               CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
               acss.name as subsession_name
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN teachers t ON c.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        JOIN academic_subsessions acss ON c.academic_subsession_id = acss.id
        WHERE c.subject_id = ? AND c.chapter_id IS NULL AND c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_GET['subject_id'], $student['class_id'], $student['academic_session_id']]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get unique content types for filters
$content_types = ['lesson', 'exercises'];

// Get course statistics
$total_subjects = count($subjects);
$total_chapters = count($chapters);
$total_courses = count($courses);

// Filter courses based on GET parameters
$filter_content_type = isset($_GET['content_type']) ? $_GET['content_type'] : '';

$filtered_courses = $courses;

if ($filter_content_type) {
    $filtered_courses = array_filter($filtered_courses, function($course) use ($filter_content_type) {
        return $course['content_type'] === $filter_content_type;
    });
}

// Get subject name for breadcrumb
$current_subject = null;
if (isset($_GET['subject_id']) && !empty($_GET['subject_id'])) {
    $stmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
    $stmt->execute([$_GET['subject_id']]);
    $current_subject = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get chapter name for breadcrumb
$current_chapter = null;
if (isset($_GET['chapter_id']) && !empty($_GET['chapter_id'])) {
    $stmt = $pdo->prepare("SELECT title FROM chapters WHERE id = ?");
    $stmt->execute([$_GET['chapter_id']]);
    $current_chapter = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if we're viewing unassigned courses
$viewing_unassigned = isset($_GET['unassigned']) && $_GET['unassigned'] == '1';
?>

<div class="container-fluid pt-4">
    <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="?page=courses" class="text-decoration-none">
                    <i class="fas fa-home me-1"></i>Accueil
                </a>
            </li>
            <li class="breadcrumb-item">
                <a href="?page=courses" class="text-decoration-none">Matières</a>
            </li>
            <?php if ($current_subject && !$current_chapter && !$viewing_unassigned): ?>
                <li class="breadcrumb-item active" aria-current="page">
                    <?php echo htmlspecialchars($current_subject['name']); ?>
                </li>
            <?php elseif ($current_chapter || $viewing_unassigned): ?>
                <li class="breadcrumb-item">
                    <a href="?page=courses&subject_id=<?php echo $_GET['subject_id']; ?>" class="text-decoration-none">
                        <?php echo htmlspecialchars($current_subject['name']); ?>
                    </a>
                </li>
                <?php if ($current_chapter): ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <?php echo htmlspecialchars($current_chapter['title']); ?>
                    </li>
                <?php elseif ($viewing_unassigned): ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        Cours non assignés
                    </li>
                <?php endif; ?>
            <?php endif; ?>
        </ol>
    </nav>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-book me-2"></i>
                        <?php if ($current_chapter): ?>
                            <?php echo htmlspecialchars($current_chapter['title']); ?>
                        <?php elseif ($viewing_unassigned): ?>
                            Cours non assignés
                        <?php elseif ($current_subject): ?>
                            <?php echo htmlspecialchars($current_subject['name']); ?>
                        <?php else: ?>
                            Cours
                        <?php endif; ?>
                    </h2>
                    <p class="text-muted mb-0">
                        <?php if ($current_chapter): ?>
                            Cours et exercices du chapitre
                        <?php elseif ($viewing_unassigned): ?>
                            Cours et exercices non assignés à un chapitre
                        <?php elseif ($current_subject): ?>
                            Chapitres de la matière
                        <?php else: ?>
                            Accédez à tous vos cours et ressources pédagogiques
                        <?php endif; ?>
                    </p>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                        <i class="fas fa-print me-1"></i>Imprimer
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="exportCourses()">
                        <i class="fas fa-download me-1"></i>Exporter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <?php if (!$current_subject && !$current_chapter): ?>
            <!-- Subject Level Statistics -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-graduation-cap fa-2x text-primary"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo $total_subjects; ?></h4>
                                <p class="text-muted mb-0">Matières</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($current_subject && !$current_chapter && !$viewing_unassigned): ?>
            <!-- Chapter Level Statistics -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-success bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-list fa-2x text-success"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo $total_chapters; ?></h4>
                                <p class="text-muted mb-0">Chapitres</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($unassigned_stats['unassigned_count'] > 0): ?>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-folder-open fa-2x text-warning"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo $unassigned_stats['unassigned_count']; ?></h4>
                                <p class="text-muted mb-0">Cours non assignés</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Course Level Statistics -->
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-book fa-2x text-primary"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo $total_courses; ?></h4>
                                <p class="text-muted mb-0">Total cours</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-info bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-chalkboard-teacher fa-2x text-info"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo count(array_filter($courses, function($course) { return $course['content_type'] === 'lesson'; })); ?></h4>
                                <p class="text-muted mb-0">Leçons</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                                    <i class="fas fa-tasks fa-2x text-warning"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h4 class="mb-1"><?php echo count(array_filter($courses, function($course) { return $course['content_type'] === 'exercises'; })); ?></h4>
                                <p class="text-muted mb-0">Exercices</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Filters (only show for courses level) -->
    <?php if ($current_chapter || $viewing_unassigned): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtres</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="courses">
                        <?php if ($current_chapter): ?>
                            <input type="hidden" name="subject_id" value="<?php echo $_GET['subject_id']; ?>">
                            <input type="hidden" name="chapter_id" value="<?php echo $_GET['chapter_id']; ?>">
                        <?php elseif ($viewing_unassigned): ?>
                            <input type="hidden" name="subject_id" value="<?php echo $_GET['subject_id']; ?>">
                            <input type="hidden" name="unassigned" value="1">
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="content_type" class="form-label">Type de contenu</label>
                                <select class="form-select" id="content_type" name="content_type">
                                    <option value="">Tous les types</option>
                                    <option value="lesson" <?php echo $filter_content_type === 'lesson' ? 'selected' : ''; ?>>Leçons</option>
                                    <option value="exercises" <?php echo $filter_content_type === 'exercises' ? 'selected' : ''; ?>>Exercices</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i>Filtrer
                                    </button>
                                    <?php if ($current_chapter): ?>
                                        <a href="?page=courses&subject_id=<?php echo $_GET['subject_id']; ?>&chapter_id=<?php echo $_GET['chapter_id']; ?>" class="btn btn-outline-secondary">
                                            <i class="fas fa-undo me-1"></i>Réinitialiser
                                        </a>
                                    <?php elseif ($viewing_unassigned): ?>
                                        <a href="?page=courses&subject_id=<?php echo $_GET['subject_id']; ?>&unassigned=1" class="btn btn-outline-secondary">
                                            <i class="fas fa-undo me-1"></i>Réinitialiser
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Results Summary -->
    <?php if (($current_chapter || $viewing_unassigned) && $filter_content_type): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Résultats filtrés:</strong> 
                <?php echo count($filtered_courses); ?> cours trouvé(s)
                • Type: <strong><?php echo $filter_content_type === 'lesson' ? 'Leçons' : 'Exercices'; ?></strong>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Content Display -->
    <?php if (!$current_subject && !$current_chapter): ?>
        <!-- Subjects Level -->
        <div class="row g-4">
            <?php foreach ($subjects as $subject): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm subject-card" onclick="window.location.href='?page=courses&subject_id=<?php echo $subject['id']; ?>'">
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                    <i class="fas fa-graduation-cap fa-2x text-primary"></i>
                                </div>
                            </div>
                            <h5 class="card-title mb-2"><?php echo htmlspecialchars($subject['name']); ?></h5>
                            <p class="text-muted small mb-3"><?php echo htmlspecialchars($subject['code']); ?></p>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="text-primary fw-bold"><?php echo $subject['chapter_count']; ?></div>
                                    <small class="text-muted">Chapitres</small>
                                </div>
                                <div class="col-6">
                                    <div class="text-success fw-bold"><?php echo $subject['course_count']; ?></div>
                                    <small class="text-muted">Cours</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-0 text-center">
                            <button class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-arrow-right me-1"></i>Voir les chapitres
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($current_subject && !$current_chapter && !$viewing_unassigned): ?>
        <!-- Chapters Level -->
        <?php if (!empty($chapters)): ?>
            <div class="row g-4">
                <?php foreach ($chapters as $chapter): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100 border-0 shadow-sm chapter-card" onclick="window.location.href='?page=courses&subject_id=<?php echo $_GET['subject_id']; ?>&chapter_id=<?php echo $chapter['id']; ?>'">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                        <i class="fas fa-list fa-lg text-success"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-1"><?php echo htmlspecialchars($chapter['title']); ?></h6>
                                        <small class="text-muted">Chapitre <?php echo $chapter['order']; ?></small>
                                    </div>
                                </div>
                                <?php if ($chapter['description']): ?>
                                    <p class="card-text text-muted small mb-3">
                                        <?php echo htmlspecialchars(substr($chapter['description'], 0, 100)); ?>
                                        <?php if (strlen($chapter['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="text-primary fw-bold"><?php echo $chapter['course_count']; ?></div>
                                        <small class="text-muted">Total</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-info fw-bold"><?php echo $chapter['lesson_count']; ?></div>
                                        <small class="text-muted">Leçons</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-warning fw-bold"><?php echo $chapter['exercise_count']; ?></div>
                                        <small class="text-muted">Exercices</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 text-center">
                                <button class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-arrow-right me-1"></i>Voir les cours
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($unassigned_stats['unassigned_count'] > 0): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 border-0 shadow-sm chapter-card" onclick="window.location.href='?page=courses&subject_id=<?php echo $_GET['subject_id']; ?>&unassigned=1'">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                    <i class="fas fa-folder-open fa-lg text-warning"></i>
                                </div>
                                <div>
                                    <h6 class="card-title mb-1">Cours non assignés</h6>
                                    <small class="text-muted">Cours généraux</small>
                                </div>
                            </div>
                            <p class="card-text text-muted small mb-3">
                                Cours et exercices qui ne sont pas assignés à un chapitre spécifique.
                            </p>
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="text-primary fw-bold"><?php echo $unassigned_stats['unassigned_count']; ?></div>
                                    <small class="text-muted">Total</small>
                                </div>
                                <div class="col-4">
                                    <div class="text-info fw-bold"><?php echo $unassigned_stats['unassigned_lesson_count']; ?></div>
                                    <small class="text-muted">Leçons</small>
                                </div>
                                <div class="col-4">
                                    <div class="text-warning fw-bold"><?php echo $unassigned_stats['unassigned_exercise_count']; ?></div>
                                    <small class="text-muted">Exercices</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-0 text-center">
                            <button class="btn btn-outline-warning btn-sm">
                                <i class="fas fa-arrow-right me-1"></i>Voir les cours
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (empty($chapters) && $unassigned_stats['unassigned_count'] == 0): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-list fa-4x mb-3 text-muted"></i>
                                <h5>Aucun contenu trouvé</h5>
                                <p>Il n'y a actuellement aucun chapitre ou cours pour cette matière.</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- Courses Level - Professional Redesign -->
        <?php if (!empty($filtered_courses)): ?>
            <div class="row g-4">
                <?php foreach ($filtered_courses as $course): ?>
                    <?php
                    // Get file information
                    $file_path = $course['content_url'] ?? '';
                    $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                    $file_name = basename($file_path);
                    
                    // Get file size if file exists
                    $file_size = 'N/A';
                    $full_file_path = $_SERVER['DOCUMENT_ROOT'] . '/Scratch_Eschoo/' . ltrim($file_path, '/');
                    if (file_exists($full_file_path)) {
                        $file_size = formatFileSize(filesize($full_file_path));
                    }
                    
                    // Get file type icon and color
                    $file_icon = getFileIcon($file_extension);
                    $file_color = getFileColor($file_extension);
                    
                    // Format dates
                    $created_date = date('d/m/Y', strtotime($course['created_at']));
                    $created_time = date('H:i', strtotime($course['created_at']));
                    $created_full = date('d/m/Y à H:i', strtotime($course['created_at']));
                    
                    // Get content type badge
                    $content_type_badge = $course['content_type'] === 'lesson' ? 
                        '<span class="badge bg-primary">LEÇON</span>' : 
                        '<span class="badge bg-warning text-dark">EXERCICE</span>';
                    ?>
                    
                    <div class="col-lg-6 col-xl-4">
                        <div class="card h-100 border-0 shadow-sm course-card">
                            <!-- Card Header with File Type -->
                            <div class="card-header bg-transparent border-0 pb-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-<?php echo $file_color; ?> bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px;">
                                            <i class="fas <?php echo $file_icon; ?> fa-lg text-<?php echo $file_color; ?>"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo strtoupper($file_extension); ?></div>
                                            <small class="text-muted"><?php echo $file_size; ?></small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <?php echo $content_type_badge; ?>
                                        <div class="mt-1">
                                            <small class="text-muted"><?php echo $created_date; ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Card Body -->
                            <div class="card-body d-flex flex-column">
                                <h6 class="card-title text-dark mb-2"><?php echo htmlspecialchars($course['title']); ?></h6>
                                
                                <?php if (!empty($course['description'])): ?>
                                    <p class="card-text text-muted small flex-grow-1 mb-3">
                                        <?php echo htmlspecialchars(substr($course['description'], 0, 120)); ?>
                                        <?php if (strlen($course['description']) > 120): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                
                                <!-- Course Details -->
                                <div class="course-details mb-3">
                                    <div class="row g-2 text-muted small">
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user me-1 text-primary"></i>
                                                <span class="text-truncate" title="<?php echo htmlspecialchars($course['teacher_name']); ?>">
                                                    <?php echo htmlspecialchars($course['teacher_name']); ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar me-1 text-success"></i>
                                                <span><?php echo $created_time; ?></span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-folder me-1 text-info"></i>
                                                <span><?php echo htmlspecialchars($course['subsession_name']); ?></span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-file me-1 text-secondary"></i>
                                                <span><?php echo $file_name; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="mt-auto">
                                    <?php if ($course['file_type'] === 'link'): ?>
                                        <div class="d-grid">
                                            <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                               target="_blank" class="btn btn-primary btn-sm">
                                                <i class="fas fa-external-link-alt me-1"></i>
                                                Ouvrir le lien
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="btn-group w-100" role="group">
                                            <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                               class="btn btn-primary btn-sm btn-download flex-fill"
                                               data-filename="<?php echo htmlspecialchars($course['title']); ?>"
                                               title="Télécharger le fichier">
                                                <i class="fas fa-download me-1"></i>
                                                Télécharger
                                            </a>
                                            <a href="view_material.php?id=<?php echo $course['id']; ?>" 
                                               class="btn btn-outline-info btn-sm"
                                               title="Voir les détails et prévisualiser">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Card Footer with Additional Info -->
                            <div class="card-footer bg-light border-0 pt-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        Ajouté le <?php echo $created_full; ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-tag me-1"></i>
                                        <?php echo strtoupper($file_extension); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- No Courses Available -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-book fa-4x mb-3 text-muted"></i>
                        <h5>Aucun cours trouvé</h5>
                        <p>
                            <?php if ($filter_content_type): ?>
                                Aucun cours ne correspond aux critères de recherche sélectionnés.
                            <?php else: ?>
                                Il n'y a actuellement aucun cours publié pour ce chapitre.
                            <?php endif; ?>
                        </p>
                        <div class="mt-3">
                            <a href="?page=courses" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-1"></i>
                                Retour aux matières
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.subject-card, .chapter-card {
    cursor: pointer;
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.subject-card:hover, .chapter-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}

.course-card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    border: 1px solid #e9ecef;
}

.course-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12) !important;
}

.course-details .text-truncate {
    max-width: 100px;
}

.card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
}

.btn-group .btn {
    border-radius: 0;
}

.btn-group .btn:first-child {
    border-top-left-radius: 0.375rem;
    border-bottom-left-radius: 0.375rem;
}

.btn-group .btn:last-child {
    border-top-right-radius: 0.375rem;
    border-bottom-right-radius: 0.375rem;
}

.badge {
    font-size: 0.7rem;
    padding: 0.35em 0.65em;
}

@media (max-width: 768px) {
    .course-details .text-truncate {
        max-width: 80px;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .card-footer {
        padding: 0.75rem 1rem;
    }
}
</style>

<script>
function exportCourses() {
    // Simple export functionality - can be enhanced
    alert('Fonctionnalité d\'export à implémenter');
}

// Auto-submit form when filters change
document.addEventListener('DOMContentLoaded', function() {
    const filterSelects = document.querySelectorAll('#content_type');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.closest('form').submit();
        });
    });
});

// Helper functions for file handling
function formatFileSize(bytes) {
    if (bytes >= 1073741824) {
        return (bytes / 1073741824).toFixed(2) + ' GB';
    } else if (bytes >= 1048576) {
        return (bytes / 1048576).toFixed(2) + ' MB';
    } else if (bytes >= 1024) {
        return Math.round(bytes / 1024) + ' KB';
    } else if (bytes > 1) {
        return bytes + ' bytes';
    } else if (bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

function getFileIcon(extension) {
    const iconMap = {
        'pdf': 'fa-file-pdf',
        'doc': 'fa-file-word',
        'docx': 'fa-file-word',
        'xls': 'fa-file-excel',
        'xlsx': 'fa-file-excel',
        'ppt': 'fa-file-powerpoint',
        'pptx': 'fa-file-powerpoint',
        'jpg': 'fa-file-image',
        'jpeg': 'fa-file-image',
        'png': 'fa-file-image',
        'gif': 'fa-file-image',
        'txt': 'fa-file-alt',
        'zip': 'fa-file-archive',
        'rar': 'fa-file-archive',
        'mp3': 'fa-file-audio',
        'mp4': 'fa-file-video',
        'avi': 'fa-file-video',
        'mov': 'fa-file-video',
        'wmv': 'fa-file-video',
        'flv': 'fa-file-video',
        'webm': 'fa-file-video'
    };
    return iconMap[extension] || 'fa-file';
}

function getFileColor(extension) {
    const colorMap = {
        'pdf': 'danger',
        'doc': 'primary',
        'docx': 'primary',
        'xls': 'success',
        'xlsx': 'success',
        'ppt': 'warning',
        'pptx': 'warning',
        'jpg': 'info',
        'jpeg': 'info',
        'png': 'info',
        'gif': 'info',
        'txt': 'secondary',
        'zip': 'dark',
        'rar': 'dark',
        'mp3': 'success',
        'mp4': 'danger',
        'avi': 'danger',
        'mov': 'danger',
        'wmv': 'danger',
        'flv': 'danger',
        'webm': 'danger'
    };
    return colorMap[extension] || 'secondary';
}
</script> 