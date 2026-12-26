<?php
/**
 * Email sending — the admin chooses in Admin → Email Settings:
 *   resend — Resend HTTPS API (api.resend.com, port 443). The admin only pastes the API key;
 *            endpoint and sender are set in config.php.            ← recommended, default
 *   smtp   — your own mailbox (Hostinger, cPanel, Gmail…) through PHPMailer
 *   mail   — the server's built-in PHP mail()
 */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

/**
 * Send one email. Returns [true, ''] on success or [false, 'reason'].
 * $replyTo = [email, name] so the admin can reply straight to the parent.
 */
function send_mail(string $to, string $subject, string $html, string $text = '', array $replyTo = [], ?array $override = null): array
{
    $s = $override ?? [];
    $get = fn(string $k) => array_key_exists($k, $s) ? (string)$s[$k] : setting($k);

    $mail = new PHPMailer(true);
    try {
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 20;
        $mail->getSMTPInstance()->Timelimit = 30; // never let one email hold the page for long
        $fromEmail = $get('mail_from_email') ?: (defined('MAIL_FROM') ? (string)MAIL_FROM : '') ?: setting('email');
        $fromName = $get('mail_from_name') ?: (defined('MAIL_FROM_NAME') ? (string)MAIL_FROM_NAME : '') ?: setting('site_name');
        $method = $get('mail_method') ?: 'resend';

        if ($method === 'resend') {
            $key = trim($get('resend_key')) ?: resend_config_key();
            if ($key === '') {
                return [false, 'Resend API key is missing. Paste it in Admin → Email Settings → Resend.'];
            }
            // Resend has its own sender on a domain verified in Resend (config.php RESEND_FROM).
            $rFrom = trim($get('resend_from_override'));
            return resend_api_send($key, filter_var($rFrom, FILTER_VALIDATE_EMAIL) ? $rFrom : resend_from_email(), resend_from_name($fromName), $to, $subject, $html, $text, $replyTo);
        }

        if ($method === 'smtp') {
            $host = trim($get('smtp_host'));
            if ($host === '') {
                return [false, 'SMTP host is empty. Fill in the SMTP settings in Admin → Email Settings.'];
            }
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int)($get('smtp_port') ?: 465);
            $secure = $get('smtp_secure');
            if ($secure === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($secure === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }
            $user = $get('smtp_user');
            $mail->SMTPAuth = $user !== '';
            $mail->Username = $user;
            $mail->Password = $get('smtp_pass');
        } else {
            $mail->isMail();
        }

        $mail->setFrom($fromEmail, $fromName);
        foreach (preg_split('/[,;\s]+/', $to) as $addr) {
            if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($addr);
            }
        }
        if (!$mail->getToAddresses()) {
            return [false, 'No valid recipient email address.'];
        }
        if (!empty($replyTo[0]) && filter_var($replyTo[0], FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo[0], $replyTo[1] ?? '');
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text !== '' ? $text : trim(html_entity_decode(strip_tags(str_replace(['<br>', '</tr>', '</p>'], "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $mail->send();
        return [true, ''];
    } catch (MailException $ex) {
        return [false, $mail->ErrorInfo ?: $ex->getMessage()];
    } catch (Throwable $ex) {
        return [false, $ex->getMessage()];
    }
}

/** Sender address for Resend only: setting resend_from → config RESEND_FROM → normal sender. */
function resend_from_email(): string
{
    $v = trim(setting('resend_from'));
    if ($v === '' && defined('RESEND_FROM')) {
        $v = trim((string)RESEND_FROM);
    }
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : (setting('mail_from_email') ?: (defined('MAIL_FROM') ? (string)MAIL_FROM : setting('email')));
}

function resend_from_name(string $fallback = ''): string
{
    $v = defined('RESEND_FROM_NAME') ? trim((string)RESEND_FROM_NAME) : '';
    return $v !== '' ? $v : ($fallback ?: setting('site_name'));
}

/** API key from config.php (RESEND_API_KEY), if any. */
function resend_config_key(): string
{
    return defined('RESEND_API_KEY') ? trim((string)RESEND_API_KEY) : '';
}

/** The key in use and where it comes from: ['re_…', 'admin'|'config'] or ['', '']. */
function resend_key_in_use(): array
{
    if (setting('resend_key') !== '') {
        return [setting('resend_key'), 'admin'];
    }
    $k = resend_config_key();
    return $k !== '' ? [$k, 'config'] : ['', ''];
}

/** Masked key for display, e.g. re_DZ2••••••••jTrj. */
function mask_key(string $k): string
{
    return $k === '' ? '' : (strlen($k) > 10 ? substr($k, 0, 6) . str_repeat('•', 8) . substr($k, -4) : str_repeat('•', 8));
}

/** Human description of how emails are sent (used in the test email). */
function mail_method_label(): string
{
    $m = setting('mail_method', 'resend');
    if ($m === 'resend') {
        return 'Resend (HTTPS API)';
    }
    if ($m === 'smtp') {
        return 'SMTP · ' . setting('smtp_host') . ':' . setting('smtp_port') . ' · ' . strtoupper(setting('smtp_secure'));
    }
    return 'Server mail — PHP mail()';
}

/** True when the bundled Resend PHP library can be used (needs PHP 8.1+). */
function resend_sdk_available(): bool
{
    static $ok = null;
    if ($ok === null) {
        $ok = false;
        $auto = APP_ROOT . '/includes/lib/resend/autoload.php';
        if (PHP_VERSION_ID >= 80100 && is_file($auto) && (defined('RESEND_USE_SDK') ? RESEND_USE_SDK : true)) {
            require_once $auto;
            $ok = class_exists('Resend');
        }
    }
    return $ok;
}

/** Send through Resend (POST https://api.resend.com/emails) — library first, cURL fallback. */
function resend_api_send(string $key, string $fromEmail, string $fromName, string $to, string $subject, string $html, string $text, array $replyTo): array
{
    $list = array_values(array_filter(preg_split('/[,;\s]+/', $to), fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
    if (!$list) {
        return [false, 'No valid recipient email address.'];
    }
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Sender email is not valid. Use an address on your domain verified in Resend.'];
    }
    $payload = [
        'from' => ($fromName !== '' ? '"' . str_replace('"', '', $fromName) . '" ' : '') . '<' . $fromEmail . '>',
        'to' => $list,
        'subject' => $subject,
        'html' => $html,
        'text' => $text !== '' ? $text : trim(html_entity_decode(strip_tags(str_replace(['<br>', '</tr>', '</p>'], "\n", $html)), ENT_QUOTES, 'UTF-8')),
    ];
    if (!empty($replyTo[0]) && filter_var($replyTo[0], FILTER_VALIDATE_EMAIL)) {
        $payload['reply_to'] = $replyTo[0];
    }
    $url = defined('RESEND_API_URL') && RESEND_API_URL !== '' ? (string)RESEND_API_URL : 'https://api.resend.com/emails';

    // 1) Official Resend PHP library (resend/resend-php, bundled in includes/lib/resend):
    //      $resend = Resend::client('re_xxxxxxxxx');
    //      $resend->emails->send(['from' => ..., 'to' => ..., 'subject' => ..., 'html' => ...]);
    if (resend_sdk_available()) {
        $base = preg_replace('#/emails/?$#', '', $url);
        putenv('RESEND_BASE_URL=' . $base);
        try {
            $resend = \Resend::client($key);
            $resend->emails->send($payload);
            return [true, ''];
        } catch (\Throwable $ex) {
            $msg = $ex->getMessage();
            if (stripos($msg, 'api key') !== false || stripos($msg, 'unauthor') !== false || stripos($msg, 'invalid') !== false) {
                $msg .= ' — check the API key, and that the sender domain is verified in Resend.';
            } elseif (stripos($msg, 'domain') !== false || stripos($msg, 'verify') !== false) {
                $msg .= ' (the From address must be on a domain verified in Resend)';
            }
            return [false, 'Resend: ' . $msg];
        }
    }

    // 2) Fallback without the library: the same request with cURL.
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json', 'User-Agent: Motherhood-Website/1.0'];
    $code = 0;
    $resp = '';
    $err = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10]);
        $resp = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => 20, 'ignore_errors' => true]]);
        $resp = (string)@file_get_contents($url, false, $ctx);
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $code = (int)$m[1];
            }
        }
        if ($resp === '' && !$code) {
            $err = 'Could not reach api.resend.com (the server must allow outgoing HTTPS).';
        }
    }
    if ($code >= 200 && $code < 300) {
        return [true, ''];
    }
    $j = json_decode($resp, true);
    $msg = is_array($j) ? (string)($j['message'] ?? $j['error'] ?? '') : '';
    if ($code === 401 || $code === 403) {
        $msg = ($msg ?: 'API key rejected') . ' — check the API key, and that the sender domain is verified in Resend.';
    } elseif ($code === 422 && $msg !== '') {
        $msg .= ' (is the sender domain verified in Resend?)';
    }
    return [false, 'Resend' . ($code ? ' (' . $code . ')' : '') . ': ' . ($msg ?: $err ?: 'Unknown error')];
}

/** Pretty HTML email wrapper in the website colours. */
function mail_layout(string $title, string $intro, array $rows, string $buttonUrl = '', string $buttonText = '', string $extraHtml = ''): string
{
    $site = e(setting('site_name'));
    $table = '';
    foreach ($rows as $label => $value) {
        if (trim((string)$value) === '') {
            continue;
        }
        $table .= '<tr><td style="padding:10px 14px;border-bottom:1px solid #eee9fb;color:#6b6590;font-weight:700;width:38%;vertical-align:top">' . e($label) . '</td>'
            . '<td style="padding:10px 14px;border-bottom:1px solid #eee9fb;color:#1d1640">' . nl2br(e((string)$value)) . '</td></tr>';
    }
    $btn = $buttonUrl !== '' ? '<p style="margin:26px 0 6px"><a href="' . e($buttonUrl) . '" style="background:#c8102e;color:#fff;text-decoration:none;padding:13px 24px;border-radius:999px;font-weight:700;display:inline-block">' . e($buttonText) . '</a></p>' : '';
    return '<!DOCTYPE html><html><body style="margin:0;background:#f5f3fb;font-family:Arial,Helvetica,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f3fb;padding:28px 12px"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 10px 30px rgba(46,15,138,.12)">'
        . '<tr><td style="background:linear-gradient(135deg,#c8102e,#e63946);background-color:#c8102e;padding:26px 30px;color:#fff">'
        . '<div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;opacity:.8">' . $site . '</div>'
        . '<div style="font-size:24px;font-weight:700;margin-top:6px">' . e($title) . '</div></td></tr>'
        . '<tr><td style="padding:26px 30px"><p style="margin:0 0 18px;color:#3c3466;font-size:15px;line-height:1.6">' . e($intro) . '</p>' . $extraHtml
        . ($table !== '' ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee9fb;border-radius:12px;border-collapse:separate;font-size:14px">' . $table . '</table>' : '')
        . $btn . '</td></tr>'
        . '<tr><td style="padding:16px 30px;background:#faf8ff;color:#8a84a8;font-size:12px">Sent automatically by the ' . $site . ' website · ' . e(date('d M Y, h:i A')) . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}
