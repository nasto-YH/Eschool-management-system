<?php
/**
 * TV Login API - Get Courses (API Token Required)
 * Returns all courses and classes assigned to the authenticated teacher
 * Uses token-based authentication via tv_tokens table (status = 'linked')
 */

// Start output buffering to prevent any unwanted output
ob_start();

require_once '../../config/database.php';

// Set headers only if not already sent
if (!headers_sent()) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Token parameter is required']);
    exit();
}

$token = trim($_GET['token']);

try {
    $db = getDB();

    // Check if token exists and get its status
    $sql = "SELECT t.*, u.id as user_id, u.first_name, u.last_name, u.email, u.username, ur.name as role_name 
            FROM tv_tokens t 
            LEFT JOIN users u ON t.user_id = u.id 
            LEFT JOIN user_role_assignments ura ON u.id = ura.user_id 
            LEFT JOIN user_roles ur ON ura.role_id = ur.id 
            WHERE t.token = ?";

    $stmt = $db->getConnection()->prepare($sql);
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();

    if (!$tokenData) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid token']);
        exit();
    }

    // Token must be linked and not expired
    if ($tokenData['status'] !== 'linked') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token not linked to user']);
        exit();
    }

    if (strtotime($tokenData['expires_at']) < time()) {
        // Update token status to expired
        $updateSql = "UPDATE tv_tokens SET status = 'expired' WHERE token = ?";
        $updateStmt = $db->getConnection()->prepare($updateSql);
        $updateStmt->execute([$token]);

        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Token has expired']);
        exit();
    }

    // Verify user is a teacher
    if ($tokenData['role_name'] !== 'teacher') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Only teachers can access this API']);
        exit();
    }

    // Get teacher ID from token's user_id
    $teacherUserId = $tokenData['user_id'];

    // Get teacher record
    $teacherStmt = $db->getConnection()->prepare("SELECT id FROM teachers WHERE user_id = ?");
    $teacherStmt->execute([$teacherUserId]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Teacher not found']);
        exit();
    }

    // Optional filters
    $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : null;
    $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;
    $academic_session_id = isset($_GET['academic_session_id']) ? intval($_GET['academic_session_id']) : null;
    $academic_subsession_id = isset($_GET['academic_subsession_id']) ? intval($_GET['academic_subsession_id']) : null;
    $content_type = isset($_GET['content_type']) && in_array($_GET['content_type'], ['lesson', 'exercises']) 
        ? $_GET['content_type'] : null;
    $chapter_id = isset($_GET['chapter_id']) ? intval($_GET['chapter_id']) : null;

    // Base query to get all courses for the teacher
    $query = "
        SELECT 
            c.id,
            c.title,
            c.description,
            c.content_url,
            c.file_type,
            c.content_type,
            c.is_published,
            c.created_at,
            c.updated_at,
            s.name AS subject_name,
            s.id AS subject_id,
            cls.name AS class_name,
            cls.id AS class_id,
            cls.description AS class_description,
            cls.capacity AS class_capacity,
            ass.name AS subsession_name,
            ass.id AS subsession_id,
            aas.name AS session_name,
            aas.id AS session_id,
            CONCAT(u.first_name, ' ', u.last_name) AS teacher_name,
            (SELECT COUNT(*) FROM course_downloads WHERE course_id = c.id) AS download_count,
            (SELECT COUNT(*) FROM course_views WHERE course_id = c.id) AS view_count,
            (SELECT COUNT(*) FROM students s2 WHERE s2.class_id = cls.id AND s2.is_active = 1) AS student_count,
            ch.id AS chapter_id,
            ch.title AS chapter_title,
            ch.description AS chapter_description,
            ch.order AS chapter_order,
            ch.created_at AS chapter_created_at,
            ch.updated_at AS chapter_updated_at
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        JOIN classes cls ON c.class_id = cls.id
        JOIN academic_subsessions ass ON c.academic_subsession_id = ass.id
        JOIN academic_sessions aas ON c.academic_session_id = aas.id
        JOIN teachers t ON c.teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        LEFT JOIN chapters ch ON c.chapter_id = ch.id
        WHERE c.teacher_id = :teacher_id
    ";

    $params = [':teacher_id' => $teacher['id']];

    if ($subject_id) {
        $query .= " AND c.subject_id = :subject_id";
        $params[':subject_id'] = $subject_id;
    }

    if ($class_id) {
        $query .= " AND c.class_id = :class_id";
        $params[':class_id'] = $class_id;
    }

    if ($academic_session_id) {
        $query .= " AND c.academic_session_id = :academic_session_id";
        $params[':academic_session_id'] = $academic_session_id;
    }

    if ($academic_subsession_id) {
        $query .= " AND c.academic_subsession_id = :academic_subsession_id";
        $params[':academic_subsession_id'] = $academic_subsession_id;
    }

    if ($content_type) {
        $query .= " AND c.content_type = :content_type";
        $params[':content_type'] = $content_type;
    }

    if ($chapter_id) {
        $query .= " AND c.chapter_id = :chapter_id";
        $params[':chapter_id'] = $chapter_id;
    }

    // Order by most recent first
    $query .= " ORDER BY c.created_at DESC";

    // Prepare and execute query
    $stmt = $db->getConnection()->prepare($query);
    $stmt->execute($params);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Attach secure URL to each course if content_url points under uploads/
    $basePrefix = '/';
    foreach ($courses as &$course) {
        if (!empty($course['content_url'])) {
            $path = ltrim($course['content_url'], '/');
            // Build secure endpoint URL (relative)
            $course['secure_url'] = '../serve_material.php?token=' . urlencode($token) . '&path=' . urlencode($path);
        }
    }
    unset($course);

    // Summary
    $summaryQuery = "
        SELECT 
            COUNT(*) as total_courses,
            COUNT(CASE WHEN c.content_type = 'lesson' THEN 1 END) as lesson_count,
            COUNT(CASE WHEN c.content_type = 'exercises' THEN 1 END) as exercises_count,
            COUNT(CASE WHEN c.is_published = 1 THEN 1 END) as published_count,
            COUNT(DISTINCT c.class_id) as unique_classes,
            COUNT(DISTINCT c.subject_id) as unique_subjects,
            COUNT(DISTINCT c.chapter_id) as unique_chapters
        FROM courses c
        WHERE c.teacher_id = :teacher_id
    ";

    $summaryStmt = $db->getConnection()->prepare($summaryQuery);
    $summaryStmt->execute([':teacher_id' => $teacher['id']]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    // Filter data
    $classesQuery = "
        SELECT DISTINCT 
            cls.id,
            cls.name,
            cls.description,
            cls.capacity,
            (SELECT COUNT(*) FROM students s WHERE s.class_id = cls.id AND s.is_active = 1) as student_count
        FROM courses c
        JOIN classes cls ON c.class_id = cls.id
        WHERE c.teacher_id = :teacher_id
        ORDER BY cls.name
    ";

    $classesStmt = $db->getConnection()->prepare($classesQuery);
    $classesStmt->execute([':teacher_id' => $teacher['id']]);
    $classes = $classesStmt->fetchAll(PDO::FETCH_ASSOC);

    $subjectsQuery = "
        SELECT DISTINCT 
            s.id,
            s.name,
            s.description
        FROM courses c
        JOIN subjects s ON c.subject_id = s.id
        WHERE c.teacher_id = :teacher_id
        ORDER BY s.name
    ";

    $subjectsStmt = $db->getConnection()->prepare($subjectsQuery);
    $subjectsStmt->execute([':teacher_id' => $teacher['id']]);
    $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get chapters for filtering
    $chaptersQuery = "
        SELECT DISTINCT 
            ch.id,
            ch.title,
            ch.description,
            ch.order
        FROM courses c
        JOIN chapters ch ON c.chapter_id = ch.id
        WHERE c.teacher_id = :teacher_id
        ORDER BY ch.order, ch.title
    ";

    $chaptersStmt = $db->getConnection()->prepare($chaptersQuery);
    $chaptersStmt->execute([':teacher_id' => $teacher['id']]);
    $chapters = $chaptersStmt->fetchAll(PDO::FETCH_ASSOC);

    // Clear any output buffer before sending JSON
    ob_clean();

    echo json_encode([
        'success' => true,
        'data' => [
            'courses' => $courses,
            'summary' => $summary,
            'filters' => [
                'classes' => $classes,
                'subjects' => $subjects,
                'chapters' => $chapters
            ]
        ],
        'message' => 'Courses retrieved successfully',
        'count' => count($courses),
        'teacher' => [
            'id' => $tokenData['user_id'],
            'first_name' => $tokenData['first_name'],
            'last_name' => $tokenData['last_name'],
            'email' => $tokenData['email'],
            'username' => $tokenData['username']
        ]
    ]);

} catch (Exception $e) {
    // Clear any output buffer before sending error
    ob_clean();

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve courses: ' . $e->getMessage()
    ]);
}
?>


