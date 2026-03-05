<?php
session_start();
require_once 'config/database.php';

// Get platform settings
$stmt = $pdo->prepare("SELECT * FROM platform_settings WHERE id = 1");
$stmt->execute();
$settings = $stmt->fetch();

// If no settings exist, use defaults
if (!$settings) {
    $settings = [
        'school_name' => 'Scratch E-School',
        'school_tagline' => 'Empowering education through technology',
        'logo_url' => '/assets/images/logo.png',
        'primary_color' => '#007bff',
        'secondary_color' => '#6c757d',
        'home_page_content' => 'A comprehensive digital learning platform that connects students, teachers, and parents in a seamless educational experience.',
        'about_us_content' => 'We are committed to providing a modern, efficient, and user-friendly educational management system that enhances the learning experience for everyone involved.',
        'contact_address' => '123 Education Street, Learning City, LC 12345',
        'contact_phone' => '+1 (555) 123-4567',
        'contact_email' => 'info@scratcheschool.com',
        'contact_email_support' => 'support@scratcheschool.com'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['school_name']); ?> - Welcome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $settings['primary_color'] ?? '#007bff'; ?>;
            --secondary-color: <?php echo $settings['secondary_color'] ?? '#6c757d'; ?>;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 100px 0;
        }
        
        .feature-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .stats-section {
            background-color: #f8f9fa;
            padding: 60px 0;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .footer {
            background-color: #343a40;
            color: white;
            padding: 40px 0 20px;
        }
        
        .social-links a {
            color: white;
            margin: 0 10px;
            font-size: 1.5rem;
        }
        
        .social-links a:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <?php if ($settings['logo_url']): ?>
                    <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" alt="Logo" height="40" class="me-2">
                <?php endif; ?>
                <?php echo htmlspecialchars($settings['school_name']); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> Dashboard
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['role'] === 'super_admin' || $_SESSION['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/">Admin Panel</a></li>
                                <?php elseif ($_SESSION['role'] === 'teacher'): ?>
                                    <li><a class="dropdown-item" href="teacher/">Teacher Panel</a></li>
                                <?php elseif ($_SESSION['role'] === 'student'): ?>
                                    <li><a class="dropdown-item" href="student/">Student Panel</a></li>
                                <?php elseif ($_SESSION['role'] === 'parent'): ?>
                                    <li><a class="dropdown-item" href="student/">Parent Panel</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="admin/custom_dashboard.php">Dashboard</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary text-white px-3" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4"><?php echo htmlspecialchars($settings['school_name']); ?></h1>
                    <p class="lead mb-4"><?php echo htmlspecialchars($settings['home_page_content']); ?></p>
                    <div class="d-flex gap-3">
                        <a href="login.php" class="btn btn-light btn-lg">Get Started</a>
                        <a href="#features" class="btn btn-outline-light btn-lg">Learn More</a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <?php if ($settings['logo_url']): ?>
                        <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" alt="Logo" style="max-height: 200px; max-width: 300px; object-fit: contain;">
                    <?php else: ?>
                        <i class="fas fa-graduation-cap" style="font-size: 8rem; opacity: 0.8;"></i>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Why Choose <?php echo htmlspecialchars($settings['school_name']); ?>?</h2>
                <p class="lead text-muted">Discover the features that make learning better</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-alt feature-icon"></i>
                            <h5 class="card-title">Smart Scheduling</h5>
                            <p class="card-text">Efficient class schedules and exam planning with real-time updates and notifications.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-chart-line feature-icon"></i>
                            <h5 class="card-title">Progress Tracking</h5>
                            <p class="card-text">Monitor academic progress with detailed grades, attendance, and performance analytics.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-comments feature-icon"></i>
                            <h5 class="card-title">Real-time Communication</h5>
                            <p class="card-text">Direct messaging between students, teachers, and parents for seamless communication.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-book feature-icon"></i>
                            <h5 class="card-title">Digital Learning</h5>
                            <p class="card-text">Access course materials, assignments, and educational resources anytime, anywhere.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-ticket-alt feature-icon"></i>
                            <h5 class="card-title">Support System</h5>
                            <p class="card-text">Comprehensive ticket system for technical support and academic assistance.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-bell feature-icon"></i>
                            <h5 class="card-title">Smart Notifications</h5>
                            <p class="card-text">Stay updated with instant notifications for grades, schedules, and important events.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">500+</div>
                        <div class="stat-label">Students</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Teachers</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">20+</div>
                        <div class="stat-label">Classes</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number">15+</div>
                        <div class="stat-label">Subjects</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="display-5 fw-bold mb-4">About <?php echo htmlspecialchars($settings['school_name']); ?></h2>
                    <p class="lead mb-4"><?php echo htmlspecialchars($settings['about_us_content']); ?></p>
                    <div class="row">
                        <div class="col-6">
                            <h5><i class="fas fa-check text-success me-2"></i>Easy to Use</h5>
                            <h5><i class="fas fa-check text-success me-2"></i>Secure Platform</h5>
                        </div>
                        <div class="col-6">
                            <h5><i class="fas fa-check text-success me-2"></i>24/7 Access</h5>
                            <h5><i class="fas fa-check text-success me-2"></i>Real-time Updates</h5>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="https://via.placeholder.com/600x400/007bff/ffffff?text=About+Us" alt="About Us" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Contact Us</h2>
                <p class="lead text-muted">Get in touch with us for any questions or support</p>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <i class="fas fa-map-marker-alt feature-icon"></i>
                            <h5>Address</h5>
                            <p><?php echo nl2br(htmlspecialchars($settings['contact_address'])); ?></p>
                        </div>
                        <div class="col-md-4 text-center mb-4">
                            <i class="fas fa-phone feature-icon"></i>
                            <h5>Phone</h5>
                            <p><?php echo htmlspecialchars($settings['contact_phone']); ?></p>
                        </div>
                        <div class="col-md-4 text-center mb-4">
                            <i class="fas fa-envelope feature-icon"></i>
                            <h5>Email</h5>
                            <p><?php echo htmlspecialchars($settings['contact_email']); ?><br><?php echo htmlspecialchars($settings['contact_email_support']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo htmlspecialchars($settings['school_name']); ?></h5>
                    <p><?php echo htmlspecialchars($settings['school_tagline']); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($settings['school_name']); ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-white me-3">Privacy Policy</a>
                    <a href="#" class="text-white me-3">Terms of Service</a>
                    <a href="#" class="text-white">Support</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add active class to navigation links on scroll
        window.addEventListener('scroll', () => {
            const sections = document.querySelectorAll('section[id]');
            const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                if (scrollY >= (sectionTop - 200)) {
                    current = section.getAttribute('id');
                }
            });

            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${current}`) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>
