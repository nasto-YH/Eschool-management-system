<?php
session_start();
require_once '../../config/database.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in and has student role
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT ur.name as role_name 
    FROM user_roles ur 
    JOIN user_role_assignments ura ON ur.id = ura.role_id 
    WHERE ura.user_id = ? AND ur.name = 'student'
");
$stmt->execute([$user_id]);
$user_role = $stmt->fetch();

if (!$user_role) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

// Get student info
$stmt = $pdo->prepare("
    SELECT s.*, u.first_name, u.last_name, u.email, u.phone 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'send_message':
            handleSendMessage($pdo, $user_id);
            break;
            
        case 'get_messages':
            handleGetMessages($pdo, $user_id);
            break;
            
        case 'mark_read':
            handleMarkRead($pdo, $user_id);
            break;
            
        case 'get_unread_count':
            handleGetUnreadCount($pdo, $user_id);
            break;
            
        case 'get_teachers':
            handleGetTeachers($pdo, $student['id']);
            break;
            
        case 'get_unread_counts':
            handleGetUnreadCounts($pdo, $student['id']);
            break;
            
        case 'check_read_status':
            handleCheckReadStatus($pdo, $user_id);
            break;
            
        case 'get_or_create_room':
            handleGetOrCreateRoom($pdo, $user_id, $student['id']);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

function handleSendMessage($pdo, $user_id) {
    $room_id = $_POST['room_id'] ?? 0;
    $message = trim($_POST['message'] ?? '');
    $message_type = $_POST['message_type'] ?? 'text';
    $file_url = null;
    
    if (!$room_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Room ID is required']);
        return;
    }
    
    // Verify user is participant in this room
    $stmt = $pdo->prepare("SELECT id FROM chat_room_participants WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user_id]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not a participant in this room']);
        return;
    }
    
    // Handle file upload
    if ($message_type === 'file' && isset($_FILES['file'])) {
        $file = $_FILES['file'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain'];
        
        if (in_array($file['type'], $allowed_types) && $file['size'] < 5 * 1024 * 1024) { // 5MB limit
            $upload_dir = '../../uploads/chat_files/';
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
        
        $message_id = $pdo->lastInsertId();
        
        // Get the created message with sender info
        $stmt = $pdo->prepare("
            SELECT cm.*, u.first_name, u.last_name, u.profile_picture
            FROM chat_messages cm
            JOIN users u ON cm.sender_id = u.id
            WHERE cm.id = ?
        ");
        $stmt->execute([$message_id]);
        $message_data = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'message' => $message_data
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Message cannot be empty']);
    }
}

function handleGetMessages($pdo, $user_id) {
    $room_id = $_POST['room_id'] ?? 0;
    $last_message_id = $_POST['last_message_id'] ?? 0;
    
    if (!$room_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Room ID is required']);
        return;
    }
    
    // Verify user is participant in this room
    $stmt = $pdo->prepare("SELECT id FROM chat_room_participants WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user_id]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not a participant in this room']);
        return;
    }
    
    // Get messages after the last message ID
    $stmt = $pdo->prepare("
        SELECT cm.*, u.first_name, u.last_name, u.profile_picture
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.room_id = ? AND cm.id > ?
        ORDER BY cm.created_at ASC
    ");
    $stmt->execute([$room_id, $last_message_id]);
    $messages = $stmt->fetchAll();
    
    // Mark messages as read
    if (!empty($messages)) {
        $stmt = $pdo->prepare("
            UPDATE chat_messages 
            SET is_read = 1 
            WHERE room_id = ? AND sender_id != ? AND is_read = 0
        ");
        $stmt->execute([$room_id, $user_id]);
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
}

function handleMarkRead($pdo, $user_id) {
    $room_id = $_POST['room_id'] ?? 0;
    
    if (!$room_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Room ID is required']);
        return;
    }
    
    // Verify user is participant in this room
    $stmt = $pdo->prepare("SELECT id FROM chat_room_participants WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user_id]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Not a participant in this room']);
        return;
    }
    
    $stmt = $pdo->prepare("
        UPDATE chat_messages 
        SET is_read = 1 
        WHERE room_id = ? AND sender_id != ? AND is_read = 0
    ");
    $stmt->execute([$room_id, $user_id]);
    
    echo json_encode(['success' => true]);
}

function handleGetUnreadCount($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count
        FROM chat_messages cm
        JOIN chat_room_participants crp ON cm.room_id = crp.room_id
        WHERE crp.user_id = ? AND cm.sender_id != ? AND cm.is_read = 0
    ");
    $stmt->execute([$user_id, $user_id]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'unread_count' => (int)$result['unread_count']
    ]);
}

function handleGetTeachers($pdo, $student_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT t.id, t.teacher_id, u.first_name, u.last_name, u.email, u.phone,
               s.name as subject_name, u.profile_picture,
               (SELECT COUNT(*) FROM chat_messages cm 
                JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
                WHERE crp.user_id = t.user_id AND cm.is_read = 0 AND cm.sender_id != t.user_id) as unread_count
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        JOIN teacher_classes tc ON tc.teacher_id = t.id
        JOIN classes c ON tc.class_id = c.id
        JOIN students s2 ON s2.class_id = c.id
        JOIN subjects s ON tc.subject_id = s.id
        WHERE s2.id = ? AND t.is_active = 1
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$student_id]);
    $teachers = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'teachers' => $teachers
    ]);
}

function handleCheckReadStatus($pdo, $user_id) {
    $message_ids = $_POST['message_ids'] ?? '';
    
    if (!$message_ids) {
        http_response_code(400);
        echo json_encode(['error' => 'Message IDs are required']);
        return;
    }
    
    $message_id_array = explode(',', $message_ids);
    $placeholders = str_repeat('?,', count($message_id_array) - 1) . '?';
    
    // Check which messages are read
    $stmt = $pdo->prepare("
        SELECT id 
        FROM chat_messages 
        WHERE id IN ($placeholders) AND sender_id = ? AND is_read = 1
    ");
    
    $params = array_merge($message_id_array, [$user_id]);
    $stmt->execute($params);
    $read_messages = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'success' => true,
        'read_messages' => $read_messages
    ]);
}

function handleGetUnreadCounts($pdo, $student_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT t.user_id, u.first_name, u.last_name,
               (SELECT COUNT(*) FROM chat_messages cm 
                JOIN chat_room_participants crp ON cm.room_id = crp.room_id 
                WHERE crp.user_id = ? AND cm.is_read = 0 AND cm.sender_id != ? AND cm.sender_id = t.user_id) as unread_count
        FROM teachers t 
        JOIN users u ON t.user_id = u.id 
        JOIN teacher_classes tc ON tc.teacher_id = t.id
        JOIN classes c ON tc.class_id = c.id
        JOIN students s ON s.class_id = c.id
        WHERE s.id = ? AND t.is_active = 1
        HAVING unread_count > 0
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$student_id, $student_id, $student_id]);
    $unread_counts = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'unread_counts' => $unread_counts
    ]);
}

function handleGetOrCreateRoom($pdo, $user_id, $student_id) {
    $teacher_id = $_POST['teacher_id'] ?? 0;
    if (!$teacher_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Teacher ID is required']);
        return;
    }

    // Find the teacher's user_id
    $stmt = $pdo->prepare("SELECT user_id FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
    if (!$teacher) {
        http_response_code(404);
        echo json_encode(['error' => 'Teacher not found']);
        return;
    }
    $teacher_user_id = $teacher['user_id'];

    // Check if a room already exists
    $stmt = $pdo->prepare("
        SELECT cr.id
        FROM chat_rooms cr
        JOIN chat_room_participants crp1 ON cr.id = crp1.room_id AND crp1.user_id = ?
        JOIN chat_room_participants crp2 ON cr.id = crp2.room_id AND crp2.user_id = ?
        WHERE cr.room_type = 'student_teacher'
        LIMIT 1
    ");
    $stmt->execute([$user_id, $teacher_user_id]);
    $room = $stmt->fetch();

    if ($room) {
        echo json_encode(['success' => true, 'room_id' => $room['id']]);
        return;
    }

    // Create a new room
    $room_name = "Chat: Student $student_id & Teacher $teacher_id";
    $stmt = $pdo->prepare("INSERT INTO chat_rooms (room_name, room_type, created_at) VALUES (?, 'student_teacher', NOW())");
    $stmt->execute([$room_name]);
    $room_id = $pdo->lastInsertId();

    // Add participants
    $stmt = $pdo->prepare("INSERT INTO chat_room_participants (room_id, user_id) VALUES (?, ?), (?, ?)");
    $stmt->execute([$room_id, $user_id, $room_id, $teacher_user_id]);

    echo json_encode(['success' => true, 'room_id' => $room_id]);
}
?> 