<?php

function render_header(string $title, array $opts = []): void
{
    $shop = setting('shop_name', 'Aron');
    $pageTitle = $title === '' ? $shop : $title . ' · ' . $shop;
    $bodyClass = $opts['body_class'] ?? '';
    $nav = $opts['nav'] ?? '';
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=1">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=ios26lg')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
  <div class="noise" aria-hidden="true"></div>
  <header class="site-header">
    <a class="brand" href="<?= e(base_url('index.php')) ?>">ARON</a>
    <nav class="nav">
      <a class="<?= $nav === 'book' ? 'is-active' : '' ?>" href="<?= e(base_url('book.php')) ?>">رزرو نوبت</a>
      <a class="<?= $nav === 'account' ? 'is-active' : '' ?>" href="<?= e(base_url('account.php')) ?>">نوبت‌های من</a>
    </nav>
  </header>
  <main class="main">
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif;
}

function render_footer(): void
{
    $phone = setting('shop_phone', '');
    $address = setting('shop_address', '');
    $maps = setting('shop_maps_url', '');
    ?>
  </main>
  <footer class="site-footer">
    <div class="footer-brand">ARON</div>
    <?php if ($address): ?><p><?= e($address) ?></p><?php endif; ?>
    <?php if ($phone): ?><p><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a></p><?php endif; ?>
    <?php if ($maps): ?><p><a class="maps-link" href="<?= e($maps) ?>" target="_blank" rel="noopener">مسیریابی روی نقشه</a></p><?php endif; ?>
  </footer>
  <script>
    window.ARON_BOOK_BASE = <?= json_encode(rtrim(base_url('book.php'), '/'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= e(base_url('assets/js/app.js?v=ios26lg')) ?>"></script>
</body>
</html>
<?php
}

function render_admin_header(string $title): void
{
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · ادمین Aron</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=ios26lg')) ?>">
</head>
<body class="admin-body">
  <div class="noise" aria-hidden="true"></div>
  <header class="admin-header">
    <a class="brand" href="<?= e(base_url('admin/index.php')) ?>">ARON Admin</a>
    <nav class="admin-nav">
      <a href="<?= e(base_url('admin/index.php')) ?>">نوبت‌ها</a>
      <a href="<?= e(base_url('admin/hours.php')) ?>">ساعات</a>
      <a href="<?= e(base_url('admin/services.php')) ?>">خدمات</a>
      <a href="<?= e(base_url('admin/customers.php')) ?>">مشتریان</a>
      <a href="<?= e(base_url('admin/waitlist.php')) ?>">انتظار</a>
      <a href="<?= e(base_url('admin/stats.php')) ?>">آمار</a>
      <a href="<?= e(base_url('admin/settings.php')) ?>">تنظیمات</a>
      <a href="<?= e(base_url('admin/logout.php')) ?>">خروج</a>
    </nav>
  </header>
  <main class="main admin-main">
    <h1 class="page-title"><?= e($title) ?></h1>
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif;
}

function render_admin_footer(): void
{
    ?>
  </main>
</body>
</html>
<?php
}
