<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user has teacher role
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'teacher'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

// Allow both teachers and students to access chat window
if (!$user_role) {
    // Check if user is a student
    $stmt = $pdo->prepare("
        SELECT ur.name as role_name 
        FROM user_roles ur 
        JOIN user_role_assignments ura ON ur.id = ura.role_id 
        WHERE ura.user_id = ? AND ur.name = 'student'
    ");
    $stmt->execute([$user_id]);
    $student_role = $stmt->fetch();
    
    if (!$student_role) {
        header('Location: ../index.php');
        exit();
    }
}

// Get parameters
$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$student_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$student_name = isset($_GET['student_name']) ? $_GET['student_name'] : '';
$teacher_id = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : 0;
$teacher_user_id = isset($_GET['teacher_user_id']) ? (int)$_GET['teacher_user_id'] : 0;
$teacher_name = isset($_GET['teacher_name']) ? $_GET['teacher_name'] : '';

// Determine if current user is teacher or student based on their actual role
$is_teacher = false;
$is_current_user_teacher = false;

// Check if current user is a teacher
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

if ($teacher) {
    $is_current_user_teacher = true;
    $is_teacher = true; // Current user is a teacher, so use teacher API
} else {
    // Current user is a student, so use student API
    $is_teacher = false;
}

// Validate parameters
if (!$student_id || !$student_user_id) {
    die('Invalid student parameters');
}

// Get current user and other user info
$current_user = null;
$other_user = null;

if ($is_teacher) {
    // Current user is a teacher
    $current_user = $teacher;
    
    // Get student info for display
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
               c.name as class_name
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        JOIN classes c ON s.class_id = c.id
        WHERE s.id = ? AND s.user_id = ?
    ");
    $stmt->execute([$student_id, $student_user_id]);
    $other_user = $stmt->fetch();
} else {
    // Current user is a student
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
               c.name as class_name
        FROM students s 
        JOIN users u ON s.user_id = u.id 
        JOIN classes c ON s.class_id = c.id
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch();
    
    // Get teacher info for display
    $stmt = $pdo->prepare("
        SELECT t.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
               'Teacher' as class_name
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.id = ? AND t.user_id = ?
    ");
    $stmt->execute([$teacher_id, $teacher_user_id]);
    $other_user = $stmt->fetch();
}

if (!$current_user || !$other_user) {
    die('User not found');
}

// Get or create chat room
$current_user_id = $current_user['user_id'];
$other_user_id = $other_user['user_id'];

// Debug: Print user IDs
echo "<!-- Debug: current_user_id = $current_user_id, other_user_id = $other_user_id -->";
echo "<!-- Debug: user_id = $user_id, student_user_id = $student_user_id, teacher_user_id = $teacher_user_id -->";

$stmt = $pdo->prepare("
    SELECT cr.id, cr.room_name 
    FROM chat_rooms cr
    JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
    JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
    WHERE cr.room_type = 'student_teacher' 
    AND crp1.user_id = ? AND crp2.user_id = ?
    LIMIT 1
");
$stmt->execute([$current_user_id, $other_user_id]);
$chat_room = $stmt->fetch();

if (!$chat_room) {
    // Create new chat room
    $room_name = "Chat between " . $current_user['first_name'] . " and " . $other_user['first_name'];
    $stmt = $pdo->prepare("INSERT INTO chat_rooms (room_name, room_type) VALUES (?, 'student_teacher')");
    $stmt->execute([$room_name]);
    $room_id = $pdo->lastInsertId();
    
    // Add participants
    $stmt = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?)");
    $stmt->execute([$room_id, $current_user_id]);
    $stmt->execute([$room_id, $other_user_id]);
    
    $chat_room = ['id' => $room_id, 'room_name' => $room_name];
}

$room_id = $chat_room['id'];
echo "<!-- Debug: room_id = $room_id, room_name = " . $chat_room['room_name'] . " -->";

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'send_message') {
        $message = trim($_POST['message']);
        $message_type = $_POST['message_type'] ?? 'text';
        $file_url = null;
        
        // Handle file upload
        if ($message_type === 'file' && isset($_FILES['file'])) {
            $file = $_FILES['file'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
            
            if (in_array($file['type'], $allowed_types) && $file['size'] < 5 * 1024 * 1024) { // 5MB limit
                $upload_dir = '../uploads/chat_files/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $file_name = 'chat_' . time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    $file_url = 'uploads/chat_files/' . $file_name;
                }
            }
        }
        
        if (!empty($message) || $file_url) {
            $stmt = $pdo->prepare("
                INSERT INTO chat_messages (room_id, sender_id, message, message_type, file_url) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$room_id, $user_id, $message, $message_type, $file_url]);
            
                    // Mark messages as read for the sender
        $stmt = $pdo->prepare("
            UPDATE chat_messages 
            SET is_read = 1 
            WHERE room_id = ? AND sender_id != ? AND is_read = 0
        ");
        $stmt->execute([$room_id, $current_user_id]);
            
            echo json_encode(['success' => true, 'message_id' => $pdo->lastInsertId()]);
            exit();
        }
    }
    
    if ($_POST['action'] === 'mark_read') {
        $stmt = $pdo->prepare("
            UPDATE chat_messages 
            SET is_read = 1 
            WHERE room_id = ? AND sender_id != ? AND is_read = 0
        ");
        $stmt->execute([$room_id, $current_user_id]);
        echo json_encode(['success' => true]);
        exit();
    }
}

// Get messages
$stmt = $pdo->prepare("
    SELECT cm.*, u.first_name, u.last_name, u.profile_picture
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.room_id = ?
    ORDER BY cm.created_at ASC
");
$stmt->execute([$room_id]);
$messages = $stmt->fetchAll();
echo "<!-- Debug: Found " . count($messages) . " messages for room_id = $room_id -->";

$page_title = $is_teacher ? 'Chat with ' . $other_user['first_name'] : 'Chat with ' . $other_user['first_name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Scratch E-School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .chat-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .chat-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 1rem;
            border-radius: 0.5rem 0.5rem 0 0;
        }
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background-color: #f8f9fa;
        }
        .chat-input {
            background-color: white;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            border-radius: 0 0 0.5rem 0.5rem;
        }
        .message {
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
        }
        .message.sent {
            justify-content: flex-end;
        }
        .message.received {
            justify-content: flex-start;
        }
        .message-content {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 1rem;
            position: relative;
        }
        .message.sent .message-content {
            background-color: #28a745;
            color: white;
            border-bottom-right-radius: 0.25rem;
        }
        .message.received .message-content {
            background-color: white;
            color: #333;
            border: 1px solid #dee2e6;
            border-bottom-left-radius: 0.25rem;
        }
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        .message.sent .message-time {
            text-align: right;
        }
        .message.received .message-time {
            text-align: left;
        }
        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            margin: 0 0.5rem;
            flex-shrink: 0;
        }
        .file-message {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            margin-top: 0.5rem;
        }
        .file-icon {
            font-size: 1.5rem;
            margin-right: 0.5rem;
        }
        .file-info {
            flex: 1;
        }
        .file-name {
            font-weight: bold;
            margin-bottom: 0.25rem;
        }
        .file-size {
            font-size: 0.875rem;
            opacity: 0.7;
        }
        .typing-indicator {
            display: none;
            padding: 0.5rem 1rem;
            color: #6c757d;
            font-style: italic;
        }
        .emoji-picker {
            position: absolute;
            bottom: 100%;
            right: 0;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 0.5rem;
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }
        .emoji-item {
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 0.25rem;
        }
        .emoji-item:hover {
            background-color: #f8f9fa;
        }
        .message-status {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        .unread-indicator {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 8px;
            height: 8px;
            display: inline-block;
            margin-left: 0.5rem;
        }
        .scroll-to-bottom {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 40px;
            height: 40px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1000;
        }
        .scroll-to-bottom:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <!-- Chat Header -->
        <div class="chat-header">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <?php if ($other_user['profile_picture']): ?>
                        <img src="<?php echo htmlspecialchars($other_user['profile_picture']); ?>" class="rounded-circle me-3" width="40" height="40" alt="Profile">
                    <?php else: ?>
                        <div class="rounded-circle bg-white d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                            <i class="fas fa-user text-primary"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h5 class="mb-0"><?php echo htmlspecialchars($other_user['first_name'] . ' ' . $other_user['last_name']); ?></h5>
                        <small class="opacity-75"><?php echo $is_teacher ? 'Teacher' : htmlspecialchars($other_user['class_name'] ?? 'Student'); ?></small>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <button class="btn btn-outline-light btn-sm" onclick="window.close()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Chat Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php if (empty($messages)): ?>
                <div class="text-center text-muted mt-5">
                    <i class="fas fa-comments fa-3x mb-3"></i>
                    <h5>No messages yet</h5>
                    <p>Start the conversation by sending a message!</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message <?php echo $message['sender_id'] == $user_id ? 'sent' : 'received'; ?>" data-message-id="<?php echo $message['id']; ?>">
                        <?php if ($message['sender_id'] != $current_user_id): ?>
                            <div class="message-avatar">
                                <?php if ($message['profile_picture']): ?>
                                    <img src="<?php echo htmlspecialchars($message['profile_picture']); ?>" class="rounded-circle" width="35" height="35" alt="Profile">
                                <?php else: ?>
                                    <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="message-content">
                            <?php if ($message['message_type'] === 'text'): ?>
                                <div class="message-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                            <?php elseif ($message['message_type'] === 'file'): ?>
                                <div class="file-message">
                                    <div class="file-icon">
                                        <i class="fas fa-file"></i>
                                    </div>
                                    <div class="file-info">
                                        <div class="file-name">
                                            <a href="<?php echo htmlspecialchars($message['file_url']); ?>" target="_blank" class="text-decoration-none">
                                                <?php echo basename($message['file_url']); ?>
                                            </a>
                                        </div>
                                        <div class="file-size">
                                            <?php 
                                            $file_path = '../' . $message['file_url'];
                                            if (file_exists($file_path)) {
                                                echo number_format(filesize($file_path) / 1024, 1) . ' KB';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($message['message']): ?>
                                    <div class="message-text mt-2"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <div class="message-time">
                                <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                                <?php if ($message['sender_id'] == $current_user_id): ?>
                                    <span class="message-status">
                                        <i class="fas fa-check-double <?php echo $message['is_read'] ? 'text-info' : 'text-muted'; ?>"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($message['sender_id'] == $current_user_id): ?>
                            <div class="message-avatar">
                                <?php if ($current_user['profile_picture']): ?>
                                    <img src="<?php echo htmlspecialchars($current_user['profile_picture']); ?>" class="rounded-circle" width="35" height="35" alt="Profile">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Typing Indicator -->
        <div class="typing-indicator" id="typingIndicator">
            <i class="fas fa-circle fa-pulse me-2"></i>
            <?php echo htmlspecialchars($other_user['first_name']); ?> is typing...
        </div>

        <!-- Chat Input -->
        <div class="chat-input">
            <form id="messageForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="message_type" id="messageType" value="text">
                
                <div class="d-flex align-items-end">
                    <div class="flex-grow-1 me-2 position-relative">
                        <textarea class="form-control" id="messageInput" name="message" rows="1" placeholder="Type your message..." style="resize: none;"></textarea>
                        
                        <!-- Emoji Picker -->
                        <div class="emoji-picker" id="emojiPicker">
                            <div class="d-flex flex-wrap">
                                <span class="emoji-item" onclick="insertEmoji('😊')">😊</span>
                                <span class="emoji-item" onclick="insertEmoji('😂')">😂</span>
                                <span class="emoji-item" onclick="insertEmoji('❤️')">❤️</span>
                                <span class="emoji-item" onclick="insertEmoji('👍')">👍</span>
                                <span class="emoji-item" onclick="insertEmoji('👎')">👎</span>
                                <span class="emoji-item" onclick="insertEmoji('🎉')">🎉</span>
                                <span class="emoji-item" onclick="insertEmoji('🔥')">🔥</span>
                                <span class="emoji-item" onclick="insertEmoji('💯')">💯</span>
                                <span class="emoji-item" onclick="insertEmoji('😎')">😎</span>
                                <span class="emoji-item" onclick="insertEmoji('🤔')">🤔</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex flex-column">
                        <button type="button" class="btn btn-outline-secondary btn-sm mb-1" onclick="toggleEmojiPicker()">
                            <i class="fas fa-smile"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm mb-1" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
                
                <input type="file" id="fileInput" name="file" style="display: none;" accept="image/*,.pdf,.txt">
            </form>
        </div>
    </div>

    <!-- Scroll to Bottom Button -->
    <button class="scroll-to-bottom" id="scrollToBottom" onclick="scrollToBottom()">
        <i class="fas fa-chevron-down"></i>
    </button>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        let lastMessageId = <?php echo empty($messages) ? 0 : max(array_column($messages, 'id')); ?>;
        let isTyping = false;
        let typingTimer = null;
        let currentUserId = <?php echo $current_user_id; ?>;
        
        // Debug: Log initial values
        console.log('Initial lastMessageId:', lastMessageId);
        console.log('Initial currentUserId:', currentUserId);
        console.log('Initial messages count:', <?php echo count($messages); ?>);

        $(document).ready(function() {
            scrollToBottom();
            
            // Load messages after a short delay to ensure page is fully loaded
            setTimeout(function() {
                loadNewMessages();
            }, 500);
            
            // Auto-resize textarea
            $('#messageInput').on('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // Handle form submission
            $('#messageForm').on('submit', function(e) {
                e.preventDefault();
                sendMessage();
            });

            // Handle file input change
            $('#fileInput').on('change', function() {
                if (this.files.length > 0) {
                    $('#messageType').val('file');
                    const fileName = this.files[0].name;
                    $('#messageInput').val('Sending file: ' + fileName);
                }
            });

            // Handle typing events
            $('#messageInput').on('input', function() {
                if (!isTyping) {
                    isTyping = true;
                    // Simulate typing indicator (in real app, this would be sent to server)
                }
                
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function() {
                    isTyping = false;
                }, 1000);
            });

            // Mark all messages as read when chat is opened
            markAllMessagesAsRead();
            
            // Update read status for existing sent messages
            setTimeout(function() {
                $('.message.sent').each(function() {
                    const messageId = $(this).data('message-id');
                    updateMessageReadStatus(messageId);
                });
            }, 1000);
            
            // Auto-refresh messages every 3 seconds
            setInterval(function() {
                loadNewMessages();
            }, 3000);
            
            // Check read status for sent messages every 5 seconds
            setInterval(function() {
                checkSentMessagesReadStatus();
            }, 5000);

            // Show/hide scroll to bottom button
            $('#chatMessages').on('scroll', function() {
                const scrollTop = $(this).scrollTop();
                const scrollHeight = $(this)[0].scrollHeight;
                const clientHeight = $(this).height();
                
                if (scrollHeight - scrollTop - clientHeight > 100) {
                    $('#scrollToBottom').show();
                } else {
                    $('#scrollToBottom').hide();
                }
            });
        });

        function sendMessage() {
            const message = $('#messageInput').val().trim();
            const messageType = $('#messageType').val();
            const fileInput = $('#fileInput')[0];

            if (!message && messageType === 'text') {
                return;
            }

            if (messageType === 'file' && fileInput.files.length === 0) {
                showError('Please select a file to send');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('room_id', <?php echo $room_id; ?>);
            formData.append('message', message);
            formData.append('message_type', messageType);
            
            if (messageType === 'file' && fileInput.files.length > 0) {
                formData.append('file', fileInput.files[0]);
            }
            
            $.ajax({
                url: '<?php echo $is_teacher ? "api/chat_actions.php" : "/Scratch_Eschoo/student/api/chat_actions.php"; ?>',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#messageInput').val('');
                        $('#messageType').val('text');
                        $('#fileInput').val('');
                        $('#messageInput').css('height', 'auto');
                        
                        // Add message to chat immediately
                        addMessageToChat(response.message);
                        scrollToBottom();
                        
                        // Update read status after a short delay
                        setTimeout(function() {
                            updateMessageReadStatus(response.message.id);
                        }, 1000);
                    } else {
                        showError(response.error || 'Failed to send message');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    console.error('Response:', xhr.responseText);
                    showError('Failed to send message: ' + error);
                }
            });
        }

        function markAllMessagesAsRead() {
            $.ajax({
                url: '<?php echo $is_teacher ? "api/chat_actions.php" : "/Scratch_Eschoo/student/api/chat_actions.php"; ?>',
                type: 'POST',
                data: { 
                    action: 'mark_read',
                    room_id: <?php echo $room_id; ?>
                },
                success: function(response) {
                    if (response.success) {
                        console.log('All messages marked as read');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to mark messages as read:', status, error);
                }
            });
        }

        function updateMessageReadStatus(messageId) {
            // Update the visual status of a specific message
            const messageElement = $(`[data-message-id="${messageId}"]`);
            const statusIcon = messageElement.find('.message-status i');
            if (statusIcon.length > 0) {
                statusIcon.removeClass('text-muted').addClass('text-info');
            }
        }

        function checkSentMessagesReadStatus() {
            // Get all sent messages that are not marked as read
            const unreadSentMessages = $('.message.sent .message-status i.text-muted');
            if (unreadSentMessages.length > 0) {
                // Get message IDs
                const messageIds = [];
                unreadSentMessages.each(function() {
                    const messageId = $(this).closest('.message').data('message-id');
                    if (messageId) {
                        messageIds.push(messageId);
                    }
                });
                
                if (messageIds.length > 0) {
                    // Check read status from server
                    $.ajax({
                        url: '<?php echo $is_teacher ? "api/chat_actions.php" : "/Scratch_Eschoo/student/api/chat_actions.php"; ?>',
                        type: 'POST',
                        data: { 
                            action: 'check_read_status',
                            message_ids: messageIds.join(',')
                        },
                        success: function(response) {
                            if (response.success && response.read_messages) {
                                response.read_messages.forEach(function(messageId) {
                                    updateMessageReadStatus(messageId);
                                });
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Failed to check read status:', status, error);
                        }
                    });
                }
            }
        }

        function loadNewMessages() {
            $.ajax({
                url: '<?php echo $is_teacher ? "api/chat_actions.php" : "/Scratch_Eschoo/student/api/chat_actions.php"; ?>',
                type: 'POST',
                data: { 
                    action: 'get_messages',
                    room_id: <?php echo $room_id; ?>,
                    last_message_id: lastMessageId 
                },
                success: function(response) {
                    console.log('Load messages response:', response);
                    if (response.success && response.messages && response.messages.length > 0) {
                        response.messages.forEach(function(message) {
                            addMessageToChat(message);
                        });
                        scrollToBottom();
                        
                        // Mark new messages as read immediately
                        markAllMessagesAsRead();
                        
                        // Update read status for sent messages
                        response.messages.forEach(function(message) {
                            if (message.sender_id == currentUserId) {
                                setTimeout(function() {
                                    updateMessageReadStatus(message.id);
                                }, 500);
                            }
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load new messages:', status, error);
                    console.error('Response:', xhr.responseText);
                }
            });
        }

        function addMessageToChat(messageData) {
            // Check if message already exists
            if ($(`[data-message-id="${messageData.id}"]`).length > 0) {
                console.log('Message already exists:', messageData.id);
                return;
            }
            
            const isSent = messageData.sender_id == currentUserId;
            const messageClass = isSent ? 'sent' : 'received';
            const senderName = isSent ? '<?php echo htmlspecialchars($current_user['first_name']); ?>' : '<?php echo htmlspecialchars($other_user['first_name']); ?>';
            
            let messageContent = '';
            
            if (messageData.message_type === 'text') {
                messageContent = `<div class="message-text">${messageData.message.replace(/\n/g, '<br>')}</div>`;
            } else if (messageData.message_type === 'file') {
                messageContent = `
                    <div class="file-message">
                        <div class="file-icon">
                            <i class="fas fa-file"></i>
                        </div>
                        <div class="file-info">
                            <div class="file-name">
                                <a href="${messageData.file_url}" target="_blank" class="text-decoration-none">
                                    ${messageData.file_url.split('/').pop()}
                                </a>
                            </div>
                            <div class="file-size">File</div>
                        </div>
                    </div>
                `;
            }
            
            const messageHtml = `
                <div class="message ${messageClass}" data-message-id="${messageData.id}">
                    ${!isSent ? `
                        <div class="message-avatar">
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                <i class="fas fa-user text-white"></i>
                            </div>
                        </div>
                    ` : ''}
                    
                    <div class="message-content">
                        ${messageContent}
                        <div class="message-time">
                            ${new Date(messageData.created_at).toLocaleString()}
                            ${isSent ? '<span class="message-status"><i class="fas fa-check-double ' + (messageData.is_read ? 'text-info' : 'text-muted') + '"></i></span>' : ''}
                        </div>
                    </div>
                    
                    ${isSent ? `
                        <div class="message-avatar">
                            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                <i class="fas fa-user text-white"></i>
                            </div>
                        </div>
                    ` : ''}
                </div>
            `;
            
            $('#chatMessages').append(messageHtml);
            lastMessageId = Math.max(lastMessageId, messageData.id);
            console.log('Added message:', messageData.id, 'New lastMessageId:', lastMessageId);
        }

        function toggleEmojiPicker() {
            const picker = $('#emojiPicker');
            picker.toggle();
        }

        function insertEmoji(emoji) {
            const input = $('#messageInput');
            const cursorPos = input[0].selectionStart;
            const text = input.val();
            const textBefore = text.substring(0, cursorPos);
            const textAfter = text.substring(cursorPos);
            
            input.val(textBefore + emoji + textAfter);
            input[0].setSelectionRange(cursorPos + emoji.length, cursorPos + emoji.length);
            input.focus();
            
            $('#emojiPicker').hide();
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message
            });
        }

        // Close emoji picker when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.emoji-picker, .btn').length) {
                $('#emojiPicker').hide();
            }
        });

        // Handle Enter key to send message
        $('#messageInput').on('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    </script>
</body>
</html>
