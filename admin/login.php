<?php
require __DIR__ . '/_admin.php';

if (current_admin()) {
    redirect('admin/');
}

$error = '';
$lockedUntil = $_SESSION['login_lock'] ?? 0;
$setup = rec_count('admins') === 0; // first visit: create the owner account

if ($setup && is_post()) {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your name and a valid email.';
    } elseif (strlen($pass) < 8) {
        $error = 'Choose a password with at least 8 characters.';
    } elseif ($pass !== (string)($_POST['password2'] ?? '')) {
        $error = 'The two passwords do not match.';
    } elseif (rec_count('admins') === 0) {
        $id = rec_insert('admins', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'last_login' => now(), 'created_at' => now()]);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $id;
        flash('success', 'Welcome! Your admin account is ready.');
        redirect('admin/');
    }
} elseif (is_post()) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($lockedUntil > time()) {
        $error = 'Too many attempts. Please wait ' . ceil(($lockedUntil - time()) / 60) . ' minute(s) and try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $admin = rec_first('admins', fn($r) => strcasecmp($r['email'], $email) === 0);
        if ($admin && password_verify($pass, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                rec_update('admins', (int)$admin['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
            }
            rec_update('admins', (int)$admin['id'], ['last_login' => now()]);
            $to = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            if ($to && str_starts_with($to, base_path() . '/admin')) {
                header('Location: ' . $to);
                exit;
            }
            redirect('admin/');
        }
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) {
            $_SESSION['login_lock'] = time() + 300;
            $_SESSION['login_fails'] = 0;
        }
        usleep(400000);
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-palette="<?= e(setting('default_palette', 'crimson')) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Admin login · <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= e(setting('favicon') !== '' ? img_src(setting('favicon')) : asset('img/favicon.png')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script>(function(){try{var m=localStorage.getItem('mh-admin-mode');if(m)document.documentElement.setAttribute('data-theme',m)}catch(e){}})();</script>
</head>
<body class="login-body">
  <div class="login-art" aria-hidden="true">
    <img src="<?= e(setting_img('login_image', 'img/kid-jump.webp')) ?>" alt="">
  </div>
  <form class="login-card" method="post" autocomplete="on">
    <?= csrf_field() ?>
    <a class="login-logo" href="<?= url() ?>"><img src="<?= e(logo_src()) ?>" alt="<?= e(setting('site_name')) ?>"></a>
    <?php if ($setup): ?>
    <h1>Create your admin account ✨</h1>
    <p class="muted">First time here — set the login you will use to manage the website.</p>
    <?php else: ?>
    <h1>Welcome back 👋</h1>
    <p class="muted">Sign in to manage centres, admissions, blogs and more.</p>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('help', 18) ?><span><?= e($error) ?></span></div><?php endif; ?>
    <?php foreach (flashes() as $fl): ?><div class="alert alert-<?= e($fl['type']) ?>"><?= icon('check-circle', 18) ?><span><?= e($fl['message']) ?></span></div><?php endforeach; ?>
    <?php if ($setup): ?>
    <label class="af-label" for="name">Your name</label>
    <input id="name" name="name" required autofocus value="<?= e($_POST['name'] ?? '') ?>" style="margin-bottom:14px">
    <?php endif; ?>
    <label class="af-label" for="email">Email</label>
    <input id="email" type="email" name="email" required<?= $setup ? '' : ' autofocus' ?> value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username">
    <label class="af-label" for="password" style="margin-top:14px">Password<?= $setup ? ' (min 8 characters)' : '' ?></label>
    <div class="pw-wrap"><input id="password" type="password" name="password" required autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>"><button type="button" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></div>
    <?php if ($setup): ?>
    <label class="af-label" for="password2" style="margin-top:14px">Repeat password</label>
    <input id="password2" type="password" name="password2" required autocomplete="new-password">
    <?php endif; ?>
    <?php if (!$setup): ?><a class="forgot-link" href="<?= admin_url('forgot.php') ?>">Forgot password? Get a code by email</a><?php endif; ?>
    <button class="btn btn-brand btn-block" type="submit" style="margin-top:22px"><?= $setup ? 'Create account' : 'Sign in' ?> <?= icon('arrow-right', 18) ?></button>
    <a class="back-link" href="<?= url() ?>"><?= icon('arrow-left', 15) ?> Back to website</a>
  </form>
<script>
document.querySelector('[data-pw-toggle]').addEventListener('click',function(){var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';});
</script>
</body>
</html>
