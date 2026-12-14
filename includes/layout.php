<?php

/**
 * Instagram follow CTA for home landing (single prominent placement).
 * Username comes from admin settings → shop_instagram.
 */
function render_instagram_badge(): void
{
    $username = normalize_instagram_username((string) setting('shop_instagram', 'aron_barber'));
    if ($username === '') {
        return;
    }
    $web = 'https://instagram.com/' . $username;
    $shop = setting('shop_name', 'Aron') ?: 'Aron';
    ?>
  <a
    class="ig-follow"
    href="<?= e($web) ?>"
    target="_blank"
    rel="noopener noreferrer"
    data-ig-deep-link
    data-ig-user="<?= e($username) ?>"
    aria-label="اینستاگرام <?= e($shop) ?> — @<?= e($username) ?>"
  >
    <span class="ig-follow__glow" aria-hidden="true"></span>
    <span class="ig-follow__mark" aria-hidden="true">
      <span class="ig-follow__live">
        <span class="ig-follow__ping"></span>
        <span class="ig-follow__dot"></span>
      </span>
      <svg class="ig-follow__icon" width="22" height="22" viewBox="0 0 24 24" focusable="false">
        <defs>
          <linearGradient id="ig-grad-follow" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#f09433"/>
            <stop offset="25%" stop-color="#e6683c"/>
            <stop offset="50%" stop-color="#dc2743"/>
            <stop offset="75%" stop-color="#cc2366"/>
            <stop offset="100%" stop-color="#bc1888"/>
          </linearGradient>
        </defs>
        <path fill="url(#ig-grad-follow)" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
      </svg>
    </span>
    <span class="ig-follow__copy">
      <span class="ig-follow__label">ما را در اینستاگرام دنبال کنید</span>
      <span class="ig-follow__handle" dir="ltr">@<?= e($username) ?></span>
    </span>
    <span class="ig-follow__chev" aria-hidden="true">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
        <path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </span>
  </a>
    <?php
}

function render_header(string $title, array $opts = []): void
{
    $salon = current_salon();
    $shop = $salon ? $salon['name'] : 'Aron — پلتفرم نوبت‌دهی سالن‌ها';
    $pageTitle = $title === '' ? $shop : $title . ' · ' . $shop;
    
    $genderTheme = $salon ? ('theme-' . $salon['gender']) : 'theme-saas';
    $customBodyClass = $opts['body_class'] ?? '';
    $bodyClass = trim("{$genderTheme} {$customBodyClass}");
    
    $nav = $opts['nav'] ?? '';
    $isHome = str_contains($customBodyClass, 'home') || str_contains($customBodyClass, 'saas-landing');
    $showLogout = !empty($opts['show_logout']);
    $GLOBALS['aron_hide_footer'] = !empty($opts['hide_footer']);
    $flash = take_flash();
    $headerClass = $isHome ? 'site-header site-header--home' : 'site-header';
    $mainClass = $isHome ? 'main main--home' : 'main';
    
    // لینک‌های مرتبط با سالن
    $homeUrl = $salon ? salon_url($salon['slug'], 'index.php') : base_url('index.php');
    $bookUrl = $salon ? salon_url($salon['slug'], 'book.php') : base_url('index.php#demos');
    $accountUrl = $salon ? salon_url($salon['slug'], 'account.php') : base_url('admin/login.php');
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=1">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <title><?= e($pageTitle) ?></title>
  <link rel="preload" href="<?= e(base_url('assets/css/style.css?v=saas1')) ?>" as="style">
  <link rel="preload" href="<?= e(base_url('assets/fonts/estedad-arabic-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=saas1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=saas1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/saas-themes.css?v=saas1')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
  <div class="noise" aria-hidden="true"></div>
  <header class="<?= e($headerClass) ?>">
    <a class="brand" href="<?= e($homeUrl) ?>">
      <?= $salon ? e($salon['name']) : 'ARON <span class="badge-saas">SaaS</span>' ?>
    </a>
    <nav class="nav">
      <?php if ($salon): ?>
        <a class="<?= $nav === 'book' ? 'is-active' : '' ?>" href="<?= e($bookUrl) ?>">رزرو نوبت</a>
        <a class="<?= $nav === 'account' ? 'is-active' : '' ?>" href="<?= e($accountUrl) ?>">نوبت‌های من</a>
        <?php if ($showLogout): ?>
        <a class="nav-logout" href="<?= e(salon_url($salon['slug'], 'account.php?logout=1')) ?>">خروج</a>
        <?php endif; ?>
      <?php else: ?>
        <a class="<?= $nav === 'demos' ? 'is-active' : '' ?>" href="<?= e(base_url('index.php#demos')) ?>">مشاهده دموها</a>
        <a class="<?= $nav === 'register' ? 'is-active' : '' ?>" href="<?= e(base_url('register.php')) ?>" style="color:var(--amber);font-weight:700">ثبت سالن جدید</a>
        <a class="<?= $nav === 'login' ? 'is-active' : '' ?>" href="<?= e(base_url('admin/login.php')) ?>">ورود مدیران</a>
      <?php endif; ?>
    </nav>
  </header>
  <main class="<?= e($mainClass) ?>">
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif;
}

function render_footer(): void
{
    $salon = current_salon();
    $shop = $salon ? $salon['name'] : 'سامانه نوبت‌دهی هوشمند آرون (Aron)';
    $phone = $salon ? $salon['phone'] : setting('shop_phone', '');
    $address = $salon ? $salon['address'] : setting('shop_address', '');
    $maps = $salon ? $salon['map_link'] : setting('shop_maps_url', '');
    $hideFooter = !empty($GLOBALS['aron_hide_footer']);
    ?>
  </main>
  <?php if (!$hideFooter): ?>
  <footer class="site-footer">
    <div class="footer-brand"><?= e($shop) ?></div>
    <?php if ($address): ?><p><?= e($address) ?></p><?php endif; ?>
    <?php if ($phone): ?><p><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a></p><?php endif; ?>
    <?php if ($maps): ?><p><a class="maps-link" href="<?= e($maps) ?>" target="_blank" rel="noopener">مسیریابی روی نقشه</a></p><?php endif; ?>
    <?php if ($salon): ?>
      <p style="margin-top:1rem;font-size:0.8rem;opacity:0.65">
        قدرت‌گرفته از <a href="<?= e(base_url('index.php')) ?>" style="color:inherit;text-decoration:underline">پلتفرم سالن‌های آرون</a>
      </p>
    <?php endif; ?>
  </footer>
  <?php endif; ?>
  <?php
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $isHomePage = $script === 'index.php';
    $needAppJs = !$isHomePage;
    $needFaDt = in_array($script, ['book.php', 'account.php'], true);
  ?>
  <?php if ($isHomePage): ?>
  <script src="<?= e(base_url('assets/js/instagram.js?v=fast11')) ?>" defer></script>
  <?php endif; ?>
  <?php if ($needAppJs): ?>
  <script>
    window.ARON_BOOK_BASE = <?= json_encode(rtrim(base_url('book.php'), '/'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <?php if ($needFaDt): ?>
  <script src="<?= e(base_url('assets/js/fa-datetime.js?v=fast11')) ?>" defer></script>
  <?php endif; ?>
  <script src="<?= e(base_url('assets/js/app.js?v=fast11')) ?>" defer></script>
  <?php endif; ?>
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
        ['href' => 'admin/staff.php', 'file' => 'staff.php', 'label' => 'پرسنل', 'hint' => 'مدیریت و پورسانت'],
        ['href' => 'admin/hours.php', 'file' => 'hours.php', 'label' => 'ساعات', 'hint' => 'ساعات کاری'],
        ['href' => 'admin/services.php', 'file' => 'services.php', 'label' => 'خدمات', 'hint' => 'لیست خدمات'],
        ['href' => 'admin/customers.php', 'file' => 'customers.php', 'label' => 'مشتریان', 'hint' => 'پرونده‌ها'],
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
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=fast11')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=fast11')) ?>">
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
  <script src="<?= e(base_url('assets/js/fa-datetime.js?v=fast11')) ?>" defer></script>
  <script src="<?= e(base_url('assets/js/app.js?v=fast11')) ?>" defer></script>
</body>
</html>
<?php
}
