<?php
$term = input('q'); $like = '%' . addcslashes(en($term), '%_\\') . '%'; $raw = '%' . addcslashes($term, '%_\\') . '%';
$w = "WHERE m.code LIKE ? ESCAPE '\\' OR m.name LIKE ? ESCAPE '\\' ";
$total = (int) val('SELECT COUNT(*) FROM members m ' . $w, [$like, $raw]);
[$per, $off, $page, $pages] = paginate($total);
$list = rows("SELECT m.*, d.short AS dept, (SELECT COUNT(*) FROM loans l WHERE l.member_id=m.id AND l.returned_on IS NULL) AS held
    FROM members m LEFT JOIN departments d ON d.id=m.department_id $w ORDER BY m.code LIMIT $per OFFSET $off", [$like, $raw]);
admin_top('সদস্য', 'members', '<a class="btn ghost" href="' . url('import', ['type' => 'members']) . '">CSV থেকে আনুন</a><a class="btn" href="' . url('member_edit') . '">নতুন সদস্য যোগ করুন</a>'); ?>
<form action="index.php" class="finder"><input type="hidden" name="p" value="members"><label class="sr" for="ms">সদস্য খুঁজুন</label><input id="ms" name="q" value="<?= e($term) ?>" placeholder="রোল, আইডি বা নাম" data-slash><button class="btn">খুঁজুন</button></form>
<?php if (!$list): ?><p class="empty">কোনো সদস্য পাওয়া যায়নি।</p><?php else: ?>
<div class="table"><table><thead><tr><th>নাম</th><th>বিভাগ</th><th>ধরন</th><th>কাছে আছে</th><th></th></tr></thead><tbody>
<?php foreach ($list as $m): ?><tr><td><a href="<?= url('member', ['id' => $m['id']]) ?>"><?= e($m['name']) ?></a><small><?= e($m['code']) ?></small></td><td><?= e($m['dept']) ?></td>
<td><?= $m['type'] === 'teacher' ? 'শিক্ষক' : 'শিক্ষার্থী' ?><?= $m['active'] ? '' : ' <span class="tag bad">বন্ধ</span>' ?></td><td><?= bn($m['held']) ?></td>
<td class="end"><a class="btn ghost small" href="<?= url('issue', ['member' => $m['code']]) ?>">বই দিন</a></td></tr><?php endforeach ?>
</tbody></table></div><?php pager($page, $pages); endif ?>
<?php admin_bottom();
