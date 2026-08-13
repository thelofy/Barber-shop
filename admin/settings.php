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
        $ig = normalize_instagram_username((string) ($_POST['shop_instagram'] ?? ''));
        set_setting('shop_instagram', $ig);
        $adminPhoneRaw = trim((string) ($_POST['admin_phone'] ?? ''));
        $adminPhone = $adminPhoneRaw !== '' ? (normalize_phone($adminPhoneRaw) ?? '') : '';
        if ($adminPhoneRaw !== '' && $adminPhone === '') {
            flash('error', 'شماره موبایل ادمین معتبر نیست. مثال: ۰۹۱۲۳۴۵۶۷۸۹');
            redirect('admin/settings.php');
        }
        set_setting('admin_phone', $adminPhone);
        set_setting('cancel_hours_before', (string) max(1, (int) ($_POST['cancel_hours_before'] ?? 4)));
        set_setting('reminder_hours_before', (string) max(1, (int) ($_POST['reminder_hours_before'] ?? 2)));
        set_setting('booking_days_ahead', (string) max(1, (int) ($_POST['booking_days_ahead'] ?? 14)));
        set_setting('min_hours_before_book', (string) max(0, (int) ($_POST['min_hours_before_book'] ?? 2)));
        flash('ok', 'تنظیمات ذخیره شد.');
        redirect('admin/settings.php');
    }

    if ($action === 'sms_templates') {
        foreach (array_keys(Sms::templateDefs()) as $key) {
            $text = trim((string) ($_POST['tpl'][$key] ?? ''));
            if ($text === '') {
                $text = Sms::templateDefs()[$key]['default'];
            }
            // محدود کردن طول معقول پیامک
            if (mb_strlen($text) > 900) {
                $text = mb_substr($text, 0, 900);
            }
            set_setting('sms_tpl_' . $key, $text);
            set_setting('sms_on_' . $key, !empty($_POST['tpl_on'][$key]) ? '1' : '0');
        }
        flash('ok', 'تنظیمات پیامک‌ها ذخیره شد.');
        redirect('admin/settings.php#sms-templates');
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

$smsEnabled = !empty($GLOBALS['config']['sms']['enabled']);
$tplDefs = Sms::templateDefs();

render_admin_header('تنظیمات');
?>
<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="shop">
  <label>نام سالن<input type="text" name="shop_name" value="<?= e(setting('shop_name', 'Aron')) ?>"></label>
  <label>تلفن سالن (نمایش به مشتری)
    <input type="text" name="shop_phone" value="<?= e(setting('shop_phone', '')) ?>" dir="ltr" inputmode="tel">
  </label>
  <label>شماره موبایل ادمین (دریافت پیامک رزرو)
    <input
      type="text"
      name="admin_phone"
      value="<?= e(setting('admin_phone', setting('shop_phone', '') ?? '') ?? '') ?>"
      placeholder="09123456789"
      dir="ltr"
      inputmode="tel"
      autocomplete="tel"
    >
    <span class="field-hint muted">وقتی مشتری درخواست نوبت می‌دهد، پیامک اطلاع به این شماره می‌رود. اگر خالی باشد از تلفن سالن استفاده می‌شود.</span>
  </label>
  <label>آدرس<input type="text" name="shop_address" value="<?= e(setting('shop_address', '')) ?>"></label>
  <label>لینک گوگل‌مپ (مسیریابی)
    <input type="url" name="shop_maps_url" value="<?= e(setting('shop_maps_url', '')) ?>">
  </label>
  <label>آیدی اینستاگرام (بدون @)
    <input
      type="text"
      name="shop_instagram"
      value="<?= e(setting('shop_instagram', 'aron_barber')) ?>"
      placeholder="aron_barber"
      dir="ltr"
      autocomplete="off"
      spellcheck="false"
      maxlength="120"
    >
    <span class="field-hint muted">آیدی، @یوزرنیم یا لینک کامل صفحه. خالی بگذارید تا دکمه اینستاگرام در صفحه اصلی مخفی شود.</span>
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

<section class="panel sms-templates" id="sms-templates">
  <h2>متن پیامک‌ها</h2>
  <p class="muted sms-templates__lead">
    برای هر موقعیت یک متن بنویسید. با سوئیچ «فعال»، ارسال همان نوع پیامک را روشن یا خاموش کنید تا در مصرف پنل پیامکی صرفه‌جویی شود.
    <?= $smsEnabled
      ? 'ارسال واقعی فعال است.'
      : 'فعلاً حالت تست است؛ فعال‌سازی Melipayamak از <code>config/config.php</code> (<code>sms.enabled = true</code>).' ?>
  </p>
  <div class="sms-vars-help">
    <strong>متغیرهای قابل استفاده:</strong>
    <code>{name}</code>
    <code>{phone}</code>
    <code>{service}</code>
    <code>{date}</code>
    <code>{time}</code>
    <code>{when}</code>
    <code>{code}</code>
    <code>{new_date}</code>
    <code>{new_time}</code>
    <code>{url}</code>
    <code>{maps}</code>
    <code>{shop}</code>
  </div>

  <form method="post" class="sms-templates__form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="sms_templates">
    <?php foreach ($tplDefs as $key => $def):
      $on = Sms::isEnabled($key);
    ?>
      <article class="sms-tpl<?= $on ? '' : ' is-off' ?>">
        <header class="sms-tpl__head">
          <div>
            <h3><?= e($def['label']) ?></h3>
            <p class="muted"><?= e($def['hint']) ?></p>
          </div>
          <label class="sms-tpl__toggle">
            <input type="hidden" name="tpl_on[<?= e($key) ?>]" value="0">
            <input
              type="checkbox"
              name="tpl_on[<?= e($key) ?>]"
              value="1"
              <?= $on ? 'checked' : '' ?>
              data-sms-toggle
            >
            <span class="sms-tpl__toggle-ui" aria-hidden="true">
              <span class="sms-tpl__toggle-thumb"></span>
              <span class="sms-tpl__toggle-on">فعال</span>
              <span class="sms-tpl__toggle-off">غیرفعال</span>
            </span>
          </label>
        </header>
        <p class="sms-tpl__vars"><?= e($def['vars']) ?></p>
        <?php if (!$on): ?>
          <p class="sms-tpl__off-note">ارسال این پیامک خاموش است — متن ذخیره می‌شود ولی برای مشتری/ادمین نمی‌رود.</p>
        <?php endif; ?>
        <label class="sms-tpl__field">
          <span class="visually-hidden"><?= e($def['label']) ?></span>
          <textarea name="tpl[<?= e($key) ?>]" rows="5" maxlength="900"><?= e(Sms::template($key)) ?></textarea>
        </label>
      </article>
    <?php endforeach; ?>
    <button class="btn btn-block" type="submit">ذخیره متن و وضعیت پیامک‌ها</button>
  </form>
</section>
<?php render_admin_footer(); ?>
<script>
document.querySelectorAll('[data-sms-toggle]').forEach((box) => {
  box.addEventListener('change', () => {
    const card = box.closest('.sms-tpl');
    if (!card) return;
    card.classList.toggle('is-off', !box.checked);
    let note = card.querySelector('.sms-tpl__off-note');
    if (!box.checked && !note) {
      note = document.createElement('p');
      note.className = 'sms-tpl__off-note';
      note.textContent = 'ارسال این پیامک خاموش است — متن ذخیره می‌شود ولی برای مشتری/ادمین نمی‌رود.';
      const vars = card.querySelector('.sms-tpl__vars');
      if (vars) vars.after(note);
    } else if (box.checked && note) {
      note.remove();
    }
  });
});
</script>
