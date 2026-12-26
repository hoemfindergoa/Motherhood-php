<?php
require __DIR__ . '/_admin.php';
$me = require_admin();

if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($op === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $errors = [];
        if ($name === '') {
            $errors[] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email.';
        } elseif (rec_first('admins', fn($r) => strcasecmp($r['email'], $email) === 0 && (int)$r['id'] !== $id)) {
            $errors[] = 'Another admin already uses this email.';
        }
        if (!$id && strlen($pass) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($id && $pass !== '' && strlen($pass) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($pass !== '' && $pass !== (string)($_POST['password2'] ?? '')) {
            $errors[] = 'Passwords do not match.';
        }
        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('admin/admins.php?action=' . ($id ? 'edit&id=' . $id : 'new'));
        }
        $data = ['name' => $name, 'email' => $email];
        if ($pass !== '') {
            $data['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        }
        if ($id) {
            rec_update('admins', $id, $data);
        } else {
            $data += ['role' => 'admin', 'last_login' => '', 'created_at' => now()];
            rec_insert('admins', $data);
        }
        flash('success', 'Admin “' . $name . '” saved.');
        redirect('admin/admins.php');
    }
    if ($op === 'delete' && $id) {
        if ($id === (int)$me['id']) {
            flash('error', 'You cannot delete your own account.');
        } elseif (rec_count('admins') <= 1) {
            flash('error', 'At least one admin is required.');
        } else {
            rec_delete('admins', $id);
            flash('success', 'Admin removed.');
        }
        redirect('admin/admins.php');
    }
}

$action = (string)($_GET['action'] ?? '');
if ($action === 'new' || $action === 'edit') {
    $a = $action === 'edit' ? rec_find('admins', (int)($_GET['id'] ?? 0)) : ['id' => 0, 'name' => '', 'email' => ''];
    if (!$a) {
        redirect('admin/admins.php');
    }
    admin_header($action === 'edit' ? 'Edit admin' : 'Add admin', 'admins');
    ?>
    <a class="back" href="<?= admin_url('admins.php') ?>"><?= icon('arrow-left', 16) ?> All admins</a>
    <form method="post" class="card" style="max-width:720px" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <div class="af-grid">
        <div class="af"><label class="af-label">Name <em>*</em></label><input name="name" value="<?= e($a['name']) ?>" required></div>
        <div class="af"><label class="af-label">Email (login) <em>*</em></label><input type="email" name="email" value="<?= e($a['email']) ?>" required></div>
        <div class="af"><label class="af-label"><?= $a['id'] ? 'New password' : 'Password <em>*</em>' ?></label><input type="password" name="password" autocomplete="new-password" minlength="8"<?= $a['id'] ? '' : ' required' ?>><?php if ($a['id']): ?><small class="af-help">Leave empty to keep the current password.</small><?php endif; ?></div>
        <div class="af"><label class="af-label">Repeat password</label><input type="password" name="password2" autocomplete="new-password"></div>
      </div>
      <div class="save-bar"><button class="btn btn-brand" type="submit"><?= icon('check', 18) ?> Save</button><a class="btn btn-ghost" href="<?= admin_url('admins.php') ?>">Cancel</a></div>
    </form>
    <?php
    admin_footer();
    exit;
}

$list = rec_where('admins');
admin_header('Admin Users', 'admins', ['<a class="btn btn-brand btn-sm" href="' . admin_url('admins.php?action=new') . '">' . icon('plus', 16) . ' Add admin</a>']);
?>
<p class="intro-note"><?= icon('shield-check', 18) ?> Every admin has full access: centres, enquiries, blogs, images, settings and other admins.</p>
<div class="card list-card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Last login</th><th>Added</th><th class="actions-col"></th></tr></thead>
    <tbody>
    <?php foreach ($list as $a): ?>
      <tr>
        <td><span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($a['name'], 0, 1))) ?></span> <b><?= e($a['name']) ?></b><?= (int)$a['id'] === (int)$me['id'] ? ' ' . admin_pill('You', 'violet') : '' ?></td>
        <td><?= e($a['email']) ?></td>
        <td class="muted"><?= $a['last_login'] ? e(fmt_date($a['last_login'], 'd M Y, H:i')) : '—' ?></td>
        <td class="muted"><?= e(fmt_date($a['created_at'])) ?></td>
        <td class="actions-col"><div class="row-actions">
          <a class="icon-act" href="<?= admin_url('admins.php?action=edit&id=' . (int)$a['id']) ?>" title="Edit"><?= icon('edit', 17) ?></a>
          <?php if ((int)$a['id'] !== (int)$me['id']): ?><button type="button" class="icon-act danger" data-row-op="delete" data-id="<?= (int)$a['id'] ?>" data-confirm="Remove admin <?= e($a['name']) ?>?" title="Delete"><?= icon('trash', 17) ?></button><?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<form method="post" id="row-op-form" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="field"><input type="hidden" name="status"></form>
<?php admin_footer(); ?>
