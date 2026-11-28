<?php
/**
 * Staff Customers Directory
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff', 'admin']);

$pdo = get_db_connection();

$stmt = $pdo->query("SELECT u.id, u.name, u.email, u.phone, u.created_at, c.customer_code, c.category, c.business_name, c.delivery_address,
                     (SELECT COUNT(*) FROM orders WHERE customer_user_id = u.id) as total_orders,
                     (SELECT COALESCE(SUM(amount_paid), 0) FROM orders WHERE customer_user_id = u.id) as total_spent
                     FROM users u 
                     JOIN customers c ON u.id = c.user_id 
                     WHERE u.role = 'customer' 
                     ORDER BY u.id DESC");
$customers = $stmt->fetchAll();

$page_title = 'Customers Directory - IAR/ABU Table Water Staff';
$active_nav = 'customers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Registered Customers Directory</h1>
        <p class="text-xs text-slate-500">View customer profiles, contact numbers, order volumes, and lifetime spend</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="p-3.5">Customer ID</th>
                        <th class="p-3.5">Customer Name & Category</th>
                        <th class="p-3.5">Contact Info</th>
                        <th class="p-3.5">Delivery Address</th>
                        <th class="p-3.5">Orders</th>
                        <th class="p-3.5">Lifetime Spend</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($customers as $c): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-3.5 font-bold font-mono text-cyan-800"><?= htmlspecialchars($c['customer_code']) ?></td>
                            <td class="p-3.5">
                                <p class="font-bold text-slate-900"><?= htmlspecialchars($c['name']) ?></p>
                                <span class="px-1.5 py-0.2 rounded text-[10px] uppercase font-bold bg-slate-100 text-slate-600">
                                    <?= htmlspecialchars(ucfirst($c['category'])) ?>
                                </span>
                            </td>
                            <td class="p-3.5">
                                <p class="text-slate-800 font-medium"><?= htmlspecialchars($c['phone']) ?></p>
                                <p class="text-slate-400 text-[11px]"><?= htmlspecialchars($c['email']) ?></p>
                            </td>
                            <td class="p-3.5 text-slate-600 max-w-xs truncate"><?= htmlspecialchars($c['delivery_address']) ?></td>
                            <td class="p-3.5 font-bold text-slate-800"><?= (int)$c['total_orders'] ?></td>
                            <td class="p-3.5 font-bold font-mono text-emerald-700">₦<?= number_format((float)$c['total_spent']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
