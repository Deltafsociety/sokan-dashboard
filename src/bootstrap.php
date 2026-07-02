<?php
declare(strict_types=1);

/**
 * Bootstrap: session, error settings, and all shared code.
 * Every entry point requires this file first.
 */

date_default_timezone_set('UTC');

// Harden the session cookie. `secure` auto-enables under HTTPS.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $https,
]);
session_name('sokan_sess');
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/xp.php';

// Ensure the database + schema exist up front so the first request works.
db();
