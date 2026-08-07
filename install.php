<?php
/**
 * بررسی آماده‌بودن نصب
 */
header('Content-Type: text/html; charset=utf-8');
$config = require __DIR__ . '/config/config.php';
$checks = [];

$checks[] = ['label' => 'PHP >= 8.1', 'ok' => version_compare(PHP_VERSION, '8.1.0', '>='), 'detail' => PHP_VERSION];
$checks[] = ['label' => 'PDO', 'ok' => extension_loaded('pdo'), 'detail' => ''];

$dbOk = false;
$dbDetail = '';
try {
    if (($config['db']['driver'] ?? 'mysql') === 'sqlite') {
        $checks[] = ['label' => 'PDO SQLite', 'ok' => extension_loaded('pdo_sqlite'), 'detail' => ''];
        $path = $config['db']['sqlite_path'];
        $pdo = new PDO('sqlite:' . $path);
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='appointments'")->fetch();
        $dbOk = (bool) $tables;
        $dbDetail = $dbOk ? 'SQLite OK: ' . $path : 'فایل هست ولی schema نیست — php sql/init_sqlite.php را اجرا کنید';
    } else {
        $checks[] = ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'detail' => ''];
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $config['db']['host'], $config['db']['name'], $config['db']['charset']);
        $pdo = new PDO($dsn, $config['db']['user'], $config['db']['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $tables = $pdo->query("SHOW TABLES LIKE 'appointments'")->fetch();
        $dbOk = (bool) $tables;
        $dbDetail = $dbOk ? 'MySQL OK' : 'اتصال OK ولی schema ایمپورت نشده';
    }
} catch (Throwable $e) {
    $dbDetail = $e->getMessage();
}
$checks[] = ['label' => 'دیتابیس', 'ok' => $dbOk, 'detail' => $dbDetail];
$uploadOk = is_dir($config['upload']['dir']) || @mkdir($config['upload']['dir'], 0755, true);
$checks[] = ['label' => 'پوشه آپلود', 'ok' => $uploadOk, 'detail' => $config['upload']['dir']];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>نصب Aron</title>
  <style>
    body{font-family:Tahoma,sans-serif;background:#121614;color:#e8e4dc;padding:2rem;line-height:1.8}
    .ok{color:#6a9a72}.bad{color:#c45c4a} code{background:#1c211e;padding:.1rem .3rem}
  </style>
</head>
<body>
  <h1>بررسی نصب Aron</h1>
  <ul>
  <?php foreach ($checks as $c): ?>
    <li class="<?= $c['ok'] ? 'ok' : 'bad' ?>">
      <?= htmlspecialchars($c['label']) ?> — <?= $c['ok'] ? 'OK' : 'FAIL' ?>
      <?php if ($c['detail']): ?><br><small><?= htmlspecialchars($c['detail']) ?></small><?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
  <p>ادمین: <code>admin</code> / <code>admin123</code></p>
</body>
</html>
