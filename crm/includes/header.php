<?php
/**
 * Shared Header Template for IAR/ABU Table Water CRM & Customer Portal
 */
require_once __DIR__ . '/auth.php';
$user = get_logged_in_user();
$is_customer = $user && $user['role'] === 'customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'IAR/ABU Table Water Portal') ?></title>
    <!-- Tailwind CSS CDN for instant zero-config styling in XAMPP -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- iziToast CDN for beautiful toast notifications -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">

<?php if ($user): ?>
<header class="bg-[#061423] text-white border-b border-cyan-950/80 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-14">
            <!-- Brand -->
            <div class="flex items-center space-x-3">
                <a href="<?= app_url($is_customer ? 'customer/dashboard.php' : 'staff/dashboard.php') ?>" class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-500 to-teal-700 flex items-center justify-center text-white font-bold text-sm shadow">
                        💧
                    </div>
                    <div>
                        <div class="flex items-center space-x-1.5">
                            <span class="font-bold text-sm text-white">IAR/ABU Table Water</span>
                            <span class="px-1.5 py-0.2 text-[9px] uppercase font-bold bg-cyan-950 text-cyan-300 border border-cyan-800/60 rounded">ABU Zaria</span>
                        </div>
                        <p class="text-[10px] text-cyan-300/75 hidden md:block">Institute for Agricultural Research</p>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <nav class="hidden md:flex items-center space-x-1 text-xs">
                <?php if ($is_customer): ?>
                    <a href="<?= app_url('customer/dashboard.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'dashboard' ? 'bg-cyan-900/60 text-cyan-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Overview</a>
                    <a href="<?= app_url('customer/chat.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'chat' ? 'bg-cyan-900/60 text-cyan-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Chat with Staff</a>
                    <a href="<?= app_url('customer/order_create.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'order_create' ? 'bg-cyan-900/60 text-cyan-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Order Water</a>
                    <a href="<?= app_url('customer/orders.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'orders' ? 'bg-cyan-900/60 text-cyan-300 font-bold' : 'text-slate-300 hover:text-white' ?>">My Orders</a>
                    <a href="<?= app_url('customer/complaints.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'complaints' ? 'bg-cyan-900/60 text-cyan-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Complaints</a>
                <?php else: ?>
                    <a href="<?= app_url('staff/dashboard.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'dashboard' ? 'bg-emerald-900/60 text-emerald-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Overview</a>
                    <a href="<?= app_url('staff/inbox.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'inbox' ? 'bg-emerald-900/60 text-emerald-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Customer Inbox</a>
                    <a href="<?= app_url('staff/orders.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'orders' ? 'bg-emerald-900/60 text-emerald-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Orders & Cashier</a>
                    <a href="<?= app_url('staff/customers.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'customers' ? 'bg-emerald-900/60 text-emerald-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Customers</a>
                    <a href="<?= app_url('staff/complaints.php') ?>" class="px-3 py-1.5 rounded-lg <?= ($active_nav ?? '') === 'complaints' ? 'bg-emerald-900/60 text-emerald-300 font-bold' : 'text-slate-300 hover:text-white' ?>">Complaints Desk</a>
                <?php endif; ?>
            </nav>

            <!-- User Badge & Sign Out (NO TOGGLE BUTTONS) -->
            <div class="flex items-center space-x-2.5">
                <div class="flex items-center space-x-2 px-3 py-1 rounded-full bg-slate-900 border border-slate-800 text-xs">
                    <span class="w-2 h-2 rounded-full <?= $is_customer ? 'bg-cyan-400' : 'bg-emerald-400' ?>"></span>
                    <span class="font-semibold text-slate-200"><?= htmlspecialchars($user['name']) ?></span>
                    <span class="px-1.5 py-0.2 rounded text-[9px] uppercase font-bold <?= $is_customer ? 'bg-cyan-950 text-cyan-300 border border-cyan-800/60' : 'bg-emerald-950 text-emerald-300 border border-emerald-800/60' ?>">
                        <?= $is_customer ? 'Customer' : 'Staff (Admin)' ?>
                    </span>
                </div>

                <a href="<?= app_url('auth/logout.php') ?>" class="px-3 py-1.5 rounded-lg bg-red-950/40 hover:bg-red-900/60 text-red-300 hover:text-white border border-red-800/50 transition text-xs font-semibold">
                    Sign Out
                </a>
            </div>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8">
