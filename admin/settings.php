<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? 'shop';

    if ($action === 'shop') {
        foreach (['shop_name', 'shop_phone', 'shop_address', 'shop_maps_url'] as $key) {
            set_setting($key, trim($_POST[$key] ?? ''));
        }
        set_setting('cancel_hours_before', (string) max(1, (int) ($_POST['cancel_hours_before'] ?? 4)));
        set_setting('reminder_hours_before', (string) max(1, (int) ($_POST['reminder_hours_before'] ?? 2)));
        set_setting('booking_days_ahead', (string) max(1, (int) ($_POST['booking_days_ahead'] ?? 14)));
        set_setting('min_hours_before_book', (string) max(0, (int) ($_POST['min_hours_before_book'] ?? 2)));
        flash('ok', 'تنظیمات ذخیره شد.');
        redirect('admin/settings.php');
    }

    if ($action === 'password') {
        $p1 = $_POST['password'] ?? '';
        $p2 = $_POST['password2'] ?? '';
        if (strlen($p1) < 6 || $p1 !== $p2) {
            flash('error', 'رمز باید حداقل ۶ کاراکتر و تکراری یکسان باشد.');
            redirect('admin/settings.php');
        }
        $hash = password_hash($p1, PASSWORD_DEFAULT);
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([$hash, (int) $_SESSION['admin_id']]);
        flash('ok', 'رمز عوض شد.');
        redirect('admin/settings.php');
    }
}

render_admin_header('تنظیمات');
?>
<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="shop">
  <label>نام سالن<input type="text" name="shop_name" value="<?= e(setting('shop_name', 'Aron')) ?>"></label>
  <label>تلفن<input type="text" name="shop_phone" value="<?= e(setting('shop_phone', '')) ?>"></label>
  <label>آدرس<input type="text" name="shop_address" value="<?= e(setting('shop_address', '')) ?>"></label>
  <label>لینک گوگل‌مپ (مسیریابی)
    <input type="url" name="shop_maps_url" value="<?= e(setting('shop_maps_url', '')) ?>">
  </label>
  <label>مهلت کنسل مشتری (ساعت قبل)
    <input type="number" name="cancel_hours_before" value="<?= e((string) setting_int('cancel_hours_before', 4)) ?>" min="1">
  </label>
  <label>یادآوری پیامک (ساعت قبل)
    <input type="number" name="reminder_hours_before" value="<?= e((string) setting_int('reminder_hours_before', 2)) ?>" min="1">
  </label>
  <label>چند روز جلوتر قابل رزرو
    <input type="number" name="booking_days_ahead" value="<?= e((string) setting_int('booking_days_ahead', 14)) ?>" min="1">
  </label>
  <label>حداقل فاصله تا نوبت برای رزرو جدید (ساعت)
    <input type="number" name="min_hours_before_book" value="<?= e((string) setting_int('min_hours_before_book', 2)) ?>" min="0">
  </label>
  <button class="btn" type="submit">ذخیره</button>
</form>

<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="password">
  <h2>تغییر رمز ادمین</h2>
  <label>رمز جدید<input type="password" name="password" required minlength="6"></label>
  <label>تکرار رمز<input type="password" name="password2" required minlength="6"></label>
  <button class="btn" type="submit">عوض کردن رمز</button>
</form>

<div class="panel">
  <h2>پیامک</h2>
  <p class="muted">فعال‌سازی Melipayamak از فایل <code>config/config.php</code> انجام می‌شود (<code>sms.enabled = true</code>).</p>
</div>
<?php render_admin_footer(); ?>
