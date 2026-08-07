<?php
require __DIR__ . '/includes/bootstrap.php';

$phone = setting('shop_phone', '');
$address = setting('shop_address', '');

render_header('', ['body_class' => 'home']);
?>
<section class="hero">
  <h1 class="hero-brand">ARON</h1>
  <p>آرایشگاه مردانه — نوبت آنلاین بگیر، بدون تماس اضافه.</p>
  <div class="hero-actions">
    <a class="btn" href="<?= e(base_url('book.php')) ?>">رزرو نوبت</a>
    <a class="btn btn-ghost" href="<?= e(base_url('account.php')) ?>">نوبت‌های من</a>
  </div>
  <?php if ($address || $phone): ?>
  <p class="hero-meta">
    <?php if ($address): ?><?= e($address) ?><?php endif; ?>
    <?php if ($address && $phone): ?> · <?php endif; ?>
    <?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><?= e(persian_digits($phone)) ?></a><?php endif; ?>
  </p>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
