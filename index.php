<?php
require __DIR__ . '/includes/bootstrap.php';

// لندینگ پیج رسمی «be vaght» (به وقت) — ورودی اصلی پلتفرم
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>be vaght · سامانه مدیریت نوبت‌دهی سالن‌های زیبایی و آرایشگاه</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800;900&family=Vazirmatn:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=bv2')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/bevaght.css?v=bv2')) ?>">
</head>
<body class="bevaght-body">

  <!-- ================= HEADER ================= -->
  <header class="bv-header">
    <!-- برند و لوگو (سمت راست در RTL) -->
    <a href="<?= e(base_url('index.php')) ?>" class="bv-brand">
      <svg class="bv-logo-icon" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="24" cy="24" r="22" stroke="#ea7a95" stroke-width="3" stroke-linecap="round" stroke-dasharray="110 30" />
        <circle cx="24" cy="24" r="16" fill="rgba(234, 122, 149, 0.15)" />
        <path d="M24 14V24L30 28" stroke="#ffffff" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="24" cy="24" r="3.2" fill="#ea7a95" />
      </svg>
      <div class="bv-brand-text">
        <span class="bv-brand-en">be vaght</span>
        <span class="bv-brand-fa">به وقت</span>
      </div>
    </a>

    <!-- منوی ناوبری وسط -->
    <ul class="bv-nav-links">
      <li><a href="#" class="bv-nav-link is-active">صفحه اصلی</a></li>
      <li><a href="#features" class="bv-nav-link">ویژگی‌ها</a></li>
      <li><a href="#pricing" class="bv-nav-link">قیمت‌گذاری</a></li>
      <li><a href="#faq" class="bv-nav-link">سوالات متداول</a></li>
      <li><a href="#contact" class="bv-nav-link">تماس با ما</a></li>
    </ul>

    <!-- دکمه ورود به پنل سالن (سمت چپ) -->
    <a href="<?= e(base_url('admin/login.php')) ?>" class="bv-btn-login">
      ورود به پنل سالن
    </a>
  </header>

  <!-- ================= HERO SECTION ================= -->
  <section class="bv-hero-section">
    <div class="bv-hero-overlay"></div>
    <div class="bv-hero-container">
      
      <!-- ستون متن و دکمه‌ها (راست در RTL) -->
      <div class="bv-hero-content">
        <span class="bv-hero-kicker">سامانه مدیریت نوبت‌دهی سالن‌های زیبایی و آرایشگاه</span>

        <div class="bv-hero-brand-row">
          <svg class="bv-logo-icon" viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="22" stroke="#ea7a95" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="110 30" />
            <circle cx="24" cy="24" r="16" fill="rgba(234, 122, 149, 0.2)" />
            <path d="M24 14V24L30 28" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
            <circle cx="24" cy="24" r="3.5" fill="#ea7a95" />
          </svg>
          <span class="bv-hero-brand-name">be vaght</span>
          <span class="bv-hero-brand-fa">به وقت</span>
        </div>

        <h1 class="bv-hero-title">نوبت‌گیری را هوشمندانه تجربه کنید</h1>

        <p class="bv-hero-desc">
          با be vaght، مدیریت سالن شما ساده‌تر، حرفه‌ای‌تر و سودآورتر می‌شود. از نوبت‌دهی تا محاسبه پورسانت پرسنل، همه چیز در یک سیستم یکپارچه.
        </p>

        <div class="bv-hero-actions">
          <a href="<?= e(base_url('register.php')) ?>" class="bv-btn-primary">
            <span>درخواست دمو رایگان</span>
            <span>➔</span>
          </a>
          <a href="#features" class="bv-btn-secondary">
            مشاهده ویژگی‌ها
          </a>
        </div>

        <div class="bv-trust-badges">
          <div class="bv-trust-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/></svg>
            <span>نسخه ابری (SaaS)</span>
          </div>
          <div class="bv-trust-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a9 9 0 0118 0v6"/><path d="M21 19a2 2 0 01-2 2h-1a2 2 0 01-2-2v-3a2 2 0 012-2h3zM3 19a2 2 0 002 2h1a2 2 0 002-2v-3a2 2 0 00-2-2H3z"/></svg>
            <span>پشتیبانی مداوم</span>
          </div>
          <div class="bv-trust-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>امن و قابل اعتماد</span>
          </div>
        </div>
      </div>

      <!-- ستون موکاپ لپ‌تاپ و موبایل (چپ در RTL) -->
      <div class="bv-hero-visual">
        <img src="<?= e(base_url('assets/img/bevaght/hero-devices.jpg')) ?>" alt="be vaght پنل دسکتاپ و اپلیکیشن سالن">
      </div>

    </div>
  </section>

  <!-- ================= 5 CARDS STRIP (Right-to-Left order matching image) ================= -->
  <section id="features" class="bv-cards-strip-section">
    <div class="bv-cards-grid">

      <!-- کارت ۱ (راست): گزارش‌های مالی -->
      <div class="bv-feature-card">
        <div class="bv-card-icon-bubble">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        </div>
        <h3>گزارش‌های مالی</h3>
        <p>محاسبه خودکار پورسانت و گزارش سود سالن</p>
      </div>

      <!-- کارت ۲: باشگاه مشتریان -->
      <div class="bv-feature-card">
        <div class="bv-card-icon-bubble">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
        </div>
        <h3>باشگاه مشتریان</h3>
        <p>پیامک‌های هوشمند، تخفیف تولد و بازگشت خودکار مشتریان</p>
      </div>

      <!-- کارت ۳: پرداخت بیعانه -->
      <div class="bv-feature-card">
        <div class="bv-card-icon-bubble">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        </div>
        <h3>پرداخت بیعانه</h3>
        <p>اتصال به درگاه‌های امن و صدور رسید پرداخت</p>
      </div>

      <!-- کارت ۴: نوبت‌دهی هوشمند -->
      <div class="bv-feature-card">
        <div class="bv-card-icon-bubble">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        </div>
        <h3>نوبت‌دهی هوشمند</h3>
        <p>انتخاب آرایشگر، زمان‌بندی دقیق و رزرو آنلاین</p>
      </div>

      <!-- کارت ۵ (چپ): مدیریت پرسنل -->
      <div class="bv-feature-card">
        <div class="bv-card-icon-bubble">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
        </div>
        <h3>مدیریت پرسنل</h3>
        <p>تعیین درصد پورسانت، ساعات کاری و تقویم اختصاصی هر پرسنل</p>
      </div>

    </div>
  </section>

  <!-- ================= DUAL ENGINE SECTION (Women on Right, Men on Left) ================= -->
  <section class="bv-dual-engine-section">
    <div class="bv-dual-container">
      <div class="bv-dual-split-card">

        <!-- سمت بانوان (راست در RTL) -->
        <div class="bv-dual-side bv-dual-side--women">
          <div class="bv-dual-content">
            <h2 class="bv-dual-title">موتور دوگانه<br>مردانه / زنانه</h2>
            <p class="bv-dual-desc">یک سیستم، دو دنیای متفاوت با تم و امکانات اختصاصی</p>
            <div class="bv-dual-actions">
              <a href="<?= e(base_url('index.php?salon=shabnam-beauty')) ?>" class="bv-btn-dual-women">
                <span>قالب زنانه</span>
                <span>➔</span>
              </a>
              <div class="bv-palette-dots">
                <span class="bv-dot" style="background:#a53655"></span>
                <span class="bv-dot" style="background:#d96887"></span>
                <span class="bv-dot" style="background:#ea97ad"></span>
                <span class="bv-dot" style="background:#fce0e8"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- دایره سوییچ وسط -->
        <div class="bv-dual-center-badge" aria-hidden="true">
          ↔
        </div>

        <!-- سمت آقایان (چپ در RTL) -->
        <div class="bv-dual-side bv-dual-side--men">
          <div class="bv-dual-content">
            <h2 class="bv-dual-title">موتور دوگانه<br>مردانه / زنانه</h2>
            <p class="bv-dual-desc">یک سیستم، دو دنیای متفاوت با تم و امکانات اختصاصی</p>
            <div class="bv-dual-actions">
              <a href="<?= e(base_url('index.php?salon=aron-barber')) ?>" class="bv-btn-dual-men">
                <span>قالب مردانه</span>
                <span>➔</span>
              </a>
              <div class="bv-palette-dots">
                <span class="bv-dot" style="background:#141012"></span>
                <span class="bv-dot" style="background:#32272a"></span>
                <span class="bv-dot" style="background:#c69055"></span>
                <span class="bv-dot" style="background:#eed5b7"></span>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ================= MOBILE APP EXPERIENCE (Content on Right, Visual on Left) ================= -->
  <section class="bv-mobile-section">
    <div class="bv-mobile-container">

      <!-- ستون توضیحات و چک‌لیست (راست در RTL) -->
      <div class="bv-mobile-content">
        <span class="bv-mobile-kicker">رابط کاربری مدرن و آسان</span>
        <h2 class="bv-mobile-title">تجربه‌ای لذت‌بخش برای شما و مشتریان سالن‌تان</h2>
        <p class="bv-mobile-desc">
          با اپلیکیشن و پنل مدیریتی be vaght، همه چیز در دسترس شماست. از نوبت‌دهی سریع تا مدیریت کامل سالن، فقط در چند کلیک.
        </p>

        <ul class="bv-checklist">
          <li class="bv-check-item">
            <span class="bv-check-icon">✓</span>
            <span>طراحی مدرن و کاربرپسند</span>
          </li>
          <li class="bv-check-item">
            <span class="bv-check-icon">✓</span>
            <span>قابل نصب روی موبایل (PWA)</span>
          </li>
          <li class="bv-check-item">
            <span class="bv-check-icon">✓</span>
            <span>دسترسی از هر مکان و در هر زمان</span>
          </li>
          <li class="bv-check-item">
            <span class="bv-check-icon">✓</span>
            <span>دمو آنلاین با اطلاعات نمونه</span>
          </li>
        </ul>

        <a href="<?= e(base_url('index.php?salon=aron-barber')) ?>" class="bv-btn-demo">
          <span>مشاهده دمو آنلاین</span>
          <span style="font-size:0.8rem">▶</span>
        </a>
      </div>

      <!-- ستون موکاپ ۳ گوشی (چپ در RTL) -->
      <div class="bv-mobile-visual">
        <img src="<?= e(base_url('assets/img/bevaght/mobile-showcase.jpg')) ?>" alt="be vaght اپلیکیشن نوبت‌دهی موبایل">
      </div>

    </div>
  </section>

  <!-- ================= BOTTOM CTA BANNER ================= -->
  <section class="bv-cta-section">
    <div class="bv-cta-overlay"></div>
    <div class="bv-cta-content">
      <span class="bv-cta-pill">آماده برای آینده</span>
      <h2 class="bv-cta-title">همین حالا سالن خود را حرفه‌ای‌تر مدیریت کنید</h2>
      <p class="bv-cta-sub">be vaght، انتخاب هوشمندانه سالن‌های مدرن</p>
      <a href="<?= e(base_url('register.php')) ?>" class="bv-btn-primary" style="font-size:1.05rem;padding:0.95rem 2.4rem">
        <span>درخواست مشاوره و دموی رایگان</span>
        <span>➔</span>
      </a>
    </div>
    <div class="bv-calligraphy" aria-hidden="true">
      ...به وقت توست
    </div>
  </section>

  <!-- ================= FOOTER ================= -->
  <footer class="bv-footer">
    <div class="bv-footer-container">
      
      <!-- برند و لوگو فوتر -->
      <div class="bv-brand">
        <svg class="bv-logo-icon" viewBox="0 0 48 48" fill="none" style="width:36px;height:36px">
          <circle cx="24" cy="24" r="22" stroke="#ea7a95" stroke-width="3" stroke-linecap="round" stroke-dasharray="110 30" />
          <path d="M24 14V24L30 28" stroke="#ffffff" stroke-width="2.8" stroke-linecap="round" />
          <circle cx="24" cy="24" r="3.2" fill="#ea7a95" />
        </svg>
        <div class="bv-brand-text">
          <span class="bv-brand-en" style="font-size:1.2rem">be vaght</span>
          <span class="bv-brand-fa" style="font-size:0.75rem">به وقت</span>
        </div>
      </div>

      <!-- لینک‌های فوتر -->
      <ul class="bv-footer-links">
        <li><a href="#">صفحه اصلی</a></li>
        <li><a href="#features">ویژگی‌ها</a></li>
        <li><a href="#pricing">قیمت‌گذاری</a></li>
        <li><a href="#faq">سوالات متداول</a></li>
        <li><a href="#contact">تماس با ما</a></li>
      </ul>

      <!-- شبکه‌های اجتماعی -->
      <div class="bv-footer-socials">
        <a href="#" aria-label="اینستاگرام">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
        </a>
        <a href="#" aria-label="تلگرام">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.121l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.536-.196 1.006.128.832.942z"/></svg>
        </a>
        <a href="#" aria-label="لینکدین">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
        </a>
      </div>

      <div class="bv-copyright">
        © 2025 be vaght. All rights reserved.
      </div>
    </div>
  </footer>

</body>
</html>
