<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

$types = enquiry_types();
$statuses = enquiry_statuses();

/* ---------------------------------------------------------------- actions */
if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $back = (string)($_POST['back'] ?? 'admin/enquiries.php');
    if (!str_starts_with($back, 'admin/')) {
        $back = 'admin/enquiries.php';
    }
    if ($op === 'resend' && $id) {
        $m = notify_enquiry($id);
        $ok = (int)(rec_find('enquiries', $id)['mail_ok'] ?? 0) === 1;
        if (is_ajax()) {
            json_out(['ok' => $ok, 'status' => $m]);
        }
        flash($ok ? 'success' : 'error', 'Email ' . ($ok ? 'resent' : 'not sent') . ': ' . $m);
    } elseif ($op === 'resend_failed') {
        $n = 0;
        $good = 0;
        foreach (rec_where('enquiries', fn($r) => !(int)$r['mail_ok']) as $r) {
            notify_enquiry((int)$r['id']);
            $n++;
            $good += (int)(rec_find('enquiries', (int)$r['id'])['mail_ok'] ?? 0);
        }
        flash($good === $n ? 'success' : 'error', "Resent $n email(s): $good sent, " . ($n - $good) . ' failed. See Email Settings if something failed.');
    } elseif ($op === 'update' && $id) {
        $st = (string)($_POST['status'] ?? 'new');
        $data = ['status' => isset($statuses[$st]) ? $st : 'new', 'updated_at' => now()];
        if (isset($_POST['notes'])) {
            $data['notes'] = trim((string)$_POST['notes']);
        }
        rec_update('enquiries', $id, $data);
        if (is_ajax()) {
            json_out(['ok' => true]);
        }
        flash('success', 'Enquiry updated.');
    } elseif ($op === 'delete' && $id) {
        rec_delete('enquiries', $id);
        flash('success', 'Enquiry deleted.');
        $back = 'admin/enquiries.php';
    } elseif ($op === 'bulk') {
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $bop = (string)($_POST['bulk_op'] ?? '');
        if ($ids) {
            if ($bop === 'delete') {
                rec_delete_many('enquiries', $ids);
            } elseif (isset($statuses[$bop])) {
                rec_update_many('enquiries', $ids, ['status' => $bop, 'updated_at' => now()]);
            }
            flash('success', count($ids) . ' enquiry(ies) updated.');
        }
    }
    redirect($back);
}

/* ---------------------------------------------------------------- filters */
$type = isset($types[$_GET['type'] ?? '']) ? $_GET['type'] : '';
$status = isset($statuses[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$q = trim((string)($_GET['q'] ?? ''));
$center = (int)($_GET['center'] ?? 0);
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['to'] ?? '')) ? $_GET['to'] : '';
$mailF = in_array($_GET['mail'] ?? '', ['sent', 'failed'], true) ? $_GET['mail'] : '';
$stateF = (string)($_GET['state'] ?? '');

$centerStates = [];
foreach (rec_where('centers') as $cs) {
    $centerStates[(int)$cs['id']] = $cs['state'];
}
$filtered = rec_where('enquiries', function ($r) use ($type, $status, $center, $from, $to, $mailF, $stateF, $centerStates) {
    if ($mailF === 'sent' && !(int)$r['mail_ok']) {
        return false;
    }
    if ($mailF === 'failed' && (int)$r['mail_ok']) {
        return false;
    }
    if ($stateF !== '' && ($centerStates[(int)$r['center_id']] ?? $r['state']) !== $stateF) {
        return false;
    }
    return (!$type || $r['type'] === $type) && (!$status || $r['status'] === $status)
        && (!$center || (int)$r['center_id'] === $center)
        && (!$from || $r['created_at'] >= $from . ' 00:00:00') && (!$to || $r['created_at'] <= $to . ' 23:59:59');
});
$filtered = rec_sort(rec_search($filtered, $q, ['name', 'phone', 'email', 'city', 'message', 'child_name', 'center_name']), ['id' => 'desc']);

/* ---------------------------------------------------------------- CSV export */
if (($_GET['export'] ?? '') === 'csv') {
    $all = $filtered;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="enquiries-' . ($type ?: 'all') . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = ['id', 'created_at', 'type', 'status', 'name', 'phone', 'email', 'child_name', 'program', 'center_name', 'city', 'state', 'subject', 'budget', 'property', 'position', 'experience', 'link', 'message', 'notes', 'mail_status'];
    fputcsv($out, $cols);
    foreach ($all as $r) {
        $line = [];
        foreach ($cols as $c) {
            $v = (string)($r[$c] ?? '');
            $line[] = preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // avoid spreadsheet formula injection
        }
        fputcsv($out, $line);
    }
    exit;
}

/* ---------------------------------------------------------------- single view */
$viewId = (int)($_GET['id'] ?? 0);
if ($viewId) {
    $r = rec_find('enquiries', $viewId);
    if (!$r) {
        flash('error', 'Enquiry not found.');
        redirect('admin/enquiries.php');
    }
    $labels = ['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'child_name' => "Child's name", 'child_age' => "Child's age",
        'program' => 'Program', 'center_name' => 'Centre', 'city' => 'City', 'state' => 'State', 'subject' => 'Topic',
        'budget' => 'Budget', 'property' => 'Property', 'position' => 'Position', 'experience' => 'Experience', 'link' => 'CV / link'];
    admin_header('Application #' . $r['id'], 'enquiries');
    ?>
    <a class="back" href="<?= admin_url('enquiries.php' . ($r['type'] ? '?type=' . $r['type'] : '')) ?>"><?= icon('arrow-left', 16) ?> Back to enquiries</a>
    <div class="grid-2 wide-left">
      <section class="card">
        <div class="card-head">
          <h3><?= e($r['name']) ?></h3>
          <?= admin_pill($types[$r['type']]['label'] ?? $r['type'], 'violet') ?>
        </div>
        <p class="muted small"><?= icon('clock', 14) ?> Received <?= e(fmt_date($r['created_at'], 'd M Y, h:i A')) ?></p>
        <dl class="details">
          <?php foreach ($labels as $k => $lab): if (trim((string)$r[$k]) === '') continue; ?>
            <dt><?= e($lab) ?></dt>
            <dd><?php if ($k === 'phone'): ?><a href="<?= e(tel_link($r[$k])) ?>"><?= e($r[$k]) ?></a>
                <?php elseif ($k === 'email'): ?><a href="mailto:<?= e($r[$k]) ?>"><?= e($r[$k]) ?></a>
                <?php elseif ($k === 'link' && preg_match('#^https?://#', $r[$k])): ?><a href="<?= e($r[$k]) ?>" target="_blank" rel="noopener noreferrer"><?= e($r[$k]) ?></a>
                <?php elseif ($k === 'center_name' && $r['center_id']): ?><a href="<?= admin_url('manage.php?e=centers&action=edit&id=' . (int)$r['center_id']) ?>"><?= e($r[$k]) ?></a>
                <?php else: ?><?= e($r[$k]) ?><?php endif; ?></dd>
          <?php endforeach; ?>
        </dl>
        <?php if (trim((string)$r['message']) !== ''): ?>
          <h4>Message</h4>
          <div class="message-box"><?= nl2br(e($r['message'])) ?></div>
        <?php endif; ?>
        <div class="mail-line <?= (int)$r['mail_ok'] ? 'ok' : 'bad' ?>">
          <span><?= icon('mail', 16) ?> <?= e($r['mail_status'] ?: 'No email record') ?></span>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="resend"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="admin/enquiries.php?id=<?= (int)$r['id'] ?>"><button class="btn btn-soft btn-sm"><?= icon('refresh', 15) ?> Resend email</button></form>
        </div>
        <div class="contact-actions">
          <a class="btn btn-brand btn-sm" href="<?= e(tel_link($r['phone'])) ?>"><?= icon('phone', 16) ?> Call</a>
          <a class="btn btn-sm" style="--bg:#25d366;--fg:#fff" href="<?= e(wa_link($r['phone'], 'Hello ' . $r['name'] . ', thank you for your enquiry with ' . setting('site_name') . '.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a>
          <?php if ($r['email']): ?><a class="btn btn-soft btn-sm" href="mailto:<?= e($r['email']) ?>"><?= icon('mail', 16) ?> Email</a><?php endif; ?>
        </div>
      </section>
      <section class="card">
        <h3>Follow-up</h3>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="admin/enquiries.php?id=<?= (int)$r['id'] ?>">
          <label class="af-label">Status</label>
          <div class="status-pick">
            <?php foreach ($statuses as $k => $lab): ?>
              <label><input type="radio" name="status" value="<?= e($k) ?>"<?= $r['status'] === $k ? ' checked' : '' ?>><span class="pill pill-<?= status_tone($k) ?>"><?= e($lab) ?></span></label>
            <?php endforeach; ?>
          </div>
          <label class="af-label" for="notes" style="margin-top:16px">Private notes</label>
          <textarea id="notes" name="notes" rows="6" placeholder="Call summary, visit date, follow-up reminders…"><?= e($r['notes']) ?></textarea>
          <div class="save-bar" style="position:static;margin-top:16px">
            <button class="btn btn-brand" type="submit"><?= icon('check', 18) ?> Save</button>
            <button class="btn btn-danger-soft ml-auto" type="button" data-row-op="delete" data-id="<?= (int)$r['id'] ?>" data-confirm="Delete this enquiry permanently?"><?= icon('trash', 16) ?> Delete</button>
          </div>
        </form>
        <p class="muted small" style="margin-top:14px">IP: <?= e($r['ip']) ?> · Last updated <?= e(fmt_date($r['updated_at'], 'd M Y, H:i')) ?></p>
      </section>
    </div>
    <form method="post" id="row-op-form" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="field"><input type="hidden" name="status"></form>
    <?php
    admin_footer();
    exit;
}

/* ---------------------------------------------------------------- list */
$total = count($filtered);
$per = 30;
$page = max(1, (int)($_GET['p'] ?? 1));
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$list = array_slice($filtered, ($page - 1) * $per, $per);
$typeCounts = [];
foreach (rec_where('enquiries') as $tc) {
    $typeCounts[$tc['type']]['n'] = ($typeCounts[$tc['type']]['n'] ?? 0) + 1;
    $typeCounts[$tc['type']]['nw'] = ($typeCounts[$tc['type']]['nw'] ?? 0) + ($tc['status'] === 'new' ? 1 : 0);
}
$exportQs = $_GET;
$exportQs['export'] = 'csv';
unset($exportQs['p']);

$failedCount = rec_count('enquiries', fn($r) => !(int)$r['mail_ok']);
admin_header('Applications', 'enquiries', [
    $failedCount ? '<form method="post" style="margin:0">' . csrf_field() . '<input type="hidden" name="op" value="resend_failed"><button class="btn btn-soft btn-sm" data-confirm-submit="Resend the ' . $failedCount . ' email(s) that were not sent?">' . icon('refresh', 16) . ' Resend ' . $failedCount . ' not emailed</button></form>' : '',
    '<a class="btn btn-soft btn-sm" href="?' . e(http_build_query($exportQs)) . '">' . icon('download', 16) . ' Export CSV</a>']);
?>
<div class="tabs">
  <a href="<?= admin_url('enquiries.php') ?>" class="<?= $type === '' ? 'on' : '' ?>"><?= icon('inbox', 16) ?> All <b><?= rec_count('enquiries') ?></b></a>
  <?php foreach ($types as $k => $t): $tc = $typeCounts[$k] ?? ['n' => 0, 'nw' => 0]; ?>
    <a href="<?= admin_url('enquiries.php?type=' . $k) ?>" class="<?= $type === $k ? 'on' : '' ?>"><?= icon($t['icon'], 16) ?> <?= e($t['label']) ?> <b><?= (int)$tc['n'] ?></b><?php if ((int)$tc['nw']): ?><em><?= (int)$tc['nw'] ?></em><?php endif; ?></a>
  <?php endforeach; ?>
</div>

<form class="toolbar" method="get">
  <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
  <label class="tb-search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, email, city…"></label>
  <select name="status" onchange="this.form.submit()"><option value="">Status: all</option><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="mail" onchange="this.form.submit()"><option value="">Email: all</option><option value="sent"<?= $mailF === 'sent' ? ' selected' : '' ?>>Emailed</option><option value="failed"<?= $mailF === 'failed' ? ' selected' : '' ?>>Not emailed</option></select>
  <select name="state" onchange="this.form.submit()"><option value="">State: all</option><?php foreach (array_unique(array_filter(array_values($centerStates))) as $sv): ?><option<?= $stateF === $sv ? ' selected' : '' ?>><?= e($sv) ?></option><?php endforeach; ?></select>
  <select name="center" onchange="this.form.submit()"><option value="0">Centre: all</option><?php foreach (rec_sort(rec_where('centers'), ['name' => 'asc']) as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $center === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <input type="date" name="from" value="<?= e($from) ?>" title="From date" onchange="this.form.submit()">
  <input type="date" name="to" value="<?= e($to) ?>" title="To date" onchange="this.form.submit()">
  <button class="btn btn-soft btn-sm" type="submit">Filter</button>
  <?php if ($q || $status || $center || $from || $to || $mailF || $stateF): ?><a class="link" href="<?= admin_url('enquiries.php' . ($type ? '?type=' . $type : '')) ?>">Clear</a><?php endif; ?>
  <span class="ml-auto muted small"><?= $total ?> result<?= $total === 1 ? '' : 's' ?></span>
</form>

<?php if ($list): ?>
<form method="post" class="card list-card" data-bulk-form>
  <?= csrf_field() ?><input type="hidden" name="op" value="bulk"><input type="hidden" name="back" value="admin/enquiries.php?<?= e(http_build_query($_GET)) ?>">
  <div class="bulk-bar" data-bulk-bar>
    <span><b data-bulk-count>0</b> selected</span>
    <select name="bulk_op"><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>">Mark as <?= e($l) ?></option><?php endforeach; ?><option value="delete">Delete</option></select>
    <button class="btn btn-brand btn-sm" type="submit" data-bulk-apply>Apply</button>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th class="cb"><input type="checkbox" data-check-all aria-label="Select all"></th><th>Received</th><th>Type</th><th>Name</th><th>Contact</th><th>Details</th><th>Email</th><th>Status</th><th class="actions-col"></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr class="<?= $r['status'] === 'new' ? 'is-new' : '' ?>">
        <td class="cb"><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-row-check></td>
        <td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M Y')) ?><small class="muted d-block"><?= e(fmt_date($r['created_at'], 'h:i A')) ?></small></td>
        <td><?= admin_pill($types[$r['type']]['label'] ?? $r['type'], 'violet') ?></td>
        <td><a class="row-title" href="<?= admin_url('enquiries.php?id=' . (int)$r['id']) ?>"><?= e($r['name']) ?></a><?php if ($r['child_name']): ?><small class="muted d-block">Child: <?= e($r['child_name']) ?></small><?php endif; ?></td>
        <td class="nowrap"><a href="<?= e(tel_link($r['phone'])) ?>"><?= e($r['phone']) ?></a><?php if ($r['email']): ?><small class="muted d-block"><?= e($r['email']) ?></small><?php endif; ?></td>
        <td class="muted"><?= e(excerpt(implode(' · ', array_filter([$r['center_name'], $r['program'], $r['subject'], $r['budget'], $r['position'], $r['city']])), 70)) ?></td>
        <td><button type="button" class="mail-chip <?= (int)$r['mail_ok'] ? 'ok' : 'bad' ?>" data-resend="<?= (int)$r['id'] ?>" title="<?= e($r['mail_status'] ?: 'No email record') ?> — click to resend"><?= icon((int)$r['mail_ok'] ? 'check-circle' : 'refresh', 15) ?> <span><?= (int)$r['mail_ok'] ? 'Sent' : 'Resend' ?></span></button></td>
        <td>
          <select class="status-select tone-<?= status_tone($r['status']) ?>" data-enquiry-status data-id="<?= (int)$r['id'] ?>" aria-label="Status">
            <?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select>
        </td>
        <td class="actions-col"><div class="row-actions">
          <a class="icon-act" href="<?= admin_url('enquiries.php?id=' . (int)$r['id']) ?>" title="Open"><?= icon('eye', 17) ?></a>
          <a class="icon-act" href="<?= e(wa_link($r['phone'])) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= icon('whatsapp', 17) ?></a>
          <button type="button" class="icon-act danger" data-row-op="delete" data-id="<?= (int)$r['id'] ?>" data-confirm="Delete this enquiry permanently?" title="Delete"><?= icon('trash', 17) ?></button>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</form>
<?php if ($pages > 1): ?>
  <nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): $qs = $_GET; $qs['p'] = $i; ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query($qs)) ?>"><?= $i ?></a><?php endfor; ?></nav>
<?php endif; ?>
<?php else: ?>
  <div class="card empty"><?= icon('inbox', 40) ?><p>No enquiries match these filters yet.</p></div>
<?php endif; ?>
<form method="post" id="row-op-form" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="field"><input type="hidden" name="status"></form>
<?php admin_footer(); ?>
