<?php
/**
 * Portable Chat API - Fetch Messages (Supports AJAX Polling)
 * Output: JSON
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user = get_logged_in_user();
$conversation_id = (int)($_GET['conversation_id'] ?? 0);
$after_id = (int)($_GET['after_id'] ?? 0);

if ($conversation_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Missing conversation_id']);
    exit();
}

try {
    $pdo = get_db_connection();

    // Verify conversation access
    $stmt = $pdo->prepare("SELECT * FROM conversations WHERE id = ? LIMIT 1");
    $stmt->execute([$conversation_id]);
    $conversation = $stmt->fetch();

    if (!$conversation) {
        echo json_encode(['success' => false, 'error' => 'Conversation not found']);
        exit();
    }

    // If customer, ensure it belongs to them
    if ($user['role'] === 'customer' && (int)$conversation['customer_user_id'] !== (int)$user['id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Access denied']);
        exit();
    }

    // Fetch messages
    $query = "SELECT m.id, m.conversation_id, m.sender_user_id, u.name as sender_name, u.role as sender_role, m.message_text, m.is_internal_note, m.is_read, m.created_at 
              FROM messages m 
              JOIN users u ON m.sender_user_id = u.id 
              WHERE m.conversation_id = ?";
    
    // Hide internal notes from customer
    if ($user['role'] === 'customer') {
        $query .= " AND m.is_internal_note = 0";
    }

    if ($after_id > 0) {
        $query .= " AND m.id > " . $after_id;
    }

    $query .= " ORDER BY m.id ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$conversation_id]);
    $messages = $stmt->fetchAll();

    // Mark messages as read
    if ($user['role'] === 'customer') {
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_user_id != ?")->execute([$conversation_id, $user['id']]);
        $pdo->prepare("UPDATE conversations SET unread_customer = 0 WHERE id = ?")->execute([$conversation_id]);
    } else {
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_user_id != ?")->execute([$conversation_id, $user['id']]);
        $pdo->prepare("UPDATE conversations SET unread_staff = 0 WHERE id = ?")->execute([$conversation_id]);
    }

    echo json_encode([
        'success' => true,
        'conversation' => [
            'id' => $conversation['id'],
            'subject' => $conversation['subject'],
            'status' => $conversation['status'],
            'linked_order_id' => $conversation['linked_order_id'] ?? null
        ],
        'messages' => $messages
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
