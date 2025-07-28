<?php
// Get courses for the student's class
$stmt = $pdo->prepare("
    SELECT c.*, s.name as subject_name, s.code as subject_code,
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           acss.name as subsession_name
    FROM courses c
    JOIN subjects s ON c.subject_id = s.id
    JOIN teachers t ON c.teacher_id = t.id
    JOIN users u ON t.user_id = u.id
    JOIN academic_subsessions acss ON c.academic_subsession_id = acss.id
    WHERE c.class_id = ? AND c.academic_session_id = ? AND c.is_published = 1
    ORDER BY c.created_at DESC
");
$stmt->execute([$student['class_id'], $student['academic_session_id']]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique subjects, teachers, and types for filters
$subjects = array_unique(array_column($courses, 'subject_name'));
$teachers = array_unique(array_column($courses, 'teacher_name'));
$types = array_unique(array_column($courses, 'file_type'));

// Get course statistics
$total_courses = count($courses);
$total_subjects = count($subjects);
$total_teachers = count($teachers);

// Filter courses based on GET parameters
$filter_subject = isset($_GET['subject']) ? $_GET['subject'] : '';
$filter_teacher = isset($_GET['teacher']) ? $_GET['teacher'] : '';
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';

$filtered_courses = $courses;

if ($filter_subject) {
    $filtered_courses = array_filter($filtered_courses, function($course) use ($filter_subject) {
        return $course['subject_name'] === $filter_subject;
    });
}

if ($filter_teacher) {
    $filtered_courses = array_filter($filtered_courses, function($course) use ($filter_teacher) {
        return $course['teacher_name'] === $filter_teacher;
    });
}

if ($filter_type) {
    $filtered_courses = array_filter($filtered_courses, function($course) use ($filter_type) {
        return $course['file_type'] === $filter_type;
    });
}

// Group filtered courses by subject
$courses_by_subject = [];
foreach ($filtered_courses as $course) {
    $subject = $course['subject_name'];
    if (!isset($courses_by_subject[$subject])) {
        $courses_by_subject[$subject] = [];
    }
    $courses_by_subject[$subject][] = $course;
}
?>

<div class="container-fluid pt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1"><i class="fas fa-book me-2"></i>Cours</h2>
                    <p class="text-muted mb-0">Accédez à tous vos cours et ressources pédagogiques</p>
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
                            <div class="bg-success bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-graduation-cap fa-2x text-success"></i>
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
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                                <i class="fas fa-chalkboard-teacher fa-2x text-warning"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h4 class="mb-1"><?php echo $total_teachers; ?></h4>
                            <p class="text-muted mb-0">Enseignants</p>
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
                                <i class="fas fa-file-pdf fa-2x text-info"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h4 class="mb-1"><?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'pdf'; })); ?></h4>
                            <p class="text-muted mb-0">Documents PDF</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtres avancés</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="courses">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="subject" class="form-label">Matière</label>
                                <select class="form-select" id="subject" name="subject">
                                    <option value="">Toutes les matières</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?php echo htmlspecialchars($subject); ?>" 
                                                <?php echo $filter_subject === $subject ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($subject); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="teacher" class="form-label">Enseignant</label>
                                <select class="form-select" id="teacher" name="teacher">
                                    <option value="">Tous les enseignants</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo htmlspecialchars($teacher); ?>" 
                                                <?php echo $filter_teacher === $teacher ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($teacher); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="type" class="form-label">Type de contenu</label>
                                <select class="form-select" id="type" name="type">
                                    <option value="">Tous les types</option>
                                    <option value="pdf" <?php echo $filter_type === 'pdf' ? 'selected' : ''; ?>>Documents PDF</option>
                                    <option value="video" <?php echo $filter_type === 'video' ? 'selected' : ''; ?>>Vidéos</option>
                                    <option value="link" <?php echo $filter_type === 'link' ? 'selected' : ''; ?>>Liens externes</option>
                                    <option value="doc" <?php echo $filter_type === 'doc' ? 'selected' : ''; ?>>Documents Word</option>
                                    <option value="ppt" <?php echo $filter_type === 'ppt' ? 'selected' : ''; ?>>Présentations</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i>Filtrer
                                    </button>
                                    <a href="?page=courses" class="btn btn-outline-secondary">
                                        <i class="fas fa-undo me-1"></i>Réinitialiser
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Summary -->
    <?php if ($filter_subject || $filter_teacher || $filter_type): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Résultats filtrés:</strong> 
                <?php echo count($filtered_courses); ?> cours trouvé(s)
                <?php if ($filter_subject): ?> • Matière: <strong><?php echo htmlspecialchars($filter_subject); ?></strong><?php endif; ?>
                <?php if ($filter_teacher): ?> • Enseignant: <strong><?php echo htmlspecialchars($filter_teacher); ?></strong><?php endif; ?>
                <?php if ($filter_type): ?> • Type: <strong><?php echo htmlspecialchars($filter_type); ?></strong><?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Courses Display -->
    <?php if (!empty($courses_by_subject)): ?>
        <?php foreach ($courses_by_subject as $subject => $subject_courses): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent border-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-book me-2 text-primary"></i>
                            <?php echo htmlspecialchars($subject); ?>
                            <span class="badge bg-primary ms-2"><?php echo count($subject_courses); ?> cours</span>
                        </h5>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <?php foreach ($subject_courses as $course): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="card h-100 border-0 shadow-sm course-card">
                                    <div class="card-img-top position-relative" style="height: 180px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                        <div class="d-flex align-items-center justify-content-center h-100">
                                            <?php
                                            $icon_class = 'fas fa-file';
                                            $icon_color = 'text-white';
                                            switch ($course['file_type']) {
                                                case 'pdf':
                                                    $icon_class = 'fas fa-file-pdf';
                                                    break;
                                                case 'video':
                                                    $icon_class = 'fas fa-video';
                                                    break;
                                                case 'link':
                                                    $icon_class = 'fas fa-link';
                                                    break;
                                                case 'doc':
                                                    $icon_class = 'fas fa-file-word';
                                                    break;
                                                case 'ppt':
                                                    $icon_class = 'fas fa-file-powerpoint';
                                                    break;
                                            }
                                            ?>
                                            <i class="<?php echo $icon_class; ?> fa-3x <?php echo $icon_color; ?>"></i>
                                        </div>
                                        <div class="position-absolute top-0 end-0 m-2">
                                            <span class="badge bg-light text-dark">
                                                <?php echo strtoupper($course['file_type']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <h6 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h6>
                                        <p class="card-text text-muted small flex-grow-1">
                                            <?php echo htmlspecialchars(substr($course['description'], 0, 80)); ?>
                                            <?php if (strlen($course['description']) > 80): ?>...<?php endif; ?>
                                        </p>
                                        <div class="mt-auto">
                                            <div class="row text-muted small mb-2">
                                                <div class="col-6">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($course['teacher_name']); ?>
                                                </div>
                                                <div class="col-6">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('d/m/Y', strtotime($course['created_at'])); ?>
                                                </div>
                                            </div>
                                            <div class="d-grid">
                                                <?php if ($course['file_type'] === 'link'): ?>
                                                    <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                                       target="_blank" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-external-link-alt me-1"></i>
                                                        Ouvrir le lien
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                                       class="btn btn-primary btn-sm btn-download"
                                                       data-filename="<?php echo htmlspecialchars($course['title']); ?>">
                                                        <i class="fas fa-download me-1"></i>
                                                        Télécharger
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <!-- No Courses Available -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-center text-muted py-5">
                    <i class="fas fa-book fa-4x mb-3 text-muted"></i>
                    <h5>Aucun cours trouvé</h5>
                    <p>
                        <?php if ($filter_subject || $filter_teacher || $filter_type): ?>
                            Aucun cours ne correspond aux critères de recherche sélectionnés.
                        <?php else: ?>
                            Il n'y a actuellement aucun cours publié pour votre classe.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function exportCourses() {
    // Simple export functionality - can be enhanced
    alert('Fonctionnalité d\'export à implémenter');
}

// Auto-submit form when filters change
document.addEventListener('DOMContentLoaded', function() {
    const filterSelects = document.querySelectorAll('#subject, #teacher, #type');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.closest('form').submit();
        });
    });
});
</script> 