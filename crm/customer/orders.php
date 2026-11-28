<?php
/**
 * Customer Orders List & Receipt Viewer
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user = get_logged_in_user();
$pdo = get_db_connection();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_user_id = ? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$page_title = 'My Orders - IAR/ABU Table Water';
$active_nav = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">My Water Orders</h1>
            <p class="text-xs text-slate-500">Track production, dispatch status, and print institutional receipts</p>
        </div>
        <a href="<?= app_url('customer/order_create.php') ?>" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs rounded-xl shadow transition">
            + Place New Order
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-400 text-xs">
            <p class="text-base font-bold text-slate-700">No orders placed yet</p>
            <p class="mt-1">Order table water bags, bottles, or dispenser refills directly.</p>
            <a href="<?= app_url('customer/order_create.php') ?>" class="mt-4 inline-block px-4 py-2 bg-cyan-600 text-white font-bold rounded-xl">
                Place First Order
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($orders as $ord): 
                // Fetch items
                $stmt_items = $pdo->prepare("SELECT oi.*, p.name as product_name, p.unit_of_measure FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                $stmt_items->execute([$ord['id']]);
                $items = $stmt_items->fetchAll();
            ?>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="p-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center space-x-2">
                            <span class="font-extrabold text-sm text-slate-900">Order #<?= htmlspecialchars($ord['order_number']) ?></span>
                            <span class="text-[11px] text-slate-500 font-mono"><?= substr($ord['created_at'], 0, 16) ?></span>
                        </div>

                        <div class="flex items-center space-x-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-bold bg-cyan-100 text-cyan-800">
                                <?= htmlspecialchars(str_replace('_', ' ', $ord['order_status'])) ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $ord['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                <?= htmlspecialchars(ucfirst($ord['payment_status'])) ?>
                            </span>
                        </div>
                    </div>

                    <div class="p-4 text-xs">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Dispatch Details</p>
                                <p class="font-semibold text-slate-800 mt-0.5"><?= htmlspecialchars(ucfirst($ord['delivery_preference'])) ?></p>
                                <p class="text-slate-500 text-[11px]"><?= htmlspecialchars($ord['delivery_address']) ?></p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-bold text-slate-400">Target Delivery Date</p>
                                <p class="font-semibold text-slate-800 mt-0.5"><?= htmlspecialchars($ord['requested_date']) ?></p>
                            </div>
                            <div class="md:text-right">
                                <p class="text-[10px] uppercase font-bold text-slate-400">Total Invoice</p>
                                <p class="text-base font-extrabold text-slate-900 mt-0.5">₦<?= number_format($ord['total_amount']) ?></p>
                                <p class="text-[11px] text-slate-500 font-mono">Paid: ₦<?= number_format($ord['amount_paid']) ?></p>
                            </div>
                        </div>

                        <!-- Items list -->
                        <div class="border-t border-slate-100 pt-3">
                            <p class="text-[10px] uppercase font-bold text-slate-400 mb-1.5">Items in Order:</p>
                            <div class="space-y-1">
                                <?php foreach ($items as $item): ?>
                                    <div class="flex items-center justify-between text-slate-700 py-0.5">
                                        <span><?= htmlspecialchars($item['product_name']) ?> &times; <?= $item['quantity'] ?></span>
                                        <span class="font-mono text-slate-900 font-medium">₦<?= number_format($item['total_price']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
                        <button onclick="window.print()" class="px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-semibold rounded-lg shadow-2xs">
                            🖨️ Print Receipt
                        </button>
                        <a href="<?= app_url('customer/chat.php') ?>" class="text-cyan-700 hover:underline font-semibold">
                            💬 Message Staff About Order
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
