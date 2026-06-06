<?php
declare(strict_types=1);

// App
define('APP_ENV', 'local'); // local | production
define('APP_NAME', 'Deepsea Zoo Admin');

// Base URL (best effort for XAMPP/Apache)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE_URL', $scheme . '://' . $host . $scriptDir);

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'deepseaZoo');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// SMTP Newsletter (PHPMailer)
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);

define('SMTP_USER', 'webdeepseazoo@gmail.com');
define('SMTP_PASS', 'deepseazooadmin');

define('SMTP_FROM_EMAIL', 'webdeepseazoo@gmail.com');
define('SMTP_FROM_NAME', 'Deepsea Zoo');

define('SMTP_ENCRYPTION', 'tls');

// 0 = off, 1 = client messages, 2 = client + server (hanya untuk debugging)
define('SMTP_DEBUG', 0);

// Override SMTP / DB di file ini (salin dari config.local.php.example)
$configLocal = __DIR__ . '/config.local.php';
if (is_file($configLocal)) {
  require $configLocal;
}