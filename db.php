<?php
function db_file(): ?string {
    $f = glob(ROOT . '/data/library-*.sqlite');
    return $f ? $f[0] : null;
}
function db(?string $file = null): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . ($file ?? db_file()), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    return $pdo;
}
function q(string $sql, array $args = []): PDOStatement {
    $s = db()->prepare($sql);
    foreach (array_values($args) as $i => $v) {
        $s->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }
    $s->execute();
    return $s;
}
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function val(string $sql, array $a = []) { return q($sql, $a)->fetchColumn(); }

/** লেখার কাজ একসাথে হবে, না হলে কিছুই হবে না। একই কপি দুবার ইস্যু হওয়া ঠেকায়। */
function tx(callable $fn) {
    db()->exec('BEGIN IMMEDIATE');
    try { $r = $fn(); db()->exec('COMMIT'); return $r; }
    catch (Throwable $e) { db()->exec('ROLLBACK'); throw $e; }
}

function is_installed(): bool {
    return db_file() !== null && (int) val("SELECT COUNT(*) FROM sqlite_master WHERE name='staff'") > 0
        && (int) val('SELECT COUNT(*) FROM staff') > 0;
}

function schema(): string {
    return <<<SQL
    CREATE TABLE settings (k TEXT PRIMARY KEY, v TEXT NOT NULL);
    CREATE TABLE staff (id INTEGER PRIMARY KEY, name TEXT NOT NULL, username TEXT NOT NULL UNIQUE, pass TEXT NOT NULL);
    CREATE TABLE departments (id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE, short TEXT NOT NULL, color TEXT NOT NULL);
    CREATE TABLE books (
        id INTEGER PRIMARY KEY, title TEXT NOT NULL, author TEXT NOT NULL, publisher TEXT DEFAULT '',
        edition TEXT DEFAULT '', isbn TEXT DEFAULT '', department_id INTEGER NOT NULL REFERENCES departments(id),
        semester INTEGER, shelf TEXT DEFAULT '', created_at TEXT DEFAULT (datetime('now','localtime')));
    CREATE TABLE copies (
        id INTEGER PRIMARY KEY, book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE CASCADE,
        code TEXT UNIQUE, status TEXT NOT NULL DEFAULT 'ok' CHECK (status IN ('ok','lost','damaged')));
    CREATE TABLE members (
        id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
        type TEXT NOT NULL DEFAULT 'student' CHECK (type IN ('student','teacher')),
        department_id INTEGER REFERENCES departments(id), session TEXT DEFAULT '', semester INTEGER,
        phone TEXT DEFAULT '', pin TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE loans (
        id INTEGER PRIMARY KEY, copy_id INTEGER NOT NULL REFERENCES copies(id), member_id INTEGER NOT NULL REFERENCES members(id),
        issued_on TEXT NOT NULL, due_on TEXT NOT NULL, returned_on TEXT, renewals INTEGER NOT NULL DEFAULT 0,
        fine INTEGER NOT NULL DEFAULT 0, fine_status TEXT NOT NULL DEFAULT 'none' CHECK (fine_status IN ('none','due','paid','waived')),
        fine_settled_on TEXT, staff_id INTEGER);
    CREATE UNIQUE INDEX one_open_loan ON loans(copy_id) WHERE returned_on IS NULL;
    CREATE TABLE requests (
        id INTEGER PRIMARY KEY, book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE CASCADE,
        member_id INTEGER NOT NULL REFERENCES members(id), made_on TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'waiting');
    CREATE UNIQUE INDEX one_waiting ON requests(book_id, member_id) WHERE status='waiting';
    CREATE TABLE attempts (k TEXT NOT NULL, at INTEGER NOT NULL);
    SQL;
}
