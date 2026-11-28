<?php
/**
 * Staff (Admin) Overview Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff', 'admin']);

$user = get_logged_in_user();
$pdo = get_db_connection();

// Metrics
$stats = [];
$stats['unread_chats'] = $pdo->query("SELECT COUNT(*) FROM conversations WHERE status IN ('open', 'in_progress')")->fetchColumn();
$stats['pending_orders'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending_review', 'confirmed', 'processing')")->fetchColumn();
$stats['total_revenue'] = $pdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM orders")->fetchColumn();
$stats['open_complaints'] = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'open'")->fetchColumn();

// Pending orders queue
$stmt = $pdo->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.customer_user_id = u.id WHERE o.order_status IN ('pending_review', 'confirmed', 'processing') ORDER BY o.id DESC LIMIT 5");
$pending_orders = $stmt->fetchAll();

// Incoming conversations
$stmt = $pdo->query("SELECT c.*, u.name as customer_name FROM conversations c JOIN users u ON c.customer_user_id = u.id ORDER BY c.last_message_at DESC LIMIT 5");
$recent_conversations = $stmt->fetchAll();

$page_title = 'Staff Operations - IAR/ABU Table Water';
$active_nav = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-[#061423] to-[#0d2a4a] text-white p-6 rounded-2xl shadow-sm border border-cyan-950 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2 py-0.5 text-[10px] uppercase font-bold tracking-wider bg-emerald-950 text-emerald-300 border border-emerald-800/60 rounded">Operations & CRM Desk</span>
                <span class="text-xs text-slate-300">Staff / Administrative Mode</span>
            </div>
            <h1 class="text-2xl font-bold mt-1"><?= htmlspecialchars($user['name']) ?></h1>
            <p class="text-xs text-cyan-300/80 mt-0.5">IAR/ABU Table Water Plant • Samaru Research Complex</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="<?= app_url('staff/inbox.php') ?>" class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs rounded-xl shadow transition">
                💬 Open Customer Inbox
            </a>
            <a href="<?= app_url('staff/orders.php') ?>" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold rounded-xl transition">
                📦 Process Orders & Cashier
            </a>
        </div>
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Open Conversations</p>
            <p class="text-2xl font-extrabold text-cyan-600 mt-1"><?= (int)$stats['unread_chats'] ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Pending Orders</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1"><?= (int)$stats['pending_orders'] ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Cashier Collections</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">₦<?= number_format((float)$stats['total_revenue']) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Open Quality Tickets</p>
            <p class="text-2xl font-extrabold text-rose-600 mt-1"><?= (int)$stats['open_complaints'] ?></p>
        </div>
    </div>

    <!-- Queues -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pending Orders -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800">Pending Orders Requiring Dispatch</h3>
                <a href="<?= app_url('staff/orders.php') ?>" class="text-xs text-emerald-700 hover:underline font-semibold">Orders Queue &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <?php if (empty($pending_orders)): ?>
                    <div class="p-6 text-center text-slate-400">No pending orders in queue.</div>
                <?php else: ?>
                    <?php foreach ($pending_orders as $ord): ?>
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50">
                            <div>
                                <p class="font-bold text-slate-900"><?= htmlspecialchars($ord['customer_name']) ?> (#<?= htmlspecialchars($ord['order_number']) ?>)</p>
                                <p class="text-[11px] text-slate-500 font-mono">₦<?= number_format($ord['total_amount']) ?> • <?= htmlspecialchars(ucfirst($ord['delivery_preference'])) ?></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold bg-amber-100 text-amber-800">
                                <?= htmlspecialchars(str_replace('_', ' ', $ord['order_status'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Conversations Queue -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800">Active Customer Conversations</h3>
                <a href="<?= app_url('staff/inbox.php') ?>" class="text-xs text-emerald-700 hover:underline font-semibold">Inbox Desk &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <?php if (empty($recent_conversations)): ?>
                    <div class="p-6 text-center text-slate-400">No active customer conversations.</div>
                <?php else: ?>
                    <?php foreach ($recent_conversations as $c): ?>
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50">
                            <div>
                                <p class="font-bold text-slate-900"><?= htmlspecialchars($c['customer_name']) ?></p>
                                <p class="text-[11px] text-slate-500 truncate max-w-xs"><?= htmlspecialchars($c['subject']) ?></p>
                            </div>
                            <a href="<?= app_url('staff/inbox.php?conversation_id=' . $c['id']) ?>" class="px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg text-[10px] font-bold">
                                Reply &rarr;
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
