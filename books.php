<?php
$term = input('q'); $like = '%' . addcslashes($term, '%_\\') . '%';
$w = "WHERE (b.title LIKE ? ESCAPE '\\' OR b.author LIKE ? ESCAPE '\\' OR EXISTS(SELECT 1 FROM copies k WHERE k.book_id=b.id AND k.code LIKE ? ESCAPE '\\')) ";
$args = [$like, $like, $like];
$total = (int) val('SELECT COUNT(*) FROM books b ' . $w, $args);
[$per, $off, $page, $pages] = paginate($total);
$books = rows(BOOK_SQL . $w . "ORDER BY b.title LIMIT $per OFFSET $off", $args);
admin_top('বই', 'books', '<a class="btn ghost" href="' . url('import') . '">CSV থেকে আনুন</a><a class="btn" href="' . url('book_edit') . '">নতুন বই যোগ করুন</a>'); ?>
<form action="index.php" class="finder"><input type="hidden" name="p" value="books"><label class="sr" for="bs">বই খুঁজুন</label><input id="bs" name="q" value="<?= e($term) ?>" placeholder="নাম, লেখক বা অ্যাকসেশন নম্বর" data-slash><button class="btn">খুঁজুন</button></form>
<?php if (!$books): ?><p class="empty">কোনো বই পাওয়া যায়নি।</p><?php else: ?>
<div class="table"><table><thead><tr><th>বই</th><th>বিভাগ</th><th>তাক</th><th>তাকে / মোট</th><th></th></tr></thead><tbody>
<?php foreach ($books as $b): ?><tr><td><i class="dot" style="--c:<?= e($b['color']) ?>"></i><a href="<?= url('book_edit', ['id' => $b['id']]) ?>"><?= e($b['title']) ?></a><small><?= e($b['author']) ?></small></td>
<td><?= e($b['dept_short']) ?></td><td><?= e($b['shelf']) ?></td><td><?= bn($b['available']) ?> / <?= bn($b['total']) ?></td>
<td class="end"><a class="btn ghost small" href="<?= url('labels', ['book' => $b['id']]) ?>">লেবেল</a></td></tr><?php endforeach ?>
</tbody></table></div><?php pager($page, $pages); endif ?>
<?php admin_bottom();
