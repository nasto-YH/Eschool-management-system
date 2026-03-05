<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// Get teacher info
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name 
    FROM teachers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    echo json_encode(['success' => false, 'message' => 'Teacher not found']);
    exit();
}

switch ($action) {
    case 'get_chat_history':
        handleGetChatHistory($pdo, $user_id);
        break;
        
    case 'send_message':
        handleSendMessage($pdo, $user_id);
        break;
        
    case 'get_unread_counts':
        handleGetUnreadCounts($pdo, $user_id);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleGetChatHistory($pdo, $teacher_user_id) {
    $student_user_id = $_POST['user_id'] ?? 0;
    
    if (!$student_user_id) {
        echo json_encode(['success' => false, 'message' => 'Student ID required']);
        return;
    }
    
    // Check if chat room exists, if not create one
    $stmt = $pdo->prepare("
        SELECT cr.id 
        FROM chat_rooms cr
        JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
        JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
        WHERE crp1.user_id = ? AND crp2.user_id = ? AND cr.room_type = 'student_teacher'
    ");
    $stmt->execute([$teacher_user_id, $student_user_id]);
    $room = $stmt->fetch();
    
    if (!$room) {
        // Create new chat room
        $stmt = $pdo->prepare("
            INSERT INTO chat_rooms (room_name, room_type, created_at) 
            VALUES (?, 'student_teacher', NOW())
        ");
        $room_name = "Chat between teacher and student";
        $stmt->execute([$room_name]);
        $room_id = $pdo->lastInsertId();
        
        // Add participants
        $stmt = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?)");
        $stmt->execute([$room_id, $teacher_user_id]);
        $stmt->execute([$room_id, $student_user_id]);
    } else {
        $room_id = $room['id'];
    }
    
    // Get messages (include file_url and file_type)
    $stmt = $pdo->prepare("
        SELECT cm.*, u.first_name, u.last_name
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.room_id = ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$room_id]);
    $messages = $stmt->fetchAll();
    
    // Mark messages as read
    $stmt = $pdo->prepare("
        UPDATE chat_messages 
        SET is_read = 1 
        WHERE room_id = ? AND sender_id != ? AND is_read = 0
    ");
    $stmt->execute([$room_id, $teacher_user_id]);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'room_id' => $room_id,
            'messages' => $messages
        ]
    ]);
}

function handleSendMessage($pdo, $teacher_user_id) {
    $receiver_id = $_POST['receiver_id'] ?? 0;
    $message = $_POST['message'] ?? '';
    $file_url = null;
    $file_type = null;

    if (!$receiver_id && !$message && empty($_FILES['file'])) {
        echo json_encode(['success' => false, 'message' => 'Receiver ID or message or file required']);
        return;
    }

    // Get or create chat room
    $stmt = $pdo->prepare("
        SELECT cr.id 
        FROM chat_rooms cr
        JOIN chat_room_participants crp1 ON cr.id = crp1.room_id
        JOIN chat_room_participants crp2 ON cr.id = crp2.room_id
        WHERE crp1.user_id = ? AND crp2.user_id = ? AND cr.room_type = 'student_teacher'
    ");
    $stmt->execute([$teacher_user_id, $receiver_id]);
    $room = $stmt->fetch();

    if (!$room) {
        // Create new chat room
        $stmt = $pdo->prepare("
            INSERT INTO chat_rooms (room_name, room_type, created_at) 
            VALUES (?, 'student_teacher', NOW())
        ");
        $room_name = "Chat between teacher and student";
        $stmt->execute([$room_name]);
        $room_id = $pdo->lastInsertId();
        // Add participants
        $stmt = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?)");
        $stmt->execute([$room_id, $teacher_user_id]);
        $stmt->execute([$room_id, $receiver_id]);
    } else {
        $room_id = $room['id'];
    }

    // Handle file upload
    if (!empty($_FILES['file']['name'])) {
        $allowed_types = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain', 'application/zip', 'application/x-rar-compressed'
        ];
        $file = $_FILES['file'];
        if (in_array($file['type'], $allowed_types) && $file['size'] <= 10 * 1024 * 1024) {
            $upload_dir = '../../uploads/chat_files/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $basename = 'chat_' . time() . '_' . uniqid() . '.' . $ext;
            $target_path = $upload_dir . $basename;
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                $file_url = '/Scratch_Eschoo/uploads/chat_files/' . $basename;
                $file_type = $file['type'];
            }
        }
    }

    // Insert message
    $stmt = $pdo->prepare("
        INSERT INTO chat_messages (room_id, sender_id, message, file_url, file_type, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$room_id, $teacher_user_id, $message, $file_url, $file_type]);

    echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
}

function handleGetUnreadCounts($pdo, $teacher_user_id) {
    // Get unread message counts for students
    $stmt = $pdo->prepare("
        SELECT s.user_id, COUNT(cm.id) as unread_count
        FROM students s 
        JOIN teacher_classes tc ON tc.class_id = s.class_id
        JOIN chat_room_participants crp1 ON crp1.user_id = s.user_id
        JOIN chat_room_participants crp2 ON crp2.room_id = crp1.room_id
        LEFT JOIN chat_messages cm ON cm.room_id = crp1.room_id AND cm.is_read = 0 AND cm.sender_id = s.user_id
        WHERE tc.teacher_id = (SELECT id FROM teachers WHERE user_id = ?)
        AND crp2.user_id = ?
        AND s.is_active = 1
        GROUP BY s.user_id
        HAVING unread_count > 0
    ");
    $stmt->execute([$teacher_user_id, $teacher_user_id]);
    $unread_counts = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $unread_counts
    ]);
}
?> 