<?php
/**
 * Motherhood Preschool & Daycare — application bootstrap.
 * Every page includes this file first.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('mh_session');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
}

require __DIR__ . '/store.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/components.php';

$configFile = APP_ROOT . '/config.php';
$GLOBALS['CONFIG'] = is_file($configFile) ? (require $configFile) : [];

date_default_timezone_set(cfg('timezone', 'Asia/Kolkata'));

if (store_is_db()) {
    // MySQL mode: all tables and starter content come from database/motherhood.sql.
    if (!store_ready()) {
        http_response_code(500);
        exit('<div style="font-family:sans-serif;max-width:560px;margin:60px auto"><h1>Almost there!</h1><p>The database is connected but empty. Open <b>phpMyAdmin</b>, choose your database, click <b>Import</b> and upload <code>database/motherhood.sql</code>. Then reload this page.</p></div>');
    }
} else {
    // First visit: create the data files with all starter content (no database, no installer).
    if (!store_ready()) {
        if (!is_dir(APP_ROOT . '/data')) {
            @mkdir(APP_ROOT . '/data', 0755, true);
        }
        if (!is_writable(APP_ROOT . '/data')) {
            http_response_code(500);
            exit('<h1 style="font-family:sans-serif">Almost there!</h1><p style="font-family:sans-serif">Please make the <b>data</b> and <b>uploads</b> folders writable (permission 755 or 775 in cPanel File Manager), then reload this page.</p>');
        }
        require_once __DIR__ . '/seed.php';
        seed_database();
        @file_put_contents(APP_ROOT . '/data/centers-2026-12.done', date('c'));
    }

    // One-time update: switch sites still on the old purple / blue colours to the logo red.
    if (!is_file(APP_ROOT . '/data/palette-crimson.done') && is_file(store_file('centers')) && is_writable(APP_ROOT . '/data')) {
        if (in_array(setting('default_palette', 'crimson'), ['purple', 'ocean'], true)) {
            save_settings(['default_palette' => 'crimson']);
        }
        @file_put_contents(APP_ROOT . '/data/palette-crimson.done', date('c'));
    }

    // Tables added in later updates (slides, videos, awards) — created once.
    if (!is_file(store_file('slides')) && is_writable(APP_ROOT . '/data')) {
        require_once __DIR__ . '/seed.php';
        seed_new_tables();
    }

    // One-time update: add the phone numbers / addresses from the sheet to Bemina & Patiala (only where still empty).
    if (!is_file(APP_ROOT . '/data/schools-contacts-2026-12.done') && is_file(store_file('centers')) && is_writable(APP_ROOT . '/data')) {
        require_once __DIR__ . '/seed.php';
        foreach (school_contact_details() as $slug => $details) {
            $c = rec_first('centers', fn($r) => $r['slug'] === $slug);
            if ($c) {
                $upd = [];
                foreach ($details as $k => $v) {
                    if (trim((string)$c[$k]) === '' || ($k === 'map_query' && trim((string)$c['address']) === '')) {
                        $upd[$k] = $v;
                    }
                }
                if ($upd) {
                    rec_update('centers', (int)$c['id'], $upd);
                }
            }
        }
        @file_put_contents(APP_ROOT . '/data/schools-contacts-2026-12.done', date('c'));
    }

    // One-time update (Dec 2026): replace the centre list with the new official 10 centres on sites already running.
    if (!is_file(APP_ROOT . '/data/centers-2026-12.done') && is_writable(APP_ROOT . '/data')) {
        require_once __DIR__ . '/seed.php';
        seed_centers(now());
        @file_put_contents(APP_ROOT . '/data/centers-2026-12.done', date('c'));
    }
}

if (cfg('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
