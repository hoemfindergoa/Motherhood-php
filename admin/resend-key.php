<?php
/**
 * Resend API Key — one simple page where the admin adds / replaces / removes the key.
 * The key is saved in the database (settings: resend_key) and used by
 *   Resend::client($key)->emails->send([...])  for every website email.
 * Also accepts a quick save from the dashboard card (POST from=dashboard).
 */
require __DIR__ . '/_admin.php';
require_once APP_ROOT . '/includes/mailer.php';
$me = require_admin();

if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? 'save');
    $back = ($_POST['from'] ?? '') === 'dashboard' ? 'admin/' : 'admin/resend-key.php';
    if ($op === 'remove') {
        save_settings(['resend_key' => '', 'mail_last_error' => '']);
        flash('success', 'The API key was removed.');
        redirect($back);
    }
    $key = trim((string)($_POST['resend_key'] ?? ''));
    if (!preg_match('/^re_[A-Za-z0-9_\-]{8,}$/', $key)) {
        flash('error', 'That does not look like a Resend API key. It starts with re_ — copy it from resend.com → API Keys → Create API Key.');
        redirect($back);
    }
    save_settings(['resend_key' => $key, 'mail_method' => 'resend', 'mail_last_error' => '']);
    if ($op === 'save_test') {
        $to = mail_list(setting('resend_adm_to')) ?: mail_list(setting('notify_email'));
        $html = mail_layout('Resend is connected 🎉', 'This test email was sent from the ' . setting('site_name') . ' admin panel with your Resend API key.', [
            'From' => setting('resend_adm_from') ?: resend_from_email(), 'To' => implode(', ', $to), 'Sent by' => $me['name'], 'Time' => date('d M Y, h:i A'),
        ]);
        [$ok, $err] = $to ? send_mail(implode(', ', $to), 'Test email — ' . setting('site_name') . ' (Resend)', $html, '', [], ['resend_from_override' => setting('resend_adm_from')]) : [false, 'No To address set.'];
        $ok ? flash('success', 'API key saved and a test email was sent to ' . implode(', ', $to) . '.')
            : flash('error', 'API key saved, but the test email failed: ' . $err);
    } else {
        flash('success', 'Resend API key saved. All website emails now use it.');
    }
    redirect($back);
}

[$keyInUse, $keySource] = resend_key_in_use();
admin_header('Resend API Key', 'resend');
?>
<div class="rk-wrap">
  <section class="card rk-card">
    <div class="rk-top">
      <span class="rk-badge"><?= icon('send', 26) ?></span>
      <div>
        <h3>Resend API key</h3>
        <p class="muted">Every email from the website (admission enquiries, thank-you emails, franchise & contact forms, admin OTP codes) is sent with this key.</p>
      </div>
    </div>

    <?php if ($keyInUse !== ''): ?>
      <div class="key-inuse"><?= icon('lock', 18) ?> <span>API key in use:</span> <code><?= e(mask_key($keyInUse)) ?></code>
        <em class="key-src key-src-<?= $keySource ?>"><?= $keySource === 'admin' ? 'saved here' : 'from config.php' ?></em></div>
    <?php else: ?>
      <div class="key-inuse none"><?= icon('lock', 18) ?> <span>No API key yet. Emails can't be sent until you add one.</span></div>
    <?php endif; ?>

    <form method="post" class="rk-form">
      <?= csrf_field() ?>
      <label class="af-label" for="resend_key"><?= $keyInUse !== '' ? 'Replace the API key' : 'Add your API key' ?></label>
      <div class="key-in"><input type="password" id="resend_key" name="resend_key" required autocomplete="new-password" spellcheck="false" placeholder="re_xxxxxxxxxxxxxxxxxxxxxxxx" autofocus><button type="button" class="rs-eye" data-rs-eye title="Show / hide"><?= icon('eye', 17) ?></button></div>
      <div class="rk-actions">
        <button class="btn btn-brand" type="submit" name="op" value="save"><?= icon('check-circle', 17) ?> Save API key</button>
        <button class="btn btn-light" type="submit" name="op" value="save_test"><?= icon('send', 17) ?> Save &amp; send test email</button>
      </div>
    </form>
    <?php if ($keySource === 'admin'): ?>
      <form method="post" class="rk-remove"><?= csrf_field() ?><input type="hidden" name="op" value="remove"><button class="link-btn danger" type="submit" data-confirm="Remove the saved API key? Emails will stop until a new key is added."><?= icon('trash', 14) ?> Remove saved key</button></form>
    <?php endif; ?>

    <ol class="rk-steps">
      <li>Sign in at <a href="https://resend.com/api-keys" target="_blank" rel="noopener"><b>resend.com → API Keys</b> <?= icon('external', 12) ?></a></li>
      <li>Click <b>Create API Key</b>, give it a name (e.g. Motherhood website), permission <i>Sending access</i></li>
      <li>Copy the key (starts with <code>re_</code>), paste it above and press <b>Save</b></li>
    </ol>
  </section>

  <aside class="card rk-side">
    <h4><?= icon('school', 18) ?> Admission enquiries are sent like this</h4>
    <div class="code-prev">
      <div class="cp-head"><span></span><span></span><span></span><em>PHP · resend/resend-php</em></div>
<pre><code><i>$resend</i> = Resend::<b>client</b>(<s>'<?= e($keyInUse !== '' ? mask_key($keyInUse) : 're_xxxxxxxxx') ?>'</s>);

<i>$resend</i>-&gt;emails-&gt;<b>send</b>([
  <s>'from'</s> =&gt; <s>'<?= e(setting('resend_adm_from') ?: resend_from_email()) ?>'</s>,
  <s>'to'</s>   =&gt; <s>'<?= e(setting('resend_adm_to') ?: setting('notify_email')) ?>'</s>,
  <s>'subject'</s> =&gt; <s>'New Admission Application — …'</s>,
  <s>'html'</s> =&gt; <i>$applicationEmail</i>,
]);</code></pre>
    </div>
    <p class="muted small">Change the From / To in <a href="<?= admin_url('email.php') ?>">Email Settings</a>. The From address must be on a domain verified in Resend.</p>
  </aside>
</div>
<script>
document.querySelectorAll('[data-rs-eye]').forEach(function(b){b.addEventListener('click',function(){var i=b.parentNode.querySelector('input');i.type=i.type==='password'?'text':'password';});});
</script>
<?php admin_footer(); ?>
