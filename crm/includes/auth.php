<?php
/**
 * Session Authentication and Role-Based Access Control (RBAC)
 * IAR/ABU Table Water Customer Portal & CRM
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function get_logged_in_user(): ?array {
    if (!is_logged_in()) return null;
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: " . app_url('auth/login.php'));
        exit();
    }
}

function require_role(array|string $roles): void {
    require_login();
    $roles = (array) $roles;
    $current_role = $_SESSION['user']['role'] ?? '';
    if (!in_array($current_role, $roles, true)) {
        http_response_code(403);
        die("403 Forbidden: You do not have permission to access this area.");
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'role' => $user['role'],
        'customer_code' => $user['customer_code'] ?? null,
    ];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
