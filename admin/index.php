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

// Monthly payments data for chart
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total_amount
    FROM student_payments
    WHERE payment_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$stmt->execute();
$monthly_payments_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$payment_months = [];
$payment_amounts = [];
foreach ($monthly_payments_data as $data) {
    $payment_months[] = date('M Y', strtotime($data['month']));
    $payment_amounts[] = $data['total_amount'];
}

$page_title = "Admin Dashboard";
require_once 'includes/header.php';

// Helper function to interpolate between two hex colors
function interpolateColor($color1_hex, $color2_hex, $factor) {
    // Remove # if present
    $color1_hex = ltrim($color1_hex, '#');
    $color2_hex = ltrim($color2_hex, '#');

    // Convert hex to RGB components
    $r1 = hexdec(substr($color1_hex, 0, 2));
    $g1 = hexdec(substr($color1_hex, 2, 2));
    $b1 = hexdec(substr($color1_hex, 4, 2));

    $r2 = hexdec(substr($color2_hex, 0, 2));
    $g2 = hexdec(substr($color2_hex, 2, 2));
    $b2 = hexdec(substr($color2_hex, 4, 2));

    // Interpolate each channel
    $r = round($r1 + ($r2 - $r1) * $factor);
    $g = round($g1 + ($g2 - $g1) * $factor);
    $b = round($b1 + ($b2 - $b1) * $factor);

    // Convert back to hex
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Get primary and secondary colors from header.php scope (defined there)
// Assuming $primary_color and $secondary_color are available from includes/header.php
global $primary_color, $secondary_color; // Ensure these are accessible

$card_gradients = [];
$num_cards = 4;
for ($i = 0; $i < $num_cards; $i++) {
    // Calculate interpolation factors for the start and end of each card's gradient
    $start_factor = $i / ($num_cards - 1); // 0, 1/3, 2/3, 1
    $end_factor = ($i + 1) / $num_cards; // 1/4, 2/4, 3/4, 1
    
    // Interpolate colors
    $start_grad_color = interpolateColor($primary_color, $secondary_color, $start_factor);
    $end_grad_color = interpolateColor($primary_color, $secondary_color, $end_factor);

    // Create linear gradient string for the current card
    $card_gradients[] = "linear-gradient(135deg, {$start_grad_color} 0%, {$end_grad_color} 100%)";
}

?>
<div class="container-fluid">
    <div class="row">
        <main class="  px-md-4 main-content">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0 text-dark">Dashboard Overview</h2>
                    <div class="text-muted fs-5"><i class="far fa-calendar-alt me-2 text-primary"></i><?php echo date('l, F j, Y'); ?></div>
                </div>
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card stats-card h-100" style="background: <?php echo $card_gradients[0]; ?>;">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h3 class="text-white"><?php echo $stats['students']; ?></h3>
                                    <p class="mb-0 text-white-75">Total Students</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="fas fa-user-graduate text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card stats-card h-100" style="background: <?php echo $card_gradients[1]; ?>;">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h3 class="text-white"><?php echo $stats['teachers']; ?></h3>
                                    <p class="mb-0 text-white-75">Total Teachers</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="fas fa-chalkboard-teacher text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card stats-card h-100" style="background: <?php echo $card_gradients[2]; ?>;">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h3 class="text-white"><?php echo $stats['classes']; ?></h3>
                                    <p class="mb-0 text-white-75">Total Classes</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="fas fa-school text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-4">
                        <div class="card stats-card h-100" style="background: <?php echo $card_gradients[3]; ?>;">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h3 class="text-white"><?php echo $stats['pending_tickets']; ?></h3>
                                    <p class="mb-0 text-white-75">Pending Tickets</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="fas fa-ticket-alt text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-lg-8 mb-4">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Recent Activities</h5>
                                <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_activities)): ?>
                                    <p class="text-muted">No recent activities</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                                                <div>
                                                    <strong class="text-primary"><?php echo htmlspecialchars($activity['type']); ?></strong>
                                                    <br>
                                                    <span class="text-muted small"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($activity['name']); ?></span>
                                                </div>
                                                <small class="text-muted"><i class="far fa-clock me-1"></i><?php echo date('M j, Y H:i', strtotime($activity['date'])); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-3">
                                    <a href="students.php?action=add" class="btn btn-primary" style="background: <?php echo $card_gradients[0]; ?>; border: 2px solid transparent; border-image: <?php echo $card_gradients[0]; ?> 1;">
                                        <i class="fas fa-plus me-2"></i>Add Student
                                    </a>
                                    <a href="teachers.php?action=add" class="btn btn-primary" style="background: <?php echo $card_gradients[1]; ?>; border: 2px solid transparent; border-image: <?php echo $card_gradients[1]; ?> 1;">
                                        <i class="fas fa-user-tie me-2"></i>Add Teacher
                                    </a>
                                    <a href="classes.php?action=add" class="btn btn-primary" style="background: <?php echo $card_gradients[2]; ?>; border: 2px solid transparent; border-image: <?php echo $card_gradients[2]; ?> 1;">
                                        <i class="fas fa-chalkboard me-2"></i>Add Class
                                    </a>
                                    <a href="tickets.php" class="btn btn-primary" style="background: <?php echo $card_gradients[3]; ?>; border: 2px solid transparent; border-image: <?php echo $card_gradients[3]; ?> 1;">
                                        <i class="fas fa-ticket-alt me-2"></i>View Tickets
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0">Monthly Payments Overview</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="monthlyPaymentsChart" style="max-height: 350px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const paymentMonths = <?php echo json_encode($payment_months); ?>;
        const paymentAmounts = <?php echo json_encode($payment_amounts); ?>;

        const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim();
        const secondaryColor = getComputedStyle(document.documentElement).getPropertyValue('--secondary-color').trim();
        const accentColor = getComputedStyle(document.documentElement).getPropertyValue('--accent-color').trim();
        const textColor = getComputedStyle(document.documentElement).getPropertyValue('--text-dark').trim();
        const mutedColor = getComputedStyle(document.documentElement).getPropertyValue('--text-muted').trim();
        const borderColor = getComputedStyle(document.documentElement).getPropertyValue('--border-color').trim();
        const backgroundCard = getComputedStyle(document.documentElement).getPropertyValue('--background-card').trim();

        // Utility function to convert hex to rgba
        function hexToRgba(hex, alpha) {
            const r = parseInt(hex.slice(1, 3), 16);
            const g = parseInt(hex.slice(3, 5), 16);
            const b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        }
        
        // Monthly Payments Chart
        const ctxPayments = document.getElementById('monthlyPaymentsChart');
        if (ctxPayments) {
            new Chart(ctxPayments, {
                type: 'bar',
                data: {
                    labels: paymentMonths,
                    datasets: [{
                        label: 'Total Payments',
                        data: paymentAmounts,
                        backgroundColor: primaryColor,
                        borderColor: primaryColor,
                        borderWidth: 1,
                        borderRadius: 5,
                        hoverBackgroundColor: accentColor,
                        hoverBorderColor: accentColor,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            backgroundColor: backgroundCard,
                            titleColor: primaryColor,
                            bodyColor: textColor,
                            borderColor: borderColor,
                            borderWidth: 1,
                            cornerRadius: 6,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    return `Amount: DTN ${context.raw.toFixed(2)}`;
                                }
                            },
                            titleFont: {
                                family: 'Poppins',
                                weight: '600',
                                size: 12
                            },
                            bodyFont: {
                                family: 'Poppins',
                                size: 11
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: mutedColor,
                                font: {
                                    family: 'Poppins',
                                    size: 11
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: hexToRgba(borderColor, 0.5),
                                borderDash: [2, 2]
                            },
                            ticks: {
                                color: mutedColor,
                                font: {
                                    family: 'Poppins',
                                    size: 11
                                },
                                callback: function(value) {
                                    return 'DTN ' + value; /* Changed currency to DTN */
                                }
                            }
                        }
                    }
                }
            });
        }

        // Toggle sidebar on small screens
        const navbarToggler = document.querySelector('.navbar-toggler');
        const sidebar = document.querySelector('.sidebar');

        if (navbarToggler && sidebar) {
            navbarToggler.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });

            // Close sidebar when clicking outside on small screens
            document.addEventListener('click', (event) => {
                if (!sidebar.contains(event.target) && !navbarToggler.contains(event.target) && sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                }
            });
        }
    });
</script>
<?php require_once 'includes/footer.php'; ?> 