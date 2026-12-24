<?php
$mc = input('member'); $cc = input('copy');
if (is_post()) {
    try {
        $id = issue_book($mc, $cc, (int) staff()['id']);
        redirect('slip', ['id' => $id]);
    } catch (RuleError $ex) { flash($ex->getMessage(), 'bad'); redirect('issue', ['member' => $mc]); }
}
$m = $mc !== '' ? find_member($mc) : null;
$c = ($m && $cc !== '') ? find_copy($cc) : null;
$block = $m ? member_block($m) : null;
$copyError = '';
if ($m && $cc !== '') {
    if (!$c) $copyError = 'এই নম্বরের কোনো বই পাওয়া যায়নি।';
    elseif ($c['status'] !== 'ok' || val('SELECT 1 FROM loans WHERE copy_id=? AND returned_on IS NULL', [$c['id']])) { $copyError = 'এই কপিটি এখন ইস্যু করা যাবে না।'; $c = null; }
}
admin_top('বই ইস্যু', 'issue'); ?>
<div class="deskgrid">
<section>
    <div class="step <?= $m ? 'done' : '' ?>">
        <h2>কে বই নিচ্ছেন?</h2>
        <form action="index.php" class="finder"><input type="hidden" name="p" value="issue">
            <label class="sr" for="mf">রোল, আইডি বা নাম</label>
            <div class="suggest" data-lookup="member"><input id="mf" name="member" value="<?= e($mc) ?>" placeholder="রোল, আইডি বা নাম লিখুন" autocomplete="off" required <?= $m ? '' : 'autofocus' ?>></div>
            <button class="btn <?= $m ? 'ghost' : '' ?>"><?= $m ? 'বদলান' : 'খুঁজুন' ?></button></form>
        <?php if ($mc !== '' && !$m): ?><p class="notice bad">“<?= e($mc) ?>” রোলের সদস্য নেই। <a href="<?= url('member_edit', ['code' => $mc]) ?>">নতুন সদস্য যোগ করুন</a></p><?php endif ?>
    </div>
    <?php if ($m && !$block): ?>
    <div class="step <?= $c ? 'done' : '' ?>">
        <h2>কোন বই?</h2>
        <form action="index.php" class="finder"><input type="hidden" name="p" value="issue"><input type="hidden" name="member" value="<?= e($m['code']) ?>">
            <label class="sr" for="cf">বইয়ের নম্বর বা নাম</label>
            <div class="suggest" data-lookup="copy"><input id="cf" name="copy" value="<?= e($cc) ?>" placeholder="বারকোড স্ক্যান করুন, নম্বর বা নাম লিখুন" autocomplete="off" required <?= $c ? '' : 'autofocus' ?>></div>
            <button class="btn <?= $c ? 'ghost' : '' ?>"><?= $c ? 'বদলান' : 'খুঁজুন' ?></button></form>
        <?php if ($copyError): ?><p class="notice bad"><?= e($copyError) ?></p><?php endif ?>
    </div>
    <?php endif ?>
    <?php if ($m && !$block && $c): $due = due_date(today(), loan_days($m['type']));
        $others = (int) val("SELECT COUNT(*) FROM requests WHERE book_id=? AND status='waiting' AND member_id<>?", [$c['book_id'], $m['id']]); ?>
    <form method="post" class="confirm">
        <?= csrf_field() ?><input type="hidden" name="member" value="<?= e($m['code']) ?>"><input type="hidden" name="copy" value="<?= e($c['code']) ?>">
        <div><b><?= e($c['title']) ?></b><small><?= e($c['author']) ?>, <?= e($c['code']) ?></small></div>
        <p>ফেরত দিতে হবে <strong><?= bn_date($due) ?></strong>, <?= bn_day($due) ?></p>
        <?php if ($others): ?><p class="notice warn">এই বইয়ের জন্য আরও <?= bn($others) ?> জনের অনুরোধ আছে।</p><?php endif ?>
        <button class="btn big" autofocus>ইস্যু নিশ্চিত করুন</button>
    </form>
    <?php endif ?>
</section>
<aside class="person">
<?php if (!$m): ?><p class="muted">সদস্য বেছে নিলে তাঁর কাছে থাকা বই ও বকেয়া এখানে দেখা যাবে।</p>
<?php else: $open = open_loans((int) $m['id']); ?>
    <h3><a href="<?= url('member', ['id' => $m['id']]) ?>"><?= e($m['name']) ?></a></h3>
    <p class="muted"><?= e($m['code']) ?><?= $m['dept'] ? ', ' . e($m['dept']) : '' ?></p>
    <?php if ($block): ?><div class="notice bad"><span><b>ইস্যু করা যাবে না।</b> <?= e($block) ?></span></div><a class="btn block" href="<?= url('member', ['id' => $m['id']]) ?>">সদস্যের হিসাব খুলুন</a><?php endif ?>
    <p><b><?= bn(count($open)) ?> / <?= bn(loan_limit($m['type'])) ?></b> বই কাছে আছে</p>
    <ul class="mini"><?php foreach ($open as $l): ?><li><span><?= e($l['title']) ?></span><?= due_tag($l['due_on']) ?></li><?php endforeach ?></ul>
<?php endif ?>
</aside>
</div>
<?php admin_bottom();
