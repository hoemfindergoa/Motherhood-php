<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

if (is_post()) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'reset') {
        foreach (['menu_json', 'menu_more_label', 'header_btn_text', 'header_btn_link', 'header_sticky', 'ticker_show', 'ticker_text', 'ticker_link'] as $k) {
            delete_setting($k);
        }
        flash('success', 'Header menu restored to the original.');
        redirect('admin/menu.php');
    }
    $items = [];
    foreach ((array)($_POST['key'] ?? []) as $i => $k) {
        if (!isset(menu_defaults()[$k])) {
            continue;
        }
        $show = (string)($_POST['show'][$i] ?? 'main');
        $items[] = ['key' => $k, 'label' => mb_substr(trim((string)($_POST['label'][$i] ?? '')), 0, 40), 'show' => in_array($show, ['main', 'more', 'hide'], true) ? $show : 'main'];
    }
    save_settings([
        'menu_json' => json_encode($items, JSON_UNESCAPED_UNICODE),
        'menu_more_label' => mb_substr(trim((string)($_POST['menu_more_label'] ?? 'More')), 0, 30) ?: 'More',
        'header_btn_text' => mb_substr(trim((string)($_POST['header_btn_text'] ?? '')), 0, 30),
        'header_btn_link' => trim((string)($_POST['header_btn_link'] ?? 'admission')),
        'header_sticky' => isset($_POST['header_sticky']) ? 'yes' : 'no',
        'ticker_show' => isset($_POST['ticker_show']) ? 'yes' : 'no',
        'ticker_text' => trim((string)($_POST['ticker_text'] ?? '')),
        'ticker_link' => trim((string)($_POST['ticker_link'] ?? 'admission')),
    ]);
    flash('success', 'Header menu saved.');
    redirect('admin/menu.php');
}

$defs = menu_defaults();
admin_header('Header Menu', 'menu', ['<a class="btn btn-soft btn-sm" href="' . url() . '" target="_blank" rel="noopener">' . icon('eye', 16) . ' Preview site</a>']);
?>
<p class="intro-note"><?= icon('list', 18) ?> Drag the rows (or use the arrows) to change the order. Choose where each page appears: in the <b>main menu</b>, inside the <b>“<?= e(setting('menu_more_label', 'More')) ?>” dropdown</b>, or <b>hidden</b>. Leave a name empty to use the original.</p>
<form method="post" data-entity-form>
  <?= csrf_field() ?>
  <section class="card">
    <div class="card-head"><h3><?= icon('list', 20) ?> Menu items</h3></div>
    <div class="menu-rows" data-menu-rows>
      <?php foreach (menu_config() as $it): ?>
        <div class="menu-row" draggable="true">
          <span class="grip" title="Drag to reorder">⋮⋮</span>
          <input type="hidden" name="key[]" value="<?= e($it['key']) ?>">
          <input type="text" name="label[]" value="<?= e($it['label']) ?>" placeholder="<?= e($defs[$it['key']][0]) ?>" aria-label="Menu name">
          <code>/<?= e($defs[$it['key']][1]) ?></code>
          <select name="show[]" aria-label="Where to show">
            <option value="main"<?= $it['show'] === 'main' ? ' selected' : '' ?>>Main menu</option>
            <option value="more"<?= $it['show'] === 'more' ? ' selected' : '' ?>>In dropdown</option>
            <option value="hide"<?= $it['show'] === 'hide' ? ' selected' : '' ?>>Hidden</option>
          </select>
          <span class="row-actions"><button type="button" class="icon-act" data-move="-1" title="Move up"><?= icon('arrow-up', 16) ?></button><button type="button" class="icon-act" data-move="1" title="Move down" style="transform:rotate(180deg)"><?= icon('arrow-up', 16) ?></button></span>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="af-grid" style="margin-top:18px">
      <div class="af"><label class="af-label">Dropdown name</label><input type="text" name="menu_more_label" value="<?= e(setting('menu_more_label', 'More')) ?>"></div>
      <label class="switch"><input type="checkbox" name="header_sticky" value="1"<?= setting('header_sticky', 'yes') === 'yes' ? ' checked' : '' ?>><span class="sw"></span><span>Menu stays at the top while scrolling (sticky)</span></label>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h3><?= icon('sparkles', 20) ?> Header button</h3></div>
    <div class="af-grid">
      <div class="af"><label class="af-label">Button text</label><input type="text" name="header_btn_text" value="<?= e(setting('header_btn_text', 'Enroll Now')) ?>"><small class="af-help">Leave empty to hide the button.</small></div>
      <div class="af"><label class="af-label">Button link</label><input type="text" name="header_btn_link" value="<?= e(setting('header_btn_link', 'admission')) ?>"><small class="af-help">e.g. admission, centers, franchise or a full https:// link</small></div>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h3><?= icon('megaphone', 20) ?> Scrolling announcement bar</h3></div>
    <div class="af-grid">
      <label class="switch af-wide"><input type="checkbox" name="ticker_show" value="1"<?= setting('ticker_show', 'yes') === 'yes' ? ' checked' : '' ?>><span class="sw"></span><span>Show the announcement bar at the top</span></label>
      <div class="af af-wide"><label class="af-label">Announcements (one per line)</label><textarea name="ticker_text" rows="4"><?= e(setting('ticker_text')) ?></textarea><small class="af-help">You can type {year} and {next_year}.</small></div>
      <div class="af"><label class="af-label">Link when clicked</label><input type="text" name="ticker_link" value="<?= e(setting('ticker_link', 'admission')) ?>"></div>
    </div>
  </section>

  <div class="save-bar">
    <button class="btn btn-brand" type="submit"><?= icon('check', 18) ?> Save Header Menu</button>
    <button class="btn btn-ghost ml-auto" type="submit" name="action" value="reset" data-confirm-submit="Restore the original menu, button and announcement bar?"><?= icon('refresh', 16) ?> Reset to original</button>
  </div>
</form>
<?php admin_footer(); ?>
