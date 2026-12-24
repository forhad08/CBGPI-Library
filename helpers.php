<?php
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function bn($n): string { return strtr((string) $n, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']); }
/** বাংলা কিবোর্ডে লেখা সংখ্যাও যেন কাজ করে */
function en(string $s): string { return strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']); }
function bn_date(?string $d, bool $year = true): string {
    if (!$d) return '—';
    $m = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
    $t = strtotime($d);
    return bn(date('j', $t)) . ' ' . $m[date('n', $t) - 1] . ($year ? ' ' . bn(date('Y', $t)) : '');
}
function bn_day(string $d): string {
    return ['রবিবার','সোমবার','মঙ্গলবার','বুধবার','বৃহস্পতিবার','শুক্রবার','শনিবার'][(int) date('w', strtotime($d))];
}
function today(): string { return date('Y-m-d'); }

function input(string $k, string $default = ''): string {
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function int_input(string $k): int { return (int) en(input($k)); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function url(string $p, array $q = []): string { return 'index.php?' . http_build_query(['p' => $p] + $q); }
function redirect(string $p, array $q = []): never { header('Location: ' . url($p, $q)); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!is_string($_POST['_t'] ?? null) || !hash_equals(csrf_token(), $_POST['_t'])) {
        http_response_code(419);
        exit('<meta charset="utf-8">পেজটি অনেকক্ষণ খোলা ছিল। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
    }
}

function staff(): ?array {
    static $s = false;
    if ($s === false) $s = isset($_SESSION['staff']) ? row('SELECT * FROM staff WHERE id=?', [$_SESSION['staff']]) : null;
    return $s;
}
function member(): ?array {
    static $m = false;
    if ($m === false) $m = isset($_SESSION['member']) ? row('SELECT * FROM members WHERE id=? AND active=1', [$_SESSION['member']]) : null;
    return $m;
}

/** ১৫ মিনিটে ৫ বার ভুল হলে সাময়িক বন্ধ */
function throttled(string $key): bool {
    q('DELETE FROM attempts WHERE at < ?', [time() - 900]);
    return (int) val('SELECT COUNT(*) FROM attempts WHERE k=?', [$key]) >= 5;
}

function setting(string $k, string $default = ''): string {
    static $all = null;
    if ($all === null) $all = array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    return $all[$k] ?? $default;
}
function save_setting(string $k, string $v): void {
    q('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]);
}
function departments(): array { return rows('SELECT * FROM departments ORDER BY id'); }

/** Excel-এ খুললে কোনো ঘর ফর্মুলা হিসেবে না চলে */
function csv_download(string $name, array $head, array $data): never {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$name-" . today() . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $head, ',', '"', '');
    foreach ($data as $r) {
        fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, array_values($r)), ',', '"', '');
    }
    exit;
}

function paginate(int $total, int $per = 20): array {
    $pages = max(1, (int) ceil($total / $per));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return [$per, ($page - 1) * $per, $page, $pages];
}

/** Code 39 বারকোড, যেকোনো সাধারণ স্ক্যানার পড়তে পারে */
function barcode_svg(string $text): string {
    $map = ['0'=>'000110100','1'=>'100100001','2'=>'001100001','3'=>'101100000','4'=>'000110001','5'=>'100110000','6'=>'001110000','7'=>'000100101','8'=>'100100100','9'=>'001100100',
    'A'=>'100001001','B'=>'001001001','C'=>'101001000','D'=>'000011001','E'=>'100011000','F'=>'001011000','G'=>'000001101','H'=>'100001100','I'=>'001001100','J'=>'000011100',
    'K'=>'100000011','L'=>'001000011','M'=>'101000010','N'=>'000010011','O'=>'100010010','P'=>'001010010','Q'=>'000000111','R'=>'100000110','S'=>'001000110','T'=>'000010110',
    'U'=>'110000001','V'=>'011000001','W'=>'111000000','X'=>'010010001','Y'=>'110010000','Z'=>'011010000','-'=>'010000101','*'=>'010010100'];
    $x = 10; $bars = '';
    foreach (str_split('*' . strtoupper($text) . '*') as $ch) {
        foreach (str_split($map[$ch] ?? $map['-']) as $i => $wide) {
            $w = $wide === '1' ? 3 : 1;
            if ($i % 2 === 0) $bars .= "<rect x=\"$x\" y=\"0\" width=\"$w\" height=\"40\"/>";
            $x += $w;
        }
        $x += 1;
    }
    return '<svg class="barcode" viewBox="0 0 ' . ($x + 10) . ' 40" preserveAspectRatio="none" role="img" aria-label="' . e($text) . '">' . $bars . '</svg>';
}
