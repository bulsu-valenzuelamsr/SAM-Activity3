<?php
// Environment detection
$is_local = false;
if (php_sapi_name() === 'cli') {
    // Running from command line - assume local
    $is_local = true;
} else {
    // Running in web context
    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $http_host = $_SERVER['HTTP_HOST'] ?? '';
    
    $is_local = in_array($remote_addr, ['127.0.0.1', '::1']) || 
               strpos($http_host, 'localhost') !== false ||
               strpos($http_host, '192.168.') !== false ||
               strpos($http_host, '10.0.') !== false ||
               strpos($http_host, '172.16.') !== false;
}

// Base URL configuration
if ($is_local) {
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
define('PDF_EXPORT_ENABLED', !$is_local); // Only enable PDF in production
define('REQUIRE_EMAIL_VERIFICATION', false); // Skip verification in demo mode

// XML file paths
define('XML_PATH', __DIR__ . '/xml/');
define('PRODUCTS_XML', XML_PATH . 'products.xml');
define('USERS_XML', XML_PATH . 'users.xml');
define('CATEGORIES_XML', XML_PATH . 'categories.xml');
define('ORDERS_XML', XML_PATH . 'orders.xml');
define('PAYMENTS_XML', XML_PATH . 'payments.xml');

// Error reporting
if ($is_local) {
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
    if (!$is_local) {
        ini_set('session.cookie_secure', 1); // Enable secure cookies in production
    }
}

// Time zone
date_default_timezone_set('Asia/Manila');
?>
