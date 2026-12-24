<?php
$code = input('code');
if (is_post()) {
    try {
        if (input('do') === 'renew') {
            flash('নবায়ন হয়েছে। নতুন ফেরতের তারিখ ' . bn_date(renew_loan(int_input('loan'))) . '।');
        } else {
            $r = return_book(int_input('loan'), input('money'));
            flash('“' . $r['title'] . '” ফেরত নেওয়া হয়েছে।' . ($r['final_fine'] ? ' জরিমানা ৳' . bn($r['final_fine']) . '।' : ''));
            if ($next = row("SELECT m.name, m.code FROM requests r JOIN members m ON m.id=r.member_id WHERE r.book_id=? AND r.status='waiting' ORDER BY r.id LIMIT 1", [$r['book_id']]))
                flash('বইটি আলাদা রাখুন। ' . $next['name'] . ' (' . $next['code'] . ') অনুরোধ করে রেখেছেন।', 'warn');
        }
    } catch (RuleError $ex) { flash($ex->getMessage(), 'bad'); }
    redirect('return');
}
$loan = null; $copy = null;
if ($code !== '') {
    $copy = find_copy($code);
    if ($copy) $loan = row(LOAN_SQL . 'WHERE l.copy_id=? AND l.returned_on IS NULL', [$copy['id']]);
}
admin_top('বই ফেরত', 'return'); ?>
<div class="narrowcol">
<form action="index.php" class="finder big"><input type="hidden" name="p" value="return"><label class="sr" for="rc">বইয়ের নম্বর</label>
    <input id="rc" name="code" value="<?= e($code) ?>" placeholder="বারকোড স্ক্যান করুন বা বইয়ের নম্বর লিখুন" required <?= $loan ? '' : 'autofocus' ?> autocomplete="off"><button class="btn">খুঁজুন</button></form>
<p class="muted">শুধু শেষের সংখ্যা লিখলেও চলবে। যেমন CB-00012-এর জন্য ১২।</p>
<?php if ($code !== '' && !$copy): ?><p class="notice bad">এই নম্বরের কোনো বই পাওয়া যায়নি।</p>
<?php elseif ($copy && !$loan): ?><p class="notice warn">“<?= e($copy['title']) ?>” কারও কাছে ইস্যু করা নেই।</p>
<?php elseif ($loan): $fine = fine_for($loan['due_on']); ?>
<div class="panel">
    <h2><?= e($loan['title']) ?></h2><p class="muted"><?= e($loan['copy_code']) ?><?= $copy['shelf'] ? ', তাক ' . e($copy['shelf']) : '' ?></p>
    <dl class="facts"><div><dt>নিয়েছেন</dt><dd><a href="<?= url('member', ['id' => $loan['member_id']]) ?>"><?= e($loan['member_name']) ?></a> (<?= e($loan['member_code']) ?>)</dd></div>
    <div><dt>ইস্যু</dt><dd><?= bn_date($loan['issued_on']) ?></dd></div><div><dt>শেষ দিন</dt><dd><?= bn_date($loan['due_on']) ?> <?= due_tag($loan['due_on']) ?></dd></div></dl>
    <?php if ($fine): ?><p class="finebox">জরিমানা <b>৳<?= bn($fine) ?></b><small><?= bn(days_late($loan['due_on'])) ?> দিন × ৳<?= bn(setting('fine_per_day')) ?></small></p><?php endif ?>
    <form method="post" class="btnrow"><?= csrf_field() ?><input type="hidden" name="loan" value="<?= $loan['id'] ?>">
    <?php if ($fine): ?>
        <button class="btn big" name="money" value="paid" autofocus>টাকা নিয়ে ফেরত নিন</button>
        <button class="btn ghost" name="money" value="due">বকেয়া রেখে ফেরত নিন</button>
        <button class="btn ghost" name="money" value="waived" data-confirm="জরিমানা মওকুফ করবেন?">মওকুফ করে ফেরত নিন</button>
    <?php else: ?>
        <button class="btn big" autofocus>ফেরত নিশ্চিত করুন</button>
        <button class="btn ghost" name="do" value="renew">মেয়াদ বাড়ান</button>
    <?php endif ?></form>
</div>
<?php endif ?>
</div>
<?php admin_bottom();
