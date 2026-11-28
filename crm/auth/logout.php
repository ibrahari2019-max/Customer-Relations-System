<?php
/**
 * Logout script
 */
require_once __DIR__ . '/../includes/auth.php';

logout_user();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['flash_toast'] = [
    'type' => 'info',
    'title' => 'Signed Out',
    'message' => 'You have safely signed out of your account.'
];

header("Location: " . app_url('auth/login.php'));
exit();
