<?php
// Configuration file for Rust Shop API

// Database settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'rust_shop');
define('DB_USER', 'username');
define('DB_PASS', 'password');

// API settings
define('API_KEY', 'your-secret-api-key');
define('STEAM_API_KEY', 'your-steam-api-key');

// Shop settings
define('SHOP_NAME', 'Rust Shop');
define('SHOP_URL', 'https://your-shop.com');
define('SHOP_EMAIL', 'support@your-shop.com');

// Payment settings
define('PAYMENT_METHODS', ['qiwi', 'yandex', 'webmoney', 'card']);
define('CURRENCY', 'RUB');
define('EXCHANGE_RATE', 75.0); // 1 USD = 75 RUB

// Security settings
define('JWT_SECRET', 'your-jwt-secret-key');
define('ENCRYPTION_KEY', 'your-encryption-key');

// Rust server settings
define('RUST_SERVER_IP', '127.0.0.1:28015');
define('RUST_SERVER_NAME', 'GUA MAIN');

// Notification settings
define('SEND_EMAIL_NOTIFICATIONS', true);
define('SEND_DISCORD_NOTIFICATIONS', false);
define('DISCORD_WEBHOOK_URL', '');

// Cache settings
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 3600); // 1 hour

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Europe/Moscow');

// CORS settings
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>
