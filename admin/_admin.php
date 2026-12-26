<?php
/**
 * Shared admin bootstrap: auth, layout and the form-field renderer / saver.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/entities.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

function admin_nav(): array
{
    require_once APP_ROOT . '/includes/mailer.php';
    $newEnq = rec_count('enquiries', fn($r) => $r['status'] === 'new');
    return [
        'Overview' => [
            'dashboard' => ['Dashboard', 'dashboard', admin_url()],
            'enquiries' => ['Applications', 'inbox', admin_url('enquiries.php'), $newEnq],
        ],
        'Website' => [
            'centers' => ['Schools', 'school', admin_url('manage.php?e=centers')],
            'import' => ['Import from Sheet', 'upload', admin_url('import.php')],
            'slides' => ['Home Slides', 'layers', admin_url('manage.php?e=slides')],
            'blogs' => ['Blog Posts', 'book', admin_url('manage.php?e=blogs')],
            'programs' => ['Programs', 'graduation', admin_url('manage.php?e=programs')],
            'gallery' => ['Photos', 'image', admin_url('manage.php?e=gallery')],
            'videos' => ['Videos', 'video', admin_url('manage.php?e=videos')],
            'awards' => ['Awards', 'trophy', admin_url('manage.php?e=awards')],
            'testimonials' => ['Testimonials', 'quote', admin_url('manage.php?e=testimonials')],
            'faqs' => ['FAQs', 'help', admin_url('manage.php?e=faqs')],
            'blocks' => ['Page Sections', 'layers', admin_url('manage.php?e=blocks')],
        ],
        'Settings' => [
            'settings' => ['Site Settings', 'sliders', admin_url('settings.php')],
            'resend' => ['Resend API Key', 'lock', admin_url('resend-key.php'), null, function_exists('resend_key_in_use') && resend_key_in_use()[0] === ''],
            'email' => ['Email Settings', 'mail', admin_url('email.php')],
            'menu' => ['Header Menu', 'list', admin_url('menu.php')],
            'media' => ['Media Library', 'upload', admin_url('media.php')],
            'admins' => ['Admin Users', 'users', admin_url('admins.php')],
        ],
    ];
}

function admin_header(string $title, string $active = '', array $actions = []): void
{
    $me = current_admin();
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-palette="<?= e(setting('default_palette', 'crimson')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · Admin · <?= e(setting('brand_short')) ?></title>
<link rel="icon" href="<?= e(setting('favicon') !== '' ? img_src(setting('favicon')) : asset('img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script>(function(){var m='light';try{m=localStorage.getItem('mh-admin-mode')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}catch(e){}document.documentElement.setAttribute('data-theme',m)})();</script>
</head>
<body>
<div class="admin">
  <aside class="sidebar" data-sidebar>
    <a class="side-brand" href="<?= admin_url() ?>">
      <span class="side-logo"><img src="<?= e(logo_src()) ?>" alt="<?= e(setting('site_name')) ?>"></span>
      <small>Admin Panel</small>
    </a>
    <nav>
      <?php foreach (admin_nav() as $group => $items): ?>
        <p class="side-group"><?= e($group) ?></p>
        <?php foreach ($items as $key => $it): ?>
          <a class="side-link<?= $key === $active ? ' active' : '' ?>" href="<?= e($it[2]) ?>"><?= icon($it[1], 19) ?><span><?= e($it[0]) ?></span><?php if (!empty($it[3])): ?><em><?= (int)$it[3] ?></em><?php endif; ?><?php if (!empty($it[4])): ?><i class="side-dot" title="Not set yet"></i><?php endif; ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <a class="side-view" href="<?= url() ?>" target="_blank" rel="noopener"><?= icon('external', 17) ?> View website</a>
  </aside>
  <div class="main">
    <header class="topbar">
      <button type="button" class="tb-btn menu-btn" data-menu aria-label="Menu"><?= icon('menu', 20) ?></button>
      <div class="tb-title"><h1><?= e($title) ?></h1></div>
      <div class="tb-actions">
        <?php foreach ($actions as $a): ?><?= $a ?><?php endforeach; ?>
        <button type="button" class="tb-btn" data-admin-mode aria-label="Light / dark mode"><span class="i-sun"><?= icon('sun', 19) ?></span><span class="i-moon"><?= icon('moon', 19) ?></span></button>
        <div class="tb-user">
          <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($me['name'] ?? 'A', 0, 1))) ?></span>
          <span class="tb-user-name"><?= e($me['name'] ?? '') ?></span>
          <div class="tb-menu">
            <a href="<?= admin_url('admins.php?action=edit&id=' . (int)($me['id'] ?? 0)) ?>"><?= icon('user', 16) ?> My profile</a>
            <a href="<?= admin_url('logout.php') ?>"><?= icon('log-out', 16) ?> Log out</a>
          </div>
        </div>
      </div>
    </header>
    <div class="content">
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" data-alert><?= icon($f['type'] === 'success' ? 'check-circle' : 'help', 20) ?><span><?= e($f['message']) ?></span><button type="button" data-close aria-label="Close"><?= icon('x', 16) ?></button></div>
      <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
    </div>
  </div>
</div>
<div id="icon-sprite" hidden><?php foreach (icon_names() as $n) { echo str_replace('<svg ', '<svg data-icon="' . e($n) . '" ', icon($n, 22)); } ?></div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
<?php
}

/* ------------------------------------------------------------------ form fields */

function admin_field(string $name, array $f, $value, string $context = ''): string
{
    $type = $f['type'] ?? 'text';
    $label = $f['label'] ?? ucfirst($name);
    $req = !empty($f['required']);
    $id = 'fld-' . $name;
    $wide = !empty($f['wide']) || in_array($type, ['html', 'images', 'multi'], true);
    $value = $value ?? '';
    $html = '<div class="af' . ($wide ? ' af-wide' : '') . ' af-' . $type . '">';
    if ($type !== 'toggle') {
        $html .= '<label class="af-label" for="' . $id . '">' . e($label) . ($req ? ' <em>*</em>' : '') . '</label>';
    }
    switch ($type) {
        case 'textarea':
        case 'lines':
            $html .= '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int)($f['rows'] ?? ($type === 'lines' ? 4 : 3)) . '"' . ($req ? ' required' : '') . '>' . e($value) . '</textarea>';
            break;
        case 'html':
            $html .= '<div class="editor" data-editor>'
                . '<div class="ed-bar">'
                . '<button type="button" data-cmd="formatBlock" data-val="h2" title="Heading">H2</button>'
                . '<button type="button" data-cmd="formatBlock" data-val="h3" title="Sub-heading">H3</button>'
                . '<button type="button" data-cmd="formatBlock" data-val="p" title="Paragraph">¶</button>'
                . '<span class="ed-sep"></span>'
                . '<button type="button" data-cmd="bold" title="Bold"><b>B</b></button>'
                . '<button type="button" data-cmd="italic" title="Italic"><i>I</i></button>'
                . '<button type="button" data-cmd="underline" title="Underline"><u>U</u></button>'
                . '<span class="ed-sep"></span>'
                . '<button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button>'
                . '<button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>'
                . '<button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote">❝</button>'
                . '<span class="ed-sep"></span>'
                . '<button type="button" data-cmd="createLink" title="Link">' . icon('external', 15) . '</button>'
                . '<button type="button" data-cmd="insertImage" title="Insert image">' . icon('image', 15) . '</button>'
                . '<button type="button" data-cmd="removeFormat" title="Clear formatting">⌫</button>'
                . '<button type="button" class="ed-src" data-source title="Edit HTML">&lt;/&gt;</button>'
                . '</div>'
                . '<div class="ed-area' . (!empty($f['tall']) ? ' tall' : '') . '" contenteditable="true">' . $value . '</div>'
                . '<textarea class="ed-raw" id="' . $id . '" name="' . e($name) . '">' . e($value) . '</textarea>'
                . '</div>';
            break;
        case 'select':
            $html .= '<select id="' . $id . '" name="' . e($name) . '"' . ($req ? ' required' : '') . '>';
            if (!$req || $value === '') {
                $html .= '<option value="">— Select —</option>';
            }
            foreach ($f['options'] ?? [] as $k => $v) {
                $html .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($v) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'multi':
            $sel = lines((string)$value);
            $html .= '<div class="checks">';
            foreach ($f['options'] ?? [] as $k => $v) {
                $html .= '<label class="check"><input type="checkbox" name="' . e($name) . '[]" value="' . e($k) . '"' . (in_array((string)$k, $sel, true) ? ' checked' : '') . '><span>' . e($v) . '</span></label>';
            }
            $html .= '</div>';
            break;
        case 'toggle':
            $html .= '<label class="switch"><input type="checkbox" id="' . $id . '" name="' . e($name) . '" value="1"' . ((int)$value ? ' checked' : '') . '><span class="sw"></span><span>' . e($label) . '</span></label>';
            break;
        case 'image':
            $src = $value !== '' ? img_src($value) : '';
            $html .= '<div class="img-field" data-img-field>'
                . '<div class="img-preview' . ($src ? '' : ' empty') . '">' . ($src ? '<img src="' . e($src) . '" alt="">' : icon('image', 34)) . '</div>'
                . '<div class="img-controls">'
                . '<label class="btn btn-soft btn-sm file-btn">' . icon('upload', 16) . ' Upload image<input type="file" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp,image/gif,image/x-icon"></label>'
                . '<input type="text" name="' . e($name) . '_url" value="' . e($value) . '" placeholder="…or paste an image URL / path" class="img-url">'
                . ($value !== '' ? '<label class="check small"><input type="checkbox" name="' . e($name) . '_remove" value="1"><span>Remove image</span></label>' : '')
                . '<small class="muted">JPG, PNG or WEBP. Large images are resized automatically.</small>'
                . '</div></div>';
            break;
        case 'images':
            $html .= '<div class="imgs-field">';
            $html .= '<div class="imgs-grid" data-sortable>';
            foreach (lines((string)$value) as $img) {
                $html .= '<div class="imgs-item"><img src="' . e(img_src($img)) . '" alt=""><input type="hidden" name="' . e($name) . '_keep[]" value="' . e($img) . '"><button type="button" class="imgs-del" data-remove-img title="Remove">' . icon('x', 14) . '</button></div>';
            }
            $html .= '</div><label class="btn btn-soft btn-sm file-btn">' . icon('upload', 16) . ' Add photos<input type="file" name="' . e($name) . '[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" data-multi-preview></label><div class="imgs-new" data-new-previews></div></div>';
            break;
        case 'icon':
            $html .= '<div class="icon-pick" data-icon-pick><span class="ip-preview">' . icon($value ?: 'star', 22) . '</span><select id="' . $id . '" name="' . e($name) . '">';
            foreach (icon_names() as $n) {
                $html .= '<option value="' . e($n) . '"' . ($n === $value ? ' selected' : '') . '>' . e($n) . '</option>';
            }
            $html .= '</select></div>';
            break;
        case 'color':
            $v = $value ?: ($f['default'] ?? '#7b4dff');
            $html .= '<div class="color-pick"><input type="color" id="' . $id . '" name="' . e($name) . '" value="' . e(preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : '#7b4dff') . '">'
                . '<span class="swatches">';
            foreach (['#ff4f9a', '#ff7849', '#ffb21d', '#7bd35a', '#27b6f5', '#7b4dff', '#4b1fc2'] as $sw) {
                $html .= '<button type="button" style="background:' . $sw . '" data-swatch="' . $sw . '" aria-label="' . $sw . '"></button>';
            }
            $html .= '</span></div>';
            break;
        case 'datetime':
            $v = $value ? date('Y-m-d\TH:i', strtotime((string)$value)) : '';
            $html .= '<input type="datetime-local" id="' . $id . '" name="' . e($name) . '" value="' . e($v) . '">';
            break;
        case 'slug':
            $html .= '<div class="slug-field"><span>' . e(url($f['prefix'] ?? '')) . '</span><input type="text" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '" data-slug-from="' . e($f['from'] ?? '') . '" pattern="[a-z0-9-]*"></div>';
            break;
        case 'video':
            $html .= '<div class="img-field"><div class="img-preview' . ($value ? '' : ' empty') . '">' . ($value ? '<video src="' . e(img_src($value)) . '" muted controls preload="metadata"></video>' : icon('video', 34)) . '</div>'
                . '<div class="img-controls"><label class="btn btn-soft btn-sm file-btn">' . icon('upload', 16) . ' Upload video<input type="file" name="' . e($name) . '" accept="video/mp4,video/webm,video/ogg"></label>'
                . ($value ? '<label class="check small"><input type="checkbox" name="' . e($name) . '_remove" value="1"><span>Remove video</span></label>' : '')
                . '<small class="muted">MP4 or WEBM. Maximum upload size on this server: ' . e(ini_get('upload_max_filesize')) . '. For long videos use YouTube.</small></div></div>';
            break;
        case 'colortext':
            $html .= '<div class="color-pick"><input type="color" value="' . e(preg_match('/^#[0-9a-f]{6}$/i', (string)$value) ? $value : '#4b1fc2') . '" data-color-mirror="' . $id . '"><input type="text" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '" placeholder="Empty = palette colour" style="max-width:200px"></div>';
            break;
        case 'password':
            $html .= '<div class="pw-wrap"><input type="password" id="' . $id . '" name="' . e($name) . '" value="" autocomplete="new-password" placeholder="' . ($value !== '' ? '•••••••• (saved — leave empty to keep)' : '') . '"></div>';
            break;
        case 'number':
            $html .= '<input type="number" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '" step="1">';
            break;
        case 'float':
            $html .= '<input type="number" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '" step="any">';
            break;
        default:
            $inputType = in_array($type, ['email', 'tel', 'url'], true) ? $type : 'text';
            $list = !empty($f['datalist']) ? ' list="dl-' . e($name) . '"' : '';
            $html .= '<input type="' . $inputType . '" id="' . $id . '" name="' . e($name) . '" value="' . e($value) . '"' . ($req ? ' required' : '') . $list . '>';
            if ($list && $context !== '') {
                $html .= '<datalist id="dl-' . e($name) . '">';
                foreach (distinct_values($context, $name) as $v) {
                    $html .= '<option value="' . e($v) . '">';
                }
                $html .= '</datalist>';
            }
    }
    if (!empty($f['help'])) {
        $html .= '<small class="af-help">' . e($f['help']) . '</small>';
    }
    return $html . '</div>';
}

/**
 * Read a submitted value for a field. Returns [value, error|null].
 * $current is the stored value (for keeping images when nothing new is uploaded).
 */
function admin_field_value(string $name, array $f, $current, array $post, array $files): array
{
    $type = $f['type'] ?? 'text';
    try {
        switch ($type) {
            case 'toggle':
                return [isset($post[$name]) ? 1 : 0, null];
            case 'number':
                return [(int)($post[$name] ?? 0), null];
            case 'video':
                $up = handle_video_upload($files[$name] ?? null);
                if ($up) {
                    return [$up, null];
                }
                return [!empty($post[$name . '_remove']) ? '' : (string)$current, null];
            case 'password':
                $v = (string)($post[$name] ?? '');
                return [$v === '' ? (string)$current : $v, null];
            case 'float':
                $v = trim((string)($post[$name] ?? ''));
                return [$v === '' ? null : (float)$v, null];
            case 'multi':
                $vals = array_values(array_intersect(array_map('strval', (array)($post[$name] ?? [])), array_map('strval', array_keys($f['options'] ?? []))));
                return [implode("\n", $vals), null];
            case 'datetime':
                $v = trim((string)($post[$name] ?? ''));
                return [$v !== '' && strtotime($v) ? date('Y-m-d H:i:s', strtotime($v)) : now(), null];
            case 'image':
                $up = handle_upload($files[$name] ?? null);
                if ($up) {
                    return [$up, null];
                }
                if (!empty($post[$name . '_remove'])) {
                    return ['', null];
                }
                $urlv = trim((string)($post[$name . '_url'] ?? ''));
                if ($urlv !== '' && !preg_match('#^(https?://|uploads/|assets/)#i', $urlv)) {
                    return [$current, 'Image link for "' . ($f['label'] ?? $name) . '" must start with https://, uploads/ or assets/.'];
                }
                return [$urlv, null];
            case 'images':
                $keep = array_values(array_filter(array_map('strval', (array)($post[$name . '_keep'] ?? []))));
                foreach (upload_list($files[$name] ?? null) as $file) {
                    $up = handle_upload($file);
                    if ($up) {
                        $keep[] = $up;
                    }
                }
                return [implode("\n", $keep), null];
            case 'select':
                $v = (string)($post[$name] ?? '');
                if ($v !== '' && !array_key_exists($v, $f['options'] ?? [])) {
                    return [$current, 'Invalid choice for ' . ($f['label'] ?? $name) . '.'];
                }
                return [$v, null];
            case 'color':
                $v = (string)($post[$name] ?? '');
                return [preg_match('/^#[0-9a-f]{3,8}$/i', $v) ? $v : ($f['default'] ?? ''), null];
            case 'icon':
                $v = (string)($post[$name] ?? '');
                return [in_array($v, icon_names(), true) ? $v : 'star', null];
            case 'email':
                $v = trim((string)($post[$name] ?? ''));
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    return [$v, 'Please enter a valid email for ' . ($f['label'] ?? $name) . '.'];
                }
                return [$v, null];
            case 'url':
                $v = trim((string)($post[$name] ?? ''));
                if ($v !== '' && !preg_match('#^https?://#i', $v)) {
                    $v = 'https://' . $v;
                }
                return [$v, null];
            default:
                return [trim((string)($post[$name] ?? '')), null];
        }
    } catch (RuntimeException $ex) {
        return [$current, $ex->getMessage()];
    }
}

/** Stop early with a clear message when an upload exceeded PHP's post_max_size (PHP then drops all POST data). */
function admin_post_guard(string $back): void
{
    if (is_post() && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'That upload was too large for the server (limit ' . ini_get('post_max_size') . '). Try smaller images or fewer at once.');
        redirect($back);
    }
}

function is_ajax(): bool
{
    return !empty($_POST['ajax']) || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function distinct_values(string $table, string $field): array
{
    $vals = array_unique(array_filter(array_map(fn($r) => trim((string)$r[$field]), rec_where($table)), fn($v) => $v !== ''));
    natcasesort($vals);
    return array_values($vals);
}

function admin_pill(string $text, string $tone = 'default'): string
{
    return '<span class="pill pill-' . e($tone) . '">' . e($text) . '</span>';
}

function status_tone(string $s): string
{
    return ['new' => 'pink', 'contacted' => 'blue', 'visit' => 'amber', 'converted' => 'green', 'closed' => 'grey',
        'published' => 'green', 'draft' => 'grey', 'admission_open' => 'green', 'opening_shortly' => 'amber'][$s] ?? 'default';
}
