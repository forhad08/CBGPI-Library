<?php
// শুধু "php -S localhost:8000 router.php" দিয়ে চালানোর জন্য। Apache/XAMPP-এ লাগে না।
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/(assets/[\w\-]+\.(css|js)|uploads/logo\.(png|jpg))$#', $path)) return false;
if ($path === '/' || $path === '/index.php') { require __DIR__ . '/index.php'; return true; }
http_response_code(404); echo 'Not found';
