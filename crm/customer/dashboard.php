<?php
/**
 * Customer Overview Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user = get_logged_in_user();
$pdo = get_db_connection();

// Get order stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total_orders, 
                       SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
                       SUM(CASE WHEN order_status IN ('pending_review', 'confirmed', 'processing', 'out_for_delivery') THEN 1 ELSE 0 END) as active_orders,
                       COALESCE(SUM(total_amount), 0) as total_spent
                       FROM orders WHERE customer_user_id = ?");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

// Recent orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_user_id = ? ORDER BY id DESC LIMIT 5");
$stmt->execute([$user['id']]);
$recent_orders = $stmt->fetchAll();

// Active conversations
$stmt = $pdo->prepare("SELECT * FROM conversations WHERE customer_user_id = ? ORDER BY last_message_at DESC LIMIT 3");
$stmt->execute([$user['id']]);
$recent_chats = $stmt->fetchAll();

$page_title = 'Customer Portal - IAR/ABU Table Water';
$active_nav = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <!-- Welcome Header -->
    <div class="bg-gradient-to-r from-[#061423] to-[#0a233e] text-white p-6 rounded-2xl shadow-sm border border-cyan-950 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2 py-0.5 text-[10px] uppercase font-bold tracking-wider bg-cyan-950 text-cyan-300 border border-cyan-800/60 rounded">Customer Portal</span>
                <span class="text-xs text-cyan-200"><?= htmlspecialchars($user['customer_code'] ?? 'Verified Customer') ?></span>
            </div>
            <h1 class="text-2xl font-bold mt-1">Welcome, <?= htmlspecialchars($user['name']) ?></h1>
            <p class="text-xs text-cyan-300/80 mt-0.5">Institute for Agricultural Research, Ahmadu Bello University, Zaria</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="<?= app_url('customer/order_create.php') ?>" class="px-4 py-2 bg-gradient-to-r from-cyan-600 to-teal-600 hover:from-cyan-500 hover:to-teal-500 text-white font-bold text-xs rounded-xl shadow transition">
                + Place Water Order
            </a>
            <a href="<?= app_url('customer/chat.php') ?>" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-cyan-300 hover:text-white border border-slate-700 text-xs font-semibold rounded-xl transition">
                💬 Chat with Staff
            </a>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Total Orders</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= (int)($stats['total_orders'] ?? 0) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Active Orders</p>
            <p class="text-2xl font-extrabold text-cyan-600 mt-1"><?= (int)($stats['active_orders'] ?? 0) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Delivered Orders</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1"><?= (int)($stats['completed_orders'] ?? 0) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
            <p class="text-[10px] uppercase font-bold text-slate-400">Total Spend</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">₦<?= number_format((float)($stats['total_spent'] ?? 0)) ?></p>
        </div>
    </div>

    <!-- Recent Orders & Chats -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Orders -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800">Recent Orders</h3>
                <a href="<?= app_url('customer/orders.php') ?>" class="text-xs text-cyan-700 hover:underline font-semibold">View All</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <?php if (empty($recent_orders)): ?>
                    <div class="p-6 text-center text-slate-400">No orders placed yet.</div>
                <?php else: ?>
                    <?php foreach ($recent_orders as $ord): ?>
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50">
                            <div>
                                <p class="font-bold text-slate-800">#<?= htmlspecialchars($ord['order_number']) ?></p>
                                <p class="text-[11px] text-slate-500 font-mono">₦<?= number_format($ord['total_amount']) ?> • <?= htmlspecialchars(ucfirst($ord['delivery_preference'])) ?></p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold bg-cyan-100 text-cyan-800">
                                <?= htmlspecialchars(str_replace('_', ' ', $ord['order_status'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Enquiries -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800">Customer Support Threads</h3>
                <a href="<?= app_url('customer/chat.php') ?>" class="text-xs text-cyan-700 hover:underline font-semibold">Open Chat</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <?php if (empty($recent_chats)): ?>
                    <div class="p-6 text-center text-slate-400">No chat enquiries opened yet.</div>
                <?php else: ?>
                    <?php foreach ($recent_chats as $chat): ?>
                        <div class="p-3.5 flex items-center justify-between hover:bg-slate-50">
                            <div>
                                <p class="font-bold text-slate-800"><?= htmlspecialchars($chat['subject']) ?></p>
                                <p class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars(str_replace('_', ' ', $chat['category'])) ?></p>
                            </div>
                            <a href="<?= app_url('customer/chat.php?conversation_id=' . $chat['id']) ?>" class="px-2.5 py-1 bg-cyan-50 text-cyan-800 border border-cyan-200 rounded-lg text-[10px] font-bold">
                                View Chat &rarr;
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
