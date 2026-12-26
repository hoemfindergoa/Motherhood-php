<?php
/**
 * Storage layer — MySQL / MariaDB (recommended) or JSON files.
 *
 *  MySQL:  fill in DB_HOST / DB_NAME / DB_USER / DB_PASS in config.php and import database/motherhood.sql.
 *  Files:  leave DB_NAME empty — every "table" is then a JSON file in /data (data/<table>.json.php,
 *          with an exit line on top so it can never be downloaded).
 *
 * The whole site talks only to the rec_* / table_* functions below, so both work the same.
 */

const STORE_GUARD = "<?php http_response_code(404); exit; ?>\n";

/** Columns of each table, with default values for new records. */
function store_schema(): array
{
    return [
        'admins' => ['id' => 0, 'name' => '', 'email' => '', 'password_hash' => '', 'role' => 'admin', 'last_login' => '', 'created_at' => ''],
        'centers' => [
            'id' => 0, 'name' => '', 'slug' => '', 'city' => '', 'area' => '', 'state' => '', 'address' => '', 'pincode' => '',
            'phone' => '', 'whatsapp' => '', 'email' => '', 'head_name' => '', 'timings' => '', 'status' => 'opening_shortly',
            'opening_date' => '', 'short_desc' => '', 'description' => '', 'programs' => '', 'facilities' => '', 'map_query' => '',
            'latitude' => null, 'longitude' => null, 'cover_image' => '', 'gallery' => '', 'meta_title' => '', 'meta_description' => '',
            'is_active' => 1, 'is_featured' => 0, 'sort_order' => 0, 'created_at' => '', 'updated_at' => '',
            'age_group' => '2 – 6 Years', 'capacity' => '',
        ],
        'blogs' => [
            'id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'cover_image' => '', 'author' => '',
            'category' => '', 'tags' => '', 'status' => 'published', 'published_at' => '', 'meta_title' => '', 'meta_description' => '',
            'views' => 0, 'created_at' => '', 'updated_at' => '',
        ],
        'programs' => ['id' => 0, 'title' => '', 'age_range' => '', 'short_desc' => '', 'description' => '', 'highlights' => '', 'icon' => 'star', 'color' => '#7b4dff', 'image' => '', 'sort_order' => 0, 'is_active' => 1],
        'testimonials' => ['id' => 0, 'name' => '', 'role' => '', 'message' => '', 'rating' => 5, 'photo' => '', 'center' => '', 'sort_order' => 0, 'is_active' => 1],
        'gallery' => ['id' => 0, 'title' => '', 'image' => '', 'category' => '', 'center_id' => 0, 'sort_order' => 0, 'is_active' => 1, 'created_at' => ''],
        'videos' => ['id' => 0, 'title' => '', 'description' => '', 'youtube' => '', 'file' => '', 'thumbnail' => '', 'category' => '', 'center_id' => 0, 'sort_order' => 0, 'is_active' => 1, 'created_at' => ''],
        'awards' => ['id' => 0, 'title' => '', 'year' => '', 'awarded_by' => '', 'description' => '', 'image' => '', 'color' => '#ffb21d', 'sort_order' => 0, 'is_active' => 1],
        'slides' => ['id' => 0, 'badge' => '', 'title' => '', 'highlight' => '', 'text' => '', 'image' => '', 'btn1_text' => '', 'btn1_link' => '', 'btn2_text' => '', 'btn2_link' => '', 'sort_order' => 0, 'is_active' => 1],
        'faqs' => ['id' => 0, 'question' => '', 'answer' => '', 'category' => '', 'sort_order' => 0, 'is_active' => 1],
        'blocks' => ['id' => 0, 'section' => '', 'title' => '', 'body' => '', 'icon' => '', 'color' => '', 'extra' => '', 'image' => '', 'link' => '', 'sort_order' => 0, 'is_active' => 1],
        'enquiries' => [
            'id' => 0, 'type' => '', 'name' => '', 'child_name' => '', 'child_age' => '', 'phone' => '', 'email' => '', 'city' => '',
            'state' => '', 'center_id' => 0, 'center_name' => '', 'program' => '', 'subject' => '', 'budget' => '', 'property' => '',
            'position' => '', 'experience' => '', 'link' => '', 'message' => '', 'status' => 'new', 'notes' => '', 'ip' => '',
            'created_at' => '', 'updated_at' => '', 'mail_status' => '', 'mail_ok' => 0,
        ],
        'settings' => [],
    ];
}

/* ======================================================================
 * MySQL driver
 * ==================================================================== */

/** True when config.php has database details. */
function store_is_db(): bool
{
    return defined('DB_NAME') && trim((string)DB_NAME) !== '';
}

function db_prefix(): string
{
    return preg_replace('/[^a-z0-9_]/i', '', defined('DB_PREFIX') ? (string)DB_PREFIX : 'mh_');
}

function db_table(string $table): string
{
    if (!preg_match('/^[a-z_]+$/', $table)) {
        throw new InvalidArgumentException('Bad table name');
    }
    return '`' . db_prefix() . $table . '`';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host = defined('DB_HOST') && DB_HOST !== '' ? (string)DB_HOST : 'localhost';
        $port = '';
        if (preg_match('/^(.+):(\d+)$/', $host, $m)) { // "localhost:3307"
            [$host, $port] = [$m[1], $m[2]];
        }
        $dsn = 'mysql:host=' . $host . ($port !== '' ? ';port=' . $port : '') . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, defined('DB_USER') ? (string)DB_USER : '', defined('DB_PASS') ? (string)DB_PASS : '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('<div style="font-family:sans-serif;max-width:560px;margin:60px auto"><h1>Database connection failed</h1><p>Please check <b>DB_HOST, DB_NAME, DB_USER</b> and <b>DB_PASS</b> in <code>config.php</code>.</p><p style="color:#888">' . htmlspecialchars($ex->getMessage()) . '</p></div>');
        }
    }
    return $pdo;
}

/** Columns that are DATETIME in MySQL ('' in PHP = NULL in the database). */
function db_datetime_cols(): array
{
    return ['created_at', 'updated_at', 'published_at', 'last_login'];
}

/** Database value -> PHP value (NULL dates become '', numbers stay numbers). */
function db_out(array $row): array
{
    foreach ($row as $k => $v) {
        if ($v === null && $k !== 'latitude' && $k !== 'longitude') {
            $row[$k] = '';
        } elseif (in_array($k, db_datetime_cols(), true) && is_string($v) && str_starts_with($v, '0000')) {
            $row[$k] = '';
        }
    }
    return $row;
}

/** PHP value -> database value, only for real columns of the table. */
function db_in(string $table, array $data): array
{
    $schema = store_schema()[$table] ?? [];
    $out = [];
    foreach ($data as $k => $v) {
        if (!array_key_exists($k, $schema) || $k === 'id') {
            continue;
        }
        if (in_array($k, db_datetime_cols(), true)) {
            $v = ($v === '' || $v === null) ? null : date('Y-m-d H:i:s', strtotime((string)$v) ?: time());
        } elseif ($k === 'latitude' || $k === 'longitude') {
            $v = ($v === '' || $v === null) ? null : (float)$v;
        } elseif (is_int($schema[$k])) {
            $v = (int)$v;
        } elseif (is_bool($v)) {
            $v = (int)$v;
        } else {
            $v = (string)($v ?? '');
        }
        $out[$k] = $v;
    }
    return $out;
}

/* ======================================================================
 * File driver + shared API
 * ==================================================================== */

function store_dir(): string
{
    return APP_ROOT . '/data';
}

function store_file(string $table): string
{
    if (!preg_match('/^[a-z_]+$/', $table)) {
        throw new InvalidArgumentException('Bad table name');
    }
    return store_dir() . '/' . $table . '.json.php';
}

function &store_cache(): array
{
    static $cache = [];
    return $cache;
}

/** Load a whole table (array of records keyed by nothing, or a key/value map for settings). */
function table_all(string $table): array
{
    $cache = &store_cache();
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    if (store_is_db()) {
        if ($table === 'settings') {
            $data = [];
            foreach (db()->query('SELECT `key`, `value` FROM ' . db_table('settings')) as $row) {
                $data[(string)$row['key']] = (string)$row['value'];
            }
            return $cache[$table] = $data;
        }
        return $cache[$table] = array_map('db_out', db()->query('SELECT * FROM ' . db_table($table) . ' ORDER BY id')->fetchAll());
    }
    $file = store_file($table);
    $data = [];
    if (is_file($file)) {
        $fh = fopen($file, 'rb');
        if ($fh) {
            flock($fh, LOCK_SH);
            $raw = stream_get_contents($fh);
            flock($fh, LOCK_UN);
            fclose($fh);
            if (str_starts_with($raw, '<?php')) {
                $raw = substr($raw, strpos($raw, "\n") + 1);
            }
            $data = json_decode($raw, true);
            if (!is_array($data)) {
                $data = [];
            }
        }
    }
    return $cache[$table] = $data;
}

/** Save a whole table safely (lock + write to temp file + rename). */
function table_save(string $table, array $data): void
{
    if (store_is_db()) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($table === 'settings') {
                $old = table_all('settings');
                $up = $pdo->prepare('INSERT INTO ' . db_table('settings') . ' (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
                foreach ($data as $k => $v) {
                    if (!array_key_exists($k, $old) || (string)$old[$k] !== (string)$v) {
                        $up->execute([(string)$k, (string)$v]);
                    }
                }
                $del = $pdo->prepare('DELETE FROM ' . db_table('settings') . ' WHERE `key` = ?');
                foreach (array_diff_key($old, $data) as $k => $_) {
                    $del->execute([(string)$k]);
                }
            } else {
                $pdo->exec('DELETE FROM ' . db_table($table));
                foreach (array_values($data) as $row) {
                    db_insert_row($table, $row, true);
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        store_forget($table);
        return;
    }
    $dir = store_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create the data folder. Please make /data writable.');
    }
    $file = store_file($table);
    $lock = fopen($file . '.lock', 'c');
    if ($lock) {
        flock($lock, LOCK_EX);
    }
    $payload = $table === 'settings' ? (object)$data : array_values($data);
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE);
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, STORE_GUARD . $json) === false || !@rename($tmp, $file)) {
        @unlink($tmp);
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        throw new RuntimeException('Could not save data. Please make the /data folder writable (permission 755 or 775).');
    }
    if ($lock) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    $cache = &store_cache();
    $cache[$table] = $table === 'settings' ? $data : array_values($data);
}

function rec_normalize(string $table, array $data): array
{
    $schema = store_schema()[$table] ?? [];
    $out = [];
    foreach ($schema as $k => $default) {
        $out[$k] = array_key_exists($k, $data) ? $data[$k] : $default;
    }
    return $out;
}

function rec_find(string $table, int $id): ?array
{
    foreach (table_all($table) as $r) {
        if ((int)$r['id'] === $id) {
            return rec_normalize($table, $r);
        }
    }
    return null;
}

function rec_first(string $table, callable $match): ?array
{
    foreach (table_all($table) as $r) {
        $r = rec_normalize($table, $r);
        if ($match($r)) {
            return $r;
        }
    }
    return null;
}

/** Records that match a callback (all records when $match is null). */
function rec_where(string $table, ?callable $match = null): array
{
    $out = [];
    foreach (table_all($table) as $r) {
        $r = rec_normalize($table, $r);
        if ($match === null || $match($r)) {
            $out[] = $r;
        }
    }
    return $out;
}

function rec_count(string $table, ?callable $match = null): int
{
    return count(rec_where($table, $match));
}

/** Forget the cached copy of a table (after a database write). */
function store_forget(string $table): void
{
    $cache = &store_cache();
    unset($cache[$table]);
}

function db_insert_row(string $table, array $row, bool $keepId = false): int
{
    $vals = db_in($table, rec_normalize($table, $row));
    if ($keepId && !empty($row['id'])) {
        $vals = ['id' => (int)$row['id']] + $vals;
    }
    $cols = implode(', ', array_map(fn($c) => '`' . $c . '`', array_keys($vals)));
    $marks = implode(', ', array_fill(0, count($vals), '?'));
    db()->prepare('INSERT INTO ' . db_table($table) . " ($cols) VALUES ($marks)")->execute(array_values($vals));
    return (int)db()->lastInsertId();
}

function rec_insert(string $table, array $data): int
{
    if (store_is_db()) {
        unset($data['id']);
        $id = db_insert_row($table, $data);
        store_forget($table);
        return $id;
    }
    $all = table_all($table);
    $max = 0;
    foreach ($all as $r) {
        $max = max($max, (int)$r['id']);
    }
    $data['id'] = $max + 1;
    $all[] = rec_normalize($table, $data);
    table_save($table, $all);
    return $max + 1;
}

function rec_update(string $table, int $id, array $data): void
{
    if (store_is_db()) {
        rec_update_many($table, [$id], $data);
        return;
    }
    $all = table_all($table);
    foreach ($all as $i => $r) {
        if ((int)$r['id'] === $id) {
            unset($data['id']);
            $all[$i] = rec_normalize($table, array_merge($r, $data));
            table_save($table, $all);
            return;
        }
    }
}

/** Update many records at once with a callback that returns the changed fields. */
function rec_update_many(string $table, array $ids, array $data): void
{
    $ids = array_map('intval', $ids);
    if (store_is_db()) {
        $vals = db_in($table, $data);
        if (!$ids || !$vals) {
            return;
        }
        $set = implode(', ', array_map(fn($c) => '`' . $c . '` = ?', array_keys($vals)));
        $in = implode(', ', array_fill(0, count($ids), '?'));
        db()->prepare('UPDATE ' . db_table($table) . " SET $set WHERE id IN ($in)")->execute(array_merge(array_values($vals), $ids));
        store_forget($table);
        return;
    }
    $all = table_all($table);
    foreach ($all as $i => $r) {
        if (in_array((int)$r['id'], $ids, true)) {
            $all[$i] = rec_normalize($table, array_merge($r, $data));
        }
    }
    table_save($table, $all);
}

function rec_delete(string $table, int $id): void
{
    rec_delete_many($table, [$id]);
}

function rec_delete_many(string $table, array $ids): void
{
    $ids = array_map('intval', $ids);
    if (store_is_db()) {
        if ($ids) {
            db()->prepare('DELETE FROM ' . db_table($table) . ' WHERE id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')')->execute($ids);
            store_forget($table);
        }
        return;
    }
    table_save($table, array_values(array_filter(table_all($table), fn($r) => !in_array((int)$r['id'], $ids, true))));
}

/**
 * Sort records. $spec = ['field' => 'asc'|'desc', ...]. A field may also be a callable key: fn($r) => value.
 */
function rec_sort(array $rows, array $spec): array
{
    usort($rows, function ($a, $b) use ($spec) {
        foreach ($spec as $field => $dir) {
            if (is_int($field) && is_array($dir)) {
                [$fn, $dir] = $dir;
                $va = $fn($a);
                $vb = $fn($b);
            } else {
                $va = $a[$field] ?? null;
                $vb = $b[$field] ?? null;
            }
            $c = (is_numeric($va) && is_numeric($vb)) ? ($va <=> $vb) : strnatcasecmp((string)$va, (string)$vb);
            if ($c !== 0) {
                return strtolower((string)$dir) === 'desc' ? -$c : $c;
            }
        }
        return 0;
    });
    return $rows;
}

/** Case-insensitive search across fields. */
function rec_search(array $rows, string $q, array $fields): array
{
    $q = trim($q);
    if ($q === '') {
        return $rows;
    }
    $words = preg_split('/\s+/', mb_strtolower($q));
    return array_values(array_filter($rows, function ($r) use ($words, $fields) {
        $hay = '';
        foreach ($fields as $f) {
            $hay .= ' ' . mb_strtolower(strip_tags((string)($r[$f] ?? '')));
        }
        foreach ($words as $w) {
            if ($w !== '' && !str_contains($hay, $w)) {
                return false;
            }
        }
        return true;
    }));
}

function store_ready(): bool
{
    if (store_is_db()) {
        static $ok = null;
        if ($ok === null) {
            try {
                db()->query('SELECT 1 FROM ' . db_table('centers') . ' LIMIT 1');
                $ok = true;
            } catch (PDOException $ex) {
                $ok = false;
            }
        }
        return $ok;
    }
    return is_file(store_file('centers'));
}
