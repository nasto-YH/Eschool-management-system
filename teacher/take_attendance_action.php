<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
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
$teacher_id = $teacher ? $teacher['id'] : null;

// Get class_id and subject_id from URL parameters
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

if (!$class_id || !$subject_id) {
    header('Location: attendance.php');
    exit();
}

// Get class and subject details
$stmt = $pdo->prepare("
    SELECT c.name as class_name, s.name as subject_name
    FROM classes c
    JOIN subjects s ON s.id = ?
    WHERE c.id = ?
");
$stmt->execute([$subject_id, $class_id]);
$lesson_info = $stmt->fetch();

if (!$lesson_info) {
    header('Location: attendance.php');
    exit();
}

// Get students in this class
$stmt = $pdo->prepare("
    SELECT s.id, s.student_id, u.first_name, u.last_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.class_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$class_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle attendance submission
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    try {
        $pdo->beginTransaction();
        
        foreach ($_POST['attendance'] as $student_id => $status) {
            $stmt = $pdo->prepare("
                INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$student_id, $class_id, $subject_id, $teacher_id, $date, $status, $user_id]);
        }
        
        $pdo->commit();
        $success = 'Attendance saved successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error saving attendance: ' . $e->getMessage();
    }
}

// Get today's existing attendance if any
$today = date('Y-m-d');
$existing_attendance = [];
$stmt = $pdo->prepare("
    SELECT student_id, status 
    FROM student_attendance 
    WHERE class_id = ? AND subject_id = ? AND teacher_id = ? AND date = ?
");
$stmt->execute([$class_id, $subject_id, $teacher_id, $today]);
$existing_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($existing_records as $record) {
    $existing_attendance[$record['student_id']] = $record['status'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Attendance - <?php echo htmlspecialchars($lesson_info['class_name']); ?> - <?php echo htmlspecialchars($lesson_info['subject_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --info-color: #0891b2;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--gray-50);
            color: var(--gray-900);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* Header */
        .header {
            background: white;
            border-bottom: 1px solid var(--gray-200);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow-sm);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 2rem;
        }

        .lesson-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
        }

        .lesson-subtitle {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin: 0.25rem 0 0 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .btn:focus {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            color: white;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .btn-secondary {
            background-color: white;
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }

        .btn-secondary:hover {
            background-color: var(--gray-50);
            color: var(--gray-900);
            border-color: var(--gray-400);
        }

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background-color: #047857;
            color: white;
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        /* Main Content */
        .main-content {
            padding: 2rem 0;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
        }

        .stat-icon.present { background-color: var(--success-color); }
        .stat-icon.absent { background-color: var(--danger-color); }
        .stat-icon.late { background-color: var(--warning-color); }
        .stat-icon.excused { background-color: var(--info-color); }

        .stat-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
        }

        .quick-actions h6 {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-700);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0 0 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quick-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .quick-btn {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
            font-weight: 600;
            border: none;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .quick-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        .quick-btn.present {
            background-color: var(--success-color);
            color: white;
        }

        .quick-btn.absent {
            background-color: var(--danger-color);
            color: white;
        }

        .quick-btn.late {
            background-color: var(--warning-color);
            color: white;
        }

        .quick-btn.excused {
            background-color: var(--info-color);
            color: white;
        }

        .quick-btn.clear {
            background-color: var(--gray-500);
            color: white;
        }

        /* Students Grid */
        .students-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .student-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.25rem;
            box-shadow: var(--shadow);
            border: 2px solid transparent;
            transition: all 0.2s ease;
            position: relative;
        }

        .student-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .student-card.present {
            border-color: var(--success-color);
            background: linear-gradient(135deg, rgba(5, 150, 105, 0.02), rgba(5, 150, 105, 0.05));
        }

        .student-card.absent {
            border-color: var(--danger-color);
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.02), rgba(220, 38, 38, 0.05));
        }

        .student-card.late {
            border-color: var(--warning-color);
            background: linear-gradient(135deg, rgba(217, 119, 6, 0.02), rgba(217, 119, 6, 0.05));
        }

        .student-card.excused {
            border-color: var(--info-color);
            background: linear-gradient(135deg, rgba(8, 145, 178, 0.02), rgba(8, 145, 178, 0.05));
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .student-avatar {
            width: 3rem;
            height: 3rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .student-details h5 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-900);
            margin: 0 0 0.25rem 0;
        }

        .student-details p {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin: 0;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
        }

        .attendance-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--gray-300);
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            background-color: white;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .attendance-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .attendance-select.present {
            border-color: var(--success-color);
            background-color: rgba(5, 150, 105, 0.05);
            color: var(--success-color);
        }

        .attendance-select.absent {
            border-color: var(--danger-color);
            background-color: rgba(220, 38, 38, 0.05);
            color: var(--danger-color);
        }

        .attendance-select.late {
            border-color: var(--warning-color);
            background-color: rgba(217, 119, 6, 0.05);
            color: var(--warning-color);
        }

        .attendance-select.excused {
            border-color: var(--info-color);
            background-color: rgba(8, 145, 178, 0.05);
            color: var(--info-color);
        }

        /* Alerts */
        .alert {
            border-radius: 0.5rem;
            border: none;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background-color: rgba(5, 150, 105, 0.1);
            color: var(--success-color);
        }

        .alert-danger {
            background-color: rgba(220, 38, 38, 0.1);
            color: var(--danger-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .header-actions {
                width: 100%;
                justify-content: space-between;
            }

            .students-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .quick-buttons {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-buttons {
                flex-direction: column;
            }

            .quick-btn {
                justify-content: center;
            }
        }

        /* Loading states */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.3s ease-out;
        }

        /* Keyboard shortcuts hint */
        .keyboard-hints {
            position: fixed;
            bottom: 1rem;
            right: 1rem;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .keyboard-hints kbd {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container-fluid">
            <div class="header-content">
                <div>
                    <h1 class="lesson-title">
                        <i class="fas fa-clipboard-check me-2"></i>
                        Take Attendance
                    </h1>
                    <p class="lesson-subtitle">
                        <?php echo htmlspecialchars($lesson_info['class_name']); ?> • 
                        <?php echo htmlspecialchars($lesson_info['subject_name']); ?> • 
                        <?php echo date('l, F j, Y'); ?>
                    </p>
                </div>
                <div class="header-actions">
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted small">
                            <i class="fas fa-users me-1"></i>
                            <?php echo count($students); ?> students
                        </span>
                        <span class="text-muted small">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo date('g:i A'); ?>
                        </span>
                    </div>
                    <a href="attendance.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Back
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container-fluid">
            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success fade-in">
                    <i class="fas fa-check-circle"></i>
                    <strong>Success!</strong> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger fade-in">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Error!</strong> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-header">
                        <div class="stat-icon present">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h6 class="stat-title">Present</h6>
                            <p class="stat-value" id="presentCount">0</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card fade-in">
                    <div class="stat-header">
                        <div class="stat-icon absent">
                            <i class="fas fa-times"></i>
                        </div>
                        <div>
                            <h6 class="stat-title">Absent</h6>
                            <p class="stat-value" id="absentCount"><?php echo count($students); ?></p>
                        </div>
                    </div>
                </div>
                <div class="stat-card fade-in">
                    <div class="stat-header">
                        <div class="stat-icon late">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h6 class="stat-title">Late</h6>
                            <p class="stat-value" id="lateCount">0</p>
                        </div>
                    </div>
                </div>
                <div class="stat-card fade-in">
                    <div class="stat-header">
                        <div class="stat-icon excused">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div>
                            <h6 class="stat-title">Excused</h6>
                            <p class="stat-value" id="excusedCount">0</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions fade-in">
                <h6>
                    <i class="fas fa-bolt"></i>
                    Quick Actions
                </h6>
                <div class="quick-buttons">
                    <button type="button" class="quick-btn present" onclick="markAll('present')">
                        <i class="fas fa-check-circle"></i>
                        All Present
                    </button>
                    <button type="button" class="quick-btn absent" onclick="markAll('absent')">
                        <i class="fas fa-times-circle"></i>
                        All Absent
                    </button>
                    <button type="button" class="quick-btn late" onclick="markAll('late')">
                        <i class="fas fa-clock"></i>
                        All Late
                    </button>
                    <button type="button" class="quick-btn excused" onclick="markAll('excused')">
                        <i class="fas fa-file-alt"></i>
                        All Excused
                    </button>
                    <button type="button" class="quick-btn clear" onclick="clearAll()">
                        <i class="fas fa-undo"></i>
                        Reset All
                    </button>
                </div>
            </div>

            <!-- Students Grid -->
            <form method="post" id="attendanceForm">
                <div class="students-grid">
                    <?php foreach ($students as $index => $student): ?>
                        <?php 
                            $current_status = $existing_attendance[$student['id']] ?? 'absent';
                            $initials = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
                        ?>
                        <div class="student-card <?php echo $current_status; ?> fade-in" 
                             style="animation-delay: <?php echo $index * 0.05; ?>s"
                             id="card_<?php echo $student['id']; ?>">
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo $initials; ?>
                                </div>
                                <div class="student-details">
                                    <h5><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h5>
                                    <p><?php echo htmlspecialchars($student['student_id']); ?></p>
                                </div>
                            </div>
                            <select name="attendance[<?php echo $student['id']; ?>]" 
                                    class="attendance-select <?php echo $current_status; ?>" 
                                    onchange="updateStatus(<?php echo $student['id']; ?>, this.value)"
                                    id="status_<?php echo $student['id']; ?>">
                                <option value="absent" <?php echo $current_status === 'absent' ? 'selected' : ''; ?>>
                                    ❌ Absent
                                </option>
                                <option value="present" <?php echo $current_status === 'present' ? 'selected' : ''; ?>>
                                    ✅ Present
                                </option>
                                <option value="late" <?php echo $current_status === 'late' ? 'selected' : ''; ?>>
                                    ⏰ Late
                                </option>
                                <option value="excused" <?php echo $current_status === 'excused' ? 'selected' : ''; ?>>
                                    📝 Excused
                                </option>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Save Button -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save me-2"></i>
                        Save Attendance
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- Keyboard Shortcuts Hint -->
    <div class="keyboard-hints">
        <strong>Shortcuts:</strong> 
        <kbd>Ctrl+S</kbd> Save • 
        <kbd>Ctrl+B</kbd> Back
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let presentCount = 0;
        let absentCount = <?php echo count($students); ?>;
        let lateCount = 0;
        let excusedCount = 0;

        function updateStatus(studentId, status) {
            const card = document.getElementById('card_' + studentId);
            const select = document.getElementById('status_' + studentId);
            
            // Remove all status classes
            card.className = 'student-card fade-in';
            select.className = 'attendance-select';
            
            // Add new status class
            card.classList.add(status);
            select.classList.add(status);
            
            // Update counts
            updateCounts();
        }

        function updateCounts() {
            presentCount = 0;
            absentCount = 0;
            lateCount = 0;
            excusedCount = 0;
            
            document.querySelectorAll('.attendance-select').forEach(select => {
                switch(select.value) {
                    case 'present': presentCount++; break;
                    case 'absent': absentCount++; break;
                    case 'late': lateCount++; break;
                    case 'excused': excusedCount++; break;
                }
            });
            
            updateStats();
        }

        function updateStats() {
            document.getElementById('presentCount').textContent = presentCount;
            document.getElementById('absentCount').textContent = absentCount;
            document.getElementById('lateCount').textContent = lateCount;
            document.getElementById('excusedCount').textContent = excusedCount;
        }

        function markAll(status) {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = status;
                updateStatus(select.name.match(/\[(\d+)\]/)[1], status);
            });
        }

        function clearAll() {
            document.querySelectorAll('.attendance-select').forEach(select => {
                select.value = 'absent';
                updateStatus(select.name.match(/\[(\d+)\]/)[1], 'absent');
            });
        }

        // Initialize counts based on existing attendance
        document.addEventListener('DOMContentLoaded', function() {
            updateCounts();
        });

        // Form submission confirmation
        document.getElementById('attendanceForm').addEventListener('submit', function(e) {
            const confirmed = confirm('Are you sure you want to save the attendance?');
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
            
            // Add loading state
            this.classList.add('loading');
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
            submitBtn.disabled = true;
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 's':
                        e.preventDefault();
                        document.getElementById('attendanceForm').submit();
                        break;
                    case 'b':
                        e.preventDefault();
                        window.location.href = 'attendance.php';
                        break;
                }
            }
        });

        // Auto-save reminder
        let hasChanges = false;
        document.querySelectorAll('.attendance-select').forEach(select => {
            select.addEventListener('change', function() {
                hasChanges = true;
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (hasChanges) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
    </script>
</body>
</html> 