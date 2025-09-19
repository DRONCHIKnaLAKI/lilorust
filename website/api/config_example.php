<?php
// Пример конфигурации для хостинга
// Скопируйте этот файл как config.php и настройте под ваш хостинг

// Настройки базы данных (получите в панели хостинга)
define('DB_HOST', 'localhost');                    // Обычно localhost
define('DB_NAME', 'your_username_rust_shop');      // Имя БД от хостинга
define('DB_USER', 'your_username_rustshop_user');  // Пользователь БД
define('DB_PASS', 'your_secure_password');         // Пароль БД

// API настройки
define('API_KEY', 'your-secret-api-key-here');     // Сгенерируйте случайный ключ
define('STEAM_API_KEY', 'your-steam-api-key');     // Получите на steamcommunity.com

// Настройки магазина
define('SHOP_NAME', 'Rust Shop');
define('SHOP_URL', 'https://your-domain.com');     // Ваш домен
define('SHOP_EMAIL', 'support@your-domain.com');   // Email поддержки

// Настройки платежей
define('PAYMENT_METHODS', ['qiwi', 'yandex', 'webmoney', 'card']);
define('CURRENCY', 'RUB');
define('EXCHANGE_RATE', 75.0);

// Безопасность
define('JWT_SECRET', 'your-jwt-secret-key');       // Сгенерируйте случайный ключ
define('ENCRYPTION_KEY', 'your-encryption-key');   // Сгенерируйте случайный ключ

// Настройки Rust сервера
define('RUST_SERVER_IP', '127.0.0.1:28015');      // IP вашего Rust сервера
define('RUST_SERVER_NAME', 'GUA MAIN');

// Уведомления
define('SEND_EMAIL_NOTIFICATIONS', true);
define('SEND_DISCORD_NOTIFICATIONS', false);
define('DISCORD_WEBHOOK_URL', '');                 // Discord webhook (опционально)

// Кэш
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 3600);

// Отчеты об ошибках (отключите на продакшене)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Часовой пояс
date_default_timezone_set('Europe/Moscow');

// CORS настройки
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Обработка preflight запросов
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>
