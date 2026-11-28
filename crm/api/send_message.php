<?php
/**
 * Portable Chat API - Send Message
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

// Read JSON input or POST form
$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?? $_POST;

$conversation_id = (int)($data['conversation_id'] ?? 0);
$message_text = trim($data['message_text'] ?? $data['message'] ?? '');
$is_internal_note = !empty($data['is_internal_note']) ? 1 : 0;

// Customer cannot post internal notes
if ($user['role'] === 'customer') {
    $is_internal_note = 0;
}

if ($conversation_id <= 0 || empty($message_text)) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit();
}

try {
    $pdo = get_db_connection();

    // Verify conversation
    $stmt = $pdo->prepare("SELECT * FROM conversations WHERE id = ? LIMIT 1");
    $stmt->execute([$conversation_id]);
    $conversation = $stmt->fetch();

    if (!$conversation) {
        echo json_encode(['success' => false, 'error' => 'Conversation not found']);
        exit();
    }

    if ($user['role'] === 'customer' && (int)$conversation['customer_user_id'] !== (int)$user['id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Access denied']);
        exit();
    }

    // Insert message
    $stmt = $pdo->prepare("INSERT INTO messages (conversation_id, sender_user_id, message_text, is_internal_note, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->execute([$conversation_id, $user['id'], $message_text, $is_internal_note]);
    $message_id = $pdo->lastInsertId();

    // Update conversation metadata
    $snippet = ($is_internal_note ? '[Internal Note]: ' : ($user['role'] === 'customer' ? 'Customer: ' : 'Staff: ')) . mb_substr($message_text, 0, 50);

    if ($user['role'] === 'customer') {
        $pdo->prepare("UPDATE conversations SET last_message_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$conversation_id]);
    } else {
        $pdo->prepare("UPDATE conversations SET last_message_at = NOW(), updated_at = NOW(), status = IF(status = 'open', 'in_progress', status) WHERE id = ?")->execute([$conversation_id]);
    }

    echo json_encode([
        'success' => true,
        'message' => [
            'id' => (int)$message_id,
            'conversation_id' => $conversation_id,
            'sender_user_id' => (int)$user['id'],
            'sender_name' => $user['name'],
            'sender_role' => $user['role'],
            'message_text' => $message_text,
            'is_internal_note' => $is_internal_note,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
