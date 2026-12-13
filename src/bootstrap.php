<?php

declare(strict_types=1);

const TABULA_ROOT = __DIR__ . '/..';

$config = require TABULA_ROOT . '/config.php';
date_default_timezone_set('Asia/Shanghai');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_name('tabula_session');
session_set_cookie_params(0, '/', '', $isHttps, true);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$cspNonce = base64_encode(random_bytes(18));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$cspNonce}'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/SqlParser.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/actions.php';
require_once __DIR__ . '/views.php';
require_once __DIR__ . '/pages_data.php';
require_once __DIR__ . '/pages_forms.php';
require_once __DIR__ . '/pages_tools.php';
