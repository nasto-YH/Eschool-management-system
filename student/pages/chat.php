<?php
// session_start(); // Removed because session is already started in index.php
require_once '../config/database.php';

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

<script>
    window.studentUserId = <?php echo $user_id; ?>;
</script>

<!-- Chat Interface -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-comments"></i>
                <h3>Chat with Teachers</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-secondary">
                    <?php echo count($teachers); ?> teachers
                </span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <!-- Mobile Navigation Toggle -->
        <div class="d-md-none mb-3">
            <button class="btn btn-outline-primary w-100" id="toggleTeachersList" type="button">
                <i class="fas fa-chalkboard-teacher me-2"></i>Show Teachers List
            </button>
        </div>
        
        <div class="chat-container">
            <!-- Teachers List -->
            <div class="teachers-sidebar" id="teachersSidebar">
                <div class="chat-sidebar-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-chalkboard-teacher me-2"></i>Teachers</h5>
                        <button class="btn-close d-md-none" id="closeTeachersList" type="button" aria-label="Close"></button>
                    </div>
                </div>
                <div class="teachers-search">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" class="form-control" id="teacherSearch" placeholder="Search teachers...">
                    </div>
                </div>
                <div class="teachers-list">
                    <?php if (empty($teachers)): ?>
                        <div class="empty-state">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <p>No teachers assigned to your classes.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($teachers as $teacher): ?>
                            <div class="teacher-item" data-teacher-id="<?php echo $teacher['id']; ?>" data-user-id="<?php echo $teacher['user_id'] ?? ''; ?>" data-teacher-name="<?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>">
                                <div class="teacher-avatar">
                                    <?php if ($teacher['profile_picture']): ?>
                                        <img src="<?php echo htmlspecialchars($teacher['profile_picture']); ?>" alt="Profile" class="avatar-img">
                                    <?php else: ?>
                                        <div class="avatar-placeholder">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($teacher['unread_count'] > 0): ?>
                                        <span class="unread-badge"><?php echo $teacher['unread_count']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="teacher-info">
                                    <div class="teacher-name"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></div>
                                    <div class="teacher-subject"><?php echo htmlspecialchars($teacher['subject_name']); ?></div>
                                </div>
                                <div class="teacher-status">
                                    <i class="fas fa-circle text-success"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="chat-area">
                <div class="chat-header">
                    <div class="chat-user-info">
                        <div class="chat-user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="chat-user-details">
                            <h6 class="chat-user-name">Select a teacher to start chatting</h6>
                            <small class="chat-user-status">Click on a teacher from the list</small>
                        </div>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <div class="welcome-message">
                        <div class="welcome-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h5>Welcome to Chat</h5>
                        <p>Select a teacher from the list to start a conversation.</p>
                    </div>
                </div>
                
                <div class="chat-input-area">
                    <div class="input-group">
                        <input type="file" id="fileInput" style="display:none;" accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
                        <button class="btn btn-outline-secondary" id="uploadFileBtn" type="button" disabled>
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <input type="text" class="form-control" id="messageInput" placeholder="Type your message..." disabled>
                        <button class="btn btn-primary" id="sendMessageBtn" disabled>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <div id="filePreview" style="margin-top: 0.5rem; display: none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Student Chat Page Responsive Styles */

/* Chat Container Layout */
.chat-container {
    display: flex;
    height: 70vh;
    min-height: 500px;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
}

/* Teachers Sidebar */
.teachers-sidebar {
    width: 300px;
    min-width: 300px;
    background: #f8f9fa;
    border-right: 1px solid #e9ecef;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s ease;
}

.chat-sidebar-header {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    background: #fff;
}

.chat-sidebar-header h5 {
    margin: 0;
    color: #495057;
    font-weight: 600;
}

/* Teachers Search */
.teachers-search {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.teachers-search .input-group {
    box-shadow: none;
}

.teachers-search .form-control {
    border: 2px solid #e9ecef;
    border-radius: 8px 0 0 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
}

.teachers-search .input-group-text {
    border: 2px solid #e9ecef;
    border-left: none;
    background: #fff;
    color: #6c757d;
}

/* Teachers List */
.teachers-list {
    flex: 1;
    overflow-y: auto;
    padding: 0.5rem;
}

.teacher-item {
    display: flex;
    align-items: center;
    padding: 12px;
    margin-bottom: 8px;
    background: #fff;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}

.teacher-item:hover {
    background: #e3f2fd;
    border-color: #2196f3;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(33, 150, 243, 0.15);
}

.teacher-item.active {
    background: #2196f3;
    color: white;
    border-color: #1976d2;
}

.teacher-item.active .teacher-name,
.teacher-item.active .teacher-subject {
    color: white;
}

.teacher-avatar {
    position: relative;
    margin-right: 12px;
    flex-shrink: 0;
}

.avatar-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.avatar-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6c757d;
    font-size: 1.2rem;
}

.unread-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc3545;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
}

.teacher-info {
    flex: 1;
    min-width: 0;
}

.teacher-name {
    font-weight: 600;
    color: #495057;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.teacher-subject {
    font-size: 0.85rem;
    color: #6c757d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.teacher-status {
    margin-left: 8px;
    flex-shrink: 0;
}

.teacher-status i {
    font-size: 0.8rem;
}

/* Chat Area */
.chat-area {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #fff;
    width: 100%;
}

.chat-header {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
    background: #f8f9fa;
}

.chat-user-info {
    display: flex;
    align-items: center;
}

.chat-user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: #6c757d;
}

.chat-user-details h6 {
    margin: 0 0 4px 0;
    color: #495057;
    font-weight: 600;
}

.chat-user-status {
    color: #6c757d;
    font-size: 0.85rem;
}

/* Chat Messages */
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
    background: #f8f9fa;
}

/* Message Bubbles */
.message-bubble {
    margin-bottom: 1rem;
    display: flex;
    align-items: flex-end;
}

.message-bubble.sent {
    justify-content: flex-end;
}

.message-bubble.received {
    justify-content: flex-start;
}

.message-content {
    max-width: 70%;
    padding: 0.75rem 1rem;
    border-radius: 18px;
    position: relative;
    word-wrap: break-word;
}

.message-bubble.sent .message-content {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border-bottom-right-radius: 4px;
}

.message-bubble.received .message-content {
    background: white;
    color: #333;
    border-bottom-left-radius: 4px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.message-text {
    margin-bottom: 0.25rem;
    line-height: 1.4;
}

.message-time {
    font-size: 0.75rem;
    opacity: 0.7;
    margin-top: 0.25rem;
}

.message-bubble.sent .message-time {
    text-align: right;
}

.message-bubble.received .message-time {
    text-align: left;
}

/* File Message Styling */
.file-message {
    display: flex;
    align-items: center;
    margin-bottom: 0.25rem;
}

.file-message i {
    font-size: 1.1rem;
    margin-right: 0.5rem;
}

.file-name {
    font-weight: 500;
    word-break: break-all;
}

/* Image Message Styling */
.image-message {
    margin-bottom: 0.25rem;
}

.chat-image {
    max-width: 100%;
    max-height: 300px;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.2s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.chat-image:hover {
    transform: scale(1.02);
}

/* Image Modal */
.image-modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.9);
    backdrop-filter: blur(5px);
}

.image-modal-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90%;
    position: relative;
    top: 50%;
    transform: translateY(-50%);
}

.image-modal img {
    width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}

.image-modal-close {
    position: absolute;
    top: 15px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    z-index: 2001;
}

.image-modal-close:hover,
.image-modal-close:focus {
    color: #bbb;
    text-decoration: none;
}

/* Message Content Width Control */
.message {
    max-width: 100%;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.welcome-message {
    text-align: center;
    padding: 3rem 1rem;
    color: #6c757d;
}

.welcome-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

.welcome-message h5 {
    margin-bottom: 0.5rem;
    color: #495057;
}

/* Chat Input Area */
.chat-input-area {
    padding: 1rem;
    border-top: 1px solid #e9ecef;
    background: #fff;
    width: 100%;
}

.chat-input-area .input-group {
    box-shadow: none;
    width: 100%;
}

.chat-input-area .form-control {
    flex: 1;
    min-width: 0;
    border: 2px solid #e9ecef;
    border-radius: 0 8px 8px 0;
    padding: 12px 15px;
    font-size: 0.95rem;
    min-height: 48px;
    resize: none;
    width: 100%;
}

.chat-input-area .btn {
    padding: 12px 20px;
    font-size: 0.95rem;
    border-radius: 8px;
}

.chat-input-area .btn-outline-secondary {
    border: 2px solid #e9ecef;
    border-right: none;
    border-radius: 8px 0 0 8px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 2rem 1rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

.empty-state p {
    margin: 0;
    font-size: 0.95rem;
}

/* Mobile Navigation Toggle */
#toggleTeachersList {
    padding: 12px 20px;
    font-weight: 500;
    border-radius: 8px;
    border: 2px solid #007bff;
    border-radius: 8px;
    background: transparent;
    color: #007bff;
    transition: all 0.3s ease;
}

#toggleTeachersList:hover {
    background: #007bff;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

/* Mobile Responsive Styles */
@media (max-width: 767px) {
    .chat-container {
        flex-direction: column;
        height: auto;
        min-height: 400px;
    }
    
    .teachers-sidebar {
        width: 100%;
        min-width: 100%;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: 1050;
        transform: translateX(-100%);
        background: #fff;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }
    
    .teachers-sidebar.show {
        transform: translateX(0);
    }
    
    .chat-area {
        min-height: 400px;
    }
    
    .chat-messages {
        min-height: 300px;
    }
    
    .chat-input-area .input-group {
        flex-direction: column;
        width: 100%;
    }
    
    .chat-input-area .btn {
        border-radius: 8px !important;
        margin-top: 8px;
        width: 100%;
    }
    
    .chat-input-area .form-control {
        border-radius: 8px !important;
        margin-bottom: 8px;
        min-height: 44px;
        padding: 10px 12px;
        width: 100%;
        flex: none;
    }
    
    .chat-input-area .btn-outline-secondary {
        border-radius: 8px !important;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        margin-bottom: 8px;
    }
}

@media (max-width: 576px) {
    .chat-container {
        border-radius: 8px;
    }
    
    .chat-sidebar-header {
        padding: 0.75rem;
    }
    
    .teachers-search {
        padding: 0.75rem;
    }
    
    .teachers-list {
        padding: 0.25rem;
    }
    
    .teacher-item {
        padding: 10px;
        margin-bottom: 6px;
    }
    
    .chat-header {
        padding: 0.75rem;
    }
    
    .chat-messages {
        padding: 0.75rem;
    }
    
    .chat-input-area {
        padding: 0.75rem;
    }
    
    .chat-input-area .form-control {
        min-height: 40px;
        padding: 8px 10px;
        font-size: 0.9rem;
    }
    
    .welcome-message {
        padding: 2rem 0.75rem;
    }
    
    .welcome-icon {
        font-size: 2.5rem;
    }
    
    /* Mobile Message Bubbles */
    .message-content {
        max-width: 85%;
        padding: 0.6rem 0.8rem;
    }
    
    .message-bubble {
        margin-bottom: 0.75rem;
    }
    
    .message-time {
        font-size: 0.7rem;
    }
}

/* Form Control Focus States */
.form-control:focus,
.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Button Hover Effects */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Scrollbar Styling */
.teachers-list::-webkit-scrollbar,
.chat-messages::-webkit-scrollbar {
    width: 6px;
}

.teachers-list::-webkit-scrollbar-track,
.chat-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.teachers-list::-webkit-scrollbar-thumb,
.chat-messages::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.teachers-list::-webkit-scrollbar-thumb:hover,
.chat-messages::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* File Preview Responsive */
#filePreview {
    padding: 0.5rem;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

@media (max-width: 576px) {
    #filePreview {
        padding: 0.25rem;
        font-size: 0.85rem;
    }
}

/* Teacher Item Active State */
.teacher-item.active .teacher-status i {
    color: white;
}

/* Close Button for Mobile */
#closeTeachersList {
    background: none;
    border: none;
    font-size: 1.2rem;
    color: #6c757d;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

#closeTeachersList:hover {
    color: #495057;
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-md-none {
        display: block !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Message Content Width Control */
.message-content {
    max-width: 100%;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

/* File Name Truncation */
.file-download-btn .file-name {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: inline-block;
}

@media (max-width: 576px) {
    .file-download-btn .file-name {
        max-width: 150px;
    }
}
</style>
    
    <script>
        // Wait for DOM and ensure jQuery is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Fallback if jQuery isn't available
            if (typeof $ === 'undefined') {
                console.error('jQuery not loaded');
                return;
            }
            
            $(document).ready(function() {
            // Teacher search functionality
            $('#teacherSearch').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('.teacher-item').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Teacher item click handler
            console.log('Setting up click handlers for', $('.teacher-item').length, 'teacher items');
            
            $('.teacher-item').on('click', function() {
                console.log('Teacher item clicked');
                $('.teacher-item').removeClass('active');
                $(this).addClass('active');
                
                var teacherId = $(this).data('teacher-id');
                var userId = $(this).data('user-id');
                var teacherName = $(this).data('teacher-name');
                
                console.log('Teacher data:', {teacherId, userId, teacherName});
                
                // Update chat header
                $('.chat-user-name').text(teacherName);
                $('.chat-user-status').text(`Chatting with ${teacherName}`);
                
                // Load chat messages inline
                loadChatMessages(teacherId, userId, teacherName);
            });

            // Function to load chat messages inline
            function loadChatMessages(teacherId, userId, teacherName) {
                // Show loading spinner
                $('#chatMessages').html('<div class="text-center p-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');
                // Get or create chat room via AJAX
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: {
                        action: 'get_or_create_room',
                        teacher_id: teacherId
                    },
                    success: function(response) {
                        if (response.success && response.room_id) {
                            renderChatUI(response.room_id, teacherId, userId, teacherName);
                        } else {
                            $('#chatMessages').html('<div class="alert alert-danger">Could not open chat room.</div>');
                        }
                    },
                    error: function() {
                        $('#chatMessages').html('<div class="alert alert-danger">Failed to load chat room.</div>');
                    }
                });
            }

            // Render chat UI and load messages
            function renderChatUI(roomId, teacherId, userId, teacherName) {
                // Enable input controls
                $('#messageInput').prop('disabled', false);
                $('#sendMessageBtn').prop('disabled', false);
                $('#uploadFileBtn').prop('disabled', false);
                
                // Clear and load messages
                loadMessages(roomId);
                
                // Handle send message
                $('#sendMessageBtn').off('click').on('click', function(e) {
                    e.preventDefault();
                    var message = $('#messageInput').val().trim();
                    if (!message) return;
                    
                    // Show typing indicator
                    showTypingIndicator();
                    
                    $.ajax({
                        url: 'api/chat_actions.php',
                        type: 'POST',
                        data: {
                            action: 'send_message',
                            room_id: roomId,
                            message: message,
                            message_type: 'text'
                        },
                        success: function(resp) {
                            if (resp.success) {
                                $('#messageInput').val('');
                                loadMessages(roomId, true);
                                hideTypingIndicator();
                            }
                        },
                        error: function() {
                            hideTypingIndicator();
                            showError('Failed to send message');
                        }
                    });
                });
                
                // Handle enter key press
                $('#messageInput').off('keypress').on('keypress', function(e) {
                    if (e.which === 13) {
                        $('#sendMessageBtn').click();
                    }
                });
                
                // Poll for new messages every 10s
                if (window.chatPollInterval) clearInterval(window.chatPollInterval);
                window.chatPollInterval = setInterval(function() {
                    loadMessages(roomId, true);
                }, 10000);
            }

            // Load messages for a room
            function loadMessages(roomId, scrollBottom) {
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: {
                        action: 'get_messages',
                        room_id: roomId
                    },
                    success: function(resp) {
                        if (resp.success && resp.messages) {
                            var html = '';
                            if (resp.messages.length === 0) {
                                html = `
                                    <div class="welcome-message">
                                        <div class="welcome-icon">
                                            <i class="fas fa-comments"></i>
                                        </div>
                                        <h5>No messages yet</h5>
                                        <p>Start the conversation!</p>
                                    </div>
                                `;
                            } else {
                                resp.messages.forEach(function(msg) {
                                    var isMe = msg.sender_id == <?php echo (int)$user_id; ?>;
                                    var messageClass = isMe ? 'sent' : 'received';
                                    var timeStr = new Date(msg.created_at).toLocaleTimeString('en-US', {
                                        hour: '2-digit',
                                        minute: '2-digit'
                                    });
                                    
                                    // Check if message is a file
                                    var isFile = msg.message_type === 'file' || msg.message.includes('.jpeg') || msg.message.includes('.jpg') || msg.message.includes('.png') || msg.message.includes('.pdf') || msg.message.includes('.doc') || msg.message.includes('.txt');
                                    var isImage = msg.message.includes('.jpeg') || msg.message.includes('.jpg') || msg.message.includes('.png') || msg.message.includes('.gif') || msg.message.includes('.webp');
                                    
                                    if (isImage) {
                                        html += `
                                            <div class="message-bubble ${messageClass}">
                                                <div class="message-content">
                                                    <div class="image-message">
                                                        <img src="uploads/chat_files/${msg.message}" alt="Image" class="chat-image" onclick="openImageModal('uploads/chat_files/${msg.message}')">
                                                    </div>
                                                    <div class="message-time">${timeStr}</div>
                                                </div>
                                            </div>
                                        `;
                                    } else if (isFile) {
                                        html += `
                                            <div class="message-bubble ${messageClass}">
                                                <div class="message-content">
                                                    <div class="file-message">
                                                        <i class="fas fa-file me-2"></i>
                                                        <span class="file-name">${msg.message}</span>
                                                    </div>
                                                    <div class="message-time">${timeStr}</div>
                                                </div>
                                            </div>
                                        `;
                                    } else {
                                        html += `
                                            <div class="message-bubble ${messageClass}">
                                                <div class="message-content">
                                                    <div class="message-text">${msg.message}</div>
                                                    <div class="message-time">${timeStr}</div>
                                                </div>
                                            </div>
                                        `;
                                    }
                                });
                            }
                            $('#chatMessages').html(html);
                            if (scrollBottom) {
                                var container = document.getElementById('chatMessages');
                                if (container) container.scrollTop = container.scrollHeight;
                            }
                        }
                    }
                });
            }
            
            // Show typing indicator
            function showTypingIndicator() {
                var typingHtml = `
                    <div class="message-bubble received">
                        <div class="message-content">
                            <div class="typing-indicator">
                                <i class="fas fa-circle"></i>
                                <i class="fas fa-circle"></i>
                                <i class="fas fa-circle"></i>
                            </div>
                        </div>
                    </div>
                `;
                $('#chatMessages').append(typingHtml);
                var container = document.getElementById('chatMessages');
                if (container) container.scrollTop = container.scrollHeight;
            }
            
            // Hide typing indicator
            function hideTypingIndicator() {
                $('.typing-indicator').parent().parent().remove();
            }

            // Auto-refresh unread counts every 30 seconds
            setInterval(function() {
                refreshUnreadCounts();
            }, 30000);
            
            }); // End $(document).ready
            
        }); // End DOMContentLoaded

        // Mobile Navigation Toggle
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleTeachersList');
            const closeBtn = document.getElementById('closeTeachersList');
            const teachersSidebar = document.getElementById('teachersSidebar');
            
            if (toggleBtn && closeBtn && teachersSidebar) {
                toggleBtn.addEventListener('click', function() {
                    teachersSidebar.classList.add('show');
                });
                
                closeBtn.addEventListener('click', function() {
                    teachersSidebar.classList.remove('show');
                });
                
                // Close sidebar when clicking outside
                document.addEventListener('click', function(event) {
                    if (!teachersSidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                        teachersSidebar.classList.remove('show');
                    }
                });
                
                // Close sidebar when selecting a teacher on mobile
                const teacherItems = document.querySelectorAll('.teacher-item');
                teacherItems.forEach(function(item) {
                    item.addEventListener('click', function() {
                        if (window.innerWidth < 768) {
                            teachersSidebar.classList.remove('show');
                        }
                    });
                });
            }
        });

        // Global functions that can be called from anywhere
        function refreshUnreadCounts() {
            if (typeof $ !== 'undefined') {
                $.ajax({
                    url: 'api/chat_actions.php',
                    type: 'POST',
                    data: { 
                        action: 'get_unread_counts'
                    },
                    success: function(response) {
                        if (response.success && response.unread_counts) {
                            response.unread_counts.forEach(function(item) {
                                const teacherItem = $(`.teacher-item[data-user-id="${item.user_id}"]`);
                                const badge = teacherItem.find('.unread-badge');
                                
                                if (item.unread_count > 0) {
                                    if (badge.length === 0) {
                                        teacherItem.find('.teacher-avatar').append(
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
        }

        // Show success message
        function showSuccess(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: message,
                    timer: 3000,
                    showConfirmButton: false
                });
            } else {
                alert('Success: ' + message);
            }
        }

        // Show error message
        function showError(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: message
                });
            } else {
                alert('Error: ' + message);
            }
        }
        
        // Fallback vanilla JavaScript for teacher selection
        document.querySelectorAll('.teacher-item').forEach(function(item) {
            item.addEventListener('click', function() {
                console.log('Vanilla JS: Teacher item clicked');
                
                // Remove active class from all items
                document.querySelectorAll('.teacher-item').forEach(function(el) {
                    el.classList.remove('active');
                });
                
                // Add active class to clicked item
                this.classList.add('active');
                
                // Get teacher data
                var teacherId = this.getAttribute('data-teacher-id');
                var userId = this.getAttribute('data-user-id');
                var teacherName = this.getAttribute('data-teacher-name');
                
                console.log('Vanilla JS Teacher data:', {teacherId, userId, teacherName});
                
                // Update chat header
                var chatUserName = document.querySelector('.chat-user-name');
                var chatUserStatus = document.querySelector('.chat-user-status');
                
                if (chatUserName) chatUserName.textContent = teacherName;
                if (chatUserStatus) chatUserStatus.textContent = 'Chatting with ' + teacherName;
                
                // Enable input controls
                var messageInput = document.getElementById('messageInput');
                var sendBtn = document.getElementById('sendMessageBtn');
                var uploadBtn = document.getElementById('uploadFileBtn');
                
                if (messageInput) messageInput.disabled = false;
                if (sendBtn) sendBtn.disabled = false;
                if (uploadBtn) uploadBtn.disabled = false;
                
                // Show basic message in chat area
                var chatMessages = document.getElementById('chatMessages');
                if (chatMessages) {
                    chatMessages.innerHTML = '<div class="welcome-message"><div class="welcome-icon"><i class="fas fa-comments"></i></div><h5>Chat with ' + teacherName + '</h5><p>Start typing to send a message...</p></div>';
                }
                
                // Store current chat info globally for message sending
                window.currentChat = {
                    teacherId: teacherId,
                    userId: userId,
                    teacherName: teacherName,
                    roomId: null
                };
                
                // Get or create chat room
                getChatRoom(teacherId);
            });
        });
        
        // Global variables for current chat
        window.currentChat = null;
        
        // Function to get or create chat room
        function getChatRoom(teacherId) {
            fetch('api/chat_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_or_create_room&teacher_id=' + teacherId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.room_id) {
                    window.currentChat.roomId = data.room_id;
                    console.log('Chat room ready:', data.room_id);
                    loadChatMessages(data.room_id);
                } else {
                    console.error('Failed to create chat room');
                    showError('Could not create chat room');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Failed to connect to chat');
            });
        }
        
        // Function to load chat messages
        function loadChatMessages(roomId) {
            fetch('api/chat_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_messages&room_id=' + roomId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.messages) {
                    displayMessages(data.messages);
                }
            })
            .catch(error => {
                console.error('Error loading messages:', error);
            });
        }
        
        // Function to display messages
        function displayMessages(messages) {
            var chatMessages = document.getElementById('chatMessages');
            if (!chatMessages) return;
            
            if (messages.length === 0) {
                chatMessages.innerHTML = '<div class="welcome-message"><div class="welcome-icon"><i class="fas fa-comments"></i></div><h5>No messages yet</h5><p>Start the conversation!</p></div>';
                return;
            }
            
            var html = '';
            messages.forEach(function(msg) {
                var isMe = msg.sender_id == <?php echo (int)$user_id; ?>;
                var messageClass = isMe ? 'sent' : 'received';
                var timeStr = new Date(msg.created_at).toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                // Check if message is a file
                var isFile = msg.message_type === 'file' || msg.message.includes('.jpeg') || msg.message.includes('.jpg') || msg.message.includes('.png') || msg.message.includes('.pdf') || msg.message.includes('.doc') || msg.message.includes('.txt');
                var isImage = msg.message.includes('.jpeg') || msg.message.includes('.jpg') || msg.message.includes('.png') || msg.message.includes('.gif') || msg.message.includes('.webp');
                
                if (isImage) {
                    html += `
                        <div class="message-bubble ${messageClass}">
                            <div class="message-content">
                                <div class="image-message">
                                    <img src="uploads/chat_files/${msg.message}" alt="Image" class="chat-image" onclick="openImageModal('uploads/chat_files/${msg.message}')">
                                </div>
                                <div class="message-time">${timeStr}</div>
                            </div>
                        </div>
                    `;
                } else if (isFile) {
                    html += `
                        <div class="message-bubble ${messageClass}">
                            <div class="message-content">
                                <div class="file-message">
                                    <i class="fas fa-file me-2"></i>
                                    <span class="file-name">${msg.message}</span>
                                </div>
                                <div class="message-time">${timeStr}</div>
                            </div>
                        </div>
                    `;
                } else {
                    html += `
                        <div class="message-bubble ${messageClass}">
                            <div class="message-content">
                                <div class="message-text">${msg.message}</div>
                                <div class="message-time">${timeStr}</div>
                            </div>
                        </div>
                    `;
                }
            });
            
            chatMessages.innerHTML = html;
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        // Send message function
        function sendMessage() {
            if (!window.currentChat || !window.currentChat.roomId) {
                showError('No chat room selected');
                return;
            }
            
            var messageInput = document.getElementById('messageInput');
            var message = messageInput.value.trim();
            
            if (!message) {
                return;
            }
            
            // Disable input while sending
            messageInput.disabled = true;
            document.getElementById('sendMessageBtn').disabled = true;
            
            fetch('api/chat_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=send_message&room_id=' + window.currentChat.roomId + '&message=' + encodeURIComponent(message) + '&message_type=text'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadChatMessages(window.currentChat.roomId);
                    showSuccess('Message sent!');
                } else {
                    showError('Failed to send message');
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                showError('Failed to send message');
            })
            .finally(() => {
                // Re-enable input
                messageInput.disabled = false;
                document.getElementById('sendMessageBtn').disabled = false;
                messageInput.focus();
            });
        }
        
        // Add event listeners for message sending
        document.addEventListener('DOMContentLoaded', function() {
            // Send button click
            var sendBtn = document.getElementById('sendMessageBtn');
            if (sendBtn) {
                sendBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    sendMessage();
                });
            }
            
            // Enter key press
            var messageInput = document.getElementById('messageInput');
            if (messageInput) {
                messageInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendMessage();
                    }
                });
            }
            
            // File upload button click
            var uploadBtn = document.getElementById('uploadFileBtn');
            var fileInput = document.getElementById('fileInput');
            if (uploadBtn && fileInput) {
                uploadBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (window.currentChat && window.currentChat.roomId) {
                        fileInput.click();
                    } else {
                        showError('Please select a teacher first');
                    }
                });
                
                // File selection handler
                fileInput.addEventListener('change', function(e) {
                    var file = e.target.files[0];
                    if (file) {
                        showFilePreview(file);
                    }
                });
            }
        });
        
        // Function to show file preview
        function showFilePreview(file) {
            var filePreview = document.getElementById('filePreview');
            if (!filePreview) return;
            
            // Check file size (limit to 10MB)
            if (file.size > 10 * 1024 * 1024) {
                showError('File size must be less than 10MB');
                return;
            }
            
            // Check file type
            var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 
                              'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                              'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                              'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                              'text/plain', 'application/zip', 'application/x-rar-compressed'];
            
            if (!allowedTypes.includes(file.type)) {
                showError('File type not supported. Please select an image, PDF, Office document, text file, or archive.');
                return;
            }
            
            // Show file preview
            var fileIcon = getFileIcon(file.type);
            var fileSize = formatFileSize(file.size);
            
            filePreview.innerHTML = `
                <div class="file-preview-item">
                    <div class="d-flex align-items-center">
                        <div class="file-icon me-2">
                            <i class="fas ${fileIcon}"></i>
                        </div>
                        <div class="file-info flex-grow-1">
                            <div class="file-name">${file.name}</div>
                            <div class="file-size text-muted">${fileSize}</div>
                        </div>
                        <div class="file-actions">
                            <button class="btn btn-sm btn-success me-1" onclick="sendFile()">
                                <i class="fas fa-paper-plane"></i> Send
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="cancelFile()">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </div>
                </div>
            `;
            filePreview.style.display = 'block';
        }
        
        // Function to get file icon based on file type
        function getFileIcon(fileType) {
            var iconMap = {
                'image/jpeg': 'fa-file-image',
                'image/png': 'fa-file-image',
                'image/gif': 'fa-file-image',
                'application/pdf': 'fa-file-pdf',
                'application/msword': 'fa-file-word',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'fa-file-word',
                'application/vnd.ms-excel': 'fa-file-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'fa-file-excel',
                'application/vnd.ms-powerpoint': 'fa-file-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation': 'fa-file-powerpoint',
                'text/plain': 'fa-file-alt',
                'application/zip': 'fa-file-archive',
                'application/x-rar-compressed': 'fa-file-archive'
            };
            return iconMap[fileType] || 'fa-file';
        }
        
        // Function to format file size
        function formatFileSize(bytes) {
            if (bytes >= 1073741824) {
                return (bytes / 1073741824).toFixed(2) + ' GB';
            } else if (bytes >= 1048576) {
                return (bytes / 1048576).toFixed(2) + ' MB';
            } else if (bytes >= 1024) {
                return Math.round(bytes / 1024) + ' KB';
            } else if (bytes > 1) {
                return bytes + ' bytes';
            } else if (bytes == 1) {
                return '1 byte';
            } else {
                return '0 bytes';
            }
        }
        
        // Function to send file
        function sendFile() {
            if (!window.currentChat || !window.currentChat.roomId) {
                showError('No chat room selected');
                return;
            }
            
            var fileInput = document.getElementById('fileInput');
            var file = fileInput.files[0];
            
            if (!file) {
                showError('No file selected');
                return;
            }
            
            // Create FormData for file upload
            var formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('room_id', window.currentChat.roomId);
            formData.append('message_type', 'file');
            formData.append('file', file);
            formData.append('message', file.name); // Use filename as message text
            
            // Show uploading state
            var filePreview = document.getElementById('filePreview');
            filePreview.innerHTML = `
                <div class="file-preview-item">
                    <div class="d-flex align-items-center">
                        <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                        <div>Uploading ${file.name}...</div>
                    </div>
                </div>
            `;
            
            // Send file
            fetch('api/chat_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    fileInput.value = ''; // Clear file input
                    filePreview.style.display = 'none';
                    filePreview.innerHTML = '';
                    loadChatMessages(window.currentChat.roomId);
                    showSuccess('File sent successfully!');
                } else {
                    showError(data.message || 'Failed to send file');
                }
            })
            .catch(error => {
                console.error('Error sending file:', error);
                showError('Failed to send file');
            });
        }
        
        // Function to cancel file selection
        function cancelFile() {
            var fileInput = document.getElementById('fileInput');
            var filePreview = document.getElementById('filePreview');
            
            fileInput.value = '';
            filePreview.style.display = 'none';
            filePreview.innerHTML = '';
        }
    </script>