<?php
/**
 * Staff Orders Management & Cashier Payments
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff', 'admin']);

$user = get_logged_in_user();
$pdo = get_db_connection();

// Status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['order_status'];

    $pdo->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?")->execute([$new_status, $order_id]);

    $_SESSION['flash_toast'] = [
        'type' => 'success',
        'title' => 'Status Updated',
        'message' => 'Order status updated to ' . strtoupper(str_replace('_', ' ', $new_status))
    ];
    header("Location: " . app_url('staff/orders.php'));
    exit();
}

// Payment record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $order_id = (int)$_POST['order_id'];
    $amount = (float)$_POST['amount'];
    $method = $_POST['payment_method'];

    if ($order_id > 0 && $amount > 0) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if ($order) {
            $new_paid = (float)$order['amount_paid'] + $amount;
            $new_balance = max(0, (float)$order['total_amount'] - $new_paid);
            $pay_status = $new_balance <= 0 ? 'paid' : 'partial';

            $receipt_no = 'IAR-RCP-' . date('Y') . '-' . strtoupper(substr(uniqid(), -4));

            $pdo->beginTransaction();

            $pdo->prepare("INSERT INTO payments (receipt_number, order_id, customer_user_id, amount, payment_method, cashier_user_id, payment_date, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())")
                ->execute([$receipt_no, $order_id, $order['customer_user_id'], $amount, $method, $user['id']]);

            $pdo->prepare("UPDATE orders SET amount_paid = ?, balance_due = ?, payment_status = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$new_paid, $new_balance, $pay_status, $order_id]);

            $pdo->commit();

            $_SESSION['flash_toast'] = [
                'type' => 'success',
                'title' => 'Payment Verified',
                'message' => "Receipt #{$receipt_no}: ₦" . number_format($amount) . " credited to Order #{$order['order_number']}"
            ];
            header("Location: " . app_url('staff/orders.php'));
            exit();
        }
    }
}

// Fetch all orders
$stmt = $pdo->query("SELECT o.*, u.name as customer_name, u.phone as customer_phone, cust.customer_code FROM orders o JOIN users u ON o.customer_user_id = u.id LEFT JOIN customers cust ON u.id = cust.user_id ORDER BY o.id DESC");
$orders = $stmt->fetchAll();

$page_title = 'Orders & Cashier - IAR/ABU Table Water';
$active_nav = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Orders & Cashier Reconciliation</h1>
            <p class="text-xs text-slate-500">Review water production batches, update delivery statuses, and record cashier payments</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <span class="font-bold text-sm text-slate-800">Master Orders Table (<?= count($orders) ?>)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="p-3.5">Order #</th>
                        <th class="p-3.5">Customer</th>
                        <th class="p-3.5">Target Date</th>
                        <th class="p-3.5">Total (₦)</th>
                        <th class="p-3.5">Paid (₦)</th>
                        <th class="p-3.5">Status</th>
                        <th class="p-3.5">Payment</th>
                        <th class="p-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8" class="p-8 text-center text-slate-400">No orders found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="p-3.5 font-bold text-slate-900">#<?= htmlspecialchars($ord['order_number']) ?></td>
                                <td class="p-3.5">
                                    <p class="font-semibold text-slate-800"><?= htmlspecialchars($ord['customer_name']) ?></p>
                                    <span class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($ord['customer_phone']) ?></span>
                                </td>
                                <td class="p-3.5 text-slate-600 font-mono"><?= htmlspecialchars($ord['requested_date']) ?></td>
                                <td class="p-3.5 font-bold font-mono text-slate-900">₦<?= number_format($ord['total_amount']) ?></td>
                                <td class="p-3.5 font-mono text-emerald-700 font-semibold">₦<?= number_format($ord['amount_paid']) ?></td>
                                <td class="p-3.5">
                                    <form method="POST" action="orders.php" class="inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                        <select name="order_status" onchange="this.form.submit()" class="px-2 py-1 border border-slate-200 rounded-lg text-[11px] bg-white font-medium">
                                            <?php foreach (['pending_review', 'confirmed', 'processing', 'ready_for_collection', 'out_for_delivery', 'delivered'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $ord['order_status'] === $st ? 'selected' : '' ?>><?= strtoupper(str_replace('_', ' ', $st)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td class="p-3.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $ord['payment_status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= htmlspecialchars(ucfirst($ord['payment_status'])) ?>
                                    </span>
                                </td>
                                <td class="p-3.5 text-right space-x-1">
                                    <?php if ($ord['payment_status'] !== 'paid'): ?>
                                        <button onclick="openPaymentModal(<?= $ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>', <?= $ord['balance_due'] ?>)" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-lg text-[10px] shadow-2xs">
                                            + Pay
                                        </button>
                                    <?php endif; ?>
                                    <button onclick="window.print()" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10px]">
                                        🖨️
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Record Payment Modal -->
<div id="paymentModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full overflow-hidden border border-slate-200">
        <div class="bg-[#061423] text-white px-5 py-3.5 flex items-center justify-between">
            <span class="text-xs font-bold" id="payModalTitle">Record Cashier Payment</span>
            <button onclick="document.getElementById('paymentModal').classList.add('hidden')" class="text-slate-400 hover:text-white">&times;</button>
        </div>
        <form method="POST" action="orders.php" class="p-5 space-y-3.5 text-xs">
            <input type="hidden" name="action" value="record_payment">
            <input type="hidden" name="order_id" id="payOrderId" value="">

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Amount to Credit (₦) *</label>
                <input type="number" step="100" name="amount" id="payAmount" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold font-mono">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Payment Method</label>
                <select name="payment_method" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                    <option value="bank_transfer">Bank Transfer (Zenith Bank)</option>
                    <option value="pos">Card / POS Terminal</option>
                    <option value="cash">Direct Cash at Cashier Office</option>
                    <option value="cheque">Institutional University Cheque</option>
                </select>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('paymentModal').classList.add('hidden')" class="px-3 py-1.5 border border-slate-300 rounded-xl text-slate-700">Cancel</button>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaymentModal(orderId, orderNumber, balanceDue) {
    document.getElementById('payOrderId').value = orderId;
    document.getElementById('payAmount').value = balanceDue;
    document.getElementById('payModalTitle').textContent = `Record Payment (#${orderNumber})`;
    document.getElementById('paymentModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
