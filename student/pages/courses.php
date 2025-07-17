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

// Group courses by subject
$courses_by_subject = [];
foreach ($courses as $course) {
    $subject = $course['subject_name'];
    if (!isset($courses_by_subject[$subject])) {
        $courses_by_subject[$subject] = [];
    }
    $courses_by_subject[$subject][] = $course;
}

// Get course statistics
$total_courses = count($courses);
$total_subjects = count($courses_by_subject);
$recent_courses = array_slice($courses, 0, 5);

// Filter courses
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_courses = $courses;

if ($filter === 'recent') {
    $filtered_courses = array_slice($courses, 0, 10);
} elseif ($filter === 'pdf') {
    $filtered_courses = array_filter($courses, function($course) {
        return $course['file_type'] === 'pdf';
    });
} elseif ($filter === 'video') {
    $filtered_courses = array_filter($courses, function($course) {
        return $course['file_type'] === 'video';
    });
} elseif ($filter === 'link') {
    $filtered_courses = array_filter($courses, function($course) {
        return $course['file_type'] === 'link';
    });
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Cours</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-print">
                <i class="fas fa-print me-1"></i>
                Imprimer
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-export">
                <i class="fas fa-download me-1"></i>
                Exporter
            </button>
        </div>
    </div>
</div>

<!-- Course Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_courses; ?></div>
                    <div class="stats-label">Total cours</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-book"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_subjects; ?></div>
                    <div class="stats-label">Matières</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'pdf'; })); ?></div>
                    <div class="stats-label">Documents PDF</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'video'; })); ?></div>
                    <div class="stats-label">Vidéos</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-video"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?page=courses&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Tous (<?php echo $total_courses; ?>)
                    </a>
                    <a href="?page=courses&filter=recent" 
                       class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        Récents (<?php echo min(10, $total_courses); ?>)
                    </a>
                    <a href="?page=courses&filter=pdf" 
                       class="btn btn-<?php echo $filter === 'pdf' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-file-pdf me-1"></i>
                        PDF (<?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'pdf'; })); ?>)
                    </a>
                    <a href="?page=courses&filter=video" 
                       class="btn btn-<?php echo $filter === 'video' ? 'info' : 'outline-info'; ?>">
                        <i class="fas fa-video me-1"></i>
                        Vidéos (<?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'video'; })); ?>)
                    </a>
                    <a href="?page=courses&filter=link" 
                       class="btn btn-<?php echo $filter === 'link' ? 'secondary' : 'outline-secondary'; ?>">
                        <i class="fas fa-link me-1"></i>
                        Liens (<?php echo count(array_filter($courses, function($course) { return $course['file_type'] === 'link'; })); ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Courses by Subject -->
<?php if (!empty($courses_by_subject)): ?>
    <?php foreach ($courses_by_subject as $subject => $subject_courses): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-book me-2"></i>
                    <?php echo htmlspecialchars($subject); ?>
                    <span class="badge bg-primary ms-2"><?php echo count($subject_courses); ?> cours</span>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($subject_courses as $course): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card course-card h-100">
                                <div class="card-img-top position-relative" style="height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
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
                                        <i class="<?php echo $icon_class; ?> fa-4x <?php echo $icon_color; ?>"></i>
                                    </div>
                                    <div class="course-badge">
                                        <?php echo strtoupper($course['file_type']); ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h6>
                                    <p class="card-text text-muted small">
                                        <?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>
                                        <?php if (strlen($course['description']) > 100): ?>...<?php endif; ?>
                                    </p>
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($course['teacher_name']); ?>
                                        </small>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo htmlspecialchars($course['subsession_name']); ?>
                                        </small>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($course['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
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
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <!-- No Courses Available -->
    <div class="card">
        <div class="card-body">
            <div class="text-center text-muted py-5">
                <i class="fas fa-book fa-4x mb-3"></i>
                <h5>Aucun cours disponible</h5>
                <p>Il n'y a actuellement aucun cours publié pour votre classe.</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Recent Courses Sidebar -->
<?php if (!empty($recent_courses)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>
                    Cours récents
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($recent_courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="d-flex align-items-center p-3 border rounded">
                                <div class="flex-shrink-0 me-3">
                                    <?php
                                    $icon_class = 'fas fa-file';
                                    $icon_color = 'text-primary';
                                    switch ($course['file_type']) {
                                        case 'pdf':
                                            $icon_class = 'fas fa-file-pdf';
                                            $icon_color = 'text-danger';
                                            break;
                                        case 'video':
                                            $icon_class = 'fas fa-video';
                                            $icon_color = 'text-success';
                                            break;
                                        case 'link':
                                            $icon_class = 'fas fa-link';
                                            $icon_color = 'text-info';
                                            break;
                                    }
                                    ?>
                                    <i class="<?php echo $icon_class; ?> fa-2x <?php echo $icon_color; ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                    <p class="mb-1 text-muted small">
                                        <i class="fas fa-book me-1"></i>
                                        <?php echo htmlspecialchars($course['subject_name']); ?>
                                    </p>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y', strtotime($course['created_at'])); ?>
                                    </small>
                                </div>
                                <div class="flex-shrink-0">
                                    <?php if ($course['file_type'] === 'link'): ?>
                                        <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                           target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?php echo htmlspecialchars($course['content_url']); ?>" 
                                           class="btn btn-sm btn-outline-primary btn-download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Course Search -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-search me-2"></i>
                    Rechercher un cours
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <label for="searchSubject" class="form-label">Matière</label>
                        <select class="form-select" id="searchSubject">
                            <option value="">Toutes les matières</option>
                            <?php foreach (array_keys($courses_by_subject) as $subject): ?>
                                <option value="<?php echo htmlspecialchars($subject); ?>">
                                    <?php echo htmlspecialchars($subject); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="searchType" class="form-label">Type de fichier</label>
                        <select class="form-select" id="searchType">
                            <option value="">Tous les types</option>
                            <option value="pdf">PDF</option>
                            <option value="video">Vidéo</option>
                            <option value="link">Lien</option>
                            <option value="doc">Document</option>
                            <option value="ppt">Présentation</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="searchKeyword" class="form-label">Mot-clé</label>
                        <input type="text" class="form-control" id="searchKeyword" placeholder="Rechercher...">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="button" class="btn btn-primary" onclick="searchCourses()">
                            <i class="fas fa-search me-1"></i>
                            Rechercher
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetSearch()">
                            <i class="fas fa-undo me-1"></i>
                            Réinitialiser
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function searchCourses() {
    const subject = document.getElementById('searchSubject').value;
    const type = document.getElementById('searchType').value;
    const keyword = document.getElementById('searchKeyword').value.toLowerCase();
    
    const courseCards = document.querySelectorAll('.course-card');
    
    courseCards.forEach(card => {
        const title = card.querySelector('.card-title').textContent.toLowerCase();
        const description = card.querySelector('.card-text').textContent.toLowerCase();
        const subjectText = card.querySelector('.card-text').textContent.toLowerCase();
        const fileType = card.querySelector('.course-badge').textContent.toLowerCase();
        
        let show = true;
        
        if (subject && !subjectText.includes(subject.toLowerCase())) {
            show = false;
        }
        
        if (type && !fileType.includes(type)) {
            show = false;
        }
        
        if (keyword && !title.includes(keyword) && !description.includes(keyword)) {
            show = false;
        }
        
        card.closest('.col-lg-4').style.display = show ? 'block' : 'none';
    });
}

function resetSearch() {
    document.getElementById('searchSubject').value = '';
    document.getElementById('searchType').value = '';
    document.getElementById('searchKeyword').value = '';
    
    const courseCards = document.querySelectorAll('.course-card');
    courseCards.forEach(card => {
        card.closest('.col-lg-4').style.display = 'block';
    });
}
</script> 