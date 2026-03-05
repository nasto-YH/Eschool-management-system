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

// Get unread messages count
$unread_messages = 0;
if ($teacher) {
    $stmt = $pdo->prepare('SELECT COUNT(cm.id) as cnt FROM chat_room_participants crp JOIN chat_rooms cr ON crp.room_id = cr.id JOIN chat_messages cm ON cm.room_id = cr.id WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ?');
    $stmt->execute([$user_id, $user_id]);
    $unread_messages = $stmt->fetchColumn();
}

$page_title = 'Chat with Students';
$active_page = 'parent_chat';

// Get chat_user parameter for auto-selection
$selected_chat_user = isset($_GET['chat_user']) ? (int)$_GET['chat_user'] : null;
$selected_chat_name = isset($_GET['chat_name']) ? $_GET['chat_name'] : '';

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

require_once 'includes/header.php';
?>

<script>
    window.teacherUserId = <?php echo $teacher_user_id; ?>;
</script>

<!-- Chat Interface -->
<div class="content-card">
    <div class="card-header-modern">
            <div class="header-content">
            <div class="header-left">
                <i class="fas fa-comments"></i>
                <h3>Chat with Students</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-secondary">
                    <?php echo count($students); ?> students
                                </span>
                        </div>
                                </div>
                                    </div>
    <div class="card-body-modern">
        <!-- Mobile Navigation Toggle -->
        <div class="d-md-none mb-3">
            <button class="btn btn-outline-primary w-100" id="toggleStudentsList" type="button">
                <i class="fas fa-users me-2"></i>Show Students List
            </button>
        </div>
        
        <div class="chat-container">
            <!-- Students List -->
            <div class="students-sidebar" id="studentsSidebar">
                <div class="chat-sidebar-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Students</h5>
                        <button class="btn-close d-md-none" id="closeStudentsList" type="button" aria-label="Close"></button>
                    </div>
                </div>
                <div class="students-search">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" class="form-control" id="studentSearch" placeholder="Search students...">
                    </div>
                </div>
                <div class="students-list">
                    <?php if (empty($students)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <p>No students assigned to your classes.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <div class="student-item" data-user-id="<?php echo $student['user_id']; ?>" data-student-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>">
                                <div class="student-avatar">
                                    <?php if ($student['profile_picture']): ?>
                                        <img src="<?php echo htmlspecialchars($student['profile_picture']); ?>" alt="Profile" class="avatar-img">
                                    <?php else: ?>
                                        <div class="avatar-placeholder">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($student['unread_count'] > 0): ?>
                                        <span class="unread-badge"><?php echo $student['unread_count']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="student-info">
                                    <div class="student-name"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                    <div class="student-class"><?php echo htmlspecialchars($student['class_name']); ?></div>
                                </div>
                                <div class="student-status">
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
                            <h6 class="chat-user-name">Select a student to start chatting</h6>
                            <small class="chat-user-status">Click on a student from the list</small>
                        </div>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <div class="welcome-message">
                        <div class="welcome-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h5>Welcome to Chat</h5>
                        <p>Select a student from the list to start a conversation.</p>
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

<!-- Chat Window Modal -->
<div class="modal fade" id="chatWindowModal" tabindex="-1" aria-labelledby="chatWindowModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="chatWindowModalLabel">
                    <i class="fas fa-comments me-2"></i>Chat Window
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modalChatMessages" class="chat-messages-modal">
                    <!-- Messages will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <div class="input-group">
                    <input type="text" class="form-control" id="modalMessageInput" placeholder="Type your message...">
                    <button class="btn btn-primary" id="modalSendMessageBtn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Parent Chat Page Responsive Styles */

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

/* Students Sidebar */
.students-sidebar {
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

/* Students Search */
.students-search {
    padding: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.students-search .input-group {
    box-shadow: none;
}

.students-search .form-control {
    border: 2px solid #e9ecef;
    border-radius: 8px 0 0 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
}

.students-search .input-group-text {
    border: 2px solid #e9ecef;
    border-left: none;
    background: #fff;
    color: #6c757d;
}

/* Students List */
.students-list {
    flex: 1;
    overflow-y: auto;
    padding: 0.5rem;
}

.student-item {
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

.student-item:hover {
    background: #e3f2fd;
    border-color: #2196f3;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(33, 150, 243, 0.15);
}

.student-item.active {
    background: #2196f3;
    color: white;
    border-color: #1976d2;
}

.student-item.active .student-name,
.student-item.active .student-class {
    color: white;
}

.student-avatar {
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

.student-info {
    flex: 1;
    min-width: 0;
}

.student-name {
    font-weight: 600;
    color: #495057;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.student-class {
    font-size: 0.85rem;
    color: #6c757d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.student-status {
    margin-left: 8px;
    flex-shrink: 0;
}

.student-status i {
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

/* Message Content Width Control */
.message {
    max-width: 100%;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.message-content {
    max-width: 100%;
    word-wrap: break-word;
    overflow-wrap: break-word;
    overflow: hidden;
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
#toggleStudentsList {
    padding: 12px 20px;
    font-weight: 500;
    border-radius: 8px;
    border: 2px solid #007bff;
    background: transparent;
    color: #007bff;
    transition: all 0.3s ease;
}

#toggleStudentsList:hover {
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
    
    .students-sidebar {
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
    
    .students-sidebar.show {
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
        margin-bottom: 8px;
    }
    
    .modal-dialog {
        margin: 0.5rem;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .modal-footer {
        padding: 1rem;
    }
    
    .modal-footer .input-group {
        flex-direction: column;
        width: 100%;
    }
    
    .modal-footer .form-control {
        border-radius: 8px !important;
        margin-bottom: 8px;
        min-height: 44px;
        padding: 10px 12px;
        width: 100%;
        flex: none;
    }
    
    .modal-footer .btn {
        border-radius: 8px !important;
        width: 100%;
    }
}

@media (max-width: 576px) {
    .chat-container {
        border-radius: 8px;
    }
    
    .chat-sidebar-header {
        padding: 0.75rem;
    }
    
    .students-search {
        padding: 0.75rem;
    }
    
    .students-list {
        padding: 0.25rem;
    }
    
    .student-item {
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
    
    .modal-dialog {
        margin: 0.25rem;
    }
    
    .modal-body {
        padding: 0.75rem;
    }
    
    .modal-footer {
        padding: 0.75rem;
    }
    
    .modal-footer .form-control {
        min-height: 40px;
        padding: 8px 10px;
        font-size: 0.9rem;
    }
}

/* Modal Responsive */
.modal-dialog-centered {
    display: flex;
    align-items: center;
    min-height: calc(100% - 1rem);
}

@media (min-width: 576px) {
    .modal-dialog-centered {
        min-height: calc(100% - 3.5rem);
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
.students-list::-webkit-scrollbar,
.chat-messages::-webkit-scrollbar {
    width: 6px;
}

.students-list::-webkit-scrollbar-track,
.chat-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.students-list::-webkit-scrollbar-thumb,
.chat-messages::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.students-list::-webkit-scrollbar-thumb:hover,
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

/* Student Item Active State */
.student-item.active .student-status i {
    color: white;
}

/* Close Button for Mobile */
#closeStudentsList {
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

#closeStudentsList:hover {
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

/* File Download Button Width Fix */
.file-download-btn {
    max-width: 100%;
    width: fit-content;
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
    text-overflow: ellipsis;
    overflow: hidden;
}

.file-download-btn i {
    flex-shrink: 0;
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
// Mobile Navigation Toggle
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('toggleStudentsList');
    const closeBtn = document.getElementById('closeStudentsList');
    const studentsSidebar = document.getElementById('studentsSidebar');
    
    if (toggleBtn && closeBtn && studentsSidebar) {
        toggleBtn.addEventListener('click', function() {
            studentsSidebar.classList.add('show');
        });
        
        closeBtn.addEventListener('click', function() {
            studentsSidebar.classList.remove('show');
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', function(event) {
            if (!studentsSidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                studentsSidebar.classList.remove('show');
            }
        });
        
        // Close sidebar when selecting a student on mobile
        const studentItems = document.querySelectorAll('.student-item');
        studentItems.forEach(function(item) {
            item.addEventListener('click', function() {
                if (window.innerWidth < 768) {
                    studentsSidebar.classList.remove('show');
                }
            });
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
