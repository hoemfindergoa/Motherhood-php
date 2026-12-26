<?php
require __DIR__ . '/_admin.php';
require_once APP_ROOT . '/includes/mailer.php';
$me = require_admin();

if (is_post()) {
    csrf_check();
    $errors = [];
    $vals = [];
    foreach (['notify_email', 'mail_admin'] as $k) {
        $raw = trim((string)($_POST[$k] ?? ''));
        $good = mail_list($raw);
        if ($raw !== '' && count($good) !== count(array_filter(preg_split('/[,;\s]+/', $raw)))) {
            $errors[] = 'Please check the email addresses — one of them is not valid.';
        }
        $vals[$k] = implode(', ', $good);
    }
    $vals['mail_enabled'] = isset($_POST['mail_enabled']) ? 'yes' : 'no';
    $vals['mail_school'] = isset($_POST['mail_school']) ? 'yes' : 'no';
    $vals['mail_parent'] = isset($_POST['mail_parent']) ? 'yes' : 'no';
    $vals['mail_from_name'] = mb_substr(trim((string)($_POST['mail_from_name'] ?? '')), 0, 100);
    $from = trim((string)($_POST['mail_from_email'] ?? ''));
    $vals['mail_from_email'] = filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : '';
    $vals['mail_method'] = in_array($_POST['mail_method'] ?? '', ['resend', 'smtp', 'mail'], true) ? $_POST['mail_method'] : 'resend';
    $newKey = trim((string)($_POST['resend_key'] ?? ''));
    if ($newKey !== '') {
        if (!preg_match('/^re_[A-Za-z0-9_\-]{8,}$/', $newKey)) {
            $errors[] = 'That does not look like a Resend API key — it starts with re_ (Resend → API Keys → Create API Key).';
        } else {
            $vals['resend_key'] = $newKey;
        }
    }
    if (isset($_POST['clear_resend_key'])) {
        $vals['resend_key'] = '';
    }
    $admFrom = trim((string)($_POST['resend_adm_from'] ?? ''));
    if ($admFrom !== '' && !filter_var($admFrom, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Admission enquiry “From” must be one email address, e.g. info@littledreamersatcambridge.com.';
    } else {
        $vals['resend_adm_from'] = $admFrom;
    }
    $admTo = array_filter(array_map('trim', preg_split('/[,;\s]+/', (string)($_POST['resend_adm_to'] ?? ''))));
    $badTo = array_filter($admTo, fn($x) => !filter_var($x, FILTER_VALIDATE_EMAIL));
    if ($badTo) {
        $errors[] = 'Admission enquiry “To” has an invalid email: ' . implode(', ', $badTo);
    } else {
        $vals['resend_adm_to'] = implode(', ', $admTo);
    }
    $vals['smtp_host'] = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_POST['smtp_host'] ?? ''));
    $vals['smtp_port'] = (string)max(1, (int)($_POST['smtp_port'] ?? 465));
    $vals['smtp_secure'] = in_array($_POST['smtp_secure'] ?? '', ['ssl', 'tls', 'none'], true) ? $_POST['smtp_secure'] : 'ssl';
    $vals['smtp_user'] = trim((string)($_POST['smtp_user'] ?? ''));
    if ((string)($_POST['smtp_pass'] ?? '') !== '') {
        $vals['smtp_pass'] = (string)$_POST['smtp_pass'];
    }
    if (isset($_POST['clear_pass'])) {
        $vals['smtp_pass'] = '';
    }
    if ($errors) {
        flash('error', implode(' ', $errors));
        redirect('admin/email.php');
    }
    $vals['mail_last_error'] = ''; // settings changed — old problem no longer applies
    save_settings($vals);

    if (($_POST['action'] ?? '') === 'test') {
        $to = array_merge(mail_list(setting('notify_email')), mail_list(setting('mail_admin')));
        $extra = mail_list((string)($_POST['test_to'] ?? ''));
        $to = $extra ?: $to;
        if (!$to) {
            flash('error', 'Settings saved. Add at least one email address to send a test.');
            redirect('admin/email.php');
        }
        $html = mail_layout('Test email ✔', 'Great news — emails from your website are working. Admission applications, Opening Shortly interest, franchise, contact and career enquiries will arrive like this.', [
            'Sent to' => implode(', ', $to),
            'Method' => mail_method_label(),
            'Sender' => setting('mail_method', 'resend') === 'resend' ? resend_from_name() . ' <' . resend_from_email() . '>' : setting('mail_from_name') . ' <' . (setting('mail_from_email') ?: setting('smtp_user')) . '>',
            'Sent by' => $me['name'] . ' · ' . date('d M Y, h:i A'),
        ], full_url('admin/'), 'Open admin panel');
        [$ok, $err] = send_mail(implode(', ', $to), 'Test email — ' . setting('site_name'), $html);
        if ($ok) {
            save_settings(['mail_last_error' => '']);
            flash('success', 'Settings saved and a test email was sent to ' . implode(', ', $to) . '. Check the inbox (and the Spam folder the first time).');
        } else {
            save_settings(['mail_last_error' => date('d M Y H:i') . ' — ' . $err]);
            flash('error', 'Settings saved, but the test email failed: ' . $err);
        }
        redirect('admin/email.php');
    }
    flash('success', 'Email settings saved.');
    redirect('admin/email.php');
}

$method = setting('mail_method', 'resend');
[$keyInUse, $keySource] = resend_key_in_use();
$failed = rec_count('enquiries', fn($r) => $r['mail_status'] !== '' && !(int)$r['mail_ok']);
admin_header('Email Settings', 'email');
?>
<?php if (!mail_list(setting('notify_email')) && !mail_list(setting('mail_admin'))): ?>
  <div class="alert alert-error"><?= icon('help', 18) ?><span>No email address is set yet, so applications are saved in <b>Applications</b> but not emailed. Add your addresses below.</span></div>
<?php endif; ?>
<?php if (setting('mail_last_error') !== ''): ?>
  <div class="alert alert-error"><?= icon('help', 18) ?><span>Last sending problem: <?= e(setting('mail_last_error')) ?></span></div>
<?php endif; ?>
<?php if ($failed): ?>
  <p class="intro-note"><?= icon('refresh', 18) ?> <?= $failed ?> application(s) were not emailed. After fixing the settings, open <a href="<?= admin_url('enquiries.php?mail=failed') ?>">Applications → Not emailed</a> and press <b>Resend email</b>.</p>
<?php endif; ?>

<form method="post" class="email-form" autocomplete="off">
  <?= csrf_field() ?>
  <section class="card">
    <div class="card-head"><h3><?= icon('navigation', 20) ?> How should emails be sent?</h3></div>
    <div class="send-pick">
      <label><input type="radio" name="mail_method" value="resend"<?= $method === 'resend' ? ' checked' : '' ?> data-method><span>
        <i class="sp-ico"><?= icon('send', 24) ?></i><b>Resend</b><em>Best delivery to Gmail. Free plan: 3,000 emails / month.</em></span></label>
      <label><input type="radio" name="mail_method" value="smtp"<?= $method === 'smtp' ? ' checked' : '' ?> data-method><span>
        <i class="sp-ico"><?= icon('layers', 24) ?></i><b>SMTP</b><em>Your own mailbox, e.g. Hostinger email.</em></span></label>
      <label><input type="radio" name="mail_method" value="mail"<?= $method === 'mail' ? ' checked' : '' ?> data-method><span>
        <i class="sp-ico"><?= icon('mail', 24) ?></i><b>Server mail</b><em>Simplest, but emails often go to Spam.</em></span></label>
    </div>
  </section>

  <section class="card" data-method-box="resend">
    <div class="card-head"><h3><?= icon('send', 20) ?> Resend</h3></div>
    <label class="af-label" for="resend_key">Resend API key</label>
    <?php if ($keyInUse !== ''): ?>
      <div class="key-inuse"><?= icon('lock', 18) ?> <span>API key in use:</span> <code><?= e(mask_key($keyInUse)) ?></code>
        <em class="key-src key-src-<?= $keySource ?>"><?= $keySource === 'admin' ? 'saved here' : 'from config.php' ?></em></div>
    <?php else: ?>
      <div class="key-inuse none"><?= icon('lock', 18) ?> <span>No API key yet — emails can't be sent until you paste one below.</span></div>
    <?php endif; ?>
    <div class="key-in"><input type="password" id="resend_key" name="resend_key" value="" autocomplete="new-password" spellcheck="false"
      placeholder="<?= $keyInUse !== '' ? 'Paste a new key only if you want to replace it' : 'Paste your Resend API key — re_xxxxxxxx' ?>"><button type="button" class="rs-eye" data-rs-eye title="Show / hide"><?= icon('eye', 17) ?></button></div>
    <p class="key-help">Resend → <a href="https://resend.com/api-keys" target="_blank" rel="noopener"><b>API Keys</b></a> → Create API Key (permission: <i>Sending access</i>) → copy and paste here. A key pasted here is used instead of the one in config.php.</p>
    <?php if ($keySource === 'admin'): ?><label class="check small" style="max-width:100%"><input type="checkbox" name="clear_resend_key" value="1"><span>Remove the key saved here<?= resend_config_key() !== '' ? ' (use the one in config.php)' : '' ?></span></label><?php endif; ?>
    <div class="key-from"><?= icon('shield-check', 18) ?> <span>Resend sends from <b><?= e(resend_from_name()) ?> &lt;<?= e(resend_from_email()) ?>&gt;</b> (a domain verified in Resend). This sender is used only for Resend; SMTP and Server mail use the Sender below. Replies still go to the parent.</span></div>

    <div class="adm-mail">
      <h4><?= icon('school', 18) ?> Admission enquiry emails</h4>
      <p class="muted small">Used for every campus admission form and school application / interest form. Other forms (franchise, contact, career) use the sender above and “Who gets the emails” below.</p>
      <div class="af-grid">
        <div class="af"><label class="af-label" for="resend_adm_from">From</label>
          <input type="email" id="resend_adm_from" name="resend_adm_from" list="rs-from-list" value="<?= e(setting('resend_adm_from')) ?>" placeholder="info@littledreamersatcambridge.com" data-code-from>
          <datalist id="rs-from-list"><option value="info@littledreamersatcambridge.com"><option value="info@motherhoodpreschoolanddaycare.com"><option value="onboarding@resend.dev"></datalist>
          <small class="af-help">Must be on a domain verified in Resend. <code>onboarding@resend.dev</code> is Resend's test sender: it only delivers to your own Resend account email.</small></div>
        <div class="af"><label class="af-label" for="resend_adm_to">To</label>
          <input type="text" id="resend_adm_to" name="resend_adm_to" value="<?= e(setting('resend_adm_to')) ?>" placeholder="info@motherhoodpreschoolanddaycare.com" data-code-to>
          <small class="af-help">One or more emails, separated by commas. The school's own email is added too when “Also email the school” is on.</small></div>
      </div>
      <div class="code-prev" aria-label="How the email is sent">
        <div class="cp-head"><span></span><span></span><span></span><em>PHP · resend/resend-php</em></div>
<pre><code><i>$resend</i> = Resend::<b>client</b>(<s>'<?= e($keyInUse !== '' ? mask_key($keyInUse) : 're_xxxxxxxxx') ?>'</s>);  <em class="cp-note"><?= $keyInUse !== '' ? '← your saved API key' : '← add your API key above' ?></em>

<i>$resend</i>-&gt;emails-&gt;<b>send</b>([
  <s>'from'</s>    =&gt; <s>'<span data-code-out-from><?= e(setting('resend_adm_from') ?: resend_from_email()) ?></span>'</s>,
  <s>'to'</s>      =&gt; <s>'<span data-code-out-to><?= e(setting('resend_adm_to') ?: setting('notify_email')) ?></span>'</s>,
  <s>'subject'</s> =&gt; <s>'New Admission Application — Parent name (School)'</s>,
  <s>'html'</s>    =&gt; <i>$applicationEmail</i>,
  <s>'reply_to'</s> =&gt; <s>'parent@email.com'</s>,
]);</code></pre>
      </div>
    </div>
  </section>

  <section class="card" data-method-box="smtp">
    <div class="card-head"><h3><?= icon('layers', 20) ?> SMTP</h3></div>
    <div class="af-grid">
      <p class="muted small af-wide" style="margin:0">Hostinger: host <b>smtp.hostinger.com</b>, port <b>465</b>, <b>SSL</b>, and the email address + password of a mailbox on your domain. cPanel: <b>mail.motherhoodpreschoolanddaycare.com</b>, 465, SSL.</p>
      <div class="af"><label class="af-label">SMTP host</label><input type="text" name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.hostinger.com"></div>
      <div class="af"><label class="af-label">Port</label><input type="number" name="smtp_port" value="<?= e(setting('smtp_port', '465')) ?>"></div>
      <div class="af"><label class="af-label">Security</label><select name="smtp_secure"><?php foreach (['ssl' => 'SSL (port 465)', 'tls' => 'TLS / STARTTLS (port 587)', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>"<?= setting('smtp_secure', 'ssl') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="af"><label class="af-label">SMTP username (mailbox email)</label><input type="text" name="smtp_user" value="<?= e(setting('smtp_user')) ?>" autocomplete="off"></div>
      <div class="af af-wide"><label class="af-label">SMTP password</label><input type="password" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?= setting('smtp_pass') !== '' ? '•••••••• (saved — leave empty to keep)' : 'Mailbox password' ?>">
        <?php if (setting('smtp_pass') !== ''): ?><label class="check small" style="margin-top:6px;width:max-content"><input type="checkbox" name="clear_pass" value="1"><span>Remove saved password</span></label><?php endif; ?></div>
    </div>
  </section>

  <section class="card" data-method-box="mail">
    <div class="card-head"><h3><?= icon('mail', 20) ?> Server mail</h3></div>
    <p class="muted" style="margin:0">Emails are sent by the hosting server with PHP <code>mail()</code>. Nothing to set up, but Gmail often puts these emails in Spam. Resend is recommended.</p>
  </section>

  <section class="card">
    <div class="card-head"><h3><?= icon('inbox', 20) ?> Who gets the application emails?</h3></div>
    <div class="af-grid">
      <div class="af af-wide"><label class="af-label">Main notification email(s)</label>
        <input type="text" name="notify_email" value="<?= e(setting('notify_email')) ?>" placeholder="info@motherhoodpreschoolanddaycare.com">
        <small class="af-help">Every admission application, Opening Shortly interest, franchise, contact and career form is emailed here. Separate several addresses with commas.</small></div>
      <div class="af af-wide"><label class="af-label">Admin email(s) — copy</label>
        <input type="text" name="mail_admin" value="<?= e(setting('mail_admin')) ?>" placeholder="e.g. owner@gmail.com">
        <small class="af-help">The admin also receives every email. Leave empty if not needed.</small></div>
      <label class="switch"><input type="checkbox" name="mail_enabled" value="1"<?= setting('mail_enabled', 'yes') === 'yes' ? ' checked' : '' ?>><span class="sw"></span><span>Email every new application</span></label>
      <label class="switch"><input type="checkbox" name="mail_school" value="1"<?= setting('mail_school', 'yes') === 'yes' ? ' checked' : '' ?>><span class="sw"></span><span>Also email the school</span></label>
      <label class="switch"><input type="checkbox" name="mail_parent" value="1"<?= setting('mail_parent', 'yes') === 'yes' ? ' checked' : '' ?>><span class="sw"></span><span>Send a thank-you email to the parent</span></label>
      <small class="af-help af-wide">"Also email the school" sends a copy to the school's own email (Schools → Edit → Email). Parents who type their email get a friendly confirmation with the school's phone and address.</small>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h3><?= icon('send', 20) ?> Sender</h3></div>
    <div class="af-grid">
      <div class="af"><label class="af-label">Sender name</label><input type="text" name="mail_from_name" value="<?= e(setting('mail_from_name')) ?>"></div>
      <div class="af"><label class="af-label">Sender email</label><input type="email" name="mail_from_email" value="<?= e(setting('mail_from_email')) ?>" placeholder="info@motherhoodpreschoolanddaycare.com">
        <small class="af-help">Use an address on your own domain (for Resend: the domain you verified in Resend) so emails don&apos;t land in Spam.</small></div>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h3><?= icon('rocket', 20) ?> Send a test</h3></div>
    <div class="test-row">
      <input type="text" name="test_to" value="" placeholder="Send the test to… (empty = the addresses above)">
      <button class="btn btn-soft" name="action" value="test" type="submit"><?= icon('mail', 17) ?> Save &amp; Send Test Email</button>
    </div>
  </section>

  <div class="save-bar"><button class="btn btn-brand" type="submit" name="action" value="save"><?= icon('check', 18) ?> Save Email Settings</button></div>
</form>
<?php admin_footer(); ?>
