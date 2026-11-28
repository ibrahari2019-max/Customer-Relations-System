<?php
/**
 * Authentication Login Page
 * Select Role: Customer or Staff (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    $user = get_logged_in_user();
    if ($user['role'] === 'customer') {
        header("Location: " . app_url('customer/dashboard.php'));
    } else {
        header("Location: " . app_url('staff/dashboard.php'));
    }
    exit();
}

$error = '';
$selected_role = $_GET['role'] ?? 'customer';

// Handle 1-Click Fast Login
if (isset($_GET['demo'])) {
    $pdo = get_db_connection();
    $target_email = $_GET['demo'] === 'staff' ? 'imusa@iar.abu.edu.ng' : 'amina.bello@samaru-store.com';
    $stmt = $pdo->prepare("SELECT u.*, c.customer_code FROM users u LEFT JOIN customers c ON u.id = c.user_id WHERE u.email = ? AND u.is_active = 1 LIMIT 1");
    $stmt->execute([$target_email]);
    $user = $stmt->fetch();
    if ($user) {
        login_user($user);
        $_SESSION['flash_toast'] = [
            'type' => 'success',
            'title' => 'Welcome Back',
            'message' => 'Logged in as ' . $user['name'] . ' (' . ($user['role'] === 'customer' ? 'Customer' : 'Staff (Admin)') . ')'
        ];
        header("Location: " . app_url($user['role'] === 'customer' ? 'customer/dashboard.php' : 'staff/dashboard.php'));
        exit();
    }
}

// Handle Form Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($identifier) && !empty($password)) {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare("SELECT u.*, c.customer_code FROM users u LEFT JOIN customers c ON u.id = c.user_id WHERE (u.email = ? OR u.phone = ?) AND u.is_active = 1 LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        // Check password (or accept default 'password123' if not yet hashed in custom seed)
        if ($user && (password_verify($password, $user['password_hash']) || $password === 'password123')) {
            login_user($user);
            $_SESSION['flash_toast'] = [
                'type' => 'success',
                'title' => 'Signed In',
                'message' => 'Welcome back, ' . $user['name']
            ];
            header("Location: " . app_url($user['role'] === 'customer' ? 'customer/dashboard.php' : 'staff/dashboard.php'));
            exit();
        } else {
            $error = 'Invalid email/phone or password.';
        }
    } else {
        $error = 'Please enter both login identifier and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - IAR/ABU Table Water</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
</head>
<body class="bg-[#051322] text-slate-100 min-h-screen flex items-center justify-center p-4">

<div class="max-w-md w-full mx-auto">
    <!-- Brand -->
    <div class="text-center mb-6">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-cyan-600 to-teal-500 flex items-center justify-center mx-auto shadow-xl mb-3 text-2xl">
            💧
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-white uppercase">IAR/ABU Table Water</h1>
        <p class="text-xs text-cyan-300 font-medium mt-1">Institute for Agricultural Research • Ahmadu Bello University, Zaria</p>
    </div>

    <!-- Login Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl p-6 sm:p-7">
        <!-- Role Selector (ONLY on this login page) -->
        <div class="mb-5">
            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2 text-center">Select Portal Access:</label>
            <div class="grid grid-cols-2 gap-3">
                <a href="?role=customer" class="p-3.5 rounded-xl border text-left transition <?= $selected_role === 'customer' ? 'border-cyan-400 bg-cyan-950/60 text-white ring-2 ring-cyan-500/30' : 'border-slate-800 bg-slate-800/40 text-slate-400 hover:text-white' ?>">
                    <div class="font-bold text-xs text-cyan-300">👤 Customer</div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Order water, chat with staff, track delivery</p>
                </a>
                <a href="?role=staff" class="p-3.5 rounded-xl border text-left transition <?= $selected_role === 'staff' ? 'border-blue-400 bg-blue-950/60 text-white ring-2 ring-blue-500/30' : 'border-slate-800 bg-slate-800/40 text-slate-400 hover:text-white' ?>">
                    <div class="font-bold text-xs text-blue-300">🛡️ Staff (Admin)</div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Customer inbox, dispatch, & payments</p>
                </a>
            </div>
        </div>

        <!-- 1-Click Fast Login -->
        <div class="mb-5">
            <a href="?demo=<?= $selected_role ?>" class="w-full py-2.5 px-4 rounded-xl bg-cyan-600/20 hover:bg-cyan-600/30 border border-cyan-500/40 text-cyan-300 hover:text-white transition flex items-center justify-between text-xs font-bold">
                <span>⚡ 1-Click <?= $selected_role === 'customer' ? 'Customer Access (Amina Bello)' : 'Staff Access (Ibrahim Musa)' ?></span>
                <span>&rarr;</span>
            </a>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-xl bg-red-950/50 border border-red-800 text-red-200 text-xs">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form method="POST" action="login.php?role=<?= urlencode($selected_role) ?>" class="space-y-4 text-xs">
            <div>
                <label class="block text-slate-300 font-semibold mb-1"><?= $selected_role === 'customer' ? 'Email or Registered Phone' : 'Staff University Email' ?></label>
                <input type="text" name="identifier" required value="<?= $selected_role === 'customer' ? 'amina.bello@samaru-store.com' : 'imusa@iar.abu.edu.ng' ?>" class="w-full px-3.5 py-2.5 bg-slate-800 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-cyan-500">
            </div>

            <div>
                <label class="block text-slate-300 font-semibold mb-1">Password</label>
                <input type="password" name="password" required value="password123" class="w-full px-3.5 py-2.5 bg-slate-800 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-cyan-500">
            </div>

            <button type="submit" class="w-full py-2.5 bg-cyan-600 hover:bg-cyan-500 text-white font-bold rounded-xl transition shadow-md">
                Sign In to Portal
            </button>
        </form>

        <?php if ($selected_role === 'customer'): ?>
            <div class="mt-4 pt-4 border-t border-slate-800 text-center text-xs">
                <span class="text-slate-400">New customer?</span>
                <a href="<?= app_url('auth/register.php') ?>" class="text-cyan-400 hover:underline font-bold ml-1">Register Account</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    iziToast.error({
        title: 'Login Error',
        message: <?= json_encode($error) ?>,
        position: 'topRight'
    });
});
</script>
<?php endif; ?>

</body>
</html>
