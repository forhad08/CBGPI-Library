<?php
$r = in_array(input('r'), ['loans','overdue','fines','stock'], true) ? input('r') : 'loans';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('from')) ? input('from') : date('Y-m-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('to')) ? input('to') : today();
$names = ['loans'=>'ইস্যু রেজিস্টার','overdue'=>'মেয়াদ পার','fines'=>'আদায়কৃত জরিমানা','stock'=>'বইয়ের স্টক'];
$dated = in_array($r, ['loans','fines'], true);
if ($r === 'loans') {
    $head = ['ইস্যু','রোল','সদস্য','বই নম্বর','বই','শেষ দিন','ফেরত'];
    $data = rows('SELECT l.issued_on, m.code, m.name, c.code AS cc, b.title, l.due_on, l.returned_on FROM loans l JOIN copies c ON c.id=l.copy_id JOIN books b ON b.id=c.book_id JOIN members m ON m.id=l.member_id WHERE l.issued_on BETWEEN ? AND ? ORDER BY l.issued_on, l.id', [$from, $to]);
} elseif ($r === 'overdue') {
    $head = ['রোল','সদস্য','মোবাইল','বই নম্বর','বই','শেষ দিন','দেরি (দিন)','জরিমানা (৳)'];
    $data = array_map(fn($l) => ['a'=>$l['member_code'],'b'=>$l['member_name'],'c'=>$l['phone'],'d'=>$l['copy_code'],'e'=>$l['title'],'f'=>$l['due_on'],'g'=>days_late($l['due_on']),'h'=>fine_for($l['due_on'])],
        rows(LOAN_SQL . 'WHERE l.returned_on IS NULL AND l.due_on < ? ORDER BY l.due_on', [today()]));
} elseif ($r === 'fines') {
    $head = ['আদায়ের তারিখ','রোল','সদস্য','বই','টাকা'];
    $data = rows("SELECT l.fine_settled_on, m.code, m.name, b.title, l.fine FROM loans l JOIN copies c ON c.id=l.copy_id JOIN books b ON b.id=c.book_id JOIN members m ON m.id=l.member_id WHERE l.fine_status='paid' AND l.fine_settled_on BETWEEN ? AND ? ORDER BY l.fine_settled_on", [$from, $to]);
} else {
    $head = ['বিভাগ','শিরোনাম','মোট কপি','ভালো','নষ্ট','হারানো'];
    $data = rows("SELECT d.name, COUNT(DISTINCT b.id), COUNT(c.id) AS n, COALESCE(SUM(c.status='ok'),0) AS ok, COALESCE(SUM(c.status='damaged'),0) AS dm, COALESCE(SUM(c.status='lost'),0) AS lost FROM departments d LEFT JOIN books b ON b.department_id=d.id LEFT JOIN copies c ON c.book_id=b.id GROUP BY d.id ORDER BY d.id");
}
if (input('csv') === '1') csv_download($r, $head, $data);
admin_top('রিপোর্ট', 'reports', '<a class="btn ghost" href="' . e(url('reports', compact('r','from','to') + ['csv'=>1])) . '">Excel (CSV) নামান</a><button type="button" class="btn" data-print>প্রিন্ট করুন</button>'); ?>
<nav class="tabs no-print"><?php foreach ($names as $k => $n): ?><a href="<?= url('reports', ['r'=>$k]) ?>" <?= $k===$r?'aria-current="page"':'' ?>><?= $n ?></a><?php endforeach ?></nav>
<?php if ($dated): ?><form action="index.php" class="filters no-print"><input type="hidden" name="p" value="reports"><input type="hidden" name="r" value="<?= $r ?>"><label>শুরু<input type="date" name="from" value="<?= $from ?>"></label><label>শেষ<input type="date" name="to" value="<?= $to ?>"></label><button class="btn">দেখুন</button></form><?php endif ?>
<div class="print-head"><b><?= e(setting('institute')) ?></b><br><?= e(setting('library_name')) ?>, <?= $names[$r] ?><br><?= $dated ? bn_date($from) . ' থেকে ' . bn_date($to) : bn_date(today()) ?></div>
<?php if (!$data): ?><p class="empty">এই সময়ের কোনো তথ্য নেই।</p><?php else: ?>
<div class="table"><table><thead><tr><?php foreach ($head as $h): ?><th><?= $h ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($data as $line): ?><tr><?php foreach ($line as $v): ?><td><?= preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? bn_date($v) : e($v ?? '—') ?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div>
<?php if ($r === 'fines'): ?><p><b>মোট আদায় ৳<?= bn(array_sum(array_column($data, 'fine'))) ?></b></p><?php endif; endif ?>
<?php admin_bottom();
