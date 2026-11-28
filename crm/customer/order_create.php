<?php
/**
 * Customer Water Order Placement Form
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user = get_logged_in_user();
$pdo = get_db_connection();

// Fetch products
$stmt = $pdo->query("SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC");
$products = $stmt->fetchAll();

// Fetch customer details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE user_id = ? LIMIT 1");
$stmt->execute([$user['id']]);
$customer_profile = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantities = $_POST['qty'] ?? [];
    $delivery_pref = $_POST['delivery_preference'] ?? 'delivery';
    $address = trim($_POST['delivery_address'] ?? ($customer_profile['delivery_address'] ?? 'Samaru, Zaria'));
    $requested_date = $_POST['requested_date'] ?? date('Y-m-d', strtotime('+1 day'));
    $notes = trim($_POST['customer_notes'] ?? '');

    $has_items = false;
    $subtotal = 0;
    $items_to_insert = [];

    foreach ($products as $prod) {
        $q = (int)($quantities[$prod['id']] ?? 0);
        if ($q > 0) {
            $has_items = true;
            $line_total = $q * (float)$prod['unit_price'];
            $subtotal += $line_total;
            $items_to_insert[] = [
                'product_id' => $prod['id'],
                'unit_price' => $prod['unit_price'],
                'quantity' => $q,
                'total_price' => $line_total
            ];
        }
    }

    if ($has_items) {
        try {
            $delivery_fee = $delivery_pref === 'delivery' ? 1500.00 : 0.00;
            $total_amount = $subtotal + $delivery_fee;
            $order_number = 'IAR-ORD-2026-' . strtoupper(substr(uniqid(), -5));

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO orders (order_number, customer_user_id, total_amount, amount_paid, balance_due, order_status, payment_status, delivery_preference, delivery_address, requested_date, customer_notes, created_at, updated_at) VALUES (?, ?, ?, 0.00, ?, 'pending_review', 'unpaid', ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$order_number, $user['id'], $total_amount, $total_amount, $delivery_pref, $address, $requested_date, $notes]);
            $order_id = $pdo->lastInsertId();

            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
            foreach ($items_to_insert as $item) {
                $stmt_item->execute([$order_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['total_price']]);
            }

            $pdo->commit();

            $_SESSION['flash_toast'] = [
                'type' => 'success',
                'title' => 'Order Submitted',
                'message' => 'Order #' . $order_number . ' created successfully! Total: ₦' . number_format($total_amount)
            ];

            header("Location: " . app_url('customer/orders.php'));
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Error saving order: ' . $e->getMessage();
        }
    } else {
        $error = 'Please enter at least 1 unit quantity for any table water product.';
    }
}

$page_title = 'Place Water Order - IAR/ABU Table Water';
$active_nav = 'order_create';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Place Table Water Order</h1>
            <p class="text-xs text-slate-500">Institute for Agricultural Research, Ahmadu Bello University, Zaria</p>
        </div>
        <a href="<?= app_url('customer/orders.php') ?>" class="text-xs text-cyan-700 hover:underline font-semibold">
            &larr; Back to My Orders
        </a>
    </div>

    <?php if ($error): ?>
        <div class="p-3.5 rounded-xl bg-red-100 border border-red-300 text-red-800 text-xs">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="order_create.php" id="orderForm" class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <!-- Products Selection -->
        <div>
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">1. Select Products & Quantities</h3>
            <div class="space-y-3">
                <?php foreach ($products as $prod): ?>
                    <div class="p-4 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-cyan-400 transition">
                        <div>
                            <p class="font-bold text-sm text-slate-900"><?= htmlspecialchars($prod['name']) ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($prod['description'] ?? '') ?></p>
                            <span class="inline-block mt-1 font-mono font-bold text-cyan-800 text-xs">₦<?= number_format($prod['unit_price']) ?> / <?= htmlspecialchars($prod['unit_of_measure']) ?></span>
                        </div>

                        <div class="flex items-center space-x-2">
                            <label class="text-xs text-slate-600 font-semibold">Qty:</label>
                            <input type="number" name="qty[<?= $prod['id'] ?>]" min="0" value="<?= $prod['id'] == 1 ? 20 : 0 ?>" data-price="<?= $prod['unit_price'] ?>" class="item-qty w-20 px-3 py-1.5 border border-slate-300 rounded-lg text-center font-bold text-slate-900 focus:ring-2 focus:ring-cyan-500">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Logistics & Delivery -->
        <div class="pt-4 border-t border-slate-200">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">2. Delivery Logistics</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Dispatch Method</label>
                    <select name="delivery_preference" id="deliveryPref" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                        <option value="delivery">Campus Delivery (+₦1,500)</option>
                        <option value="collection">Self-Collection at Plant (₦0)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Preferred Date</label>
                    <input type="date" name="requested_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>

            <div class="mt-4 text-xs">
                <label class="block text-slate-700 font-semibold mb-1">Delivery Address</label>
                <input type="text" name="delivery_address" value="<?= htmlspecialchars($customer_profile['delivery_address'] ?? 'Samaru, Zaria') ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>

            <div class="mt-4 text-xs">
                <label class="block text-slate-700 font-semibold mb-1">Special Notes (Optional)</label>
                <textarea name="customer_notes" rows="2" placeholder="e.g. Call driver upon arrival at faculty entrance..." class="w-full px-3 py-2 border border-slate-300 rounded-xl resize-none"></textarea>
            </div>
        </div>

        <!-- Real-time Cost Summary -->
        <div class="pt-4 border-t border-slate-200 bg-slate-50 p-4 rounded-xl">
            <div class="flex items-center justify-between text-xs text-slate-600 mb-1">
                <span>Products Subtotal:</span>
                <span id="subtotalDisplay" class="font-bold text-slate-900">₦0</span>
            </div>
            <div class="flex items-center justify-between text-xs text-slate-600 mb-2">
                <span>Logistics Fee:</span>
                <span id="deliveryFeeDisplay" class="font-bold text-slate-900">₦1,500</span>
            </div>
            <div class="flex items-center justify-between text-base font-extrabold text-cyan-900 pt-2 border-t border-slate-200">
                <span>Total Amount:</span>
                <span id="totalDisplay">₦0</span>
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-gradient-to-r from-cyan-600 to-teal-600 hover:from-cyan-500 hover:to-teal-500 text-white font-bold text-sm rounded-xl transition shadow">
            Confirm and Submit Order
        </button>
    </form>
</div>

<script>
function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.item-qty').forEach(input => {
        const qty = parseInt(input.value) || 0;
        const price = parseFloat(input.dataset.price) || 0;
        subtotal += qty * price;
    });

    const isDelivery = document.getElementById('deliveryPref').value === 'delivery';
    const deliveryFee = isDelivery ? 1500 : 0;
    const total = subtotal + deliveryFee;

    document.getElementById('subtotalDisplay').textContent = '₦' + subtotal.toLocaleString();
    document.getElementById('deliveryFeeDisplay').textContent = '₦' + deliveryFee.toLocaleString();
    document.getElementById('totalDisplay').textContent = '₦' + total.toLocaleString();
}

document.querySelectorAll('.item-qty').forEach(el => el.addEventListener('input', calculateTotal));
document.getElementById('deliveryPref').addEventListener('change', calculateTotal);
calculateTotal();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
