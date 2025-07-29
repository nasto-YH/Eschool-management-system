<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and has student role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student information
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           c.name as class_name, acs.name as session_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN classes c ON s.class_id = c.id
    JOIN academic_sessions acs ON s.academic_session_id = acs.id
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Location: ../../logout.php');
    exit();
}

// Get teachers that teach this student
$stmt = $pdo->prepare("
    SELECT DISTINCT t.id, t.employee_id, t.user_id, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           sub.name as subject_name,
           (SELECT COUNT(*) FROM chat_messages cm 
            JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
            WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = t.user_id) as unread_count
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    JOIN teacher_classes tc ON tc.teacher_id = t.id
    JOIN subjects sub ON tc.subject_id = sub.id
    WHERE tc.class_id = ? AND tc.academic_session_id = ?
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$user_id, $user_id, $student['class_id'], $student['academic_session_id']]);
$teachers = $stmt->fetchAll();

// Get recent chat rooms for this student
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
    <title>Chat with Teachers - Scratch E-School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    
    <style>
        .chat-container {
            height: calc(100vh - 200px);
            overflow-y: auto;
        }
        .teacher-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .teacher-card:hover {
            background-color: #f8f9fa;
            border-left-color: #28a745;
            transform: translateX(5px);
        }
        .teacher-card.active {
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
        .chat-preview {
            color: #6c757d;
            font-size: 0.875rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white mb-0">
                            <i class="fas fa-user-graduate me-2"></i>
                            Scratch E-School
                        </h4>
                        <small class="text-white-50">Student Portal</small>
                        <p class="text-white-50 mt-2">Welcome, <?php echo htmlspecialchars($student['first_name']); ?></p>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i>
                                Dashboard
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-clock"></i>
                                Schedule
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="exams.php">
                                <i class="fas fa-file-alt"></i>
                                Exams
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i>
                                Grades
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="courses.php">
                                <i class="fas fa-book"></i>
                                Courses
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-clipboard-check"></i>
                                Attendance
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="payments.php">
                                <i class="fas fa-credit-card"></i>
                                Payments
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="events.php">
                                <i class="fas fa-calendar"></i>
                                Events
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link active" href="chat.php">
                                <i class="fas fa-comments"></i>
                                Chat
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i>
                                Profile
                            </a>
                        </li>
                        
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="../../logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="pt-3 pb-2 mb-3">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                        <h1 class="h2">Chat with Teachers</h1>
                        <div class="btn-toolbar mb-2 mb-md-0">
                            <div class="btn-group me-2">
                                <span class="text-muted"><?php echo date('l, F j, Y'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Teachers List -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-chalkboard-teacher me-2"></i>
                                    My Teachers
                                </h5>
                                <span class="badge bg-primary"><?php echo count($teachers); ?></span>
                            </div>
                            <div class="card-body p-0">
                                <!-- Search Box -->
                                <div class="p-3 border-bottom">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" class="form-control" id="teacherSearch" placeholder="Search teachers...">
                                    </div>
                                </div>
                                
                                <!-- Teachers List -->
                                <div class="chat-container" id="teachersList">
                                    <?php if (empty($teachers)): ?>
                                        <div class="text-center p-4">
                                            <i class="fas fa-chalkboard-teacher fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No teachers found</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <div class="teacher-card p-3 border-bottom" data-teacher-id="<?php echo $teacher['id']; ?>" data-user-id="<?php echo $teacher['user_id'] ?? ''; ?>">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <?php if ($teacher['profile_picture']): ?>
                                                            <img src="<?php echo htmlspecialchars($teacher['profile_picture']); ?>" class="rounded-circle" width="40" height="40" alt="Profile">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></h6>
                                                                <small class="text-muted"><?php echo htmlspecialchars($teacher['subject_name']); ?></small>
                                                            </div>
                                                            <?php if ($teacher['unread_count'] > 0): ?>
                                                                <span class="unread-badge"><?php echo $teacher['unread_count']; ?></span>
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
                                            Select a teacher to start chatting
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div id="chatWindow" class="text-center p-5">
                                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Welcome to Chat</h5>
                                    <p class="text-muted">Select a teacher from the list to start a conversation</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
هي 
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Teacher search functionality
            $('#teacherSearch').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('.teacher-card').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Teacher card click handler
            $('.teacher-card').on('click', function() {
                $('.teacher-card').removeClass('active');
                $(this).addClass('active');
                
                var teacherId = $(this).data('teacher-id');
                var userId = $(this).data('user-id');
                var teacherName = $(this).find('h6').text();
                
                // Update chat header
                $('#chatHeader').html(`
                    <div class="flex-grow-1">
                        <h5 class="mb-0">
                            <i class="fas fa-chalkboard-teacher me-2"></i>
                            ${teacherName}
                        </h5>
                        <small class="text-muted">Click to open chat window</small>
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="openChatWindow(${teacherId}, ${userId}, '${teacherName}')">
                        <i class="fas fa-external-link-alt me-1"></i>
                        Open Chat
                    </button>
                `);
                
                // Update chat window
                $('#chatWindow').html(`
                    <div class="text-center">
                        <i class="fas fa-chalkboard-teacher fa-3x text-primary mb-3"></i>
                        <h5>${teacherName}</h5>
                        <p class="text-muted">Click "Open Chat" to start a conversation</p>
                        <button class="btn btn-primary" onclick="openChatWindow(${teacherId}, ${userId}, '${teacherName}')">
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

        function openChatWindow(teacherId, userId, teacherName) {
            var windowFeatures = 'width=800,height=600,scrollbars=yes,resizable=yes';
            var chatUrl = `../../teacher/parent_chat_window.php?student_id=<?php echo $student['id']; ?>&user_id=<?php echo $user_id; ?>&student_name=<?php echo urlencode($student['first_name'] . ' ' . $student['last_name']); ?>&teacher_id=${teacherId}&teacher_user_id=${userId}&teacher_name=${encodeURIComponent(teacherName)}`;
            window.open(chatUrl, 'chatWindow', windowFeatures);
        }

        function refreshUnreadCounts() {
            $.ajax({
                url: '../api/chat_actions.php',
                type: 'POST',
                data: { 
                    action: 'get_unread_counts'
                },
                success: function(response) {
                    if (response.success && response.unread_counts) {
                        response.unread_counts.forEach(function(item) {
                            const teacherCard = $(`.teacher-card[data-user-id="${item.user_id}"]`);
                            const badge = teacherCard.find('.unread-badge');
                            
                            if (item.unread_count > 0) {
                                if (badge.length === 0) {
                                    teacherCard.find('.d-flex.justify-content-between').append(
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