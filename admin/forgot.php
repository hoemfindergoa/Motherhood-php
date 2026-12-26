<?php
/**
 * Admin "Forgot password?" with an email OTP.
 *  Step 1: admin enters their email  →  a 6-digit code is emailed (Resend), valid 10 minutes.
 *  Step 2: admin enters the code + a new password  →  password changed, back to login.
 * The code is stored only as a hash (settings key otp_<adminId>), max 5 wrong tries, 1 new code per minute.
 */
require __DIR__ . '/_admin.php';
require_once APP_ROOT . '/includes/mailer.php';

if (current_admin()) {
    redirect('admin/');
}

const OTP_MINUTES = 10;
const OTP_TRIES = 5;

$error = '';
$info = '';
$step = isset($_SESSION['otp_email']) ? 2 : 1;

/** Create + email a fresh code for this admin. Returns [ok, message]. */
function otp_send(array $admin): array
{
    $key = 'otp_' . (int)$admin['id'];
    $old = json_decode(setting($key), true) ?: [];
    if (!empty($old['sent']) && time() - (int)$old['sent'] < 60) {
        return [false, 'A code was sent less than a minute ago. Please check your inbox (and Spam), or wait a moment and send again.'];
    }
    $code = (string)random_int(100000, 999999);
    save_settings([$key => json_encode(['h' => password_hash($code, PASSWORD_DEFAULT), 'exp' => time() + OTP_MINUTES * 60, 'tries' => 0, 'sent' => time()])]);
    $site = setting('site_name');
    $digits = implode('', array_map(fn($d) => '<span style="display:inline-block;width:42px;height:52px;line-height:52px;margin:0 3px;border-radius:12px;background:#fff1f3;border:1px solid #ffd0d7;color:#c8102e;font-size:28px;font-weight:800;font-family:Arial,sans-serif">' . $d . '</span>', str_split($code)));
    $html = mail_layout('Your admin login code', 'Hi ' . $admin['name'] . ', use this one-time code to set a new password for the ' . $site . ' admin panel:', [], '', '',
        '<div style="text-align:center;margin:6px 0 20px">' . $digits . '</div>'
        . '<p style="margin:0 0 8px;color:#3c3466;font-size:15px">The code is valid for <b>' . OTP_MINUTES . ' minutes</b> and works once.</p>'
        . '<p style="margin:0;color:#8a84a8;font-size:13px">Didn\'t ask for this? Ignore this email — your password stays the same.</p>');
    [$ok, $err] = send_mail($admin['email'], $code . ' is your ' . $site . ' admin code', $html, "Your admin login code: $code\nValid for " . OTP_MINUTES . " minutes.");
    if (!$ok) {
        delete_setting($key);
        return [false, 'The code email could not be sent: ' . $err];
    }
    return [true, ''];
}

if (is_post()) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (($_POST['op'] ?? '') === 'send') {
        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter the email you use to sign in.';
        } else {
            $admin = rec_first('admins', fn($r) => strcasecmp($r['email'], $email) === 0);
            $ok = true;
            if ($admin) {
                [$ok, $msg] = otp_send($admin);
                if (!$ok) {
                    $error = $msg;
                }
            } else {
                usleep(400000); // same answer whether or not the email exists
            }
            if ($ok) {
                $_SESSION['otp_email'] = $email;
                $step = 2;
                $info = 'If ' . $email . ' belongs to an admin, a 6-digit code is on its way. It is valid for ' . OTP_MINUTES . ' minutes.';
            }
        }
    } elseif (($_POST['op'] ?? '') === 'resend' && $step === 2) {
        $admin = rec_first('admins', fn($r) => strcasecmp($r['email'], (string)$_SESSION['otp_email']) === 0);
        if ($admin) {
            [$ok, $msg] = otp_send($admin);
            $ok ? $info = 'A new code has been sent.' : $error = $msg;
        } else {
            $info = 'A new code has been sent.';
        }
    } elseif (($_POST['op'] ?? '') === 'verify' && $step === 2) {
        $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $admin = rec_first('admins', fn($r) => strcasecmp($r['email'], (string)$_SESSION['otp_email']) === 0);
        $data = $admin ? (json_decode(setting('otp_' . (int)$admin['id']), true) ?: []) : [];
        if (strlen($pass) < 8) {
            $error = 'Choose a new password with at least 8 characters.';
        } elseif ($pass !== (string)($_POST['password2'] ?? '')) {
            $error = 'The two passwords do not match.';
        } elseif (!$admin || !$data || time() > (int)$data['exp'] || (int)$data['tries'] >= OTP_TRIES) {
            if ($admin) {
                delete_setting('otp_' . (int)$admin['id']);
            }
            $error = 'This code has expired. Please send a new code.';
        } elseif (strlen($code) !== 6 || !password_verify($code, (string)$data['h'])) {
            $data['tries'] = (int)$data['tries'] + 1;
            save_settings(['otp_' . (int)$admin['id'] => json_encode($data)]);
            $left = OTP_TRIES - $data['tries'];
            $error = $left > 0 ? 'That code is not correct. ' . $left . ' tr' . ($left === 1 ? 'y' : 'ies') . ' left.' : 'Too many wrong codes. Please send a new code.';
            usleep(400000);
        } else {
            rec_update('admins', (int)$admin['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
            delete_setting('otp_' . (int)$admin['id']);
            unset($_SESSION['otp_email'], $_SESSION['login_fails'], $_SESSION['login_lock']);
            flash('success', 'Your password has been changed. Please sign in with the new password.');
            redirect('admin/login.php');
        }
    } elseif (($_POST['op'] ?? '') === 'restart') {
        unset($_SESSION['otp_email']);
        $step = 1;
    }
}
$email = (string)($_SESSION['otp_email'] ?? '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-palette="<?= e(setting('default_palette', 'crimson')) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Forgot password · <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= e(setting('favicon') !== '' ? img_src(setting('favicon')) : asset('img/favicon.png')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script>(function(){try{var m=localStorage.getItem('mh-admin-mode');if(m)document.documentElement.setAttribute('data-theme',m)}catch(e){}})();</script>
</head>
<body class="login-body">
  <div class="login-art" aria-hidden="true">
    <img src="<?= e(setting_img('login_image', 'img/kid-jump.webp')) ?>" alt="">
  </div>
  <div class="login-card">
    <a class="login-logo" href="<?= url() ?>"><img src="<?= e(logo_src()) ?>" alt="<?= e(setting('site_name')) ?>"></a>
    <?php if ($step === 1): ?>
      <h1>Forgot password? 🔑</h1>
      <p class="muted">Enter your admin email. We'll email you a 6-digit code to set a new password.</p>
    <?php else: ?>
      <h1>Enter your code ✉️</h1>
      <p class="muted">We sent a 6-digit code to <b><?= e($email) ?></b>. Check Spam if you don't see it.</p>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('help', 18) ?><span><?= e($error) ?></span></div><?php endif; ?>
    <?php if ($info): ?><div class="alert alert-success"><?= icon('check-circle', 18) ?><span><?= e($info) ?></span></div><?php endif; ?>

    <?php if ($step === 1): ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="op" value="send">
        <label class="af-label" for="email">Email</label>
        <input id="email" type="email" name="email" required autofocus autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
        <button class="btn btn-brand btn-block" type="submit" style="margin-top:22px"><?= icon('send', 18) ?> Send code</button>
      </form>
    <?php else: ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="op" value="verify">
        <label class="af-label" for="code">6-digit code</label>
        <input id="code" class="otp-input" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus autocomplete="one-time-code" placeholder="••••••">
        <label class="af-label" for="password" style="margin-top:14px">New password (min 8 characters)</label>
        <div class="pw-wrap"><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"><button type="button" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></div>
        <label class="af-label" for="password2" style="margin-top:14px">Repeat new password</label>
        <input id="password2" type="password" name="password2" required minlength="8" autocomplete="new-password">
        <button class="btn btn-brand btn-block" type="submit" style="margin-top:22px"><?= icon('check-circle', 18) ?> Change password</button>
      </form>
      <div class="otp-links">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="resend"><button class="link-btn" type="submit"><?= icon('refresh', 14) ?> Send a new code</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="op" value="restart"><button class="link-btn" type="submit">Use another email</button></form>
      </div>
    <?php endif; ?>
    <a class="back-link" href="<?= admin_url('login.php') ?>"><?= icon('arrow-left', 15) ?> Back to sign in</a>
  </div>
<script>
var t=document.querySelector('[data-pw-toggle]');if(t)t.addEventListener('click',function(){var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';});
</script>
</body>
</html>
