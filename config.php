<?php
// ============================================================
//  Motherhood Preschool & Daycare - Configuration
//  Edit the database details below to match your hosting,
//  then import database/motherhood.sql in phpMyAdmin.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'u585870322_motherhood');      // e.g. u123456789_motherhood
define('DB_USER', 'u585870322_motherhood');      // e.g. u123456789_motherhood
define('DB_PASS', 'Motherhood@321');
define('DB_PREFIX', 'mh_'); // table prefix used in motherhood.sql

// ------------------------------------------------------------
//  Email - Resend (https://resend.com), sent over HTTPS (port 443)
//  The admin only pastes the API key in Admin -> Email Settings.
//  You may also put the key here; a key saved in the admin is used instead.
// ------------------------------------------------------------
define('RESEND_API_KEY', '');                                   // re_xxxxxxxx (optional)
define('RESEND_API_URL', 'https://api.resend.com/emails');
define('MAIL_FROM', 'info@motherhoodpreschoolanddaycare.com');  // sender for SMTP / server mail
define('MAIL_FROM_NAME', 'Motherhood Preschool & Daycare');

// Sender used ONLY for Resend — this domain is verified in Resend, so every email
// (applications, thank-you mails, admin login OTP codes) is delivered.
define('RESEND_FROM', 'info@littledreamersatcambridge.com');
define('RESEND_FROM_NAME', 'Motherhood Preschool & Daycare');

return [
    'timezone' => 'Asia/Kolkata',
    'debug' => false,     // true shows PHP errors (only while fixing problems)
    'base_path' => '',    // leave empty; set e.g. '/school' only if links break in a sub-folder install
];
