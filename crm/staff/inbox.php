<?php
/**
 * Staff Portable Customer Inbox Desk with AJAX Polling & iziToast
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff', 'admin']);

$user = get_logged_in_user();
$pdo = get_db_connection();

// Handle quick order generation from chat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_order') {
    $conversation_id = (int)($_POST['conversation_id'] ?? 0);
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $product_id = (int)($_POST['product_id'] ?? 1);
    $quantity = (int)($_POST['quantity'] ?? 50);
    $delivery_pref = $_POST['delivery_preference'] ?? 'delivery';
    $address = trim($_POST['delivery_address'] ?? 'Samaru, Zaria');
    $date = $_POST['target_date'] ?? date('Y-m-d', strtotime('+1 day'));

    if ($conversation_id > 0 && $customer_id > 0 && $quantity > 0) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $stmt->execute([$product_id]);
        $prod = $stmt->fetch();

        if ($prod) {
            $delivery_fee = $delivery_pref === 'delivery' ? 1500.00 : 0.00;
            $subtotal = $quantity * (float)$prod['unit_price'];
            $total_amount = $subtotal + $delivery_fee;
            $order_number = 'IAR-ORD-2026-' . strtoupper(substr(uniqid(), -5));

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO orders (order_number, customer_user_id, total_amount, amount_paid, balance_due, order_status, payment_status, delivery_preference, delivery_address, requested_date, customer_notes, created_at, updated_at) VALUES (?, ?, ?, 0.00, ?, 'confirmed', 'unpaid', ?, ?, ?, 'Generated from customer conversation desk', NOW(), NOW())");
            $stmt->execute([$order_number, $customer_id, $total_amount, $total_amount, $delivery_pref, $address, $date]);
            $order_id = $pdo->lastInsertId();

            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            $stmt_item->execute([$order_id, $prod['id'], $quantity, $prod['unit_price'], $subtotal]);

            // Link conversation to order
            $pdo->prepare("UPDATE conversations SET linked_order_id = ? WHERE id = ?")->execute([$order_id, $conversation_id]);

            // Auto-reply in chat
            $reply_msg = "Hello! We have generated Order #{$order_number} for {$quantity} {$prod['name']} (Total: ₦" . number_format($total_amount) . "). You can track its status in your customer portal.";
            $pdo->prepare("INSERT INTO messages (conversation_id, sender_user_id, message_text, is_internal_note, is_read, created_at) VALUES (?, ?, ?, 0, 0, NOW())")->execute([$conversation_id, $user['id'], $reply_msg]);

            $pdo->commit();

            $_SESSION['flash_toast'] = [
                'type' => 'success',
                'title' => 'Order Generated',
                'message' => "Order #{$order_number} created and linked to conversation!"
            ];
            header("Location: " . app_url('staff/inbox.php?conversation_id=' . $conversation_id));
            exit();
        }
    }
}

// Fetch all conversations
$stmt = $pdo->query("SELECT c.*, u.name as customer_name, cust.customer_code FROM conversations c JOIN users u ON c.customer_user_id = u.id LEFT JOIN customers cust ON u.id = cust.user_id ORDER BY c.last_message_at DESC");
$conversations = $stmt->fetchAll();

$active_id = (int)($_GET['conversation_id'] ?? ($conversations[0]['id'] ?? 0));
$active_conv = null;
foreach ($conversations as $c) {
    if ((int)$c['id'] === $active_id) {
        $active_conv = $c;
        break;
    }
}

// Fetch products for quick order modal
$products = $pdo->query("SELECT * FROM products WHERE is_active = 1")->fetchAll();

$page_title = 'Customer Inbox - IAR/ABU Table Water Staff';
$active_nav = 'inbox';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col h-[75vh] min-h-[500px]">
    <!-- Top Header -->
    <div class="bg-[#061423] text-white px-4 py-3 flex items-center justify-between border-b border-cyan-950 shrink-0">
        <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-600/30 border border-emerald-500/40 flex items-center justify-center text-emerald-300">
                📥
            </div>
            <div>
                <h2 class="text-xs sm:text-sm font-bold text-white">Staff Customer Conversation Desk</h2>
                <p class="text-[10px] text-emerald-300/80">Respond to customer enquiries, negotiate volumes, & dispatch orders</p>
            </div>
        </div>

        <?php if ($active_conv): ?>
            <button onclick="document.getElementById('generateOrderModal').classList.remove('hidden')" class="px-3 py-1.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-semibold rounded-xl shadow transition">
                📦 Generate Order
            </button>
        <?php endif; ?>
    </div>

    <!-- Main Chat Split -->
    <div class="flex-1 flex overflow-hidden">
        <!-- Left: Conversations List -->
        <div class="w-72 sm:w-88 border-r border-slate-200 bg-slate-50/50 flex flex-col shrink-0">
            <div class="p-3 border-b border-slate-200 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700 uppercase tracking-wider text-[10px]">Inbox (<?= count($conversations) ?>)</span>
                <span class="text-[10px] text-emerald-800 font-semibold bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Real-time Polling</span>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                <?php if (empty($conversations)): ?>
                    <div class="p-6 text-center text-slate-400 text-xs">No customer conversations in queue.</div>
                <?php else: ?>
                    <?php foreach ($conversations as $c): 
                        $isSelected = ($active_conv && (int)$active_conv['id'] === (int)$c['id']);
                    ?>
                        <a href="?conversation_id=<?= $c['id'] ?>" class="block p-3.5 transition <?= $isSelected ? 'bg-white border-l-4 border-l-emerald-600 shadow-2xs' : 'hover:bg-slate-100/60' ?>">
                            <div class="flex items-center justify-between text-xs mb-0.5">
                                <span class="font-bold text-slate-900 truncate max-w-[170px]"><?= htmlspecialchars($c['customer_name']) ?></span>
                                <span class="text-[10px] text-slate-400 font-mono"><?= substr($c['last_message_at'], 11, 5) ?></span>
                            </div>
                            <p class="text-[11px] font-semibold text-slate-700 truncate"><?= htmlspecialchars($c['subject']) ?></p>
                            <div class="flex items-center justify-between mt-1.5 text-[10px]">
                                <span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-700"><?= htmlspecialchars(str_replace('_', ' ', $c['category'])) ?></span>
                                <span class="px-1.5 py-0.2 rounded text-[9px] uppercase font-bold bg-emerald-100 text-emerald-800"><?= htmlspecialchars($c['status']) ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Chat Stream -->
        <div class="flex-1 flex flex-col bg-white overflow-hidden">
            <?php if ($active_conv): ?>
                <!-- Header -->
                <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between text-xs shrink-0">
                    <div>
                        <span class="font-bold text-slate-900"><?= htmlspecialchars($active_conv['customer_name']) ?></span>
                        <span class="text-slate-500 ml-1">(<?= htmlspecialchars($active_conv['subject']) ?>)</span>
                        <span class="ml-2 px-2 py-0.5 text-[9px] uppercase font-bold rounded-full bg-emerald-100 text-emerald-800">
                            <?= htmlspecialchars(str_replace('_', ' ', $active_conv['status'])) ?>
                        </span>
                    </div>

                    <?php if (!empty($active_conv['linked_order_id'])): ?>
                        <a href="<?= app_url('staff/orders.php') ?>" class="px-2 py-1 bg-cyan-50 border border-cyan-200 text-cyan-900 rounded-lg text-[10px] font-bold">
                            Linked Order #<?= (int)$active_conv['linked_order_id'] ?>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Messages Feed -->
                <div id="messagesContainer" class="flex-1 p-4 overflow-y-auto space-y-3 bg-slate-50/20 text-xs">
                    <div class="text-center text-slate-400 py-4" id="loadingIndicator">Loading message history...</div>
                </div>

                <!-- Input Form -->
                <form id="chatForm" class="p-2.5 border-t border-slate-200 bg-white space-y-2 shrink-0">
                    <div class="flex items-center space-x-2">
                        <input type="text" id="chatInput" placeholder="Reply to <?= htmlspecialchars($active_conv['customer_name']) ?>..." required class="flex-1 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500">
                        <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl transition shadow">
                            Send Reply
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="flex-1 flex items-center justify-center text-slate-400 text-xs">
                    Select a customer conversation from the left queue.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Generate Order Modal -->
<?php if ($active_conv): ?>
<div id="generateOrderModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-slate-200">
        <div class="bg-[#061423] text-white px-5 py-3.5 flex items-center justify-between">
            <span class="text-xs font-bold">Generate Order for <?= htmlspecialchars($active_conv['customer_name']) ?></span>
            <button onclick="document.getElementById('generateOrderModal').classList.add('hidden')" class="text-slate-400 hover:text-white">&times;</button>
        </div>
        <form method="POST" action="inbox.php" class="p-5 space-y-3.5 text-xs">
            <input type="hidden" name="action" value="generate_order">
            <input type="hidden" name="conversation_id" value="<?= $active_conv['id'] ?>">
            <input type="hidden" name="customer_id" value="<?= $active_conv['customer_user_id'] ?>">

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Water Product</label>
                <select name="product_id" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (₦<?= number_format($p['unit_price']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Quantity</label>
                    <input type="number" name="quantity" value="50" min="1" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Dispatch Mode</label>
                    <select name="delivery_preference" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                        <option value="delivery">Campus Delivery (+₦1,500)</option>
                        <option value="collection">Self-Collection (₦0)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Delivery Address</label>
                <input type="text" name="delivery_address" value="Samaru, Zaria" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('generateOrderModal').classList.add('hidden')" class="px-3 py-1.5 border border-slate-300 rounded-xl text-slate-700">Cancel</button>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow">Create & Link Order</button>
            </div>
        </form>
    </div>
</div>

<script>
const activeConvId = <?= (int)$active_conv['id'] ?>;
const currentUserId = <?= (int)$user['id'] ?>;
let lastMessageId = 0;
const messagesContainer = document.getElementById('messagesContainer');
const chatForm = document.getElementById('chatForm');
const chatInput = document.getElementById('chatInput');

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
    const isStaff = (parseInt(msg.sender_user_id) === currentUserId);
    const bubble = document.createElement('div');
    bubble.className = `flex flex-col ${isStaff ? 'items-end' : 'items-start'} mb-3`;
    
    const timeStr = msg.created_at ? msg.created_at.substring(11, 16) : '';
    const senderName = isStaff ? 'You (Staff)' : msg.sender_name;

    bubble.innerHTML = `
        <div class="flex items-center space-x-1.5 mb-1 px-1">
            <span class="text-[10px] font-semibold text-slate-400">${senderName}</span>
            <span class="text-[9px] text-slate-400 font-mono">${timeStr}</span>
        </div>
        <div class="max-w-[80%] p-3 rounded-2xl text-xs leading-relaxed shadow-2xs ${
            isStaff ? 'bg-gradient-to-r from-emerald-700 to-teal-700 text-white rounded-br-xs' : 'bg-white text-slate-800 border border-slate-200 rounded-bl-xs'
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
                message_text: text,
                is_internal_note: 0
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
                    title: 'Replied',
                    message: 'Reply sent to customer.',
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

loadMessages();
setInterval(loadMessages, 3000);
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
