<?php
require __DIR__ . '/includes/bootstrap.php';

$salon = require_salon();

$isWomen = ($salon['gender'] === 'women');
$phone = $salon['phone'];
$address = $salon['address'];
$bookUrl = salon_url($salon['slug'], 'book.php');
$accountUrl = salon_url($salon['slug'], 'account.php');

render_header('', ['body_class' => 'home', 'hide_footer' => false]);
?>
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <div class="hero-bg__blur"></div>
    <div class="hero-bg__shade"></div>
  </div>

  <div class="hero-stage">
    <div class="hero-panel">
      <div style="margin-bottom:0.75rem">
        <span class="demo-badge"><?= $isWomen ? '💅 لاین تخصصی بانوان' : '💈 باربرکلاب تخصصی آقایان' ?></span>
      </div>
      <h1 class="hero-brand"><?= e($salon['name']) ?></h1>
      <p class="hero-lead">
        <?= $isWomen 
          ? 'مجموعه زیبایی و اسپا — رزرو آنلاین خدمات با بهترین متخصصین و استایلیست‌ها.'
          : 'آرایشگاه و استایل مردانه — نوبت آنلاین بگیر، بدون معطلی و تماس اضافه.' ?>
      </p>
      <div class="hero-actions">
        <a class="btn btn-amber" href="<?= e($bookUrl) ?>">رزرو آنلاین نوبت</a>
        <a class="btn btn-glass" href="<?= e($accountUrl) ?>">پیگیری نوبت‌های من</a>
      </div>
      <?php if (!empty($salon['instagram'])): ?>
      <div class="hero-ig" style="margin-top:1.5rem">
        <?php render_instagram_badge(); ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($address || $phone): ?>
    <div class="hero-meta-bubble" style="margin-top:2rem">
      <?php if ($address): ?><span><?= e($address) ?></span><?php endif; ?>
      <?php if ($address && $phone): ?><span class="hero-meta-dot" aria-hidden="true">·</span><?php endif; ?>
      <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php
render_footer();
