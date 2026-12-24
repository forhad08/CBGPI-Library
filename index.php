<?php
require __DIR__ . '/app/bootstrap.php';

$routes = [
    // পাবলিক
    'home' => ['public', null], 'catalog' => ['public', null], 'book' => ['public', null],
    'login' => ['public', null], 'my' => ['member', null], 'logout' => ['public', null],
    // লাইব্রেরি স্টাফ
    'desk' => ['staff', null], 'issue' => ['staff', null], 'return' => ['staff', null], 'slip' => ['staff', null],
    'books' => ['staff', null], 'book_edit' => ['staff', null], 'labels' => ['staff', null],
    'members' => ['staff', null], 'member' => ['staff', null], 'member_edit' => ['staff', null],
    'requests' => ['staff', null], 'reports' => ['staff', null], 'import' => ['staff', null],
    'settings' => ['staff', null], 'lookup' => ['staff', null],
];

$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'home';

if (!is_installed()) {
    require APP . '/pages/setup.php';
    exit;
}
if (!isset($routes[$p])) {
    http_response_code(404);
    $p = '404';
} else {
    if ($routes[$p][0] === 'staff' && !staff()) redirect('login', ['as' => 'staff']);
    if ($routes[$p][0] === 'member' && !member()) redirect('login');
}
if (is_post()) csrf_check();
require APP . "/pages/$p.php";
