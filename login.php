<?php
$as = input('as') === 'staff' ? 'staff' : 'member';
$error = '';
if (is_post()) {
    $id = trim(en(input('id'))); $secret = (string) ($_POST['secret'] ?? '');
    $key = $as . '|' . mb_strtolower($id) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (throttled($key)) $error = 'অনেকবার ভুল হয়েছে। ১৫ মিনিট পরে আবার চেষ্টা করুন।';
    else {
        $u = $as === 'staff' ? row('SELECT id, pass FROM staff WHERE username=?', [$id])
                             : row('SELECT id, pin AS pass FROM members WHERE code=? COLLATE NOCASE AND active=1', [$id]);
        if ($u && password_verify($as === 'staff' ? $secret : en($secret), $u['pass'])) {
            session_regenerate_id(true);
            unset($_SESSION['staff'], $_SESSION['member']);
            $_SESSION[$as] = $u['id'];
            q('DELETE FROM attempts WHERE k=?', [$key]);
            redirect($as === 'staff' ? 'desk' : 'my');
        }
        q('INSERT INTO attempts VALUES(?,?)', [$key, time()]);
        $error = $as === 'staff' ? 'ইউজারনেম বা পাসওয়ার্ড মেলেনি।' : 'রোল বা পিন মেলেনি। পিন ভুলে গেলে লাইব্রেরি ডেস্কে যান।';
    }
}
public_top('লগইন'); ?>
<div class="wrap"><div class="panel narrow">
    <nav class="tabs"><a href="<?= url('login') ?>" <?= $as === 'member' ? 'aria-current="page"' : '' ?>>শিক্ষার্থী ও শিক্ষক</a><a href="<?= url('login', ['as' => 'staff']) ?>" <?= $as === 'staff' ? 'aria-current="page"' : '' ?>>লাইব্রেরি স্টাফ</a></nav>
    <h1><?= $as === 'staff' ? 'লাইব্রেরি ডেস্কে প্রবেশ' : 'আমার লাইব্রেরি হিসাব' ?></h1>
    <?php if ($error): ?><div class="notice bad" role="alert"><?= e($error) ?></div><?php endif ?>
    <form method="post" action="<?= url('login', ['as' => $as]) ?>">
        <?= csrf_field() ?>
        <label><?= $as === 'staff' ? 'ইউজারনেম' : 'রোল বা সদস্য আইডি' ?><input name="id" required autofocus autocomplete="username" value="<?= e(input('id')) ?>"></label>
        <label><?= $as === 'staff' ? 'পাসওয়ার্ড' : 'পিন' ?><span class="pw"><input type="password" name="secret" required autocomplete="current-password" <?= $as === 'member' ? 'inputmode="numeric"' : '' ?>><button type="button" data-reveal>দেখুন</button></span></label>
        <button class="btn block">লগইন করুন</button>
    </form>
</div></div>
<?php public_bottom();
