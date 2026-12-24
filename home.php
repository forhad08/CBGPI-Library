<?php
$depts = rows('SELECT d.*, COUNT(b.id) AS titles FROM departments d LEFT JOIN books b ON b.department_id=d.id GROUP BY d.id ORDER BY d.id');
$recent = rows(BOOK_SQL . 'ORDER BY b.id DESC LIMIT 6');
public_top('গ্রন্থাগার', 'home'); ?>
<section class="hero"><div class="wrap">
    <h1>লাইব্রেরিতে যাওয়ার আগেই জেনে নিন বইটি তাকে আছে কি না</h1>
    <form class="bigsearch" action="index.php" role="search">
        <input type="hidden" name="p" value="catalog">
        <label class="sr" for="hs">বইয়ের নাম বা লেখক</label>
        <?= icon('search') ?><input id="hs" name="q" placeholder="বইয়ের নাম বা লেখক লিখুন" autocomplete="off">
        <button class="btn">খুঁজুন</button>
    </form>
</div>
<div class="wrap">
    <h2 class="sr">টেকনোলজি অনুযায়ী তাক</h2>
    <ul class="shelf">
    <?php foreach ($depts as $i => $d): ?>
        <li><a style="--c:<?= e($d['color']) ?>;--h:<?= [232,214,224,204,218,198,228][$i % 7] ?>px" href="<?= url('catalog', ['dept' => $d['id']]) ?>">
            <b><?= e($d['short']) ?></b><span><?= bn($d['titles']) ?></span><span class="sr">টি বই</span></a></li>
    <?php endforeach ?>
    </ul>
    <p class="shelf-note">নিজের বিভাগের বই দেখতে তাক থেকে বেছে নিন। নিচের সংখ্যাটি বইয়ের শিরোনাম সংখ্যা।</p>
</div></section>

<div class="wrap two">
    <section>
        <div class="row-head"><h2>নতুন যোগ হওয়া বই</h2><a href="<?= url('catalog') ?>">সব বই দেখুন</a></div>
        <?php if (!$recent): ?><p class="empty">এখনো কোনো বই যোগ করা হয়নি।</p><?php else: ?>
        <ul class="booklist"><?php foreach ($recent as $b): ?>
            <li style="--c:<?= e($b['color']) ?>"><a href="<?= url('book', ['id' => $b['id']]) ?>"><b><?= e($b['title']) ?></b><small><?= e($b['author']) ?></small></a><?= avail_tag($b) ?></li>
        <?php endforeach ?></ul><?php endif ?>
    </section>
    <aside class="rules">
        <h2>বই নেওয়ার নিয়ম</h2>
        <dl>
            <div><dt>শিক্ষার্থী</dt><dd><?= bn(loan_limit('student')) ?>টি বই, <?= bn(loan_days('student')) ?> দিনের জন্য</dd></div>
            <div><dt>শিক্ষক</dt><dd><?= bn(loan_limit('teacher')) ?>টি বই, <?= bn(loan_days('teacher')) ?> দিনের জন্য</dd></div>
            <div><dt>দেরিতে ফেরত</dt><dd>প্রতি বইয়ে দিনে ৳<?= bn(setting('fine_per_day')) ?></dd></div>
            <div><dt>নবায়ন</dt><dd>মেয়াদের মধ্যে সর্বোচ্চ <?= bn(setting('max_renewals')) ?> বার, লাইব্রেরি ডেস্কে</dd></div>
        </dl>
        <a class="btn ghost block" href="<?= url('login') ?>">আমার নেওয়া বই দেখুন</a>
    </aside>
</div>
<?php public_bottom();
