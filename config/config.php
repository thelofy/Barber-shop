<?php
/**
 * تنظیمات Aron
 * برای تست لوکال: driver = sqlite
 * برای نت‌افراز: driver = mysql و مشخصات دیتابیس را پر کنید
 */
return [
    'app' => [
        'name' => 'Aron',
        'timezone' => 'Asia/Tehran',
        'base_url' => '',
        'debug' => true,
    ],
    'db' => [
        'driver' => 'sqlite', // sqlite | mysql
        'sqlite_path' => __DIR__ . '/../storage/aron.sqlite',
        // برای mysql:
        'host' => 'localhost',
        'name' => 'aron_salon',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'sms' => [
        'enabled' => false,
        'provider' => 'melipayamak',
        'username' => '',
        'password' => '',
        'from' => '',
    ],
    'cron_secret' => 'aron-cron-secret-change-me',
    'upload' => [
        'dir' => __DIR__ . '/../storage/uploads',
        'url' => 'storage/uploads',
        'max_bytes' => 3 * 1024 * 1024,
    ],
];
