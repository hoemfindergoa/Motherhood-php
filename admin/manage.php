<?php
/**
 * Generic list / add / edit / delete screen for every entity in includes/entities.php
 */
require __DIR__ . '/_admin.php';
$me = require_admin();

$key = (string)($_GET['e'] ?? '');
$ents = entities();
if (!isset($ents[$key])) {
    redirect('admin/');
}
$ent = $ents[$key];
$table = $ent['table'];
$fields = entity_fields($ent);
$action = (string)($_GET['action'] ?? 'list');
$self = 'admin/manage.php?e=' . $key;
$titleField = $ent['title_field'];

admin_post_guard($_SERVER['REQUEST_URI'] ?? admin_url());

/* ====================================================================== POST actions */
if (is_post()) {
    if (!csrf_valid()) {
        if (is_ajax()) {
            json_out(['ok' => false, 'error' => 'Session expired — reload the page.'], 419);
        }
        flash('error', 'Your session expired. Please try again.');
        redirect($self);
    }
    $op = (string)($_POST['op'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    switch ($op) {
        case 'save':
            $current = $id ? rec_find($table, $id) : [];
            if ($id && !$current) {
                flash('error', 'That item no longer exists.');
                redirect($self);
            }
            $data = [];
            $errors = [];
            foreach ($fields as $name => $f) {
                [$v, $err] = admin_field_value($name, $f, $current[$name] ?? '', $_POST, $_FILES);
                if ($err) {
                    $errors[] = $err;
                }
                $data[$name] = $v;
                if (!empty($f['required']) && ($v === '' || $v === null)) {
                    $errors[] = ($f['label'] ?? $name) . ' is required.';
                }
            }
            foreach ($fields as $name => $f) {
                if (($f['type'] ?? '') === 'slug') {
                    $source = $data[$name] !== '' ? $data[$name] : (string)($data[$f['from']] ?? '');
                    $data[$name] = unique_slug($table, slugify($source), $id);
                }
            }
            if ($errors) {
                $_SESSION['admin_old'] = $_POST;
                flash('error', implode(' ', array_unique($errors)));
                redirect($self . '&action=' . ($id ? 'edit&id=' . $id : 'new'));
            }
            $stamps = $ent['timestamps'] ?? [];
            if (!$id && in_array('created_at', $stamps, true)) {
                $data['created_at'] = now();
            }
            if (in_array('updated_at', $stamps, true)) {
                $data['updated_at'] = now();
            }
            if ($id) {
                rec_update($table, $id, $data);
            } else {
                $id = rec_insert($table, $data);
            }
            flash('success', $ent['singular'] . ' “' . excerpt((string)($data[$titleField] ?? ''), 50) . '” saved.');
            $after = (string)($_POST['after'] ?? 'edit');
            redirect($after === 'new' ? $self . '&action=new' : ($after === 'list' ? $self : $self . '&action=edit&id=' . $id));

        case 'delete':
            if ($id) {
                rec_delete($table, $id);
                flash('success', $ent['singular'] . ' deleted.');
            }
            redirect($self);

        case 'toggle':
            $field = (string)($_POST['field'] ?? '');
            if ($id && ($fields[$field]['type'] ?? '') === 'toggle') {
                $cur = rec_find($table, $id);
                $now = $cur && (int)$cur[$field] === 1 ? 0 : 1;
                rec_update($table, $id, [$field => $now]);
                if (is_ajax()) {
                    json_out(['ok' => true, 'value' => $now]);
                }
                flash('success', 'Updated.');
            }
            redirect($self);

        case 'set_status':
            $st = (string)($_POST['status'] ?? '');
            if ($id && $table === 'centers' && isset(center_statuses()[$st])) {
                rec_update('centers', $id, ['status' => $st, 'updated_at' => now()]);
                if (is_ajax()) {
                    json_out(['ok' => true, 'status' => $st]);
                }
                flash('success', 'Status changed to ' . center_status($st)['label'] . '.');
            }
            redirect($self);

        case 'duplicate':
            $src = $id ? rec_find($table, $id) : null;
            if ($src) {
                unset($src['id']);
                $src[$titleField] = $src[$titleField] . ' (copy)';
                if (array_key_exists('slug', $src)) {
                    $src['slug'] = unique_slug($table, slugify($src[$titleField]));
                }
                if (array_key_exists('is_active', $src)) {
                    $src['is_active'] = 0;
                }
                if ($table === 'blogs') {
                    $src['status'] = 'draft';
                    $src['views'] = 0;
                }
                foreach (['created_at', 'updated_at'] as $t) {
                    if (array_key_exists($t, $src)) {
                        $src[$t] = now();
                    }
                }
                $newId = rec_insert($table, $src);
                flash('success', 'Copy created (hidden until you publish it).');
                redirect($self . '&action=edit&id=' . $newId);
            }
            redirect($self);

        case 'bulk':
            $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
            $bop = (string)($_POST['bulk_op'] ?? '');
            if (!$ids || !isset($ent['bulk'][$bop])) {
                flash('error', 'Select at least one item and an action.');
                redirect($self);
            }
            if ($bop === 'delete') {
                rec_delete_many($table, $ids);
            } elseif ($bop === 'activate' || $bop === 'deactivate') {
                rec_update_many($table, $ids, ['is_active' => $bop === 'activate' ? 1 : 0]);
            } elseif (str_starts_with($bop, 'status:')) {
                rec_update_many($table, $ids, ['status' => substr($bop, 7)]);
            }
            flash('success', $ent['bulk'][$bop] . ' — ' . count($ids) . ' item(s) updated.');
            redirect($self);

        case 'bulk_upload':
            if (!empty($ent['bulk_upload'])) {
                $n = 0;
                $errs = [];
                $cat = trim((string)($_POST['category'] ?? ''));
                foreach (upload_list($_FILES['photos'] ?? null) as $file) {
                    try {
                        $path = handle_upload($file);
                        if ($path) {
                            $title = ucwords(trim(preg_replace('/[-_]+/', ' ', pathinfo((string)$file['name'], PATHINFO_FILENAME))));
                            rec_insert($table, ['title' => $title, 'image' => $path, 'category' => $cat, 'sort_order' => 0, 'is_active' => 1, 'created_at' => now()]);
                            $n++;
                        }
                    } catch (RuntimeException $ex) {
                        $errs[] = $file['name'] . ': ' . $ex->getMessage();
                    }
                }
                flash($n ? 'success' : 'error', $n . ' photo(s) added.' . ($errs ? ' Skipped: ' . implode('; ', $errs) : ''));
            }
            redirect($self);
    }
    redirect($self);
}

/* ====================================================================== FORM (new / edit) */
if ($action === 'new' || $action === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $rowData = [];
    if ($action === 'edit') {
        $rowData = rec_find($table, $id);
        if (!$rowData) {
            flash('error', 'That item was not found.');
            redirect($self);
        }
    } else {
        foreach ($fields as $name => $f) {
            $d = $f['default'] ?? '';
            $rowData[$name] = $d === 'now' ? now() : $d;
        }
        if (isset($_GET['section']) && $table === 'blocks') {
            $rowData['section'] = (string)$_GET['section'];
        }
    }
    if (!empty($_SESSION['admin_old'])) {
        foreach ($fields as $name => $f) {
            if (in_array($f['type'] ?? '', ['image', 'images'], true)) {
                continue;
            }
            if (($f['type'] ?? '') === 'toggle') {
                $rowData[$name] = isset($_SESSION['admin_old'][$name]) ? 1 : 0;
            } elseif (isset($_SESSION['admin_old'][$name])) {
                $v = $_SESSION['admin_old'][$name];
                $rowData[$name] = is_array($v) ? implode("\n", $v) : $v;
            }
        }
        unset($_SESSION['admin_old']);
    }
    $heading = $action === 'edit' ? 'Edit ' . strtolower($ent['singular']) : 'Add ' . strtolower($ent['singular']);
    $viewUrl = ($action === 'edit' && isset($ent['view_url'])) ? $ent['view_url']($rowData) : null;
    $actions = [];
    if ($viewUrl) {
        $actions[] = '<a class="btn btn-soft btn-sm" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye', 16) . ' View on site</a>';
    }
    admin_header($heading, $key, $actions);
    ?>
    <a class="back" href="<?= admin_url('manage.php?e=' . $key) ?>"><?= icon('arrow-left', 16) ?> All <?= e(strtolower($ent['label'])) ?></a>
    <?php if ($action === 'edit'): ?><h2 class="page-sub"><?= e((string)$rowData[$titleField]) ?></h2><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="entity-form" data-entity-form>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save">
      <input type="hidden" name="id" value="<?= (int)($rowData['id'] ?? 0) ?>">
      <?php if (count($ent['sections']) > 2): ?>
        <nav class="form-tabs" data-form-tabs>
          <?php $i = 0; foreach ($ent['sections'] as $sec => $_): ?>
            <a href="#sec-<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>"><?= e($sec) ?></a>
          <?php $i++; endforeach; ?>
        </nav>
      <?php endif; ?>
      <?php $i = 0; foreach ($ent['sections'] as $sec => $secFields): ?>
        <section class="card form-section" id="sec-<?= $i ?>">
          <h3><?= e($sec) ?></h3>
          <div class="af-grid">
            <?php foreach ($secFields as $name => $f): ?>
              <?= admin_field($name, $f, $rowData[$name] ?? '', $table) ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php $i++; endforeach; ?>

      <div class="save-bar">
        <button class="btn btn-brand" type="submit" name="after" value="edit"><?= icon('check', 18) ?> Save</button>
        <button class="btn btn-soft" type="submit" name="after" value="list">Save &amp; close</button>
        <?php if ($action === 'new'): ?><button class="btn btn-soft" type="submit" name="after" value="new">Save &amp; add another</button><?php endif; ?>
        <a class="btn btn-ghost" href="<?= admin_url('manage.php?e=' . $key) ?>">Cancel</a>
        <?php if ($action === 'edit'): ?>
          <button class="btn btn-danger-soft ml-auto" type="button" data-row-op="delete" data-id="<?= (int)$rowData['id'] ?>" data-confirm="Delete “<?= e((string)$rowData[$titleField]) ?>”? This cannot be undone."><?= icon('trash', 16) ?> Delete</button>
        <?php endif; ?>
      </div>
    </form>
    <form method="post" id="row-op-form" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="field"><input type="hidden" name="status"></form>
    <?php
    admin_footer();
    exit;
}

/* ====================================================================== LIST */
$q = trim((string)($_GET['q'] ?? ''));
$activeFilters = [];
foreach ($ent['filters'] ?? [] as $col => $fdef) {
    $v = (string)($_GET[$col] ?? '');
    if ($v !== '') {
        $activeFilters[$col] = $v;
    }
}
$matching = rec_where($table, function ($r) use ($activeFilters) {
    foreach ($activeFilters as $col => $v) {
        if ((string)$r[$col] !== $v) {
            return false;
        }
    }
    return true;
});
$matching = rec_sort(rec_search($matching, $q, $ent['search'] ?? []), $ent['order']);
$total = count($matching);
$per = 30;
$page = max(1, (int)($_GET['p'] ?? 1));
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$items = array_slice($matching, ($page - 1) * $per, $per);

$newUrl = admin_url('manage.php?e=' . $key . '&action=new' . ($table === 'blocks' && !empty($activeFilters['section']) ? '&section=' . rawurlencode($activeFilters['section']) : ''));
admin_header($ent['label'], $key, ['<a class="btn btn-brand btn-sm" href="' . e($newUrl) . '">' . icon('plus', 16) . ' Add ' . e(strtolower($ent['singular'])) . '</a>']);

if (!empty($ent['intro'])): ?><p class="intro-note"><?= icon('help', 18) ?> <?= e($ent['intro']) ?></p><?php endif;

if ($table === 'centers'): ?>
  <div class="mini-stats">
    <a href="<?= admin_url('manage.php?e=centers') ?>" class="<?= empty($activeFilters['status']) ? 'on' : '' ?>"><b><?= rec_count('centers') ?></b> All centres</a>
    <a href="<?= admin_url('manage.php?e=centers&status=admission_open') ?>" class="open <?= ($activeFilters['status'] ?? '') === 'admission_open' ? 'on' : '' ?>"><b><?= rec_count('centers', fn($r) => $r['status'] === 'admission_open') ?></b> Admission Open</a>
    <a href="<?= admin_url('manage.php?e=centers&status=opening_shortly') ?>" class="soon <?= ($activeFilters['status'] ?? '') === 'opening_shortly' ? 'on' : '' ?>"><b><?= rec_count('centers', fn($r) => $r['status'] === 'opening_shortly') ?></b> Opening Shortly</a>
  </div>
<?php endif; ?>

<?php if (!empty($ent['bulk_upload'])): ?>
  <form class="card dropzone" method="post" enctype="multipart/form-data" data-dropzone>
    <?= csrf_field() ?><input type="hidden" name="op" value="bulk_upload">
    <?= icon('upload', 30) ?>
    <div><b>Upload many photos at once</b><span class="muted">Drag &amp; drop images here, or choose files. Captions are taken from file names.</span></div>
    <input type="text" name="category" placeholder="Category (optional)" class="dz-cat">
    <label class="btn btn-brand btn-sm file-btn">Choose photos<input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" data-autosubmit></label>
  </form>
<?php endif; ?>

<form class="toolbar" method="get">
  <input type="hidden" name="e" value="<?= e($key) ?>">
  <label class="tb-search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($ent['label'])) ?>…"></label>
  <?php foreach ($ent['filters'] ?? [] as $col => $fdef):
      $opts = $fdef['options'];
      if ($opts === 'distinct') {
          $opts = [];
          foreach (distinct_values($table, $col) as $dv) {
              $opts[$dv] = $dv;
          }
      } ?>
    <select name="<?= e($col) ?>" onchange="this.form.submit()">
      <option value=""><?= e($fdef['label']) ?>: all</option>
      <?php foreach ($opts as $k => $v): ?><option value="<?= e($k) ?>"<?= ($activeFilters[$col] ?? '') === (string)$k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select>
  <?php endforeach; ?>
  <button class="btn btn-soft btn-sm" type="submit">Search</button>
  <?php if ($q !== '' || $activeFilters): ?><a class="link" href="<?= admin_url('manage.php?e=' . $key) ?>">Clear</a><?php endif; ?>
  <span class="ml-auto muted small"><?= $total ?> item<?= $total === 1 ? '' : 's' ?></span>
</form>

<?php if ($items): ?>
<form method="post" class="card list-card" data-bulk-form>
  <?= csrf_field() ?><input type="hidden" name="op" value="bulk">
  <?php if (!empty($ent['bulk'])): ?>
  <div class="bulk-bar" data-bulk-bar>
    <span><b data-bulk-count>0</b> selected</span>
    <select name="bulk_op"><?php foreach ($ent['bulk'] as $bk => $bl): ?><option value="<?= e($bk) ?>"><?= e($bl) ?></option><?php endforeach; ?></select>
    <button class="btn btn-brand btn-sm" type="submit" data-bulk-apply>Apply</button>
  </div>
  <?php endif; ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr>
      <?php if (!empty($ent['bulk'])): ?><th class="cb"><input type="checkbox" data-check-all aria-label="Select all"></th><?php endif; ?>
      <?php foreach ($ent['list'] as $col => $kind): ?><th class="col-<?= e($kind) ?>"><?= e($kind === 'image' ? '' : (['is_active' => 'Visible', 'is_featured' => 'Featured', 'sort_order' => 'Order', 'city' => 'Location', 'color' => ''][$col] ?? ($fields[$col]['label'] ?? ucfirst(str_replace('_', ' ', $col))))) ?></th><?php endforeach; ?>
      <th class="actions-col"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($items as $r): $editUrl = admin_url('manage.php?e=' . $key . '&action=edit&id=' . (int)$r['id']); ?>
      <tr>
        <?php if (!empty($ent['bulk'])): ?><td class="cb"><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-row-check></td><?php endif; ?>
        <?php foreach ($ent['list'] as $col => $kind): $v = $r[$col] ?? ''; ?>
          <td class="col-<?= e($kind) ?>">
          <?php switch ($kind):
              case 'image': ?>
                <a href="<?= e($editUrl) ?>" class="thumb"><?php if ($v): ?><img src="<?= e(img_src($v)) ?>" alt="" loading="lazy"><?php else: ?><?= icon('image', 20) ?><?php endif; ?></a>
              <?php break;
              case 'title': ?>
                <a href="<?= e($editUrl) ?>" class="row-title"><?= e(excerpt((string)$v, 70)) ?></a>
                <?php if (!empty($r['slug'])): ?><small class="muted d-block">/<?= e(($table === 'centers' ? 'centers/' : 'blog/') . $r['slug']) ?></small><?php endif; ?>
                <?php if ($table === 'blocks'): ?><small class="muted d-block"><?= e(excerpt((string)$r['body'], 70)) ?></small><?php endif; ?>
              <?php break;
              case 'location': ?>
                <?= e(center_location($r)) ?>
              <?php break;
              case 'center_status': ?>
                <div class="seg" data-status-seg data-id="<?= (int)$r['id'] ?>">
                  <button type="button" data-set-status="admission_open" class="<?= $v === 'admission_open' ? 'on open' : '' ?>">Admission Open</button>
                  <button type="button" data-set-status="opening_shortly" class="<?= $v === 'opening_shortly' ? 'on soon' : '' ?>">Opening Shortly</button>
                </div>
              <?php break;
              case 'toggle': ?>
                <button type="button" class="tgl<?= (int)$v ? ' on' : '' ?>" data-toggle-field="<?= e($col) ?>" data-id="<?= (int)$r['id'] ?>" aria-pressed="<?= (int)$v ? 'true' : 'false' ?>" aria-label="Toggle <?= e($fields[$col]['label'] ?? $col) ?>"><span></span></button>
              <?php break;
              case 'pill': ?>
                <?= admin_pill(ucfirst((string)$v), status_tone((string)$v)) ?>
              <?php break;
              case 'date': ?>
                <span class="nowrap"><?= e(fmt_date((string)$v)) ?></span>
              <?php break;
              case 'excerpt': ?>
                <span class="muted"><?= e(excerpt((string)$v, 80)) ?></span>
              <?php break;
              case 'stars': ?>
                <span class="stars-sm"><?= str_repeat('★', (int)$v) ?></span>
              <?php break;
              case 'swatch': ?>
                <span class="sw-ico" style="--c:<?= e($v ?: '#7b4dff') ?>"><?= icon(($r['icon'] ?? '') ?: 'star', 18) ?></span>
              <?php break;
              case 'section': ?>
                <a class="link small" href="<?= admin_url('manage.php?e=blocks&section=' . rawurlencode((string)$v)) ?>"><?= e(explode(' (', block_sections()[$v] ?? $v)[0]) ?></a>
              <?php break;
              default: ?>
                <?= e((string)$v) ?>
          <?php endswitch; ?>
          </td>
        <?php endforeach; ?>
        <td class="actions-col">
          <div class="row-actions">
            <a class="icon-act" href="<?= e($editUrl) ?>" title="Edit"><?= icon('edit', 17) ?></a>
            <?php if (isset($ent['view_url'])): ?><a class="icon-act" href="<?= e($ent['view_url']($r)) ?>" target="_blank" rel="noopener" title="View on site"><?= icon('eye', 17) ?></a><?php endif; ?>
            <button type="button" class="icon-act" data-row-op="duplicate" data-id="<?= (int)$r['id'] ?>" title="Duplicate"><?= icon('copy', 17) ?></button>
            <button type="button" class="icon-act danger" data-row-op="delete" data-id="<?= (int)$r['id'] ?>" data-confirm="Delete “<?= e(excerpt((string)$r[$titleField], 60)) ?>”? This cannot be undone." title="Delete"><?= icon('trash', 17) ?></button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</form>
<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php for ($i = 1; $i <= $pages; $i++): $qs = $_GET; $qs['p'] = $i; ?>
      <a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query($qs)) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php else: ?>
  <div class="card empty"><?= icon($ent['icon'], 40) ?><p>No <?= e(strtolower($ent['label'])) ?> found.</p><a class="btn btn-brand btn-sm" href="<?= e($newUrl) ?>"><?= icon('plus', 16) ?> Add <?= e(strtolower($ent['singular'])) ?></a></div>
<?php endif; ?>

<form method="post" id="row-op-form" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="field"><input type="hidden" name="status"></form>
<?php admin_footer(); ?>
