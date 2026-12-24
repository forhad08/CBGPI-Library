<?php
$term = input('q'); $dept = int_input('dept'); $sem = int_input('sem'); $only = input('only') === '1';
$where = ['1=1']; $args = [];
if ($term !== '') {
    $where[] = "(b.title LIKE ? ESCAPE '\\' OR b.author LIKE ? ESCAPE '\\' OR b.isbn LIKE ? ESCAPE '\\')";
    $like = '%' . addcslashes($term, '%_\\') . '%';
    array_push($args, $like, $like, $like);
}
if ($dept) { $where[] = 'b.department_id=?'; $args[] = $dept; }
if ($sem) { $where[] = 'b.semester=?'; $args[] = $sem; }
if ($only) $where[] = "EXISTS(SELECT 1 FROM copies c WHERE c.book_id=b.id AND c.status='ok' AND NOT EXISTS(SELECT 1 FROM loans l WHERE l.copy_id=c.id AND l.returned_on IS NULL))";
$w = 'WHERE ' . implode(' AND ', $where) . ' ';
$total = (int) val('SELECT COUNT(*) FROM books b ' . $w, $args);
[$per, $off, $page, $pages] = paginate($total, 12);
$books = rows(BOOK_SQL . $w . "ORDER BY b.title LIMIT $per OFFSET $off", $args);
public_top('বইয়ের তালিকা', 'catalog'); ?>
<div class="wrap">
<h1>বইয়ের তালিকা</h1>
<form class="filters" action="index.php" data-autosubmit>
    <input type="hidden" name="p" value="catalog">
    <label class="grow">নাম, লেখক বা ISBN<input name="q" value="<?= e($term) ?>" data-slash></label>
    <label>বিভাগ<select name="dept"><option value="">সব বিভাগ</option><?php foreach (departments() as $d): ?><option value="<?= $d['id'] ?>" <?= $dept === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach ?></select></label>
    <label>পর্ব<select name="sem"><option value="">সব পর্ব</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>" <?= $sem === $i ? 'selected' : '' ?>><?= bn($i) ?></option><?php endfor ?></select></label>
    <label class="check"><input type="checkbox" name="only" value="1" <?= $only ? 'checked' : '' ?>> শুধু তাকে থাকা বই</label>
    <button class="btn">খুঁজুন</button>
</form>
<p class="muted"><?= bn($total) ?>টি বই পাওয়া গেছে<?php if ($term !== '' || $dept || $sem || $only): ?>। <a href="<?= url('catalog') ?>">ফিল্টার মুছুন</a><?php endif ?></p>
<?php if (!$books): ?>
    <div class="empty"><h2>মিল পাওয়া যায়নি</h2><p>বানান বদলে বা নামের একটি অংশ লিখে খুঁজুন। বিভাগ ও পর্বের ফিল্টারও সরিয়ে দেখতে পারেন।</p></div>
<?php else: ?>
<ul class="booklist wide"><?php foreach ($books as $b): ?>
    <li style="--c:<?= e($b['color']) ?>"><a href="<?= url('book', ['id' => $b['id']]) ?>"><b><?= e($b['title']) ?></b><small><?= e($b['author']) ?></small>
        <small><?= e($b['dept_short']) ?><?= $b['semester'] ? ', পর্ব ' . bn($b['semester']) : '' ?><?= $b['shelf'] ? ', তাক ' . e($b['shelf']) : '' ?></small></a><?= avail_tag($b) ?></li>
<?php endforeach ?></ul>
<?php pager($page, $pages); endif ?>
</div>
<?php public_bottom();
