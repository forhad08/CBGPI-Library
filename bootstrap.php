<?php
declare(strict_types=1);
define('APP', __DIR__);
define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Dhaka');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');

session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('cbpilib');
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require APP . '/db.php';
require APP . '/helpers.php';
require APP . '/library.php';
require APP . '/layout.php';

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo '<meta charset="utf-8"><p style="font-family:sans-serif;padding:2rem">কিছু একটা সমস্যা হয়েছে। আগের পেজে ফিরে আবার চেষ্টা করুন।</p>';
});
