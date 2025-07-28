<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Please log in first');
}

$user_id = $_SESSION['user_id'];

try {
    // Get teacher's information
    $stmt = $pdo->prepare("
        SELECT t.id as teacher_id, u.first_name, u.last_name, u.email
        FROM teachers t
        JOIN users u ON t.user_id = u.id
        WHERE t.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        die('Teacher not found for this user');
    }
    
    echo "<h2>Teacher Information</h2>";
    echo "<p>Name: {$teacher['first_name']} {$teacher['last_name']}</p>";
    echo "<p>Email: {$teacher['email']}</p>";
    echo "<p>Teacher ID: {$teacher['teacher_id']}</p>";
    
    // Get assigned subjects
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.code
        FROM subjects s
        JOIN teacher_subjects ts ON s.id = ts.subject_id
        WHERE ts.teacher_id = ?
        ORDER BY s.name
    ");
    $stmt->execute([$teacher['teacher_id']]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Assigned Subjects</h2>";
    if (count($subjects) > 0) {
        echo "<ul>";
        foreach ($subjects as $subject) {
            echo "<li>{$subject['name']} (ID: {$subject['id']}, Code: {$subject['code']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No subjects assigned to this teacher.</p>";
    }
    
    // Get all available subjects for reference
    $stmt = $pdo->query("SELECT id, name, code FROM subjects ORDER BY name");
    $all_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>All Available Subjects</h2>";
    echo "<ul>";
    foreach ($all_subjects as $subject) {
        echo "<li>{$subject['name']} (ID: {$subject['id']}, Code: {$subject['code']})</li>";
    }
    echo "</ul>";
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<h2>Add Subject Assignment</h2>
<form action="assign_subject.php" method="post">
    <input type="hidden" name="teacher_id" value="<?php echo $teacher['teacher_id']; ?>">
    <label for="subject_id">Select Subject:</label>
    <select name="subject_id" id="subject_id" required>
        <option value="">-- Select Subject --</option>
        <?php foreach ($all_subjects as $subject): ?>
            <option value="<?php echo $subject['id']; ?>">
                <?php echo htmlspecialchars($subject['name'] . ' (' . $subject['code'] . ')'); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <br><br>
    <button type="submit">Assign Subject to Teacher</button>
</form>
