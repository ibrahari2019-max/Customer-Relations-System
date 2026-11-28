<?php
/**
 * Customer Portable Chat Interface with AJAX Polling & iziToast
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user = get_logged_in_user();
$pdo = get_db_connection();

// Create new conversation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'new_conversation') {
    $subject = trim($_POST['subject'] ?? '');
    $category = $_POST['category'] ?? 'order_enquiry';
    $message = trim($_POST['message'] ?? '');

    if (!empty($subject) && !empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO conversations (customer_user_id, subject, category, status, priority, created_at, updated_at, last_message_at) VALUES (?, ?, ?, 'open', 'medium', NOW(), NOW(), NOW())");
        $stmt->execute([$user['id'], $subject, $category]);
        $conv_id = $pdo->lastInsertId();

        $stmt2 = $pdo->prepare("INSERT INTO messages (conversation_id, sender_user_id, message_text, is_internal_note, is_read, created_at) VALUES (?, ?, ?, 0, 0, NOW())");
        $stmt2->execute([$conv_id, $user['id'], $message]);

        $_SESSION['flash_toast'] = [
            'type' => 'success',
            'title' => 'Enquiry Opened',
            'message' => 'Your message was sent to IAR Table Water sales desk.'
        ];
        header("Location: " . app_url('customer/chat.php?conversation_id=' . $conv_id));
        exit();
    }
}

// Fetch customer conversations
$stmt = $pdo->prepare("SELECT * FROM conversations WHERE customer_user_id = ? ORDER BY last_message_at DESC");
$stmt->execute([$user['id']]);
$conversations = $stmt->fetchAll();

$active_id = (int)($_GET['conversation_id'] ?? ($conversations[0]['id'] ?? 0));
$active_conv = null;
foreach ($conversations as $c) {
    if ((int)$c['id'] === $active_id) {
        $active_conv = $c;
        break;
    }
}

$page_title = 'Chat with Staff - IAR/ABU Table Water';
$active_nav = 'chat';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col h-[75vh] min-h-[500px]">
    <!-- Top Bar -->
    <div class="bg-[#061423] text-white px-4 py-3 flex items-center justify-between border-b border-cyan-950 shrink-0">
        <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-cyan-600/30 border border-cyan-500/40 flex items-center justify-center text-cyan-300">
                💬
            </div>
            <div>
                <h2 class="text-xs sm:text-sm font-bold text-white">Customer Support & Orders Chat</h2>
            </div>
        </div>

        <button onclick="document.getElementById('newChatModal').classList.remove('hidden')" class="px-3 py-1.5 bg-gradient-to-r from-cyan-600 to-teal-600 hover:from-cyan-500 hover:to-teal-500 text-white text-xs font-semibold rounded-xl shadow transition">
            + New Enquiry
        </button>
    </div>

    <!-- Main Chat Split -->
    <div class="flex-1 flex overflow-hidden">
        <!-- Left: Conversations List -->
        <div class="w-72 sm:w-80 border-r border-slate-200 bg-slate-50/50 flex flex-col shrink-0">
            <div class="p-3 border-b border-slate-200 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700 uppercase tracking-wider text-[10px]">My Enquiries (<?= count($conversations) ?>)</span>
                <span class="text-[10px] text-cyan-800 font-semibold bg-cyan-50 px-2 py-0.5 rounded-full border border-cyan-200">Live Polling</span>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                <?php if (empty($conversations)): ?>
                    <div class="p-6 text-center text-slate-400 text-xs">
                        No conversations yet.<br>Click "New Enquiry" to start!
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $c): 
                        $isSelected = ($active_conv && (int)$active_conv['id'] === (int)$c['id']);
                    ?>
                        <a href="?conversation_id=<?= $c['id'] ?>" class="block p-3.5 transition <?= $isSelected ? 'bg-white border-l-4 border-l-cyan-600 shadow-2xs' : 'hover:bg-slate-100/60' ?>">
                            <div class="flex items-center justify-between text-xs mb-0.5">
                                <span class="font-bold text-slate-900 truncate max-w-[170px]"><?= htmlspecialchars($c['subject']) ?></span>
                                <span class="text-[10px] text-slate-400 font-mono"><?= substr($c['last_message_at'], 11, 5) ?></span>
                            </div>
                            <div class="flex items-center justify-between mt-1 text-[10px]">
                                <span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-700"><?= htmlspecialchars(str_replace('_', ' ', $c['category'])) ?></span>
                                <span class="px-1.5 py-0.2 rounded text-[9px] uppercase font-bold bg-cyan-100 text-cyan-800"><?= htmlspecialchars($c['status']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Message Stream -->
        <div class="flex-1 flex flex-col bg-white overflow-hidden">
            <?php if ($active_conv): ?>
                <!-- Active Header -->
                <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between text-xs shrink-0">
                    <div>
                        <span class="font-bold text-slate-900"><?= htmlspecialchars($active_conv['subject']) ?></span>
                        <span class="ml-2 px-2 py-0.5 text-[9px] uppercase font-bold rounded-full bg-cyan-100 text-cyan-800">
                            <?= htmlspecialchars(str_replace('_', ' ', $active_conv['status'])) ?>
                        </span>
                    </div>
                    <?php if (!empty($active_conv['linked_order_id'])): ?>
                        <a href="<?= app_url('customer/orders.php') ?>" class="px-2 py-1 bg-cyan-50 border border-cyan-200 text-cyan-900 rounded-lg text-[10px] font-bold">
                            View Linked Order
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Messages Feed -->
                <div id="messagesContainer" class="flex-1 p-4 overflow-y-auto space-y-3 bg-slate-50/20 text-xs">
                    <div class="text-center text-slate-400 py-4" id="loadingIndicator">Loading conversation history...</div>
                </div>

                <!-- Input Form -->
                <form id="chatForm" class="p-2.5 border-t border-slate-200 bg-white flex items-center space-x-2 shrink-0">
                    <input type="text" id="chatInput" placeholder="Type message to IAR Table Water staff..." required class="flex-1 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-cyan-500">
                    <button type="submit" class="px-4 py-2.5 bg-cyan-600 hover:bg-cyan-500 text-white font-bold rounded-xl transition shadow">
                        Send
                    </button>
                </form>
            <?php else: ?>
                <div class="flex-1 flex items-center justify-center text-slate-400 text-xs">
                    Select a conversation or start a new enquiry.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- New Chat Modal -->
<div id="newChatModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-slate-200">
        <div class="bg-[#061423] text-white px-5 py-3.5 flex items-center justify-between">
            <span class="text-xs font-bold">New Message to IAR Staff</span>
            <button onclick="document.getElementById('newChatModal').classList.add('hidden')" class="text-slate-400 hover:text-white">&times;</button>
        </div>
        <form method="POST" action="chat.php" class="p-5 space-y-3.5 text-xs">
            <input type="hidden" name="action" value="new_conversation">
            <div>
                <label class="block text-slate-700 font-semibold mb-1">Subject *</label>
                <input type="text" name="subject" required placeholder="e.g. Sachet water order for seminar" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
            <div>
                <label class="block text-slate-700 font-semibold mb-1">Category</label>
                <select name="category" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                    <option value="order_enquiry">Order Enquiry</option>
                    <option value="product_enquiry">Product & Pricing</option>
                    <option value="delivery_enquiry">Delivery Logistics</option>
                    <option value="payment_enquiry">Payment / Invoicing</option>
                    <option value="complaint">Quality Feedback</option>
                </select>
            </div>
            <div>
                <label class="block text-slate-700 font-semibold mb-1">Initial Message *</label>
                <textarea name="message" required rows="3" placeholder="Tell us the quantity, date, or your question..." class="w-full px-3 py-2 border border-slate-300 rounded-xl resize-none"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('newChatModal').classList.add('hidden')" class="px-3 py-1.5 border border-slate-300 rounded-xl text-slate-700">Cancel</button>
                <button type="submit" class="px-4 py-1.5 bg-cyan-600 hover:bg-cyan-500 text-white font-bold rounded-xl">Send Message</button>
            </div>
        </form>
    </div>
</div>

<?php if ($active_conv): ?>
<script>
const activeConvId = <?= (int)$active_conv['id'] ?>;
const currentUserId = <?= (int)$user['id'] ?>;
let lastMessageId = 0;
const messagesContainer = document.getElementById('messagesContainer');
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');

// Fetch messages via portable AJAX endpoint
async function loadMessages() {
    try {
        const res = await fetch(`<?= app_url('api/get_messages.php') ?>?conversation_id=${activeConvId}&after_id=${lastMessageId}`);
        const data = await res.json();
        if (data.success && data.messages && data.messages.length > 0) {
            const loading = document.getElementById('loadingIndicator');
            if (loading) loading.remove();

            data.messages.forEach(msg => {
                if (msg.id > lastMessageId) lastMessageId = msg.id;
                renderMessageBubble(msg);
            });
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        } else if (lastMessageId === 0) {
            const loading = document.getElementById('loadingIndicator');
            if (loading) loading.textContent = 'No messages in this conversation yet.';
        }
    } catch (err) {
        console.error('Chat polling error:', err);
    }
}

function renderMessageBubble(msg) {
    const isCustomer = (parseInt(msg.sender_user_id) === currentUserId);
    const bubble = document.createElement('div');
    bubble.className = `flex flex-col ${isCustomer ? 'items-end' : 'items-start'} mb-3`;
    
    const timeStr = msg.created_at ? msg.created_at.substring(11, 16) : '';
    const senderName = isCustomer ? 'You' : `Staff (${msg.sender_name})`;

    bubble.innerHTML = `
        <div class="flex items-center space-x-1.5 mb-1 px-1">
            <span class="text-[10px] font-semibold text-slate-400">${senderName}</span>
            <span class="text-[9px] text-slate-400 font-mono">${timeStr}</span>
        </div>
        <div class="max-w-[80%] p-3 rounded-2xl text-xs leading-relaxed shadow-2xs ${
            isCustomer ? 'bg-gradient-to-r from-cyan-700 to-teal-700 text-white rounded-br-xs' : 'bg-white text-slate-800 border border-slate-200 rounded-bl-xs'
        }">
            ${escapeHtml(msg.message_text)}
        </div>
    `;
    messagesContainer.appendChild(bubble);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Send message
chatForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    const text = chatInput.value.trim();
    if (!text) return;

    try {
        const res = await fetch(`<?= app_url('api/send_message.php') ?>`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                conversation_id: activeConvId,
                message_text: text
            })
        });
        const data = await res.json();
        if (data.success) {
            chatInput.value = '';
            if (data.message && data.message.id > lastMessageId) {
                lastMessageId = data.message.id;
                renderMessageBubble(data.message);
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }
            if (window.iziToast) {
                iziToast.success({
                    title: 'Sent',
                    message: 'Your message has been sent to staff.',
                    position: 'topRight',
                    timeout: 2000
                });
            }
        } else {
            alert('Failed to send: ' + (data.error || 'Server error'));
        }
    } catch (err) {
        alert('Network error communicating with server.');
    }
});

// Initial load + interval polling
loadMessages();
setInterval(loadMessages, 3000);
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
