<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

$schema = settings_schema();
$schema = array_filter($schema, fn($g) => empty($g['hidden']));
if (($_GET['g'] ?? '') === 'email') {
    redirect('admin/email.php');
}
$group = isset($schema[$_GET['g'] ?? '']) ? $_GET['g'] : array_key_first($schema);
admin_post_guard(admin_url('settings.php?g=' . $group));

if (is_post()) {
    csrf_check();
    $g = (string)($_POST['group'] ?? '');
    if (isset($schema[$g])) {
        $errors = [];
        $values = [];
        foreach ($schema[$g]['fields'] as $key => $f) {
            $f['type'] = $f['type'] ?? 'text';
            if ($f['type'] === 'lines') {
                $f['type'] = 'textarea';
            }
            [$v, $err] = admin_field_value($key, $f, setting($key), $_POST, $_FILES);
            if ($err) {
                $errors[] = $err;
                continue;
            }
            $values[$key] = (string)$v;
        }
        save_settings($values);
        $errors ? flash('error', implode(' ', $errors)) : flash('success', $schema[$g]['label'] . ' saved.');
    }
    redirect('admin/settings.php?g=' . $g);
}

if (($_GET['reset'] ?? '') !== '' && isset($schema[$group]['fields'][$_GET['reset']]) && hash_equals(csrf_token(), (string)($_GET['_csrf'] ?? ''))) {
    delete_setting((string)$_GET['reset']);
    flash('success', 'Restored the default value.');
    redirect('admin/settings.php?g=' . $group);
}

admin_header('Site Settings', 'settings', ['<a class="btn btn-soft btn-sm" href="' . url() . '" target="_blank" rel="noopener">' . icon('eye', 16) . ' Preview site</a>']);
?>
<div class="settings-layout">
  <nav class="settings-nav card">
    <?php foreach ($schema as $gk => $g): ?>
      <a href="<?= admin_url('settings.php?g=' . $gk) ?>" class="<?= $gk === $group ? 'on' : '' ?>"><?= icon($g['icon'] ?? 'sliders', 18) ?> <?= e($g['label']) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" enctype="multipart/form-data" class="card" data-entity-form>
    <?= csrf_field() ?><input type="hidden" name="group" value="<?= e($group) ?>">
    <div class="card-head"><h3><?= icon($schema[$group]['icon'] ?? 'sliders', 20) ?> <?= e($schema[$group]['label']) ?></h3></div>
    <?php if (in_array($group, ['home_hero', 'home_sections', 'admission'], true)): ?>
      <p class="intro-note"><?= icon('sparkles', 18) ?> Tip: you can type <code>{year}</code>, <code>{next_year}</code>, <code>{centers}</code>, <code>{open}</code> or <code>{soon}</code> in any text and the website fills in the live value.</p>
    <?php endif; ?>
    <?php if ($group === 'images'): ?>
      <p class="intro-note"><?= icon('image', 18) ?> <span>Every picture on the website can be changed here. Leave a box empty to keep the built-in picture. The logo and favicon are in <a href="<?= admin_url('settings.php?g=general') ?>">General &amp; Branding</a>; the home slider pictures in <a href="<?= admin_url('manage.php?e=slides') ?>">Home Slides</a>; home sections in <a href="<?= admin_url('settings.php?g=home_sections') ?>">Home — Sections</a>; the About page photo in <a href="<?= admin_url('settings.php?g=about') ?>">About Page</a>; schools, programs, blogs, photos and awards on their own pages.</span></p>
    <?php endif; ?>
    <div class="af-grid<?= $group === 'images' ? ' img-grid' : '' ?>">
      <?php foreach ($schema[$group]['fields'] as $key => $f):
          $f['type'] = $f['type'] ?? 'text';
          $renderType = $f['type'] === 'lines' ? 'textarea' : $f['type'];
          $f2 = $f;
          $f2['type'] = $renderType;
          if (in_array($renderType, ['textarea', 'html', 'image'], true) && !($group === 'images' && $renderType === 'image')) {
              $f2['wide'] = true;
          }
          $fieldHtml = admin_field($key, $f2, setting($key));
          if ($f['type'] !== 'password' && setting($key) !== (string)($f['default'] ?? '') && array_key_exists($key, settings_cache())) {
              $fieldHtml = substr($fieldHtml, 0, -6) . '<a class="reset-link" href="' . admin_url('settings.php?g=' . $group . '&reset=' . $key . '&_csrf=' . csrf_token()) . '" data-confirm="Restore the original value for “' . e($f['label']) . '”?">' . icon('refresh', 13) . ' Restore default</a></div>';
          }
          echo $fieldHtml;
      endforeach; ?>
    </div>
    <div class="save-bar"><button class="btn btn-brand" type="submit"><?= icon('check', 18) ?> Save <?= e(strtolower($schema[$group]['label'])) ?></button></div>
  </form>
</div>
<?php admin_footer(); ?>
