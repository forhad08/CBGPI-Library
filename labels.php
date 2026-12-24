<?php
$copies = rows('SELECT c.code, b.title, b.shelf FROM copies c JOIN books b ON b.id=c.book_id WHERE b.id=? ORDER BY c.code', [int_input('book')]);
admin_top('বারকোড লেবেল', 'books', '<button type="button" class="btn" data-print>প্রিন্ট করুন</button>'); ?>
<div class="labels"><?php foreach ($copies as $c): ?><div class="label"><small><?= e(setting('institute')) ?></small><?= barcode_svg($c['code']) ?><b><?= e($c['code']) ?></b><span><?= e(mb_strimwidth($c['title'], 0, 38, '…')) ?><?= $c['shelf'] ? ' | ' . e($c['shelf']) : '' ?></span></div><?php endforeach ?></div>
<?php admin_bottom();
