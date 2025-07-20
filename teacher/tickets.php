<?php
session_start();
require_once '../config/database.php';
$conn = getConnection();

// تحقق من تسجيل دخول المعلم
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// جلب جميع التذاكر التي أنشأها هذا المعلم
$stmt = $conn->prepare('SELECT t.*, c.name AS category_name FROM tickets t JOIN ticket_categories c ON t.category_id = c.id WHERE t.created_by = ? ORDER BY t.created_at DESC');
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة إنشاء تذكرة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_ticket'])) {
    $title = trim($_POST['title']);
    $category_id = intval($_POST['category_id']);
    $priority = $_POST['priority'];
    $description = trim($_POST['description']);
    if ($title && $category_id && $priority && $description) {
        // توليد رقم تذكرة فريد
        $ticket_number = 'TCKT-' . strtoupper(uniqid());
        $stmt = $conn->prepare('INSERT INTO tickets (ticket_number, title, category_id, description, priority, status, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
        $stmt->execute([$ticket_number, $title, $category_id, $description, $priority, 'open', $user_id]);
        $new_ticket_id = $conn->lastInsertId();
        header('Location: ticket_view.php?id=' . $new_ticket_id);
        exit();
    } else {
        $error = 'Please fill in all fields.';
    }
}

// جلب التصنيفات
$categories = $conn->query('SELECT id, name FROM ticket_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tickets - Teacher</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { min-height: 100vh; background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 240px; background: #343a40; color: #fff; padding-top: 60px; z-index: 1000; }
        .sidebar .nav-link { color: #fff; font-size: 1.1rem; padding: 15px 25px; border-radius: 0 30px 30px 0; margin-bottom: 5px; transition: background 0.2s; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: #495057; color: #ffc107; }
        .sidebar .sidebar-header { position: absolute; top: 0; left: 0; width: 100%; height: 60px; background: #23272b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; font-weight: bold; border-bottom: 1px solid #444; }
        .main-content { margin-left: 240px; padding: 40px 30px; }
        @media (max-width: 991.98px) { .sidebar { width: 100%; height: auto; position: relative; padding-top: 0; } .main-content { margin-left: 0; padding: 20px 10px; } }
    </style>
</head>
<body>
<div class="sidebar d-flex flex-column">
    <div class="sidebar-header">
        <i class="fas fa-chalkboard-teacher me-2"></i> Teacher Panel
    </div>
    <nav class="nav flex-column mt-4">
        <a class="nav-link" href="index.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
        <a class="nav-link" href="classes.php"><i class="fas fa-users me-2"></i> Classes</a>
        <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check me-2"></i> Attendance</a>
        <a class="nav-link" href="grades.php"><i class="fas fa-graduation-cap me-2"></i> Grades</a>
        <a class="nav-link active" href="#"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
        <a class="nav-link" href="parent_chat.php"><i class="fas fa-user-friends me-2"></i> Parent Chat</a>
        <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </nav>
</div>
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3><i class="fas fa-ticket-alt me-2"></i>My Tickets</h3>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newTicketModal"><i class="fas fa-plus me-1"></i>New Ticket</button>
    </div>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-list"></i> Tickets List
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($ticket['ticket_number']); ?></code></td>
                            <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['category_name']); ?></td>
                            <td>
                                <span class="badge bg-<?php
                                    switch($ticket['priority']) {
                                        case 'urgent': echo 'danger'; break;
                                        case 'high': echo 'warning'; break;
                                        case 'medium': echo 'info'; break;
                                        default: echo 'secondary';
                                    }
                                ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?php
                                    switch($ticket['status']) {
                                        case 'open': echo 'primary'; break;
                                        case 'in_progress': echo 'warning'; break;
                                        case 'resolved': echo 'success'; break;
                                        case 'closed': echo 'secondary'; break;
                                        default: echo 'light';
                                    }
                                ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($ticket['created_at']); ?></td>
                            <td>
                                <a href="ticket_view.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($tickets)): ?>
                        <tr><td colspan="7" class="text-center text-muted">No tickets found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- Modal إنشاء تذكرة جديدة -->
<div class="modal fade" id="newTicketModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title">New Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="new_ticket" value="1">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-control" id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="priority" class="form-label">Priority</label>
                        <select class="form-control" id="priority" name="priority" required>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 