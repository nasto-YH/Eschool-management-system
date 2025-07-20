<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user has admin role
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name IN ('super_admin', 'admin')
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    header('Location: ../index.php');
    exit();
}

// Get user info
$stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get dashboard statistics
$stats = [];

// Total students
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE is_active = 1");
$stmt->execute();
$stats['students'] = $stmt->fetch()['count'];

// Total teachers
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM teachers WHERE is_active = 1");
$stmt->execute();
$stats['teachers'] = $stmt->fetch()['count'];

// Total classes
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM classes WHERE is_active = 1");
$stmt->execute();
$stats['classes'] = $stmt->fetch()['count'];

// Pending tickets
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tickets WHERE status = 'open'");
$stmt->execute();
$stats['pending_tickets'] = $stmt->fetch()['count'];

// Recent activities
$stmt = $pdo->prepare("
    SELECT 'New Student' as type, CONCAT(u.first_name, ' ', u.last_name) as name, s.created_at as date
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'New Teacher' as type, CONCAT(u.first_name, ' ', u.last_name) as name, t.created_at as date
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY date DESC 
    LIMIT 10
");
$stmt->execute();
$recent_activities = $stmt->fetchAll();

$page_title = "Admin Dashboard";
require_once 'includes/header.php';
?>
<div class="container-fluid">
    <div class="row">
        <main class="  px-md-4 main-content">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                    <div class="text-muted"><?php echo date('l, F j, Y'); ?></div>
                </div>
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h3><?php echo $stats['students']; ?></h3>
                                    <p class="mb-0">Total Students</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-user-graduate fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h3><?php echo $stats['teachers']; ?></h3>
                                    <p class="mb-0">Total Teachers</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chalkboard-teacher fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h3><?php echo $stats['classes']; ?></h3>
                                    <p class="mb-0">Total Classes</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-school fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h3><?php echo $stats['pending_tickets']; ?></h3>
                                    <p class="mb-0">Pending Tickets</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-ticket-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_activities)): ?>
                                    <p class="text-muted">No recent activities</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($activity['type']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($activity['name']); ?></small>
                                                </div>
                                                <small class="text-muted"><?php echo date('M j, Y', strtotime($activity['date'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="students.php?action=add" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus me-2"></i>Add Student
                                    </a>
                                    <a href="teachers.php?action=add" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus me-2"></i>Add Teacher
                                    </a>
                                    <a href="classes.php?action=add" class="btn btn-info btn-sm">
                                        <i class="fas fa-plus me-2"></i>Add Class
                                    </a>
                                    <a href="tickets.php" class="btn btn-warning btn-sm">
                                        <i class="fas fa-ticket-alt me-2"></i>View Tickets
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?> 