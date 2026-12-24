<?php
$b = row(BOOK_SQL . 'WHERE b.id=?', [int_input('id')]);
if (!$b) { require APP . '/pages/404.php'; return; }
if (is_post() && member()) {
    $m = member();
    if (val('SELECT 1 FROM loans l JOIN copies c ON c.id=l.copy_id WHERE c.book_id=? AND l.member_id=? AND l.returned_on IS NULL', [$b['id'], $m['id']])) flash('বইটি এখন আপনার কাছেই আছে।', 'bad');
    elseif ((int) val("SELECT COUNT(*) FROM requests WHERE member_id=? AND status='waiting'", [$m['id']]) >= 3) flash('একসাথে ৩টির বেশি অনুরোধ রাখা যায় না।', 'bad');
    else {
        q('INSERT OR IGNORE INTO requests(book_id,member_id,made_on) VALUES(?,?,?)', [(int) $b['id'], (int) $m['id'], today()]);
        flash('অনুরোধ পাঠানো হয়েছে। লাইব্রেরি ডেস্কে যোগাযোগ করুন।');
    }
    redirect('book', ['id' => $b['id']]);
}
$copies = rows("SELECT c.*, l.due_on FROM copies c LEFT JOIN loans l ON l.copy_id=c.id AND l.returned_on IS NULL WHERE c.book_id=? ORDER BY c.code", [$b['id']]);
$requested = member() && val("SELECT 1 FROM requests WHERE book_id=? AND member_id=? AND status='waiting'", [$b['id'], member()['id']]);
public_top($b['title'], 'catalog'); ?>
<div class="wrap two">
<section>
    <p><a href="<?= url('catalog', ['dept' => $b['department_id']]) ?>"><?= e($b['dept']) ?>-এর সব বই</a></p>
    <h1><?= e($b['title']) ?></h1>
    <p class="lead"><?= e($b['author']) ?></p>
    <dl class="facts">
        <?php foreach (['প্রকাশক' => $b['publisher'], 'সংস্করণ' => $b['edition'], 'ISBN' => $b['isbn'], 'পর্ব' => $b['semester'] ? bn($b['semester']) : ''] as $k => $v): if ($v !== ''): ?>
        <div><dt><?= $k ?></dt><dd><?= e($v) ?></dd></div><?php endif; endforeach ?>
    </dl>
    <h2>কপিগুলোর অবস্থা</h2>
    <div class="table"><table><thead><tr><th>অ্যাকসেশন নম্বর</th><th>অবস্থা</th></tr></thead><tbody>
    <?php foreach ($copies as $c): ?><tr><td><?= e($c['code']) ?></td><td><?php
        if ($c['status'] !== 'ok') echo '<span class="tag bad">ব্যবহারের বাইরে</span>';
        elseif ($c['due_on']) echo '<span class="tag warn">' . ($c['due_on'] < today() ? 'ফেরতের অপেক্ষায়' : 'ফেরত আসবে ' . bn_date($c['due_on'], false)) . '</span>';
        else echo '<span class="tag good">তাকে আছে</span>'; ?></td></tr><?php endforeach ?>
    </tbody></table></div>
</section>
<aside class="rules callcard" style="--c:<?= e($b['color']) ?>">
    <?= avail_tag($b) ?>
    <p class="muted">তাক নম্বর</p><p class="shelfno"><?= e($b['shelf'] ?: '—') ?></p>
    <?php if (member()): ?>
        <?php if ($requested): ?><p><b>আপনার অনুরোধ জমা আছে।</b></p>
        <?php else: ?><form method="post"><?= csrf_field() ?><button class="btn block">বইটির জন্য অনুরোধ করুন</button></form><?php endif ?>
    <?php elseif (!staff()): ?><a class="btn block" href="<?= url('login') ?>">অনুরোধ করতে লগইন করুন</a>
    <?php else: ?><a class="btn block" href="<?= url('book_edit', ['id' => $b['id']]) ?>">তথ্য সম্পাদনা করুন</a><?php endif ?>
</aside>
</div>
<?php public_bottom();
