<?php
/**
 * IAR/ABU Table Water Customer Portal & CRM System
 * Institute for Agricultural Research, Ahmadu Bello University, Zaria, Nigeria
 * Entry Point Router
 */

require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    header("Location: auth/login.php");
    exit();
}

$user = get_logged_in_user();

// Route based on role
if ($user['role'] === 'customer') {
    header("Location: customer/dashboard.php");
} elseif ($user['role'] === 'staff') {
    header("Location: staff/dashboard.php");
} elseif ($user['role'] === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: auth/login.php");
}
exit();
