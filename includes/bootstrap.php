<?php

$config = require __DIR__ . '/../config/config.php';
$GLOBALS['config'] = $config;

date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Tehran');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/jalali.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/layout.php';

if (!empty($config['app']['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

try {
    BookingService::expireStalePending();
} catch (Throwable $e) {
    // دیتابیس هنوز نصب نشده
}
