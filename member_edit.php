<?php
$id = int_input('id');
$m = $id ? row('SELECT * FROM members WHERE id=?', [$id]) : null;
if ($id && !$m) redirect('members');
$error = '';
if (is_post()) {
    $code = en(input('code')); $name = input('name'); $type = input('type') === 'teacher' ? 'teacher' : 'student';
    $dept = int_input('department_id') ?: null; $sem = int_input('semester'); $sem = ($sem >= 1 && $sem <= 8) ? $sem : null;
    $active = input('active') === '1' ? 1 : 0;
    $m = array_merge($m ?? [], compact('code','name','type','sem','active'), ['department_id'=>$dept,'semester'=>$sem,'session'=>input('session'),'phone'=>input('phone')]);
    if ($code === '' || $name === '') $error = 'রোল/আইডি ও নাম দিতে হবে।';
    elseif (val('SELECT 1 FROM members WHERE code=? COLLATE NOCASE AND id<>?', [$code, $id])) $error = 'এই রোল/আইডি আগে থেকেই আছে।';
    elseif ($dept && !val('SELECT 1 FROM departments WHERE id=?', [$dept])) $error = 'সঠিক বিভাগ বেছে নিন।';
    else {
        $args = [$code, $name, $type, $dept, input('session'), $sem, en(input('phone')), $active];
        if ($id) q('UPDATE members SET code=?,name=?,type=?,department_id=?,session=?,semester=?,phone=?,active=? WHERE id=?', [...$args, $id]);
        else {
            $pin = (string) random_int(100000, 999999);
            q('INSERT INTO members(code,name,type,department_id,session,semester,phone,active,pin) VALUES(?,?,?,?,?,?,?,?,?)', [...$args, password_hash($pin, PASSWORD_DEFAULT)]);
            $id = (int) db()->lastInsertId();
            flash('সদস্য যোগ হয়েছে। লগইন পিন ' . $pin . '। এটি এখনই সদস্যকে জানান, পরে আর দেখা যাবে না।', 'warn');
            redirect('member', ['id' => $id]);
        }
        flash('তথ্য সংরক্ষণ হয়েছে।'); redirect('member', ['id' => $id]);
    }
}
admin_top($id ? 'সদস্যের তথ্য' : 'নতুন সদস্য', 'members'); ?>
<?php if ($error): ?><p class="notice bad"><?= e($error) ?></p><?php endif ?>
<form method="post" class="panel formgrid"><?= csrf_field() ?>
<label>রোল বা সদস্য আইডি<input name="code" required value="<?= e($m['code'] ?? input('code')) ?>"></label>
<label>পূর্ণ নাম<input name="name" required value="<?= e($m['name'] ?? '') ?>"></label>
<label>ধরন<select name="type"><option value="student">শিক্ষার্থী</option><option value="teacher" <?= ($m['type'] ?? '') === 'teacher' ? 'selected' : '' ?>>শিক্ষক</option></select></label>
<label>বিভাগ<select name="department_id"><option value="">প্রযোজ্য নয়</option><?php foreach (departments() as $d): ?><option value="<?= $d['id'] ?>" <?= ($m['department_id'] ?? 0) == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></label>
<label>সেশন<input name="session" value="<?= e($m['session'] ?? '') ?>"></label>
<label>পর্ব<select name="semester"><option value="">প্রযোজ্য নয়</option><?php for ($i=1;$i<=8;$i++): ?><option value="<?= $i ?>" <?= ($m['semester'] ?? 0) == $i ? 'selected' : '' ?>><?= bn($i) ?></option><?php endfor ?></select></label>
<label>মোবাইল<input name="phone" inputmode="tel" value="<?= e($m['phone'] ?? '') ?>"></label>
<label class="check"><input type="checkbox" name="active" value="1" <?= ($m['active'] ?? 1) ? 'checked' : '' ?>> সদস্যপদ চালু</label>
<div class="full"><button class="btn">সংরক্ষণ করুন</button></div></form>
<?php admin_bottom();
