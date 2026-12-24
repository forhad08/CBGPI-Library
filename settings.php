<?php
$text = ['institute'=>'প্রতিষ্ঠানের নাম','library_name'=>'লাইব্রেরির নাম','address'=>'ঠিকানা','phone'=>'ফোন','email'=>'ইমেইল'];
$nums = ['days_student'=>'শিক্ষার্থী কত দিন রাখতে পারবে','limit_student'=>'শিক্ষার্থী একসাথে কয়টি বই','days_teacher'=>'শিক্ষক কত দিন রাখতে পারবেন','limit_teacher'=>'শিক্ষক একসাথে কয়টি বই','fine_per_day'=>'দৈনিক জরিমানা (টাকা)','max_renewals'=>'সর্বোচ্চ নবায়ন'];
$days = ['রবি','সোম','মঙ্গল','বুধ','বৃহস্পতি','শুক্র','শনি'];
if (is_post()) {
    $do = input('do');
    if ($do === 'general') {
        foreach ($text as $k => $_) if ($k !== 'institute' || input($k) !== '') save_setting($k, input($k));
        save_setting('hours', input('hours'));
        foreach ($nums as $k => $_) save_setting($k, (string) min(365, max(in_array($k, ['fine_per_day','max_renewals']) ? 0 : 1, int_input($k))));
        $off = array_intersect(range(0, 6), array_map('intval', (array) ($_POST['off'] ?? [])));
        save_setting('weekly_off', implode(',', count($off) >= 7 ? [] : $off));
        $f = $_FILES['logo'] ?? null;
        if ($f && $f['error'] === UPLOAD_ERR_OK) {
            $info = @getimagesize($f['tmp_name']);
            $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg'][$info[2] ?? 0] ?? null;
            if (!$ext || $f['size'] > 500_000) flash('লোগো PNG বা JPG এবং ৫০০ কিলোবাইটের মধ্যে হতে হবে।', 'bad');
            elseif (move_uploaded_file($f['tmp_name'], ROOT . "/uploads/logo.$ext")) save_setting('logo', "logo.$ext");
        }
        flash('সেটিংস সংরক্ষণ হয়েছে।');
    } elseif ($do === 'password') {
        if (!password_verify((string) ($_POST['old'] ?? ''), staff()['pass'])) flash('বর্তমান পাসওয়ার্ড মেলেনি।', 'bad');
        elseif (strlen((string) ($_POST['new'] ?? '')) < 8) flash('নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।', 'bad');
        else { q('UPDATE staff SET pass=? WHERE id=?', [password_hash($_POST['new'], PASSWORD_DEFAULT), staff()['id']]); session_regenerate_id(true); flash('পাসওয়ার্ড বদলানো হয়েছে।'); }
    } elseif ($do === 'staff') {
        $u = input('username');
        if (input('name') === '' || !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $u) || strlen((string) ($_POST['pass'] ?? '')) < 8) flash('নাম, ইংরেজি ইউজারনেম ও ৮ অক্ষরের পাসওয়ার্ড দিন।', 'bad');
        elseif (val('SELECT 1 FROM staff WHERE username=?', [$u])) flash('এই ইউজারনেম আগে থেকেই আছে।', 'bad');
        else { q('INSERT INTO staff(name,username,pass) VALUES(?,?,?)', [input('name'), $u, password_hash($_POST['pass'], PASSWORD_DEFAULT)]); flash('নতুন স্টাফ অ্যাকাউন্ট তৈরি হয়েছে।'); }
    } elseif ($do === 'dept') {
        $n = input('name'); $s = input('short'); $c = preg_match('/^#[0-9a-f]{6}$/i', input('color')) ? input('color') : '#43437a';
        if ($n === '' || $s === '') flash('বিভাগের পূর্ণ ও সংক্ষিপ্ত নাম দিন।', 'bad');
        elseif (val('SELECT 1 FROM departments WHERE name=? AND id<>?', [$n, int_input('did')])) flash('এই নামের বিভাগ আছে।', 'bad');
        else {
            if (int_input('did')) q('UPDATE departments SET name=?,short=?,color=? WHERE id=?', [$n,$s,$c,int_input('did')]);
            else q('INSERT INTO departments(name,short,color) VALUES(?,?,?)', [$n,$s,$c]);
            flash('বিভাগ সংরক্ষণ হয়েছে।');
        }
    } elseif ($do === 'cleardemo' && setting('demo') === '1') {
        if (input('word') !== 'মুছুন' && strtoupper(input('word')) !== 'DELETE') flash('নিশ্চিত করতে বাক্সে “মুছুন” অথবা DELETE লিখুন।', 'bad');
        else { tx(function () { foreach (['requests','loans','copies','books','members'] as $t) db()->exec("DELETE FROM $t"); save_setting('demo', '0'); }); flash('সব বই, সদস্য ও লেনদেন মুছে ফেলা হয়েছে। এখন আসল তথ্য যোগ করুন।'); }
    } elseif ($do === 'backup') {
        $tmp = ROOT . '/data/backup-' . bin2hex(random_bytes(8)) . '.tmp';
        db()->exec('VACUUM INTO ' . db()->quote($tmp));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="library-backup-' . today() . '.sqlite"');
        readfile($tmp); unlink($tmp); exit;
    }
    redirect('settings');
}
$offNow = explode(',', setting('weekly_off'));
admin_top('সেটিংস', 'settings'); ?>
<form method="post" enctype="multipart/form-data" class="panel formgrid"><?= csrf_field() ?><input type="hidden" name="do" value="general">
<h2 class="full">প্রতিষ্ঠান ও নিয়ম</h2>
<?php foreach ($text as $k=>$label): ?><label><?= $label ?><input name="<?= $k ?>" value="<?= e(setting($k)) ?>"></label><?php endforeach ?>
<label>লোগো <small>PNG বা JPG</small><input type="file" name="logo" accept="image/png,image/jpeg"></label>
<label class="full">খোলার সময়<textarea name="hours" rows="2"><?= e(setting('hours')) ?></textarea></label>
<?php foreach ($nums as $k=>$label): ?><label><?= $label ?><input type="number" min="0" max="365" name="<?= $k ?>" value="<?= e(setting($k)) ?>"></label><?php endforeach ?>
<fieldset class="full"><legend>সাপ্তাহিক ছুটি</legend><?php foreach ($days as $i=>$d): ?><label class="check"><input type="checkbox" name="off[]" value="<?= $i ?>" <?= in_array((string)$i,$offNow,true)?'checked':'' ?>> <?= $d ?></label><?php endforeach ?></fieldset>
<div class="full"><button class="btn">সেটিংস সংরক্ষণ করুন</button></div></form>

<div class="panel"><h2>বিভাগ</h2>
<?php foreach ([...departments(), ['id'=>0,'name'=>'','short'=>'','color'=>'#43437a']] as $d): ?><form method="post" class="deptrow"><?= csrf_field() ?><input type="hidden" name="do" value="dept"><input type="hidden" name="did" value="<?= $d['id'] ?>"><input type="color" name="color" value="<?= e($d['color']) ?>" aria-label="রং"><input name="name" value="<?= e($d['name']) ?>" placeholder="নতুন বিভাগের পূর্ণ নাম" aria-label="পূর্ণ নাম"><input name="short" value="<?= e($d['short']) ?>" placeholder="সংক্ষিপ্ত নাম" aria-label="সংক্ষিপ্ত নাম"><button class="btn ghost small"><?= $d['id'] ? 'রাখুন' : 'যোগ করুন' ?></button></form><?php endforeach ?></div>

<div class="cols">
<form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="do" value="password"><h2>আমার পাসওয়ার্ড</h2><label>বর্তমান পাসওয়ার্ড<input type="password" name="old" required></label><label>নতুন পাসওয়ার্ড<input type="password" name="new" required minlength="8" autocomplete="new-password"></label><button class="btn">পাসওয়ার্ড বদলান</button></form>
<form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="do" value="staff"><h2>আরেকজন স্টাফ যোগ করুন</h2><label>নাম<input name="name" required></label><label>ইউজারনেম<input name="username" required autocomplete="off"></label><label>পাসওয়ার্ড<input type="password" name="pass" required minlength="8" autocomplete="new-password"></label><button class="btn">অ্যাকাউন্ট তৈরি করুন</button></form>
</div>
<form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="do" value="backup"><h2>ব্যাকআপ</h2><p>সব তথ্যের একটি কপি কম্পিউটারে নামিয়ে রাখুন। সপ্তাহে অন্তত একবার করা ভালো।</p><button class="btn">ব্যাকআপ নামান</button></form>
<?php if (setting('demo') === '1'): ?><form method="post" class="panel dangerzone" id="demo"><?= csrf_field() ?><input type="hidden" name="do" value="cleardemo"><h2>নমুনা ডেটা মুছুন</h2><p>সব বই, সদস্য ও লেনদেন মুছে যাবে, আপনার নিজের যোগ করা তথ্যও। সেটিংস, বিভাগ ও স্টাফ অ্যাকাউন্ট থাকবে।</p><label>নিশ্চিত করতে “মুছুন” অথবা DELETE লিখুন<input name="word" required></label><button class="btn danger">সব মুছে ফেলুন</button></form><?php endif ?>
<?php admin_bottom();
