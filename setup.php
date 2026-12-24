<?php
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$keyFile = ROOT . '/data/setup-key.txt';
// অনলাইন হোস্টিংয়ে অচেনা কেউ যেন আগে অ্যাডমিন না বানাতে পারে
if (!$local && !is_file($keyFile)) file_put_contents($keyFile, bin2hex(random_bytes(8)));
$error = '';
if (!extension_loaded('pdo_sqlite')) $error = 'PHP-তে pdo_sqlite চালু নেই। php.ini ফাইলে extension=pdo_sqlite চালু করুন।';
elseif (!is_writable(ROOT . '/data')) $error = 'data ফোল্ডারে লেখার অনুমতি নেই।';
elseif (is_post()) {
    csrf_check();
    $name = input('name'); $user = input('username'); $pass = (string) ($_POST['password'] ?? '');
    if (!$local && !hash_equals(trim((string) file_get_contents($keyFile)), input('key'))) $error = 'সেটআপ কী মেলেনি।';
    elseif ($name === '' || !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $user)) $error = 'নাম দিন। ইউজারনেম ইংরেজিতে কমপক্ষে ৩ অক্ষর।';
    elseif (strlen($pass) < 8) $error = 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।';
    else {
        $file = db_file() ?? ROOT . '/data/library-' . bin2hex(random_bytes(8)) . '.sqlite';
        db($file);
        tx(function () use ($name, $user, $pass) {
            db()->exec(schema());
            require APP . '/seed.php';
            seed_base();
            q('INSERT INTO staff(name,username,pass) VALUES(?,?,?)', [$name, $user, password_hash($pass, PASSWORD_DEFAULT)]);
            if (input('demo') === '1') seed_demo();
        });
        @unlink($keyFile);
        session_regenerate_id(true);
        $_SESSION['staff'] = 1;
        flash('সেটআপ শেষ। লাইব্রেরি ডেস্ক ব্যবহারের জন্য তৈরি।');
        redirect('desk');
    }
}
head_html('প্রথমবারের সেটআপ'); ?>
<body class="auth">
<form method="post" class="panel narrow">
    <h1>লাইব্রেরি সিস্টেম চালু করুন</h1>
    <p class="muted">এই ধাপ শুধু একবার। এখানে প্রধান লাইব্রেরিয়ানের অ্যাকাউন্ট তৈরি হবে।</p>
    <?php if ($error): ?><div class="notice bad"><?= e($error) ?></div><?php endif ?>
    <?= csrf_field() ?>
    <?php if (!$local): ?><label>সেটআপ কী <small>সার্ভারের data/setup-key.txt ফাইলে আছে</small><input name="key" required></label><?php endif ?>
    <label>আপনার নাম<input name="name" required value="<?= e(input('name')) ?>"></label>
    <label>ইউজারনেম<input name="username" required autocomplete="username" value="<?= e(input('username')) ?>"></label>
    <label>পাসওয়ার্ড <small>কমপক্ষে ৮ অক্ষর</small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="check"><input type="checkbox" name="demo" value="1" checked> ঘুরে দেখার জন্য নমুনা বই ও সদস্য যোগ করুন</label>
    <button class="btn block">সেটআপ সম্পন্ন করুন</button>
</form>
</body></html>
