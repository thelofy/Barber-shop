<?php

function render_header(string $title, array $opts = []): void
{
    $shop = setting('shop_name', 'Aron');
    $pageTitle = $title === '' ? $shop : $title . ' · ' . $shop;
    $bodyClass = $opts['body_class'] ?? '';
    $nav = $opts['nav'] ?? '';
    $isHome = str_contains($bodyClass, 'home');
    $showLogout = !empty($opts['show_logout']);
    $GLOBALS['aron_hide_footer'] = !empty($opts['hide_footer']);
    $flash = take_flash();
    $headerClass = $isHome ? 'site-header site-header--home' : 'site-header';
    $mainClass = $isHome ? 'main main--home' : 'main';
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
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=timepick1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=waitlist2')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
  <?php if (!$isHome): ?><div class="noise" aria-hidden="true"></div><?php endif; ?>
  <header class="<?= e($headerClass) ?>">
    <a class="brand" href="<?= e(base_url('index.php')) ?>">ARON</a>
    <?php if (!$isHome): ?>
    <nav class="nav">
      <a class="<?= $nav === 'book' ? 'is-active' : '' ?>" href="<?= e(base_url('book.php')) ?>">رزرو نوبت</a>
      <a class="<?= $nav === 'account' ? 'is-active' : '' ?>" href="<?= e(base_url('account.php')) ?>">نوبت‌های من</a>
      <?php if ($showLogout): ?>
      <a class="nav-logout" href="<?= e(base_url('account.php?logout=1')) ?>">خروج</a>
      <?php endif; ?>
    </nav>
    <?php endif; ?>
  </header>
  <main class="<?= e($mainClass) ?>">
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif;
}

function render_footer(): void
{
    $phone = setting('shop_phone', '');
    $address = setting('shop_address', '');
    $maps = setting('shop_maps_url', '');
    $hideFooter = !empty($GLOBALS['aron_hide_footer']);
    ?>
  </main>
  <?php if (!$hideFooter): ?>
  <footer class="site-footer">
    <div class="footer-brand">ARON</div>
    <?php if ($address): ?><p><?= e($address) ?></p><?php endif; ?>
    <?php if ($phone): ?><p><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a></p><?php endif; ?>
    <?php if ($maps): ?><p><a class="maps-link" href="<?= e($maps) ?>" target="_blank" rel="noopener">مسیریابی روی نقشه</a></p><?php endif; ?>
  </footer>
  <?php endif; ?>
  <script>
    window.ARON_BOOK_BASE = <?= json_encode(rtrim(base_url('book.php'), '/'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= e(base_url('assets/js/fa-datetime.js?v=timepick1')) ?>"></script>
  <script src="<?= e(base_url('assets/js/app.js?v=reschedslots1')) ?>"></script>
</body>
</html>
<?php
}

function render_admin_header(string $title): void
{
    $flash = take_flash();
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $items = [
        ['href' => 'admin/index.php', 'file' => 'index.php', 'label' => 'نوبت‌ها', 'hint' => 'تقویم روز'],
        ['href' => 'admin/hours.php', 'file' => 'hours.php', 'label' => 'ساعات', 'hint' => 'ساعات کاری'],
        ['href' => 'admin/services.php', 'file' => 'services.php', 'label' => 'خدمات', 'hint' => 'لیست خدمات'],
        ['href' => 'admin/customers.php', 'file' => 'customers.php', 'label' => 'مشتریان', 'hint' => 'پرونده‌ها'],
        ['href' => 'admin/waitlist.php', 'file' => 'waitlist.php', 'label' => 'انتظار', 'hint' => 'لیست انتظار'],
        ['href' => 'admin/stats.php', 'file' => 'stats.php', 'label' => 'آمار', 'hint' => 'خلاصه عملکرد'],
        ['href' => 'admin/settings.php', 'file' => 'settings.php', 'label' => 'تنظیمات', 'hint' => 'سالن و پیامک'],
    ];
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <title><?= e($title) ?> · ادمین Aron</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=timepick1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=waitlist2')) ?>">
</head>
<body class="admin-body">
  <div class="noise" aria-hidden="true"></div>
  <div class="admin-menu-backdrop" data-admin-backdrop hidden></div>
  <header class="admin-header" data-admin-header>
    <div class="admin-bar">
      <a class="brand" href="<?= e(base_url('admin/index.php')) ?>">ARON Admin</a>
      <button
        type="button"
        class="admin-menu-btn"
        data-admin-menu-btn
        aria-expanded="false"
        aria-controls="admin-menu"
        aria-label="باز و بسته کردن منو"
      >
        <span class="admin-menu-btn__bars" aria-hidden="true">
          <i></i><i></i><i></i>
        </span>
        <span class="admin-menu-btn__label">منو</span>
      </button>
    </div>
    <nav class="admin-nav" id="admin-menu" data-admin-menu>
      <div class="admin-nav__grid">
        <?php foreach ($items as $item): ?>
          <a
            class="admin-nav__link<?= $script === $item['file'] ? ' is-active' : '' ?>"
            href="<?= e(base_url($item['href'])) ?>"
          >
            <strong><?= e($item['label']) ?></strong>
            <span><?= e($item['hint']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <a class="admin-nav__logout" href="<?= e(base_url('admin/logout.php')) ?>">خروج از پنل</a>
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
  <script src="<?= e(base_url('assets/js/fa-datetime.js?v=timepick1')) ?>"></script>
  <script src="<?= e(base_url('assets/js/app.js?v=reschedslots1')) ?>"></script>
</body>
</html>
<?php
}
