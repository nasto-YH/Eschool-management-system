<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user has teacher role
$user_id = $_SESSION['user_id'];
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
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

$page_title = 'Chat with Students';

// Set teacher variables for JavaScript
$teacher_id = $teacher['id'];
$teacher_user_id = $teacher['user_id'];
$teacher_name = $teacher['first_name'] . ' ' . $teacher['last_name'];

// Get students that the teacher teaches
$stmt = $pdo->prepare("
    SELECT DISTINCT s.id, s.student_id, s.user_id, u.first_name, u.last_name, u.email, u.phone,
           c.name as class_name, u.profile_picture,
           (SELECT COUNT(*) FROM chat_messages cm 
            JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
            WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = s.user_id) as unread_count
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    JOIN classes c ON s.class_id = c.id
    JOIN teacher_classes tc ON tc.class_id = s.class_id
    WHERE tc.teacher_id = ? AND s.is_active = 1
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$user_id, $user_id, $teacher['id']]);
$students = $stmt->fetchAll();

// Get recent chat rooms for this teacher
$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name, cr.created_at,
           (SELECT COUNT(*) FROM chat_messages WHERE room_id = cr.id AND is_read = 0 AND sender_id != ?) as unread_count,
           (SELECT message FROM chat_messages WHERE room_id = cr.id ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM chat_messages WHERE room_id = cr.id ORDER BY created_at DESC LIMIT 1) as last_message_time
    FROM chat_rooms cr
    JOIN chat_room_participants crp ON cr.id = crp.room_id
    WHERE crp.user_id = ? AND cr.room_type = 'student_teacher'
    ORDER BY last_message_time DESC
");
$stmt->execute([$user_id, $user_id]);
$recent_chats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School Teacher</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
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
        .chat-container {
            height: calc(100vh - 200px);
            overflow-y: auto;
        }
        .student-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .student-card:hover {
            background-color: #f8f9fa;
            border-left-color: #28a745;
            transform: translateX(5px);
        }
        .student-card.active {
            background-color: #e8f5e8;
            border-left-color: #28a745;
        }
        .unread-badge {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .chat-preview {
            color: #6c757d;
            font-size: 0.875rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .search-box {
            position: relative;
        }
        .search-box input {
            padding-left: 40px;
        }
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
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
                            <a class="nav-link active" href="parent_chat.php">
                                <i class="fas fa-comments"></i>
                                Chat
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="tickets.php">
                                <i class="fas fa-ticket-alt"></i>
                                Support Tickets
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i>
                                Profile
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

                <div class="row">
                    <!-- Students List -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-users me-2"></i>
                                    My Students
                                </h5>
                                <span class="badge bg-primary"><?php echo count($students); ?></span>
                            </div>
                            <div class="card-body p-0">
                                <!-- Search Box -->
                                <div class="p-3 border-bottom">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" class="form-control" id="studentSearch" placeholder="Search students...">
                                    </div>
                                </div>
                                
                                <!-- Students List -->
                                <div class="chat-container" id="studentsList">
                                    <?php if (empty($students)): ?>
                                        <div class="text-center p-4">
                                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No students found</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($students as $student): ?>
                                            <div class="student-card p-3 border-bottom" data-student-id="<?php echo $student['id']; ?>" data-user-id="<?php echo $student['user_id'] ?? ''; ?>">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <?php if ($student['profile_picture']): ?>
                                                            <img src="<?php echo htmlspecialchars($student['profile_picture']); ?>" class="rounded-circle" width="40" height="40" alt="Profile">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h6>
                                                                <small class="text-muted"><?php echo htmlspecialchars($student['class_name']); ?></small>
                                                            </div>
                                                            <?php if ($student['unread_count'] > 0): ?>
                                                                <span class="unread-badge"><?php echo $student['unread_count']; ?></span>
                                                            <?php endif; ?>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Window -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <div id="chatHeader" class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h5 class="mb-0">
                                            <i class="fas fa-comments me-2"></i>
                                            Select a student to start chatting
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div id="chatWindow" class="text-center p-5">
                                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Welcome to Chat</h5>
                                    <p class="text-muted">Select a student from the list to start a conversation</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Refresh unread counts every 10 seconds
            setInterval(function() {
                refreshUnreadCounts();
            }, 10000);
            
            // Student search functionality
            $('#studentSearch').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('.student-card').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Student card click handler
            $('.student-card').on('click', function() {
                $('.student-card').removeClass('active');
                $(this).addClass('active');
                
                var studentId = $(this).data('student-id');
                var userId = $(this).data('user-id');
                var studentName = $(this).find('h6').text();
                
                // Update chat header
                $('#chatHeader').html(`
                    <div class="flex-grow-1">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>
                            ${studentName}
                        </h5>
                        <small class="text-muted">Click to open chat window</small>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="openChatWindow(${studentId}, ${userId}, '${studentName}')">
                        <i class="fas fa-external-link-alt me-1"></i>
                        Open Chat
                    </button>
                `);
                
                // Update chat window
                $('#chatWindow').html(`
                    <div class="text-center">
                        <i class="fas fa-user fa-3x text-primary mb-3"></i>
                        <h5>${studentName}</h5>
                        <p class="text-muted">Click "Open Chat" to start a conversation</p>
                        <button class="btn btn-primary" onclick="openChatWindow(${studentId}, ${userId}, '${studentName}')">
                            <i class="fas fa-comments me-2"></i>
                            Open Chat Window
                        </button>
                    </div>
                `);
            });

            // Auto-refresh unread counts every 30 seconds
            setInterval(function() {
                refreshUnreadCounts();
            }, 30000);
        });

        function openChatWindow(studentId, userId, studentName) {
            console.log('Opening chat window for:', studentId, userId, studentName);
            
            if (!studentId || !userId) {
                showError('Missing student information. Please try again.');
                return;
            }
            
            // Get current teacher info
            var teacherId = <?php echo $teacher_id; ?>;
            var teacherUserId = <?php echo $teacher_user_id; ?>;
            var teacherName = '<?php echo addslashes($teacher_name); ?>';
            
            var windowFeatures = 'width=800,height=600,scrollbars=yes,resizable=yes,status=yes,toolbar=no,menubar=no,location=no';
            var chatUrl = `parent_chat_window.php?student_id=${studentId}&user_id=${userId}&student_name=${encodeURIComponent(studentName)}&teacher_id=${teacherId}&teacher_user_id=${teacherUserId}&teacher_name=${encodeURIComponent(teacherName)}`;
            
            console.log('Chat URL:', chatUrl);
            
            try {
                var chatWindow = window.open(chatUrl, 'chatWindow', windowFeatures);
                
                if (chatWindow) {
                    console.log('Chat window opened successfully');
                    // Focus the window
                    chatWindow.focus();
                } else {
                    showError('Popup blocked! Please allow popups for this site and try again.');
                }
            } catch (error) {
                console.error('Error opening chat window:', error);
                showError('Error opening chat window. Please try again.');
            }
        }

        function refreshUnreadCounts() {
            $.ajax({
                url: 'api/chat_actions.php',
                type: 'POST',
                data: { 
                    action: 'get_unread_counts'
                },
                success: function(response) {
                    if (response.success && response.unread_counts) {
                        response.unread_counts.forEach(function(item) {
                            const studentCard = $(`.student-card[data-user-id="${item.user_id}"]`);
                            const badge = studentCard.find('.unread-badge');
                            
                            if (item.unread_count > 0) {
                                if (badge.length === 0) {
                                    studentCard.find('.d-flex.justify-content-between').append(
                                        `<span class="unread-badge">${item.unread_count}</span>`
                                    );
                                } else {
                                    badge.text(item.unread_count);
                                }
                            } else {
                                badge.remove();
                            }
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to refresh unread counts:', status, error);
                }
            });
        }



        // Show success message
        function showSuccess(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message,
                timer: 3000,
                showConfirmButton: false
            });
        }

        // Show error message
        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message
            });
        }
    </script>
</body>
</html>
