<?php
$m = member();
if (is_post()) {
    if (input('do') === 'cancel') { q("UPDATE requests SET status='cancelled' WHERE id=? AND member_id=?", [int_input('rid'), $m['id']]); flash('অনুরোধ বাতিল করা হয়েছে।'); }
    if (input('do') === 'pin') {
        $new = en(input('new'));
        if (!password_verify(en(input('old')), $m['pin'])) flash('বর্তমান পিন মেলেনি।', 'bad');
        elseif (!preg_match('/^\d{4,8}$/', $new)) flash('নতুন পিন ৪ থেকে ৮ সংখ্যার হতে হবে।', 'bad');
        else { q('UPDATE members SET pin=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $m['id']]); flash('পিন বদলানো হয়েছে।'); }
    }
    redirect('my');
}
$open = open_loans((int) $m['id']);
$past = rows(LOAN_SQL . 'WHERE l.member_id=? AND l.returned_on IS NOT NULL ORDER BY l.returned_on DESC LIMIT 15', [$m['id']]);
$reqs = rows("SELECT r.*, b.title FROM requests r JOIN books b ON b.id=r.book_id WHERE r.member_id=? AND r.status='waiting'", [$m['id']]);
$fine = unpaid_fine((int) $m['id']);
$running = array_sum(array_map(fn($l) => fine_for($l['due_on']), $open));
public_top('আমার বই'); ?>
<div class="wrap">
<div class="row-head"><div><h1><?= e($m['name']) ?></h1><p class="muted">রোল/আইডি <?= e($m['code']) ?></p></div>
<form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="btn ghost small">লগআউট</button></form></div>
<?php if ($fine + $running > 0): ?><div class="notice bad"><span>আপনার মোট জরিমানা ৳<?= bn($fine + $running) ?>। লাইব্রেরি ডেস্কে পরিশোধ করুন।</span></div><?php endif ?>
<h2>আমার কাছে থাকা বই</h2>
<?php if (!$open): ?><p class="empty">এখন আপনার কাছে কোনো বই নেই। <a href="<?= url('catalog') ?>">বই খুঁজুন</a></p><?php else: ?>
<ul class="booklist wide"><?php foreach ($open as $l): ?>
<li style="--c:var(--sea)"><a href="<?= url('book', ['id' => $l['book_id']]) ?>"><b><?= e($l['title']) ?></b><small>ফেরতের শেষ দিন <?= bn_date($l['due_on']) ?>, <?= bn_day($l['due_on']) ?></small></a><?= due_tag($l['due_on']) ?></li>
<?php endforeach ?></ul><?php endif ?>
<?php if ($reqs): ?><h2>আমার অনুরোধ</h2><div class="table"><table><tbody><?php foreach ($reqs as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= bn_date($r['made_on']) ?></td><td class="end"><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><input type="hidden" name="rid" value="<?= $r['id'] ?>"><button class="btn ghost small">বাতিল করুন</button></form></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
<?php if ($past): ?><h2>আগে নেওয়া বই</h2><div class="table"><table><thead><tr><th>বই</th><th>নেওয়া</th><th>ফেরত</th></tr></thead><tbody><?php foreach ($past as $l): ?><tr><td><?= e($l['title']) ?></td><td><?= bn_date($l['issued_on']) ?></td><td><?= bn_date($l['returned_on']) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?>
<details class="panel narrow left"><summary>পিন বদলান</summary><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="pin"><label>বর্তমান পিন<input type="password" name="old" required inputmode="numeric"></label><label>নতুন পিন<input type="password" name="new" required inputmode="numeric"></label><button class="btn">নতুন পিন রাখুন</button></form></details>
</div>
<?php public_bottom();
