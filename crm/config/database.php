<?php
/**
 * Database Configuration & Portable Routing Engine
 * IAR/ABU Table Water Customer Portal & CRM
 * Institute for Agricultural Research, Ahmadu Bello University, Zaria
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'iar_abu_crm');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns shared PDO connection with UTF-8 support and exception handling
 */
function get_db_connection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Ensure database exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `" . DB_NAME . "`");
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("Database Connection Error. Please verify XAMPP MySQL service is running.");
        }
    }
    return $pdo;
}

/**
 * Generates portable URLs that work in any directory depth or virtual host
 */
function app_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $pos = strpos($script_path, '/iar-abu-crm');
        if ($pos !== false) {
            $base = substr($script_path, 0, $pos + 12);
        } else {
            $parts = explode('/', trim($script_path, '/'));
            $base = !empty($parts[0]) && !in_array($parts[0], ['auth', 'customer', 'staff', 'admin', 'api', 'includes', 'config']) ? '/' . $parts[0] : '';
        }
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
