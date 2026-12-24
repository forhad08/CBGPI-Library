<?php
function icon(string $n): string {
    $p = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/>',
        'home' => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
        'out' => '<path d="M5 4h9v4M14 16v4H5V4"/><path d="M10 12h11M17 8l4 4-4 4"/>',
        'in' => '<path d="M10 8V4h9v16h-9v-4"/><path d="M3 12h11M10 8l4 4-4 4"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h14v15H6a2 2 0 0 0-2 2z"/><path d="M4 20a1 1 0 0 0 1 1h15v-3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'bell' => '<path d="M6 16V10a6 6 0 0 1 12 0v6l2 2H4zM10 21h4"/>',
        'chart' => '<path d="M4 4v16h16M8 16v-5M13 16V8M18 16v-3"/>',
        'gear' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function head_html(string $title): void { ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wdth,wght@75..100,500..700&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="uploads/logo.png">
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<?php }

function flashes(): void {
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg])
        echo '<div class="notice ' . e($type) . '" role="status"><span>' . e($msg) . '</span><button type="button" data-close aria-label="বন্ধ করুন">×</button></div>';
    unset($_SESSION['flash']);
}

function brand(): string {
    $logo = setting('logo');
    $mark = $logo ? '<img class="mark" src="uploads/' . e($logo) . '" alt="">' : '<span class="mark">' . icon('book') . '</span>';
    return '<a class="brand" href="' . url(staff() ? 'desk' : 'home') . '">' . $mark . '<span><b>' . e(setting('institute')) . '</b><small>' . e(setting('library_name')) . '</small></span></a>';
}

function public_top(string $title, string $active = ''): void {
    head_html($title . ' | ' . setting('institute')); ?>
<body class="public">
<a class="skip" href="#main">মূল অংশে যান</a>
<header class="topbar"><div class="wrap">
    <?= brand() ?>
    <nav>
        <a <?= $active === 'home' ? 'aria-current="page"' : '' ?> href="<?= url('home') ?>">প্রচ্ছদ</a>
        <a <?= $active === 'catalog' ? 'aria-current="page"' : '' ?> href="<?= url('catalog') ?>">বইয়ের তালিকা</a>
        <?php if (staff()): ?><a class="btn small" href="<?= url('desk') ?>">লাইব্রেরি ডেস্ক</a>
        <?php elseif (member()): ?><a class="btn small" href="<?= url('my') ?>">আমার বই</a>
        <?php else: ?><a class="btn small" href="<?= url('login') ?>">লগইন</a><?php endif ?>
    </nav>
</div></header>
<main id="main">
<div class="wrap"><?php flashes() ?></div>
<?php }

function public_bottom(): void { ?>
</main>
<footer class="foot"><div class="wrap">
    <div><b><?= e(setting('institute')) ?></b><p><?= e(setting('address')) ?></p></div>
    <div><b>খোলা থাকে</b><p><?= nl2br(e(setting('hours'))) ?></p></div>
    <?php if (setting('phone') || setting('email')): ?><div><b>যোগাযোগ</b><p><?= e(setting('phone')) ?><br><?= e(setting('email')) ?></p></div><?php endif ?>
</div></footer>
</body></html>
<?php }

function admin_top(string $title, string $active, string $actions = ''): void {
    $waiting = (int) val("SELECT COUNT(*) FROM requests WHERE status='waiting'");
    $nav = [['desk','আজকের ডেস্ক','home'], ['issue','বই ইস্যু','out'], ['return','বই ফেরত','in'], ['books','বই','book'],
            ['members','সদস্য','users'], ['requests','অনুরোধ','bell'], ['reports','রিপোর্ট','chart'], ['settings','সেটিংস','gear']];
    head_html($title . ' | লাইব্রেরি ডেস্ক'); ?>
<body class="admin">
<a class="skip" href="#main">মূল অংশে যান</a>
<aside class="side" id="side">
    <?= brand() ?>
    <nav>
    <?php foreach ($nav as [$k, $label, $ic]): ?>
        <a href="<?= url($k) ?>" <?= $active === $k ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= $label ?></span><?php if ($k === 'requests' && $waiting): ?><em><?= bn($waiting) ?></em><?php endif ?></a>
    <?php endforeach ?>
    </nav>
    <div class="who">
        <b><?= e(staff()['name']) ?></b>
        <a href="<?= url('home') ?>">পাবলিক সাইট দেখুন</a>
        <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="link">লগআউট</button></form>
    </div>
</aside>
<div class="shell">
<header class="head">
    <button type="button" class="menu-btn" data-menu aria-label="মেনু" aria-controls="side"><?= icon('menu') ?></button>
    <h1><?= e($title) ?></h1>
    <div class="actions"><?= $actions ?></div>
</header>
<main id="main">
<?php if (setting('demo') === '1'): ?><p class="demo">এখন নমুনা ডেটা দেখানো হচ্ছে। আসল কাজ শুরুর আগে <a href="<?= url('settings') ?>#demo">নমুনা ডেটা মুছে ফেলুন</a>।</p><?php endif ?>
<?php flashes();
}

function admin_bottom(): void { echo "</main></div></body></html>"; }

function pager(int $page, int $pages): void {
    if ($pages < 2) return;
    $base = $_GET; unset($base['p'], $base['page']);
    $p = $_GET['p'] ?? 'home';
    echo '<nav class="pager" aria-label="পাতা">';
    if ($page > 1) echo '<a class="btn ghost small" href="' . e(url($p, $base + ['page' => $page - 1])) . '">আগের পাতা</a>';
    echo '<span>পাতা ' . bn($page) . ' / ' . bn($pages) . '</span>';
    if ($page < $pages) echo '<a class="btn ghost small" href="' . e(url($p, $base + ['page' => $page + 1])) . '">পরের পাতা</a>';
    echo '</nav>';
}

function due_tag(string $due): string {
    $late = days_late($due);
    if ($late) return '<span class="tag bad">' . bn($late) . ' দিন দেরি</span>';
    if ($due === today()) return '<span class="tag warn">আজ ফেরত</span>';
    return '<span class="tag">' . bn_date($due, false) . '</span>';
}
function avail_tag(array $b): string {
    return $b['available'] > 0 ? '<span class="tag good">তাকে আছে ' . bn($b['available']) . 'টি</span>' : '<span class="tag warn">সব কপি বাইরে</span>';
}
