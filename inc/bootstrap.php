<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$GLOBALS['config'] = require ROOT . '/config.php';

date_default_timezone_set($GLOBALS['config']['timezone']);
mb_internal_encoding('UTF-8');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('utrnecky');
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

require ROOT . '/inc/functions.php';
require ROOT . '/inc/db.php';
require ROOT . '/inc/plum.php';
require ROOT . '/inc/schema.php';
require ROOT . '/inc/booking.php';
require ROOT . '/inc/images.php';
require ROOT . '/inc/gdpr.php';
require ROOT . '/inc/weather.php';
require ROOT . '/inc/seo.php';
require ROOT . '/inc/smtp.php';
require ROOT . '/inc/vouchers.php';
