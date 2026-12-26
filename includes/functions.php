<?php
/**
 * Shared helpers: URLs, escaping, settings, uploads, CSRF, enquiries, centres.
 */

function cfg(string $key, $default = null)
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Web path of the app root ('' when installed at the domain root, '/school' for a sub-folder). */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $forced = $GLOBALS['CONFIG']['base_path'] ?? null;
    if ($forced !== null && $forced !== '') {
        return $base = rtrim((string)$forced, '/');
    }
    $scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
    $root = realpath(APP_ROOT) ?: APP_ROOT;
    $rel = ltrim(str_replace('\\', '/', substr($scriptFile, strlen($root))), '/');
    $depth = substr_count($rel, '/');
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    for ($i = 0; $i < $depth; $i++) {
        $dir = dirname($dir);
    }
    $dir = rtrim(str_replace('\\', '/', $dir), '/');
    return $base = ($dir === '.' ? '' : $dir);
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function full_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : APP_VERSION;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Resolve an image value (uploaded path, external URL or empty) to a usable src. */
/** Default photo for schools without their own photo (admin: Banners & Images). */
function school_default_image(bool $soon): string
{
    $v = setting($soon ? 'school_soon_image' : 'school_open_image');
    return $v !== '' ? $v : ($soon ? 'img/school-soon.svg' : 'img/school-open.svg');
}

/** Default blog cover (admin: Banners & Images). */
function blog_default_image(): string
{
    return setting('blog_default_image') ?: 'img/scene-books.svg';
}

/** An admin-chosen image or the built-in one. */
function setting_img(string $key, string $builtIn): string
{
    return img_src(setting($key), $builtIn);
}

function img_src(?string $path, string $fallback = 'img/scene-blocks.svg'): string
{
    $path = trim((string)$path);
    if ($path === '') {
        // fallback may be a built-in picture (img/…) or an image chosen by the admin (uploads/…)
        return str_starts_with($fallback, 'img/') ? asset($fallback) : img_src($fallback);
    }
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return asset(substr($path, 7));
    }
    return url($path);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $to): void
{
    if (!preg_match('#^https?://#', $to) && !str_starts_with($to, '/')) {
        $to = url($to);
    }
    header('Location: ' . $to);
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* ---------------------------------------------------------------- settings */

function settings_schema(): array
{
    static $schema = null;
    return $schema ??= require APP_ROOT . '/includes/settings_schema.php';
}

function setting_defaults(): array
{
    static $defaults = null;
    if ($defaults === null) {
        $defaults = [];
        foreach (settings_schema() as $group) {
            foreach ($group['fields'] as $key => $f) {
                $defaults[$key] = $f['default'] ?? '';
            }
        }
    }
    return $defaults;
}

function settings_cache(bool $reset = false): array
{
    static $cache = null;
    if ($reset) {
        $cache = null;
    }
    if ($cache === null) {
        $cache = [];
        if ($reset) {
            $c = &store_cache();
            unset($c['settings']);
        }
        foreach (table_all('settings') as $k => $v) {
            $cache[(string)$k] = (string)$v;
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $cache = settings_cache();
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $defaults = setting_defaults();
    return (string)($defaults[$key] ?? $default);
}

function save_setting(string $key, string $value): void
{
    save_settings([$key => $value]);
}

function save_settings(array $values): void
{
    $all = table_all('settings');
    foreach ($values as $k => $v) {
        $all[$k] = (string)$v;
    }
    table_save('settings', $all);
    settings_cache(true);
}

function delete_setting(string $key): void
{
    $all = table_all('settings');
    unset($all[$key]);
    table_save('settings', $all);
    settings_cache(true);
}

/* ---------------------------------------------------------------- text */

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($t !== false) {
            $text = $t;
        }
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string)$text, '-');
    return $text !== '' ? $text : 'item-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function unique_slug(string $table, string $slug, int $ignoreId = 0): string
{
    $base = $slug;
    $i = 2;
    while (rec_first($table, fn($r) => $r['slug'] === $slug && (int)$r['id'] !== $ignoreId)) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function lines(?string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$text) as $l) {
        $l = trim($l);
        if ($l !== '') {
            $out[] = $l;
        }
    }
    return $out;
}

function excerpt(?string $html, int $len = 150): string
{
    $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$html), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $len), " ,.;:") . '…';
}

function fmt_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '';
    }
    $t = strtotime($date);
    return $t ? date($format, $t) : '';
}

function reading_time(?string $html): int
{
    $words = str_word_count(strip_tags((string)$html));
    return max(1, (int)ceil($words / 200));
}

function digits(string $s): string
{
    return preg_replace('/\D+/', '', $s);
}

function tel_link(string $phone): string
{
    $p = trim($phone);
    $plus = str_starts_with($p, '+') ? '+' : '';
    return 'tel:' . $plus . digits($p);
}

function wa_link(string $number, string $text = ''): string
{
    $n = digits($number);
    if (strlen($n) === 10) {
        $n = '91' . $n;
    }
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function map_embed_src(string $query, int $zoom = 14): string
{
    return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&t=&z=' . $zoom . '&ie=UTF8&iwloc=&output=embed';
}

function map_directions_link(string $query): string
{
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($query);
}

/* ---------------------------------------------------------------- flash + csrf */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

function csrf_check(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

function old(string $key, string $default = ''): string
{
    return (string)($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------------------------------------------------------------- uploads */

/**
 * Store an uploaded image and return its relative path (uploads/YYYY/MM/name.ext), or null when no file was sent.
 * Only real raster images are accepted; SVG is refused on purpose (it can carry scripts).
 */
function handle_upload(?array $file): ?string
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'The image is larger than the server allows.' : 'The upload failed (code ' . $file['error'] . ').';
        throw new RuntimeException($msg);
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('Images must be smaller than 10 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp', IMAGETYPE_ICO => 'ico'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Please upload a JPG, PNG, WEBP, GIF or ICO image.');
    }
    $ext = $types[$info[2]];
    $rel = 'uploads/' . date('Y/m');
    $dir = APP_ROOT . '/' . $rel;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the uploads folder. Check folder permissions.');
    }
    $name = date('dHis') . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    $moved = is_uploaded_file($file['tmp_name'])
        ? move_uploaded_file($file['tmp_name'], $dest)
        : @rename($file['tmp_name'], $dest);
    if (!$moved) {
        throw new RuntimeException('Could not save the image. Check that the uploads folder is writable.');
    }
    resize_image($dest, $info, 2000);
    return $rel . '/' . $name;
}

/** Store an uploaded MP4 / WEBM / OGG video and return its path. */
function handle_video_upload(?array $file): ?string
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'The video is larger than the server allows (' . ini_get('upload_max_filesize') . '). Use a YouTube link instead.' : 'The video upload failed.');
    }
    $fh = fopen($file['tmp_name'], 'rb');
    $head = $fh ? fread($fh, 16) : '';
    if ($fh) {
        fclose($fh);
    }
    $ext = null;
    if (substr($head, 4, 4) === 'ftyp') {
        $ext = 'mp4';
    } elseif (str_starts_with($head, "\x1A\x45\xDF\xA3")) {
        $ext = 'webm';
    } elseif (str_starts_with($head, 'OggS')) {
        $ext = 'ogv';
    }
    if (!$ext) {
        throw new RuntimeException('Please upload an MP4, WEBM or OGG video.');
    }
    $rel = 'uploads/' . date('Y/m');
    if (!is_dir(APP_ROOT . '/' . $rel) && !mkdir(APP_ROOT . '/' . $rel, 0755, true) && !is_dir(APP_ROOT . '/' . $rel)) {
        throw new RuntimeException('Could not create the uploads folder.');
    }
    $name = date('dHis') . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    $ok = is_uploaded_file($file['tmp_name']) ? move_uploaded_file($file['tmp_name'], APP_ROOT . '/' . $rel . '/' . $name) : @rename($file['tmp_name'], APP_ROOT . '/' . $rel . '/' . $name);
    if (!$ok) {
        throw new RuntimeException('Could not save the video.');
    }
    return $rel . '/' . $name;
}

/** YouTube video id from any YouTube link. */
function youtube_id(string $url): string
{
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', $url, $m)) {
        return $m[1];
    }
    return '';
}

function video_thumb(array $v): string
{
    if ($v['thumbnail'] !== '') {
        return img_src($v['thumbnail']);
    }
    $id = youtube_id((string)$v['youtube']);
    return $id ? 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg' : setting_img('video_default_image', 'img/scene-music.svg');
}

/** Normalise $_FILES['x'] with multiple files into a list of single-file arrays. */
function upload_list(?array $files): array
{
    if (!$files || !is_array($files['name'] ?? null)) {
        return $files ? [$files] : [];
    }
    $out = [];
    foreach ($files['name'] as $i => $n) {
        $out[] = [
            'name' => $n, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
            'error' => $files['error'][$i], 'size' => $files['size'][$i],
        ];
    }
    return $out;
}

function resize_image(string $path, array $info, int $max): void
{
    if (!function_exists('imagecreatetruecolor') || $info[0] <= $max) {
        return;
    }
    [$w, $h, $type] = $info;
    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => false,
    };
    if (!$src) {
        return;
    }
    $nw = $max;
    $nh = (int)round($h * $max / $w);
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    match ($type) {
        IMAGETYPE_JPEG => imagejpeg($dst, $path, 84),
        IMAGETYPE_PNG => imagepng($dst, $path, 7),
        IMAGETYPE_WEBP => imagewebp($dst, $path, 84),
        default => null,
    };
    imagedestroy($src);
    imagedestroy($dst);
}

/* ---------------------------------------------------------------- content */

function blocks(string $section): array
{
    return rec_sort(rec_where('blocks', fn($r) => $r['section'] === $section && (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
}

function programs_list(): array
{
    return rec_sort(rec_where('programs', fn($r) => (int)$r['is_active'] === 1), ['sort_order' => 'asc', 'id' => 'asc']);
}

function center_statuses(): array
{
    return [
        'admission_open' => ['label' => 'Admission Open', 'class' => 'open', 'icon' => 'check-circle'],
        'opening_shortly' => ['label' => 'Opening Shortly', 'class' => 'soon', 'icon' => 'clock'],
    ];
}

function center_status(string $status): array
{
    return center_statuses()[$status] ?? center_statuses()['opening_shortly'];
}

function centers_list(?string $status = null): array
{
    $list = rec_where('centers', fn($r) => (int)$r['is_active'] === 1 && (!$status || $r['status'] === $status));
    return rec_sort($list, centers_order());
}

function centers_order(): array
{
    return [[fn($r) => $r['status'] === 'admission_open' ? 0 : 1, 'asc'], 'is_featured' => 'desc', 'sort_order' => 'asc', 'name' => 'asc'];
}

function center_count(?string $status = null): int
{
    return rec_count('centers', fn($r) => (int)$r['is_active'] === 1 && (!$status || $r['status'] === $status));
}

function center_title(array $c): string
{
    return setting('brand_short', 'Motherhood') . ' ' . $c['name'];
}

function center_location(array $c): string
{
    $parts = [];
    foreach (['area', 'city', 'state'] as $k) {
        $v = trim((string)($c[$k] ?? ''));
        if ($v !== '' && !in_array($v, $parts, true) && stripos(implode(' ', $parts), $v) === false) {
            $parts[] = $v;
        }
    }
    return implode(', ', $parts);
}

function center_map_query(array $c): string
{
    if (trim((string)$c['map_query']) !== '') {
        return trim($c['map_query']);
    }
    $addr = trim(implode(', ', array_filter([
        $c['address'] ?? '', $c['area'] ?? '', $c['city'] ?? '', $c['state'] ?? '', $c['pincode'] ?? '',
    ], fn($v) => trim((string)$v) !== '')));
    if ($addr !== '') {
        return $addr;
    }
    if ($c['latitude'] !== null && $c['longitude'] !== null && $c['latitude'] !== '') {
        return $c['latitude'] . ',' . $c['longitude'];
    }
    return center_location($c);
}

function center_url(array $c): string
{
    return url('centers/' . $c['slug']);
}

function post_url(array $b): string
{
    return url('blog/' . $b['slug']);
}

function published_posts(int $limit = 0, int $offset = 0, string $category = '', string $search = ''): array
{
    $list = rec_where('blogs', fn($r) => $r['status'] === 'published' && ($category === '' || $r['category'] === $category));
    $list = rec_search($list, $search, ['title', 'excerpt', 'content', 'tags']);
    $list = rec_sort($list, ['published_at' => 'desc', 'id' => 'desc']);
    return $limit > 0 ? array_slice($list, $offset, $limit) : $list;
}

/**
 * Phone / WhatsApp shown in the header, footer and WhatsApp button.
 * On a school page these switch to that school's own number (set by center.php).
 */
function page_contact(?string $phone = null, ?string $whatsapp = null): array
{
    static $override = [null, null];
    if ($phone !== null) {
        $override = [$phone, $whatsapp ?: $phone];
    }
    return [$override[0] ?: setting('phone'), $override[1] ?: setting('whatsapp')];
}

/** The admission session shown everywhere, e.g. "2027–28" (Admin → Admission Page). */
function admission_session(): string
{
    $s = trim((string)setting('admission_session'));
    return $s !== '' ? $s : '2027–28';
}

/** Replace {session}, {centers}, {open}, {soon}, {year} tokens in admin-editable text. */
function tokens(string $text): string
{
    if (!str_contains($text, '{')) {
        return $text;
    }
    // Admission session is fixed by the admin (Admission Page → Admission session), e.g. 2027–28.
    $session = admission_session();
    $text = strtr($text, ['{year}–{next_year}' => $session, '{year}-{next_year}' => $session, '{year} – {next_year}' => $session,
        'Admissions Open {year}' => 'Admissions Open ' . $session, 'Admission Open {year}' => 'Admission Open ' . $session]);
    return strtr($text, [
        '{session}' => $session,
        '{centers}' => (string)center_count(),
        '{open}' => (string)center_count('admission_open'),
        '{soon}' => (string)center_count('opening_shortly'),
        '{year}' => date('Y'),
        '{next_year}' => (string)((int)date('Y') + 1),
    ]);
}

/* ---------------------------------------------------------------- enquiries */

function enquiry_types(): array
{
    return [
        'admission' => ['label' => 'Admission Application', 'icon' => 'graduation'],
        'interest' => ['label' => 'Opening Shortly Interest', 'icon' => 'bell'],
        'franchise' => ['label' => 'Franchise Enquiry', 'icon' => 'handshake'],
        'contact' => ['label' => 'Contact Message', 'icon' => 'message'],
        'career' => ['label' => 'Career Application', 'icon' => 'briefcase'],
    ];
}

function enquiry_statuses(): array
{
    return ['new' => 'New', 'contacted' => 'Contacted', 'visit' => 'Visit scheduled', 'converted' => 'Converted', 'closed' => 'Closed'];
}

/**
 * Validate and store a public form submission. Returns an array of errors (empty on success).
 */
function save_enquiry(string $type, array $input, array $required = ['name', 'phone']): array
{
    $allowed = ['name', 'child_name', 'child_age', 'phone', 'email', 'city', 'state', 'center_id', 'program',
        'subject', 'budget', 'property', 'position', 'experience', 'link', 'message'];
    $data = [];
    foreach ($allowed as $k) {
        $v = $input[$k] ?? '';
        $data[$k] = is_string($v) ? trim(mb_substr($v, 0, $k === 'message' ? 3000 : 250)) : '';
    }
    $_SESSION['old'] = $data;
    $errors = [];

    if (!empty($input['website'])) { // honeypot — bots fill every field
        return [];
    }
    $last = $_SESSION['last_enquiry_at'] ?? 0;
    if (time() - $last < 15) {
        $errors[] = 'Please wait a few seconds before sending another enquiry.';
    }
    foreach ($required as $k) {
        if (($data[$k] ?? '') === '') {
            $errors[] = 'Please fill in ' . str_replace('_', ' ', $k) . '.';
        }
    }
    if ($data['phone'] !== '' && (strlen(digits($data['phone'])) < 7 || strlen(digits($data['phone'])) > 15)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($data['link'] !== '' && !filter_var($data['link'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a full link starting with https://';
    }
    if ($errors) {
        return $errors;
    }

    $centerId = (int)$data['center_id'];
    $centerName = $centerId ? (string)(rec_find('centers', $centerId)['name'] ?? '') : '';
    $data['center_id'] = $centerId;
    $data['center_name'] = $centerName;
    $data['type'] = $type;
    $data['status'] = 'new';
    $data['notes'] = '';
    $data['ip'] = client_ip();
    $data['created_at'] = $data['updated_at'] = now();
    $newId = rec_insert('enquiries', $data);

    $_SESSION['last_enquiry_at'] = time();
    clear_old();
    notify_enquiry($newId);
    return [];
}

/** Split "a@b.com, c@d.com" into valid addresses. */
function mail_list(string $raw): array
{
    $out = [];
    foreach (preg_split('/[,;\s]+/', $raw) as $a) {
        $a = trim($a);
        if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL) && !in_array(strtolower($a), array_map('strtolower', $out), true)) {
            $out[] = $a;
        }
    }
    return $out;
}

/** "9855702198 || 9855435135" / "a / b" / new lines -> ['9855702198', '9855435135'] */
function phone_list(string $raw): array
{
    $parts = preg_split('/\s*(?:\|\||\||\/|,|;|\r?\n)\s*/', $raw);
    return array_values(array_filter(array_map('trim', $parts), fn($p) => $p !== '' && strtoupper($p) !== 'NA' && preg_match('/\d{5,}/', $p)));
}

/**
 * Email one enquiry to the office (main + admin copy + the school's own email) and,
 * if switched on, a thank-you to the parent. Saves the result on the enquiry (mail_status).
 */
function notify_enquiry(int $id): string
{
    $r = rec_find('enquiries', $id);
    if (!$r) {
        return 'Not found';
    }
    if (setting('mail_enabled', 'yes') !== 'yes') {
        $status = 'Not emailed — email sending is switched off in Email Settings';
        rec_update('enquiries', $id, ['mail_status' => $status, 'mail_ok' => 0]);
        return $status;
    }
    require_once APP_ROOT . '/includes/mailer.php';
    $school = $r['center_id'] ? rec_find('centers', (int)$r['center_id']) : null;
    // Admission enquiries (campus admission + school application/interest) sent with Resend
    // use their own From / To from Admin → Email Settings → Resend.
    $isAdmission = in_array($r['type'], ['admission', 'interest'], true) && setting('mail_method', 'resend') === 'resend';
    $override = null;
    if ($isAdmission) {
        $to = array_merge(mail_list(setting('resend_adm_to')) ?: mail_list(setting('notify_email')), mail_list(setting('mail_admin')));
        $override = ['resend_from_override' => setting('resend_adm_from')];
    } else {
        $to = array_merge(mail_list(setting('notify_email')), mail_list(setting('mail_admin')));
    }
    if ($school && setting('mail_school', 'yes') === 'yes' && filter_var($school['email'], FILTER_VALIDATE_EMAIL)) {
        $to[] = $school['email'];
    }
    $to = array_values(array_unique($to));
    if (!$to) {
        $status = 'Not emailed — no email address set in Email Settings';
        rec_update('enquiries', $id, ['mail_status' => $status, 'mail_ok' => 0]);
        return $status;
    }
    $label = enquiry_types()[$r['type']]['label'] ?? ucfirst($r['type']);
    $labels = ['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'child_name' => "Child's name", 'child_age' => "Child's age / DOB",
        'program' => $r['type'] === 'franchise' ? 'Franchise model' : 'Class', 'center_name' => 'School', 'city' => 'City', 'state' => 'State', 'subject' => 'Topic',
        'budget' => 'Budget', 'property' => 'Property', 'position' => 'Position', 'experience' => 'Experience', 'link' => 'CV / link',
        'message' => 'Message', 'created_at' => 'Received'];
    $rows = [];
    foreach ($labels as $k => $l) {
        $rows[$l] = (string)($r[$k] ?? '');
    }
    if ($school) {
        $rows['School'] = center_title($school) . ', ' . $school['state'] . ' (' . center_status($school['status'])['label'] . ')';
    }
    $html = mail_layout("New {$label}", 'A new ' . strtolower($label) . ' has arrived from the website. Reply to this email to answer ' . ($r['name'] ?: 'the sender') . ' directly.', $rows, full_url('admin/enquiries.php?id=' . $id), 'Open in admin panel');
    $subject = "New {$label} — " . $r['name'] . ($r['center_name'] ? ' (' . $r['center_name'] . ')' : '');
    [$ok, $err] = send_mail(implode(', ', $to), $subject, $html, '', [$r['email'], $r['name']], $override);
    $status = $ok ? 'Sent to ' . implode(', ', $to) . ' · ' . date('d M Y, h:i A') : 'FAILED · ' . date('d M Y, h:i A') . ' · ' . $err;
    if (!$ok) {
        error_log('Motherhood enquiry email failed: ' . $err);
        save_settings(['mail_last_error' => date('d M Y H:i') . ' — ' . $err]);
    }

    if ($ok && setting('mail_parent', 'no') === 'yes' && filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        $phones = $school ? phone_list((string)$school['phone']) : [];
        $thanks = mail_layout('Thank you, ' . $r['name'] . '!', 'We have received your ' . strtolower($label) . '. Our team will contact you shortly. For anything urgent, call us on ' . ($phones[0] ?? setting('phone')) . '.', [
            'Your request' => $label, 'School' => $school ? center_title($school) : '', 'Address' => $school['address'] ?? '',
            'Phone' => $phones ? implode(', ', $phones) : setting('phone'), 'Class / model' => $r['program'],
        ], full_url(), 'Visit our website');
        [$pok] = send_mail($r['email'], 'Thank you for contacting ' . setting('site_name'), $thanks, '', [($isAdmission ? mail_list(setting('resend_adm_to'))[0] ?? null : null) ?? mail_list(setting('notify_email'))[0] ?? setting('email'), setting('site_name')], $override);
        $status .= $pok ? ' · thank-you sent to parent' : ' · thank-you to parent failed';
    }
    rec_update('enquiries', $id, ['mail_status' => mb_substr($status, 0, 400), 'mail_ok' => $ok ? 1 : 0]);
    return $status;
}

/* ---------------------------------------------------------------- auth */

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $admin = null;
        if (!empty($_SESSION['admin_id'])) {
            $admin = rec_find('admins', (int)$_SESSION['admin_id']);
        }
    }
    return $admin;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    return $a;
}
