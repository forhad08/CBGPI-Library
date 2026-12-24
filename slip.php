<?php
$l = row(LOAN_SQL . 'WHERE l.id=?', [int_input('id')]);
if (!$l) redirect('issue');
admin_top('ইস্যু সম্পন্ন', 'issue'); ?>
<div class="slipwrap">
<div class="slip">
    <p class="slip-org"><b><?= e(setting('institute')) ?></b><br><?= e(setting('library_name')) ?></p>
    <dl><div><dt>সদস্য</dt><dd><?= e($l['member_name']) ?> (<?= e($l['member_code']) ?>)</dd></div>
    <div><dt>বই</dt><dd><?= e($l['title']) ?></dd></div><div><dt>নম্বর</dt><dd><?= e($l['copy_code']) ?></dd></div>
    <div><dt>ইস্যুর তারিখ</dt><dd><?= bn_date($l['issued_on']) ?></dd></div></dl>
    <p class="stamp"><small>ফেরতের শেষ দিন</small><?= bn_date($l['due_on']) ?></p>
    <p class="slip-foot">দেরি হলে দিনে ৳<?= bn(setting('fine_per_day')) ?> জরিমানা।</p>
</div>
<div class="slip-actions no-print">
    <a class="btn big" href="<?= url('issue', ['member' => $l['member_code']]) ?>">একই সদস্যকে আরেকটি বই</a>
    <a class="btn ghost" href="<?= url('issue') ?>">অন্য সদস্যকে ইস্যু</a>
    <button type="button" class="btn ghost" data-print>স্লিপ প্রিন্ট করুন</button>
</div>
</div>
<?php admin_bottom();
