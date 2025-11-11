<?php
// VM-specific configuration for Cafe Joy
// This file should be copied to config.php on the VM

// Environment detection for VM
$is_vm = false;
$is_local = false;

if (php_sapi_name() === 'cli') {
    // Running from command line - assume local
    $is_local = true;
} else {
    // Running in web context
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $http_host = $_SERVER['HTTP_HOST'] ?? '';
    $server_name = $_SERVER['SERVER_NAME'] ?? '';
    
    // Check for VM environment indicators
    $is_vm = (
        strpos($http_host, '192.168.') !== false ||
        strpos($http_host, '10.0.') !== false ||
        strpos($http_host, '172.16.') !== false ||
        strpos($server_name, '192.168.') !== false ||
        strpos($server_name, '10.0.') !== false ||
        strpos($server_name, '172.16.') !== false
    );
    
    $is_local = in_array($remote_addr, ['127.0.0.1', '::1']) || 
               strpos($http_host, 'localhost') !== false ||
               $is_vm;
}

// Base URL configuration
if ($is_local || $is_vm) {
    if (php_sapi_name() === 'cli') {
        // CLI mode - use localhost
        define('BASE_URL', 'http://localhost/store');
    } else {
        // Web mode - detect protocol and host
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script_name = dirname($_SERVER['SCRIPT_NAME'] ?? '/store');
        define('BASE_URL', $protocol . '://' . $host . $script_name);
    }
} else {
    define('BASE_URL', 'https://cafejoy.shop'); // Your actual domain
}

// Feature flags based on environment
define('EMAIL_ENABLED', false); // Disabled in all environments for demo
define('PDF_EXPORT_ENABLED', !$is_local && !$is_vm); // Only enable PDF in production
define('REQUIRE_EMAIL_VERIFICATION', false); // Skip verification in demo mode

// XML file paths
define('XML_PATH', __DIR__ . '/xml/');
define('PRODUCTS_XML', XML_PATH . 'products.xml');
define('USERS_XML', XML_PATH . 'users.xml');
define('CATEGORIES_XML', XML_PATH . 'categories.xml');
define('ORDERS_XML', XML_PATH . 'orders.xml');
define('PAYMENTS_XML', XML_PATH . 'payments.xml');

// Error reporting
if ($is_local || $is_vm) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Session configuration - must be called before session_start()
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if (!$is_local && !$is_vm) {
        ini_set('session.cookie_secure', 1); // Enable secure cookies in production
    }
}

// Time zone
date_default_timezone_set('Asia/Manila');

// VM-specific settings
if ($is_vm) {
    // Ensure temp directory exists
    $temp_dir = __DIR__ . '/temp';
    if (!is_dir($temp_dir)) {
        mkdir($temp_dir, 0755, true);
    }
    
    // Set appropriate session save path for Windows
    if (php_sapi_name() !== 'cli') {
        $session_path = sys_get_temp_dir() . '/php_sessions';
        if (!is_dir($session_path)) {
            mkdir($session_path, 0755, true);
        }
        ini_set('session.save_path', $session_path);
    }
}
?>
