<?php
if (is_post()) { q("UPDATE requests SET status='cancelled' WHERE id=?", [int_input('rid')]); flash('অনুরোধ বাতিল হয়েছে।'); redirect('requests'); }
$list = rows("SELECT r.*, b.title, b.shelf, m.name, m.code, m.id AS mid,
    (SELECT c.code FROM copies c WHERE c.book_id=b.id AND c.status='ok' AND NOT EXISTS(SELECT 1 FROM loans l WHERE l.copy_id=c.id AND l.returned_on IS NULL) ORDER BY c.code LIMIT 1) AS free
    FROM requests r JOIN books b ON b.id=r.book_id JOIN members m ON m.id=r.member_id WHERE r.status='waiting' ORDER BY r.id");
admin_top('বইয়ের অনুরোধ', 'requests'); ?>
<?php if (!$list): ?><p class="empty">কোনো অনুরোধ অপেক্ষায় নেই।</p><?php else: ?>
<div class="table"><table><thead><tr><th>বই</th><th>সদস্য</th><th>তারিখ</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= e($r['title']) ?><small><?= $r['free'] ? 'তাক ' . e($r['shelf']) . '-এ আছে' : 'সব কপি বাইরে' ?></small></td><td><a href="<?= url('member', ['id' => $r['mid']]) ?>"><?= e($r['name']) ?></a><small><?= e($r['code']) ?></small></td><td><?= bn_date($r['made_on']) ?></td>
<td class="end"><?php if ($r['free']): ?><a class="btn small" href="<?= url('issue', ['member' => $r['code'], 'copy' => $r['free']]) ?>">ইস্যু করুন</a><?php endif ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="rid" value="<?= $r['id'] ?>"><button class="btn ghost small" data-confirm="অনুরোধটি বাতিল করবেন?">বাতিল</button></form></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<?php admin_bottom();
