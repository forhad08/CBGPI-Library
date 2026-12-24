<?php
$m = row('SELECT m.*, d.name AS dept FROM members m LEFT JOIN departments d ON d.id=m.department_id WHERE m.id=?', [int_input('id')]);
if (!$m) redirect('members');
if (is_post()) {
    $do = input('do');
    if (in_array($do, ['paid','waived'], true)) {
        q("UPDATE loans SET fine_status=?, fine_settled_on=? WHERE id=? AND member_id=? AND fine_status='due'", [$do, today(), int_input('loan'), $m['id']]);
        flash($do === 'paid' ? 'জরিমানা আদায় হয়েছে।' : 'জরিমানা মওকুফ হয়েছে।');
    }
    if ($do === 'pin') {
        $pin = (string) random_int(100000, 999999);
        q('UPDATE members SET pin=? WHERE id=?', [password_hash($pin, PASSWORD_DEFAULT), $m['id']]);
        flash('নতুন পিন ' . $pin . '। এটি এখনই সদস্যকে জানান, পরে আর দেখা যাবে না।', 'warn');
    }
    redirect('member', ['id' => $m['id']]);
}
$hist = rows(LOAN_SQL . 'WHERE l.member_id=? ORDER BY (l.returned_on IS NULL) DESC, l.id DESC LIMIT 100', [$m['id']]);
admin_top($m['name'], 'members', '<a class="btn ghost" href="' . url('member_edit', ['id' => $m['id']]) . '">তথ্য সম্পাদনা</a><a class="btn" href="' . url('issue', ['member' => $m['code']]) . '">বই দিন</a>'); ?>
<dl class="facts"><div><dt>রোল/আইডি</dt><dd><?= e($m['code']) ?></dd></div><div><dt>বিভাগ</dt><dd><?= e($m['dept'] ?: '—') ?></dd></div><div><dt>সেশন ও পর্ব</dt><dd><?= e($m['session'] ?: '—') ?><?= $m['semester'] ? ', পর্ব ' . bn($m['semester']) : '' ?></dd></div><div><dt>ফোন</dt><dd><?= e($m['phone'] ?: '—') ?></dd></div><div><dt>বকেয়া জরিমানা</dt><dd>৳<?= bn(unpaid_fine((int) $m['id'])) ?></dd></div></dl>
<form method="post"><?= csrf_field() ?><button class="btn ghost small" name="do" value="pin" data-confirm="আগের পিন বাতিল হয়ে নতুন পিন তৈরি হবে। চালিয়ে যাবেন?">নতুন পিন তৈরি করুন</button></form>
<h2>লেনদেন</h2>
<?php if (!$hist): ?><p class="empty">এখনো কোনো বই নেননি।</p><?php else: ?>
<div class="table"><table><thead><tr><th>বই</th><th>ইস্যু</th><th>ফেরত</th><th>জরিমানা</th><th></th></tr></thead><tbody>
<?php foreach ($hist as $l): ?><tr><td><?= e($l['title']) ?><small><?= e($l['copy_code']) ?></small></td><td><?= bn_date($l['issued_on']) ?></td><td><?= $l['returned_on'] ? bn_date($l['returned_on']) : due_tag($l['due_on']) ?></td>
<td><?= $l['fine'] ? '৳' . bn($l['fine']) . ' <small>' . ['due'=>'বকেয়া','paid'=>'আদায়','waived'=>'মওকুফ'][$l['fine_status']] . '</small>' : '—' ?></td>
<td class="end"><?php if (!$l['returned_on']): ?><a class="btn ghost small" href="<?= url('return', ['code' => $l['copy_code']]) ?>">ফেরত বা নবায়ন</a><?php elseif ($l['fine_status'] === 'due'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="loan" value="<?= $l['id'] ?>"><button class="btn small" name="do" value="paid">আদায় হয়েছে</button><button class="btn ghost small" name="do" value="waived" data-confirm="জরিমানা মওকুফ করবেন?">মওকুফ</button></form><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<?php admin_bottom();
