<?php
/**
 * Emergency password reset — works ONLY from the command line (SSH / cPanel Terminal):
 *   php admin/reset-password.php you@example.com NewPassword123
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';
[$_, $email, $pass] = array_pad($argv, 3, '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    exit("Usage: php admin/reset-password.php email newpassword(min 8 chars)\n");
}
$found = rec_first('admins', fn($r) => strcasecmp($r['email'], $email) === 0);
if ($found) {
    rec_update('admins', (int)$found['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    echo "Password updated for $email\n";
} else {
    rec_insert('admins', ['name' => 'Administrator', 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'last_login' => '', 'created_at' => date('Y-m-d H:i:s')]);
    echo "New admin created: $email\n";
}
