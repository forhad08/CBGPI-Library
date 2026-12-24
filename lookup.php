<?php
// ইস্যু ডেস্কে টাইপ করার সাথে সাথে সাজেশন
$t = input('q'); $out = [];
if (mb_strlen($t) >= 2) {
    $like = '%' . addcslashes(en($t), '%_\\') . '%'; $raw = '%' . addcslashes($t, '%_\\') . '%';
    if (input('type') === 'member') {
        foreach (rows("SELECT code, name FROM members WHERE active=1 AND (code LIKE ? ESCAPE '\\' OR name LIKE ? ESCAPE '\\') ORDER BY code LIMIT 7", [$like, $raw]) as $r)
            $out[] = ['value' => $r['code'], 'main' => $r['name'], 'sub' => $r['code']];
    } else {
        foreach (rows("SELECT c.code, b.title FROM copies c JOIN books b ON b.id=c.book_id WHERE c.status='ok' AND NOT EXISTS(SELECT 1 FROM loans l WHERE l.copy_id=c.id AND l.returned_on IS NULL)
            AND (c.code LIKE ? ESCAPE '\\' OR b.title LIKE ? ESCAPE '\\') ORDER BY b.title, c.code LIMIT 7", [$like, $raw]) as $r)
            $out[] = ['value' => $r['code'], 'main' => $r['title'], 'sub' => $r['code']];
    }
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($out, JSON_UNESCAPED_UNICODE);
