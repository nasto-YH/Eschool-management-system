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

$page_title = 'Ticket View';
$active_page = 'tickets';

// Get ticket ID
$ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$ticket_id) {
    die('Invalid ticket ID.');
}

// Fetch ticket (ensure it belongs to this teacher)
$stmt = $pdo->prepare('SELECT t.*, c.name AS category_name FROM tickets t JOIN ticket_categories c ON t.category_id = c.id WHERE t.id = ? AND t.created_by = ?');
$stmt->execute([$ticket_id, $user_id]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ticket) {
    die('Ticket not found or access denied.');
}

// Handle new reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $message = trim($_POST['message']);
    if ($message) {
        $stmt = $pdo->prepare('INSERT INTO ticket_responses (ticket_id, response, created_by) VALUES (?, ?, ?)');
        $stmt->execute([$ticket_id, $message, $user_id]);
        // Update ticket updated_at
        $pdo->prepare('UPDATE tickets SET updated_at = NOW() WHERE id = ?')->execute([$ticket_id]);
        header('Location: ticket_view.php?id=' . $ticket_id . '&success=1');
        exit();
    } else {
        $error = 'Please enter a message.';
    }
}

// Fetch all responses for this ticket
$responses = $pdo->prepare('SELECT r.*, u.first_name, u.last_name FROM ticket_responses r JOIN users u ON r.created_by = u.id WHERE r.ticket_id = ? ORDER BY r.created_at ASC');
$responses->execute([$ticket_id]);
$responses = $responses->fetchAll(PDO::FETCH_ASSOC);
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
        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        .btn {
            border-radius: 0.375rem;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .badge {
            font-size: 0.75em;
        }
        .stats-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .stats-card p {
            margin-bottom: 0;
            opacity: 0.9;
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
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="classes.php">
                            <i class="fas fa-chalkboard"></i>
                            My Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-clock"></i>
                            Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="attendance.php">
                            <i class="fas fa-clipboard-check"></i>
                            Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line"></i>
                            Grades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="exams.php">
                            <i class="fas fa-file-alt"></i>
                            Exams
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book"></i>
                            Course Materials
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tickets.php">
                            <i class="fas fa-ticket-alt"></i>
                            Support Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="parent_chat.php">
                            <i class="fas fa-user-friends"></i>
                            Parent Chat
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
            <div class="pt-3 pb-2 mb-3">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                    <h1 class="h2"><?php echo htmlspecialchars($page_title); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="text-muted"><?php echo date('l, F j, Y'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- PAGE CONTENT STARTS HERE -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-ticket-alt"></i> Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?> - <?php echo htmlspecialchars($ticket['title']); ?>
                </div>
                <div class="card-body">
                    <div class="ticket-meta mb-2">
                        <span><strong>Category:</strong> <?php echo htmlspecialchars($ticket['category_name']); ?></span>
                        <span><strong>Priority:</strong> <span class="badge bg-<?php
                            switch($ticket['priority']) {
                                case 'urgent': echo 'danger'; break;
                                case 'high': echo 'warning'; break;
                                case 'medium': echo 'info'; break;
                                default: echo 'secondary';
                            }
                        ?>"><?php echo ucfirst($ticket['priority']); ?></span></span>
                        <span><strong>Status:</strong> <span class="badge bg-<?php
                            switch($ticket['status']) {
                                case 'open': echo 'primary'; break;
                                case 'in_progress': echo 'warning'; break;
                                case 'resolved': echo 'success'; break;
                                case 'closed': echo 'secondary'; break;
                                default: echo 'light';
                            }
                        ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span></span>
                    </div>
                    <div class="mb-2"><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($ticket['description'])); ?></div>
                    <div class="mb-2 text-muted"><strong>Created:</strong> <?php echo htmlspecialchars($ticket['created_at']); ?> | <strong>Last Update:</strong> <?php echo htmlspecialchars($ticket['updated_at']); ?></div>
                </div>
            </div>
            <h5>Conversation</h5>
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">Reply sent!</div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="mb-4">
                <?php if ($responses): foreach ($responses as $resp): ?>
                    <div class="response-box">
                        <div class="response-author"><?php echo htmlspecialchars($resp['first_name'] . ' ' . $resp['last_name']); ?></div>
                        <div class="response-date"><?php echo htmlspecialchars($resp['created_at']); ?></div>
                        <div class="mt-2"><?php echo nl2br(htmlspecialchars($resp['response'])); ?></div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="text-muted">No replies yet.</div>
                <?php endif; ?>
            </div>
            <div class="card">
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label for="message" class="form-label">Your Reply</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                        <button type="submit" name="reply" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Send Reply</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>