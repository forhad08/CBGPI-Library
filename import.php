<?php
$type = input('type') === 'members' ? 'members' : 'books';
$cols = $type === 'books' ? ['title','author','department','semester','shelf','copies','publisher','edition','isbn'] : ['code','name','type','department','session','semester','phone'];
if (input('sample') === '1') csv_download("sample-$type", $cols, [$type === 'books' ? ['Let Us C','Yashavant Kanetkar','কম্পিউটার',3,'ক-১',2,'','',''] : ['600999','শিক্ষার্থীর নাম','student','সিভিল','২০২৫-২৬',1,'']]);
$errors = []; $pins = [];
if (is_post()) {
    set_time_limit(300);
    $f = $_FILES['csv'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1_000_000) $errors[] = '১ মেগাবাইটের মধ্যে একটি CSV ফাইল দিন।';
    else {
        $h = fopen($f['tmp_name'], 'r');
        $head = array_map(fn($x) => trim(str_replace("\xEF\xBB\xBF", '', (string) $x)), fgetcsv($h, null, ',', '"', '') ?: []);
        if ($head !== $cols) $errors[] = 'প্রথম সারির শিরোনাম নমুনা ফাইলের সাথে মেলেনি।';
        else {
            $depts = []; foreach (departments() as $d) { $depts[$d['short']] = (int) $d['id']; $depts[$d['name']] = (int) $d['id']; }
            db()->exec('BEGIN IMMEDIATE'); $line = 1; $done = 0;
            while (($raw = fgetcsv($h, null, ',', '"', '')) !== false) {
                $line++;
                if (count($raw) === 1 && trim((string) $raw[0]) === '') continue;
                if (count($raw) !== count($cols) || !mb_check_encoding(implode('', $raw), 'UTF-8')) { $errors[] = "সারি $line: কলাম সংখ্যা বা UTF-8 ঠিক নেই।"; continue; }
                $v = array_combine($cols, array_map('trim', $raw));
                $dept = $depts[$v['department']] ?? null; $sem = (int) en($v['semester']); $sem = ($sem >= 1 && $sem <= 8) ? $sem : null;
                if ($type === 'books') {
                    if ($v['title'] === '' || $v['author'] === '' || !$dept) { $errors[] = "সারি $line: নাম, লেখক বা বিভাগ ঠিক নেই।"; continue; }
                    q('INSERT INTO books(title,author,department_id,semester,shelf,publisher,edition,isbn) VALUES(?,?,?,?,?,?,?,?)', [$v['title'],$v['author'],$dept,$sem,$v['shelf'],$v['publisher'],$v['edition'],$v['isbn']]);
                    add_copies((int) db()->lastInsertId(), min(200, max(1, (int) en($v['copies']))));
                } else {
                    $code = en($v['code']);
                    if ($code === '' || $v['name'] === '') { $errors[] = "সারি $line: রোল বা নাম খালি।"; continue; }
                    if (find_member($code)) { $errors[] = "সারি $line: রোল $code আগে থেকেই আছে।"; continue; }
                    $pin = (string) random_int(100000, 999999);
                    q('INSERT INTO members(code,name,type,department_id,session,semester,phone,pin) VALUES(?,?,?,?,?,?,?,?)', [$code,$v['name'],$v['type']==='teacher'?'teacher':'student',$dept,$v['session'],$sem,en($v['phone']),password_hash($pin, PASSWORD_DEFAULT)]);
                    $pins[] = [$code, $v['name'], $pin];
                }
                $done++;
            }
            if ($errors) { db()->exec('ROLLBACK'); $pins = []; array_unshift($errors, 'কিছুই যোগ করা হয়নি। নিচের সারিগুলো ঠিক করে আবার আপলোড করুন।'); }
            else {
                db()->exec('COMMIT');
                if ($type === 'books') { flash(bn($done) . 'টি বই যোগ হয়েছে।'); redirect('books'); }
                $_SESSION['pins'] = $pins;
            }
        }
    }
}
if (input('pins') === '1' && !empty($_SESSION['pins'])) { $p = $_SESSION['pins']; unset($_SESSION['pins']); csv_download('member-pins', ['রোল','নাম','পিন'], $p); }
admin_top($type === 'books' ? 'CSV থেকে বই আনুন' : 'CSV থেকে সদস্য আনুন', $type); ?>
<div class="narrowcol">
<?php foreach (array_slice($errors, 0, 12) as $er): ?><p class="notice bad"><?= e($er) ?></p><?php endforeach ?>
<?php if ($pins): ?><div class="notice warn"><span><?= bn(count($pins)) ?> জন সদস্য যোগ হয়েছে। পিনের তালিকা একবারই নামানো যাবে।</span></div><a class="btn" href="<?= url('import', ['type'=>'members','pins'=>1]) ?>">পিনের তালিকা নামান</a><?php endif ?>
<div class="panel">
<p>Excel-এ তালিকা তৈরি করে “CSV UTF-8” হিসেবে সেভ করুন। প্রথম সারি নমুনা ফাইলের মতো রাখতে হবে।</p>
<p><a href="<?= url('import', ['type'=>$type,'sample'=>1]) ?>">নমুনা ফাইল নামান</a></p>
<form method="post" enctype="multipart/form-data" action="<?= url('import', ['type'=>$type]) ?>"><?= csrf_field() ?><label>CSV ফাইল<input type="file" name="csv" accept=".csv" required></label><button class="btn">আপলোড করুন</button></form>
</div></div>
<?php admin_bottom();
