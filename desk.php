<?php
$s = [
    'out' => (int) val('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL'),
    'late' => (int) val('SELECT COUNT(*) FROM loans WHERE returned_on IS NULL AND due_on < ?', [today()]),
    'issued' => (int) val('SELECT COUNT(*) FROM loans WHERE issued_on=?', [today()]),
    'returned' => (int) val('SELECT COUNT(*) FROM loans WHERE returned_on=?', [today()]),
    'copies' => (int) val("SELECT COUNT(*) FROM copies WHERE status='ok'"),
    'money' => (int) val("SELECT COALESCE(SUM(fine),0) FROM loans WHERE fine_status='due'"),
];
$attention = rows(LOAN_SQL . 'WHERE l.returned_on IS NULL AND l.due_on <= ? ORDER BY l.due_on LIMIT 12', [today()]);
admin_top('আজকের ডেস্ক', 'desk', '<span class="muted">' . bn_day(today()) . ', ' . bn_date(today()) . '</span>'); ?>
<div class="quick">
    <form action="index.php" class="qbox issue"><input type="hidden" name="p" value="issue"><label for="qi"><?= icon('out') ?> বই ইস্যু করুন</label><div><input id="qi" name="member" placeholder="শিক্ষার্থীর রোল" required><button class="btn">এগিয়ে যান</button></div></form>
    <form action="index.php" class="qbox"><input type="hidden" name="p" value="return"><label for="qr"><?= icon('in') ?> বই ফেরত নিন</label><div><input id="qr" name="code" placeholder="বইয়ের নম্বর বা বারকোড" required autofocus><button class="btn">খুঁজুন</button></div></form>
</div>
<ul class="tally">
    <li><b><?= bn($s['issued']) ?></b>আজ ইস্যু</li><li><b><?= bn($s['returned']) ?></b>আজ ফেরত</li>
    <li><b><?= bn($s['out']) ?></b>মোট <?= bn($s['copies']) ?> কপির মধ্যে বাইরে</li>
    <li class="<?= $s['late'] ? 'bad' : '' ?>"><b><?= bn($s['late']) ?></b>মেয়াদ পার</li><li><b>৳<?= bn($s['money']) ?></b>বকেয়া জরিমানা</li>
</ul>
<div class="row-head"><h2>যেগুলোর দিকে নজর দিতে হবে</h2><a href="<?= url('reports', ['r' => 'overdue']) ?>">মেয়াদ পার হওয়ার পূর্ণ তালিকা</a></div>
<?php if (!$attention): ?><p class="empty">আজ ফেরতের তারিখ বা মেয়াদ পার হওয়া কোনো বই নেই।</p><?php else: ?>
<div class="table"><table><thead><tr><th>সদস্য</th><th>বই</th><th>অবস্থা</th><th></th></tr></thead><tbody>
<?php foreach ($attention as $l): ?><tr>
    <td><a href="<?= url('member', ['id' => $l['member_id']]) ?>"><?= e($l['member_name']) ?></a><small><?= e($l['member_code']) ?><?= $l['phone'] ? ', ' . e($l['phone']) : '' ?></small></td>
    <td><?= e($l['title']) ?><small><?= e($l['copy_code']) ?></small></td><td><?= due_tag($l['due_on']) ?></td>
    <td class="end"><a class="btn ghost small" href="<?= url('return', ['code' => $l['copy_code']]) ?>">ফেরত নিন</a></td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?>
<?php admin_bottom();
