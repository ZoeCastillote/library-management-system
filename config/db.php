<?php
declare(strict_types=1);

// App settings
date_default_timezone_set((string) (getenv('APP_TIMEZONE') ?: 'Asia/Manila'));
if (!defined('APP_NAME')) {
    define('APP_NAME', 'STI eLM Library');
    define('DAILY_FINE_RATE', 15.00);
    define('LOAN_PERIOD_DAYS', 14);
    define('APP_BASE_URL', rtrim((string) (getenv('APP_BASE_URL') ?: '/library-management-system'), '/'));
}

// Connect to MySQL
$dbHost = (string) (getenv('DB_HOST') ?: '127.0.0.1');
$dbUser = (string) (getenv('DB_USER') ?: 'root');
$dbPass = (string) (getenv('DB_PASS') ?: '');
$dbName = (string) (getenv('DB_NAME') ?: 'library_management');
$dbPort = (int) (getenv('DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);

if (!$conn) {
    error_log('Library database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Database connection failed. Check the database settings and try again.');
}

mysqli_set_charset($conn, 'utf8mb4');

// Start a protected session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
