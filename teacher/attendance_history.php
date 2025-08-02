<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
$teacher_id = $teacher ? $teacher['id'] : null;

// Get unread messages count
$unread_messages = 0;
if ($teacher_id) {
    $stmt = $conn->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

// Handle attendance update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    $attendance_id = $_POST['attendance_id'];
    $new_status = $_POST['status'];
    $remarks = $_POST['remarks'] ?? '';
    
    $stmt = $conn->prepare('UPDATE student_attendance SET status = ?, remarks = ?, updated_at = NOW() WHERE id = ? AND teacher_id = ?');
    $result = $stmt->execute([$new_status, $remarks, $attendance_id, $teacher_id]);
    
    if ($result) {
        $success_message = "Attendance updated successfully!";
    } else {
        $error_message = "Failed to update attendance.";
    }
}

// Get filter parameters
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_date = $_GET['date'] ?? '';
$selected_student = $_GET['student_id'] ?? '';

// Get teacher's classes
$stmt = $conn->prepare('SELECT DISTINCT c.id, c.name FROM classes c JOIN teacher_classes tc ON c.id = tc.class_id WHERE tc.teacher_id = ? ORDER BY c.name');
$stmt->execute([$teacher_id]);
$teacher_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get teacher's subjects
$stmt = $conn->prepare('SELECT DISTINCT s.id, s.name FROM subjects s JOIN teacher_classes tc ON s.id = tc.subject_id WHERE tc.teacher_id = ? ORDER BY s.name');
$stmt->execute([$teacher_id]);
$teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build attendance query
$where_conditions = ['sa.teacher_id = ?'];
$params = [$teacher_id];

if ($selected_class) {
    $where_conditions[] = 'sa.class_id = ?';
    $params[] = $selected_class;
}

if ($selected_subject) {
    $where_conditions[] = 'sa.subject_id = ?';
    $params[] = $selected_subject;
}

if ($selected_date) {
    $where_conditions[] = 'sa.date = ?';
    $params[] = $selected_date;
}

if ($selected_student) {
    $where_conditions[] = 's.id = ?';
    $params[] = $selected_student;
}

$where_clause = implode(' AND ', $where_conditions);

// Get attendance records
$query = "
    SELECT sa.*, 
           c.name as class_name,
           s.name as subject_name,
           u.first_name, u.last_name,
           u2.first_name as teacher_first_name, u2.last_name as teacher_last_name
    FROM student_attendance sa
    JOIN classes c ON sa.class_id = c.id
    JOIN subjects s ON sa.subject_id = s.id
    JOIN students st ON sa.student_id = st.id
    JOIN users u ON st.user_id = u.id
    JOIN teachers t ON sa.teacher_id = t.id
    JOIN users u2 ON t.user_id = u2.id
    WHERE $where_clause
    ORDER BY sa.date DESC, c.name, s.name, u.first_name, u.last_name
    LIMIT 100
";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Attendance History';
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
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            position: relative;
            border-right: 1px solid rgba(255,255,255,0.1);
        }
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
        .main-content {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            position: relative;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
            border-radius: 6px 6px 0 0 !important;
        }
        .btn {
            border-radius: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 12px;
            padding: 10px 20px;
        }
        .table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 12px;
        }
        .table tbody tr {
            transition: all 0.3s ease;
        }
        .table tbody tr:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: scale(1.01);
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-present {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        .status-absent {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .status-late {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .status-excused {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        .filter-form {
            background: white;
            border-radius: 6px; 
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .filter-form .form-control {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 10px 15px;
        }
        .filter-form .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Small Header -->
        <header class="small-header">
            <div class="header-content">
                <h4 class="header-title">Teacher Portal</h4>
                <div class="header-info d-flex align-items-center">
                    <a href="parent_chat.php" class="text-white text-decoration-none me-3 position-relative">
                        <div class="notification-icon">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_messages > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; padding: 0.2em 0.5em;">
                                    <?php echo $unread_messages > 9 ? '9+' : $unread_messages; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-link text-white text-decoration-none dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                            <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg" style="min-width: 240px; border: none; border-radius: 10px; overflow: hidden;" aria-labelledby="userDropdown">
                            <li>
                                <div class="px-4 py-3 border-bottom">
                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($teacher['email']); ?></small>
                                </div>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="profile.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-user fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">My Profile</span>
                                        <small class="text-muted">View your personal info</small>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2" href="parent_chat.php">
                                    <div class="icon-circle bg-light text-primary me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-comments fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Parent Chat</span>
                                        <small class="text-muted">Message with parents</small>
                                    </div>
                                    <?php if ($unread_messages > 0): ?>
                                        <span class="ms-auto badge bg-danger rounded-pill"><?php echo $unread_messages; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li><div class="dropdown-divider m-0"></div></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="../logout.php">
                                    <div class="icon-circle bg-light bg-opacity-25 text-danger me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                        <i class="fas fa-sign-out-alt fa-sm"></i>
                                    </div>
                                    <div>
                                        <span class="d-block">Logout</span>
                                        <small class="text-muted">Sign out of your account</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Classic Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <!-- Navigation Menu -->
                <ul class="nav flex-column">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Academic Management -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Academic
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            <span>Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Attendance</span>
                        </a>
                    </li>

                    
                    <!-- Assessment -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-chart-bar me-2"></i>
                            Assessment
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            <span>Grades</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            <span>Exams</span>
                        </a>
                    </li>
                    
                    <!-- Resources -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-folder-open me-2"></i>
                            Resources
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            <span>Course Materials</span>
                        </a>
                    </li>
                    
                    <!-- Communication -->
                    <li class="nav-item">
                        <h6 class="sidebar-heading">
                            <i class="fas fa-comments me-2"></i>
                            Communication
                        </h6>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            <span>Parent Chat</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Support Tickets</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Attendance History</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="attendance.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-clipboard-check me-1"></i>
                            Take Attendance
                        </a>
                    </div>
                </div>
            </div>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filter Form -->
            <div class="filter-form">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-control" id="class_id" name="class_id">
                            <option value="">All Classes</option>
                            <?php foreach ($teacher_classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>" <?php echo $selected_class == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-control" id="subject_id" name="subject_id">
                            <option value="">All Subjects</option>
                            <?php foreach ($teacher_subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="student_id" class="form-label">Student</label>
                        <input type="text" class="form-control" id="student_id" name="student_id" placeholder="Student ID" value="<?php echo htmlspecialchars($selected_student); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>
                                Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Attendance Records Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>
                        Attendance Records
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($attendance_records): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Student</th>
                                        <th>Class</th>
                                        <th>Subject</th>
                                        <th>Status</th>
                                        <th>Remarks</th>
                                        <th>Marked By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance_records as $record): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo date('M d, Y', strtotime($record['date'])); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo date('l', strtotime($record['date'])); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                            <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $record['status']; ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($record['remarks']): ?>
                                                    <span class="text-muted"><?php echo htmlspecialchars($record['remarks']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars($record['teacher_first_name'] . ' ' . $record['teacher_last_name']); ?></small>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editModal<?php echo $record['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                    Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No attendance records found</h5>
                            <p class="text-muted">Try adjusting your filters or take attendance for today.</p>
                            <a href="attendance.php" class="btn btn-primary">
                                <i class="fas fa-clipboard-check me-1"></i>
                                Take Attendance
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Edit Attendance Modals -->
<?php foreach ($attendance_records as $record): ?>
    <div class="modal fade" id="editModal<?php echo $record['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $record['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?php echo $record['id']; ?>">
                        Edit Attendance - <?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="attendance_id" value="<?php echo $record['id']; ?>">
                        <input type="hidden" name="update_attendance" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="text" class="form-control" value="<?php echo date('M d, Y (l)', strtotime($record['date'])); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Student</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Class</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($record['class_name']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($record['subject_name']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status<?php echo $record['id']; ?>" class="form-label">Status</label>
                            <select class="form-control" id="status<?php echo $record['id']; ?>" name="status" required>
                                <option value="present" <?php echo $record['status'] == 'present' ? 'selected' : ''; ?>>Present</option>
                                <option value="absent" <?php echo $record['status'] == 'absent' ? 'selected' : ''; ?>>Absent</option>
                                <option value="late" <?php echo $record['status'] == 'late' ? 'selected' : ''; ?>>Late</option>
                                <option value="excused" <?php echo $record['status'] == 'excused' ? 'selected' : ''; ?>>Excused</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="remarks<?php echo $record['id']; ?>" class="form-label">Remarks</label>
                            <textarea class="form-control" id="remarks<?php echo $record['id']; ?>" name="remarks" rows="3" placeholder="Add any remarks or notes..."><?php echo htmlspecialchars($record['remarks'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>
                            Update Attendance
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + D to go to dashboard
        if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
            e.preventDefault();
            window.location.href = 'index.php';
        }
        
        // Ctrl/Cmd + C to go to classes
        if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
            e.preventDefault();
            window.location.href = 'classes.php';
        }
        
        // Ctrl/Cmd + S to go to schedule
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            window.location.href = 'schedule.php';
        }
    });

    // Add smooth scrolling for better UX
    document.addEventListener('DOMContentLoaded', function() {
        // Smooth scroll to top when clicking on cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('click', function(e) {
                if (!e.target.closest('a') && !e.target.closest('button')) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });

        // Add loading animation for buttons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!this.classList.contains('disabled')) {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                }
            });
        });
    });
</script>

</body>
</html> 