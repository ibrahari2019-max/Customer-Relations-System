<?php
/**
 * Customer Registration Page
 */
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    header("Location: " . app_url('customer/dashboard.php'));
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $category = $_POST['category'] ?? 'individual';
    $business_name = trim($_POST['business_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? 'password123';

    if (!empty($name) && !empty($email) && !empty($phone) && !empty($address)) {
        try {
            $pdo = get_db_connection();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt->execute([$name, $email, $phone, $hash]);
            $user_id = $pdo->lastInsertId();

            $customer_code = 'IAR-CUST-2026-' . str_pad($user_id, 3, '0', STR_PAD_LEFT);
            $stmt2 = $pdo->prepare("INSERT INTO customers (user_id, customer_code, category, business_name, delivery_address) VALUES (?, ?, ?, ?, ?)");
            $stmt2->execute([$user_id, $customer_code, $category, $business_name, $address]);

            $pdo->commit();

            // Auto-login
            login_user([
                'id' => $user_id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'role' => 'customer',
                'customer_code' => $customer_code
            ]);

            $_SESSION['flash_toast'] = [
                'type' => 'success',
                'title' => 'Registration Complete',
                'message' => 'Welcome ' . $name . '! Your Customer ID is ' . $customer_code
            ];

            header("Location: " . app_url('customer/dashboard.php'));
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Email or phone already registered. Please try logging in.';
        }
    } else {
        $error = 'Please fill out all required fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - IAR/ABU Table Water</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
</head>
<body class="bg-[#051322] text-slate-100 min-h-screen flex items-center justify-center p-4">

<div class="max-w-lg w-full mx-auto">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-extrabold text-white uppercase">New Customer Account</h1>
        <p class="text-xs text-cyan-300 font-medium mt-1">Register for IAR/ABU Table Water Customer Portal</p>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl p-6">
        <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-xl bg-red-950/50 border border-red-800 text-red-200 text-xs">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-3.5 text-xs">
            <div>
                <label class="block text-slate-300 font-semibold mb-1">Full Name *</label>
                <input type="text" name="name" required placeholder="e.g. Dr. Aliyu Usman" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Email Address *</label>
                    <input type="email" name="email" required placeholder="aliyu@example.com" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
                </div>
                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Phone Number *</label>
                    <input type="tel" name="phone" required placeholder="08012345678" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Category</label>
                    <select name="category" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
                        <option value="individual">Individual / Residential</option>
                        <option value="retailer">Retailer / Store Owner</option>
                        <option value="distributor">Wholesale Distributor</option>
                        <option value="institution">ABU Faculty / Department</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-300 font-semibold mb-1">Business / Department</label>
                    <input type="text" name="business_name" placeholder="Optional enterprise name" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
                </div>
            </div>

            <div>
                <label class="block text-slate-300 font-semibold mb-1">Delivery Address *</label>
                <input type="text" name="address" required placeholder="e.g. Area BZ, ABU Main Campus, Samaru" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block text-slate-300 font-semibold mb-1">Account Password</label>
                <input type="password" name="password" required value="password123" class="w-full px-3.5 py-2 bg-slate-800 border border-slate-700 rounded-xl text-white">
            </div>

            <button type="submit" class="w-full py-2.5 bg-cyan-600 hover:bg-cyan-500 text-white font-bold rounded-xl transition shadow-md mt-2">
                Create Customer Account
            </button>
        </form>

        <div class="mt-4 pt-4 border-t border-slate-800 text-center text-xs">
            <span class="text-slate-400">Already registered?</span>
            <a href="<?= app_url('auth/login.php?role=customer') ?>" class="text-cyan-400 hover:underline font-bold ml-1">Sign In</a>
        </div>
    </div>
</div>

</body>
</html>
