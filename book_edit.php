<?php
$id = int_input('id');
$b = $id ? row('SELECT * FROM books WHERE id=?', [$id]) : null;
if ($id && !$b) redirect('books');
$error = '';
$fields = ['title','author','publisher','edition','isbn','shelf'];
if (is_post()) {
    $do = input('do', 'save');
    if ($do === 'copy_status' && $b) {
        $st = input('status');
        if (val('SELECT 1 FROM loans WHERE copy_id=? AND returned_on IS NULL', [int_input('cid')])) flash('ইস্যু করা কপির অবস্থা বদলাতে আগে ফেরত নিন।', 'bad');
        elseif (in_array($st, ['ok','lost','damaged'], true)) { q('UPDATE copies SET status=? WHERE id=? AND book_id=?', [$st, int_input('cid'), $id]); flash('কপির অবস্থা বদলানো হয়েছে।'); }
        redirect('book_edit', ['id' => $id]);
    }
    if ($do === 'add' && $b) {
        $n = min(50, max(1, int_input('n'))); tx(fn() => add_copies($id, $n)); flash(bn($n) . 'টি কপি যোগ হয়েছে।'); redirect('book_edit', ['id' => $id]);
    }
    if ($do === 'delete' && $b) {
        if (val('SELECT 1 FROM loans l JOIN copies c ON c.id=l.copy_id WHERE c.book_id=?', [$id])) { flash('এই বইয়ের ইস্যুর ইতিহাস আছে, তাই মোছা যাবে না। কপিগুলো “নষ্ট” বা “হারানো” করে রাখুন।', 'bad'); redirect('book_edit', ['id' => $id]); }
        q('DELETE FROM books WHERE id=?', [$id]); flash('বইটি মুছে ফেলা হয়েছে।'); redirect('books');
    }
    $v = array_map('input', array_combine($fields, $fields));
    $dept = int_input('department_id'); $sem = int_input('semester'); $sem = ($sem >= 1 && $sem <= 8) ? $sem : null;
    if ($v['title'] === '' || $v['author'] === '' || !val('SELECT 1 FROM departments WHERE id=?', [$dept])) $error = 'বইয়ের নাম, লেখক ও বিভাগ দিতে হবে।';
    else {
        $args = [...array_values($v), $dept, $sem];
        if ($b) q('UPDATE books SET title=?,author=?,publisher=?,edition=?,isbn=?,shelf=?,department_id=?,semester=? WHERE id=?', [...$args, $id]);
        else $id = tx(function () use ($args) {
            q('INSERT INTO books(title,author,publisher,edition,isbn,shelf,department_id,semester) VALUES(?,?,?,?,?,?,?,?)', $args);
            $new = (int) db()->lastInsertId(); add_copies($new, min(200, max(1, int_input('copies')))); return $new;
        });
        flash('বইয়ের তথ্য সংরক্ষণ হয়েছে।'); redirect('book_edit', ['id' => $id]);
    }
    $b = array_merge($b ?? [], $v, ['department_id' => $dept, 'semester' => $sem]);
}
admin_top($id ? 'বইয়ের তথ্য' : 'নতুন বই', 'books'); ?>
<?php if ($error): ?><p class="notice bad"><?= e($error) ?></p><?php endif ?>
<form method="post" class="panel formgrid"><?= csrf_field() ?>
<?php foreach (['title'=>'বইয়ের নাম','author'=>'লেখক','publisher'=>'প্রকাশক','edition'=>'সংস্করণ','isbn'=>'ISBN','shelf'=>'তাক নম্বর'] as $k => $label): ?>
<label class="<?= in_array($k, ['title','author']) ? 'full' : '' ?>"><?= $label ?><input name="<?= $k ?>" value="<?= e($b[$k] ?? '') ?>" <?= in_array($k, ['title','author']) ? 'required' : '' ?>></label>
<?php endforeach ?>
<label>বিভাগ<select name="department_id" required><option value="">বেছে নিন</option><?php foreach (departments() as $d): ?><option value="<?= $d['id'] ?>" <?= ($b['department_id'] ?? 0) == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></label>
<label>পর্ব<select name="semester"><option value="">প্রযোজ্য নয়</option><?php for ($i=1;$i<=8;$i++): ?><option value="<?= $i ?>" <?= ($b['semester'] ?? 0) == $i ? 'selected' : '' ?>><?= bn($i) ?></option><?php endfor ?></select></label>
<?php if (!$id): ?><label>কত কপি<input type="number" name="copies" min="1" max="200" value="1"></label><?php endif ?>
<div class="full"><button class="btn">সংরক্ষণ করুন</button></div></form>
<?php if ($id): $copies = rows('SELECT c.*, (SELECT 1 FROM loans l WHERE l.copy_id=c.id AND l.returned_on IS NULL) AS busy FROM copies c WHERE book_id=? ORDER BY code', [$id]); ?>
<div class="row-head"><h2>কপি</h2><div class="btnrow"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="add"><input type="number" name="n" value="1" min="1" max="50" aria-label="কয়টি কপি"><button class="btn ghost">কপি যোগ করুন</button></form><a class="btn ghost" href="<?= url('labels', ['book' => $id]) ?>">বারকোড লেবেল</a></div></div>
<div class="table"><table><tbody><?php foreach ($copies as $c): ?><tr><td><?= e($c['code']) ?></td><td class="end">
<?php if ($c['busy']): ?><a class="tag warn" href="<?= url('return', ['code' => $c['code']]) ?>">ইস্যু করা আছে</a>
<?php else: ?><form method="post" class="inline" data-autosubmit><?= csrf_field() ?><input type="hidden" name="do" value="copy_status"><input type="hidden" name="cid" value="<?= $c['id'] ?>"><select name="status" aria-label="<?= e($c['code']) ?> কপির অবস্থা"><?php foreach (['ok'=>'ভালো','damaged'=>'নষ্ট','lost'=>'হারানো'] as $k=>$v): ?><option value="<?= $k ?>" <?= $c['status']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach ?></select><noscript><button class="btn small">রাখুন</button></noscript></form><?php endif ?>
</td></tr><?php endforeach ?></tbody></table></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="link danger" data-confirm="বইটি ও এর সব কপি মুছে যাবে। নিশ্চিত?">বইটি মুছে ফেলুন</button></form>
<?php endif; admin_bottom();
