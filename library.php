<?php
/* লাইব্রেরির সব নিয়ম এই ফাইলে */
class RuleError extends Exception {}

function loan_days(string $type): int { return max(1, (int) setting($type === 'teacher' ? 'days_teacher' : 'days_student', '14')); }
function loan_limit(string $type): int { return max(1, (int) setting($type === 'teacher' ? 'limit_teacher' : 'limit_student', '3')); }

/** ফেরতের দিন সাপ্তাহিক ছুটিতে পড়লে পরের খোলা দিনে যায় */
function due_date(string $from, int $days): string {
    $off = array_filter(explode(',', setting('weekly_off', '5,6')), 'strlen');
    $t = strtotime("$from +$days days");
    for ($i = 0; $i < 7 && in_array(date('w', $t), $off, true); $i++) $t = strtotime('+1 day', $t);
    return date('Y-m-d', $t);
}
function days_late(string $due, ?string $on = null): int {
    $d = (new DateTime($due))->diff(new DateTime($on ?? today()));
    return $d->invert ? 0 : (int) $d->days;
}
function fine_for(string $due, ?string $on = null): int { return days_late($due, $on) * max(0, (int) setting('fine_per_day', '2')); }

const LOAN_SQL = 'SELECT l.*, c.code AS copy_code, b.id AS book_id, b.title, b.author, m.name AS member_name, m.code AS member_code, m.type AS member_type, m.phone
    FROM loans l JOIN copies c ON c.id=l.copy_id JOIN books b ON b.id=c.book_id JOIN members m ON m.id=l.member_id ';

const BOOK_SQL = "SELECT b.*, d.name AS dept, d.short AS dept_short, d.color,
    (SELECT COUNT(*) FROM copies c WHERE c.book_id=b.id AND c.status='ok') AS total,
    (SELECT COUNT(*) FROM copies c WHERE c.book_id=b.id AND c.status='ok'
        AND NOT EXISTS(SELECT 1 FROM loans l WHERE l.copy_id=c.id AND l.returned_on IS NULL)) AS available
    FROM books b JOIN departments d ON d.id=b.department_id ";

function find_member(string $code): ?array {
    return row('SELECT m.*, d.name AS dept FROM members m LEFT JOIN departments d ON d.id=m.department_id WHERE m.code=? COLLATE NOCASE', [trim(en($code))]);
}
function find_copy(string $code): ?array {
    $code = strtoupper(trim(en($code)));
    if (ctype_digit($code)) $code = sprintf('CB-%05d', $code); // শুধু সংখ্যা লিখলেও চলবে
    return row('SELECT c.*, b.title, b.author, b.shelf FROM copies c JOIN books b ON b.id=c.book_id WHERE c.code=?', [$code]);
}
function open_loans(int $memberId): array { return rows(LOAN_SQL . 'WHERE l.member_id=? AND l.returned_on IS NULL ORDER BY l.due_on', [$memberId]); }
function unpaid_fine(int $memberId): int { return (int) val("SELECT COALESCE(SUM(fine),0) FROM loans WHERE member_id=? AND fine_status='due'", [$memberId]); }

/** ইস্যু আটকানোর কারণ; খালি মানে ইস্যু করা যাবে */
function member_block(array $m): ?string {
    if (!$m['active']) return 'এই সদস্যপদ বন্ধ আছে।';
    $open = open_loans((int) $m['id']);
    foreach ($open as $l) if ($l['due_on'] < today()) return 'মেয়াদ পার হওয়া বই আছে। আগে সেটি ফেরত নিন।';
    if (count($open) >= loan_limit($m['type'])) return 'একসাথে সর্বোচ্চ ' . bn(loan_limit($m['type'])) . 'টি বই নেওয়া যায়। সীমা পূর্ণ হয়েছে।';
    if (unpaid_fine((int) $m['id']) > 0) return '৳' . bn(unpaid_fine((int) $m['id'])) . ' জরিমানা বকেয়া। আগে আদায় বা মওকুফ করুন।';
    return null;
}

function issue_book(string $memberCode, string $copyCode, int $staffId): int {
    return tx(function () use ($memberCode, $copyCode, $staffId) {
        $m = find_member($memberCode) ?? throw new RuleError('এই রোল বা আইডির কোনো সদস্য পাওয়া যায়নি।');
        if ($why = member_block($m)) throw new RuleError($why);
        $c = find_copy($copyCode) ?? throw new RuleError('এই অ্যাকসেশন নম্বরের কোনো বই নেই।');
        if ($c['status'] !== 'ok') throw new RuleError('এই কপিটি হারানো বা নষ্ট হিসেবে চিহ্নিত।');
        if (val('SELECT 1 FROM loans WHERE copy_id=? AND returned_on IS NULL', [$c['id']])) throw new RuleError('এই কপিটি এখন অন্যের কাছে ইস্যু করা আছে।');
        if (val('SELECT 1 FROM loans l JOIN copies x ON x.id=l.copy_id WHERE l.member_id=? AND x.book_id=? AND l.returned_on IS NULL', [$m['id'], $c['book_id']]))
            throw new RuleError('এই বইয়ের একটি কপি তাঁর কাছে আগে থেকেই আছে।');
        q('INSERT INTO loans(copy_id,member_id,issued_on,due_on,staff_id) VALUES(?,?,?,?,?)',
            [(int) $c['id'], (int) $m['id'], today(), due_date(today(), loan_days($m['type'])), $staffId]);
        $id = (int) db()->lastInsertId();
        q("UPDATE requests SET status='done' WHERE book_id=? AND member_id=? AND status='waiting'", [$c['book_id'], $m['id']]);
        return $id;
    });
}

/** $money: due | paid | waived */
function return_book(int $loanId, string $money): array {
    return tx(function () use ($loanId, $money) {
        $l = row(LOAN_SQL . 'WHERE l.id=? AND l.returned_on IS NULL', [$loanId]) ?? throw new RuleError('বইটি আগেই ফেরত নেওয়া হয়েছে।');
        $fine = fine_for($l['due_on']);
        $status = $fine === 0 ? 'none' : (in_array($money, ['paid', 'waived'], true) ? $money : 'due');
        q('UPDATE loans SET returned_on=?, fine=?, fine_status=?, fine_settled_on=? WHERE id=?',
            [today(), $fine, $status, in_array($status, ['paid', 'waived'], true) ? today() : null, $loanId]);
        return $l + ['final_fine' => $fine];
    });
}

function renew_loan(int $loanId): string {
    return tx(function () use ($loanId) {
        $l = row(LOAN_SQL . 'WHERE l.id=? AND l.returned_on IS NULL', [$loanId]) ?? throw new RuleError('চলমান ইস্যু পাওয়া যায়নি।');
        if ($l['due_on'] < today()) throw new RuleError('মেয়াদ পার হয়ে গেছে, তাই নবায়ন হবে না। বই ফেরত নিন।');
        if ($l['renewals'] >= (int) setting('max_renewals', '1')) throw new RuleError('নবায়নের সীমা শেষ।');
        if (val("SELECT 1 FROM requests WHERE book_id=? AND status='waiting' AND member_id<>?", [$l['book_id'], $l['member_id']]))
            throw new RuleError('অন্য একজন এই বইটির জন্য অনুরোধ করে রেখেছেন।');
        $new = due_date(max($l['due_on'], today()), loan_days($l['member_type']));
        q('UPDATE loans SET due_on=?, renewals=renewals+1 WHERE id=?', [$new, $loanId]);
        return $new;
    });
}

function add_copies(int $bookId, int $n): void {
    for ($i = 0; $i < $n; $i++) {
        q('INSERT INTO copies(book_id) VALUES(?)', [$bookId]);
        $id = (int) db()->lastInsertId();
        // আগে থেকে থাকা নম্বরের সাথে না মেলা পর্যন্ত এগোয়
        $seq = $id;
        while (val('SELECT 1 FROM copies WHERE code=?', [sprintf('CB-%05d', $seq)])) $seq++;
        q('UPDATE copies SET code=? WHERE id=?', [sprintf('CB-%05d', $seq), $id]);
    }
}
