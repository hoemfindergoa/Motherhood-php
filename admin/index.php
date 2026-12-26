<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

// Quick status switch for a centre right from the dashboard
if (is_post() && ($_POST['action'] ?? '') === 'center_status') {
    csrf_check();
    $st = (string)($_POST['status'] ?? '');
    if (isset(center_statuses()[$st])) {
        rec_update('centers', (int)$_POST['id'], ['status' => $st, 'updated_at' => now()]);
        flash('success', 'Centre status updated to ' . center_status($st)['label'] . '.');
    }
    redirect('admin/');
}

$counts = [
    'centers' => center_count(),
    'open' => center_count('admission_open'),
    'soon' => center_count('opening_shortly'),
    'new' => rec_count('enquiries', fn($r) => $r['status'] === 'new'),
    'enq_month' => rec_count('enquiries', fn($r) => $r['created_at'] >= date('Y-m-01 00:00:00')),
    'franchise' => rec_count('enquiries', fn($r) => $r['type'] === 'franchise'),
    'posts' => rec_count('blogs', fn($r) => $r['status'] === 'published'),
    'drafts' => rec_count('blogs', fn($r) => $r['status'] === 'draft'),
];
$byType = [];
foreach (rec_where('enquiries') as $r) {
    $byType[$r['type']]['n'] = ($byType[$r['type']]['n'] ?? 0) + 1;
    $byType[$r['type']]['nw'] = ($byType[$r['type']]['nw'] ?? 0) + ($r['status'] === 'new' ? 1 : 0);
}
// last 14 days
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i days"))] = 0;
}
foreach (rec_where('enquiries', fn($r) => $r['created_at'] >= date('Y-m-d 00:00:00', strtotime('-13 days'))) as $r) {
    $d = substr((string)$r['created_at'], 0, 10);
    if (isset($days[$d])) {
        $days[$d]++;
    }
}
$maxDay = max(1, max($days));
$recent = array_slice(rec_sort(rec_where('enquiries'), ['id' => 'desc']), 0, 8);
$centers = rec_sort(rec_where('centers'), [[fn($r) => $r['status'] === 'admission_open' ? 0 : 1, 'asc'], 'sort_order' => 'asc', 'name' => 'asc']);
$types = enquiry_types();

admin_header('Dashboard', 'dashboard', ['<a class="btn btn-brand btn-sm" href="' . admin_url('manage.php?e=centers&action=new') . '">' . icon('plus', 16) . ' Add centre</a>']);
?>

<div class="welcome">
  <div>
    <h2>Hello, <?= e(explode(' ', $me['name'])[0]) ?>! 👋</h2>
    <p>Here's what's happening at <?= e(setting('site_name')) ?> today, <?= date('l, d F Y') ?>.</p>
  </div>
  <div class="welcome-actions">
    <a class="btn btn-light btn-sm" href="<?= admin_url('manage.php?e=blogs&action=new') ?>"><?= icon('edit', 16) ?> Write a post</a>
    <a class="btn btn-light btn-sm" href="<?= admin_url('settings.php?g=home_hero') ?>"><?= icon('home', 16) ?> Edit homepage</a>
  </div>
</div>

<?php require_once APP_ROOT . '/includes/mailer.php'; if (resend_key_in_use()[0] === '' && setting('mail_method', 'resend') === 'resend'): ?>
<form class="card rk-dash" method="post" action="<?= admin_url('resend-key.php') ?>">
  <?= csrf_field() ?><input type="hidden" name="from" value="dashboard">
  <span class="rk-badge"><?= icon('send', 24) ?></span>
  <div class="rk-dash-body">
    <h3>Add your Resend API key</h3>
    <p>Admission enquiries and all other website emails are sent with Resend. Paste the key from <a href="https://resend.com/api-keys" target="_blank" rel="noopener">resend.com → API Keys</a>.</p>
    <div class="rk-dash-row">
      <div class="key-in"><input type="password" name="resend_key" required autocomplete="new-password" spellcheck="false" placeholder="re_xxxxxxxxxxxxxxxx"><button type="button" class="rs-eye" data-rs-eye title="Show / hide"><?= icon('eye', 17) ?></button></div>
      <button class="btn btn-brand" type="submit" name="op" value="save_test"><?= icon('check-circle', 17) ?> Save &amp; test</button>
    </div>
  </div>
</form>
<?php endif; ?>

<div class="stat-cards">
  <a class="s-card" href="<?= admin_url('manage.php?e=centers') ?>" style="--c:#7b4dff"><span class="s-ico"><?= icon('school', 22) ?></span><div><b><?= $counts['centers'] ?></b><span>Live centres</span><small><?= $counts['open'] ?> open · <?= $counts['soon'] ?> opening soon</small></div></a>
  <a class="s-card" href="<?= admin_url('enquiries.php?status=new') ?>" style="--c:#ff4f9a"><span class="s-ico"><?= icon('inbox', 22) ?></span><div><b><?= $counts['new'] ?></b><span>New enquiries</span><small>Waiting for a reply</small></div></a>
  <a class="s-card" href="<?= admin_url('enquiries.php') ?>" style="--c:#27b6f5"><span class="s-ico"><?= icon('trending-up', 22) ?></span><div><b><?= $counts['enq_month'] ?></b><span>Enquiries this month</span><small><?= date('F Y') ?></small></div></a>
  <a class="s-card" href="<?= admin_url('enquiries.php?type=franchise') ?>" style="--c:#ffb21d"><span class="s-ico"><?= icon('handshake', 22) ?></span><div><b><?= $counts['franchise'] ?></b><span>Franchise leads</span><small>All time</small></div></a>
  <a class="s-card" href="<?= admin_url('manage.php?e=blogs') ?>" style="--c:#7bd35a"><span class="s-ico"><?= icon('book', 22) ?></span><div><b><?= $counts['posts'] ?></b><span>Published posts</span><small><?= $counts['drafts'] ?> draft<?= $counts['drafts'] === 1 ? '' : 's' ?></small></div></a>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h3>Enquiries — last 14 days</h3><a href="<?= admin_url('enquiries.php') ?>" class="link">View all</a></div>
    <div class="bars">
      <?php foreach ($days as $d => $n): ?>
        <div class="bar" title="<?= e(date('d M', strtotime($d))) ?>: <?= $n ?>"><span style="height:<?= max(4, round($n / $maxDay * 100)) ?>%"><?php if ($n): ?><i><?= $n ?></i><?php endif; ?></span><small><?= date('d', strtotime($d)) ?></small></div>
      <?php endforeach; ?>
    </div>
    <div class="type-row">
      <?php foreach ($types as $k => $t): $r = $byType[$k] ?? ['n' => 0, 'nw' => 0]; ?>
        <a href="<?= admin_url('enquiries.php?type=' . $k) ?>" class="type-chip"><?= icon($t['icon'], 16) ?> <?= e($t['label']) ?> <b><?= (int)$r['n'] ?></b><?php if ((int)$r['nw']): ?><em><?= (int)$r['nw'] ?> new</em><?php endif; ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h3>Centre status</h3><a href="<?= admin_url('manage.php?e=centers') ?>" class="link">Manage</a></div>
    <p class="muted small" style="margin-top:-6px">Switch a centre between <b>Admission Open</b> and <b>Opening Shortly</b> in one click.</p>
    <ul class="center-status-list">
      <?php foreach ($centers as $c): ?>
        <li>
          <a href="<?= admin_url('manage.php?e=centers&action=edit&id=' . (int)$c['id']) ?>"><b><?= e($c['name']) ?></b><small><?= e(center_location($c)) ?><?= $c['is_active'] ? '' : ' · hidden' ?></small></a>
          <form method="post" class="seg">
            <?= csrf_field() ?><input type="hidden" name="action" value="center_status"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button name="status" value="admission_open" class="<?= $c['status'] === 'admission_open' ? 'on open' : '' ?>">Open</button>
            <button name="status" value="opening_shortly" class="<?= $c['status'] === 'opening_shortly' ? 'on soon' : '' ?>">Soon</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="card">
  <div class="card-head"><h3>Latest enquiries</h3><a href="<?= admin_url('enquiries.php') ?>" class="link">Open inbox</a></div>
  <?php if ($recent): ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Date</th><th>Type</th><th>Name</th><th>Phone</th><th>Details</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M, H:i')) ?></td>
          <td><?= admin_pill($types[$r['type']]['label'] ?? $r['type'], 'violet') ?></td>
          <td><b><?= e($r['name']) ?></b></td>
          <td class="nowrap"><a href="<?= e(tel_link($r['phone'])) ?>"><?= e($r['phone']) ?></a></td>
          <td class="muted"><?= e(excerpt(trim(implode(' · ', array_filter([$r['center_name'], $r['program'], $r['budget'], $r['position'], $r['city']]))), 60)) ?></td>
          <td><?= admin_pill(enquiry_statuses()[$r['status']] ?? $r['status'], status_tone($r['status'])) ?></td>
          <td><a class="icon-act" href="<?= admin_url('enquiries.php?id=' . (int)$r['id']) ?>" title="Open"><?= icon('eye', 17) ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="empty"><?= icon('inbox', 38) ?><p>No enquiries yet. They will appear here as soon as parents fill in a form.</p></div>
  <?php endif; ?>
</section>

<div class="quick-grid">
  <a class="quick" href="<?= admin_url('manage.php?e=centers&action=new') ?>"><?= icon('school', 24) ?><b>Add a centre</b><span>New branch, opening soon or open</span></a>
  <a class="quick" href="<?= admin_url('manage.php?e=blogs&action=new') ?>"><?= icon('edit', 24) ?><b>New blog post</b><span>Share news and parenting tips</span></a>
  <a class="quick" href="<?= admin_url('manage.php?e=gallery') ?>"><?= icon('image', 24) ?><b>Upload photos</b><span>Add to the gallery in bulk</span></a>
  <a class="quick" href="<?= admin_url('settings.php') ?>"><?= icon('palette', 24) ?><b>Change design & images</b><span>Logo, colours, homepage images</span></a>
</div>

<?php admin_footer(); ?>
