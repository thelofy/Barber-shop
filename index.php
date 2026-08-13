<?php
require __DIR__ . '/includes/bootstrap.php';

$phone = setting('shop_phone', '');
$address = setting('shop_address', '');

render_header('', ['body_class' => 'home', 'hide_footer' => true]);
?>
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <img
      class="hero-bg__img"
      src="<?= e(base_url('assets/img/hero-barber.jpg')) ?>"
      alt=""
      width="1100"
      height="733"
      decoding="async"
      fetchpriority="high"
    >
    <div class="hero-bg__blur"></div>
    <div class="hero-bg__shade"></div>
  </div>

  <div class="hero-stage">
    <div class="hero-panel">
      <h1 class="hero-brand">ARON</h1>
      <div class="hero-ig">
        <?php render_instagram_badge('chip'); ?>
      </div>
      <p class="hero-lead">آرایشگاه مردانه — نوبت آنلاین بگیر، بدون تماس اضافه.</p>
      <div class="hero-actions">
        <a class="btn btn-amber" href="<?= e(base_url('book.php')) ?>">رزرو نوبت</a>
        <a class="btn btn-glass" href="<?= e(base_url('account.php')) ?>">نوبت‌های من</a>
      </div>
    </div>

    <?php if ($address || $phone): ?>
    <div class="hero-meta-bubble">
      <?php if ($address): ?><span><?= e($address) ?></span><?php endif; ?>
      <?php if ($address && $phone): ?><span class="hero-meta-dot" aria-hidden="true">·</span><?php endif; ?>
      <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php render_footer(); ?>
