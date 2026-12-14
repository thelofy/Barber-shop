<?php
require __DIR__ . '/includes/bootstrap.php';

$error = '';
$success = false;

if (is_post()) {
    $name = trim($_POST['salon_name'] ?? '');
    $gender = trim($_POST['gender'] ?? 'men');
    $slug = strtolower(trim($_POST['slug'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // تبدیل کاراکترهای نامناسب اسلاگ به دش
    $slug = preg_replace('/[^a-z0-9\-]/', '-', $slug);
    $slug = trim($slug, '-');

    if ($name === '' || $slug === '' || $phone === '' || $username === '' || $password === '') {
        $error = 'لطفاً تمام فیلدهای ستاره‌دار را تکمیل کنید.';
    } elseif (!in_array($gender, ['men', 'women'], true)) {
        $error = 'نوع سالن نامعتبر است.';
    } elseif (strlen($password) < 6) {
        $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد.';
    } else {
        // بررسی تکراری نبودن اسلاگ
        $stmt = db()->prepare('SELECT id FROM salons WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $error = "آدرس اختصاصی «{$slug}» قبلاً رزرو شده است. لطفاً نام دیگری انتخاب کنید.";
        } else {
            // بررسی تکراری نبودن نام کاربری
            $uStmt = db()->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $uStmt->execute([$username]);
            if ($uStmt->fetch()) {
                $error = "این نام کاربری قبلاً استفاده شده است.";
            } else {
                // ثبت سالن جدید
                $themePreset = ($gender === 'women') ? 'women-luxury-rose' : 'men-dark-gold';
                $sIns = db()->prepare(
                    'INSERT INTO salons (slug, name, gender, phone, address, theme_preset) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $sIns->execute([$slug, $name, $gender, $phone, $city, $themePreset]);
                $salonId = (int) db()->lastInsertId();

                // ثبت ادمین سالن
                $passHash = password_hash($password, PASSWORD_DEFAULT);
                $aIns = db()->prepare(
                    'INSERT INTO admins (salon_id, username, password_hash, role) VALUES (?, ?, ?, ?)'
                );
                $aIns->execute([$salonId, $username, $passHash, 'owner']);
                $adminId = (int) db()->lastInsertId();

                // ثبت تنظیمات پیش‌فرض
                $defaults = [
                    'shop_name' => $name,
                    'shop_phone' => $phone,
                    'shop_address' => $city,
                    'default_slot_minutes' => ($gender === 'women' ? '45' : '60'),
                    'cancel_hours_before' => '4',
                    'reminder_hours_before' => '2',
                    'booking_days_ahead' => '14',
                    'min_hours_before_book' => '2',
                    'pending_expire_hours' => '6',
                ];
                $setStmt = db()->prepare('INSERT INTO settings (salon_id, setting_key, setting_value) VALUES (?, ?, ?)');
                foreach ($defaults as $k => $v) {
                    $setStmt->execute([$salonId, $k, $v]);
                }

                // ثبت خدمات پیش‌فرض منطبق بر جنسیت
                if ($gender === 'women') {
                    $services = [
                        ['کوپ ژورنالی و براشینگ', 45, 300000],
                        ['رنگ و بالیاژ تخصصی', 120, 1800000],
                        ['کاشت و ژلیش ناخن', 75, 400000],
                        ['اکستنشن مژه کلاسیک', 90, 500000],
                    ];
                    $defaultStaff = ['خانم سارا رضایی', 'مدیر و استایلیست ارشد'];
                } else {
                    $services = [
                        ['هیرکات و استایل مو', 45, 200000],
                        ['فید و خط‌زنی حرفه‌ای', 35, 150000],
                        ['اصلاح تخصصی ریش', 30, 100000],
                        ['پاکسازی پوست و اسکراب', 45, 250000],
                    ];
                    $defaultStaff = ['آقای علی حسینی', 'استایلیست و آرایشگر ارشد'];
                }

                $svIns = db()->prepare('INSERT INTO services (salon_id, name, duration_minutes, price, sort_order) VALUES (?, ?, ?, ?, ?)');
                foreach ($services as $idx => $sv) {
                    $svIns->execute([$salonId, $sv[0], $sv[1], $sv[2], $idx + 1]);
                }

                // ثبت پرسنل اولیه
                $stIns = db()->prepare('INSERT INTO staff (salon_id, name, specialty, commission_rate, sort_order) VALUES (?, ?, ?, ?, 1)');
                $stIns->execute([$salonId, $defaultStaff[0], $defaultStaff[1], 60]);

                // ثبت ساعت کاری پیش‌فرض (شنبه تا پنجشنبه 10 تا 21)
                $whIns = db()->prepare('INSERT INTO working_hours (salon_id, weekday, start_time, end_time, is_closed) VALUES (?, ?, ?, ?, ?)');
                for ($wd = 0; $wd <= 6; $wd++) {
                    $isClosed = ($wd === 6) ? 1 : 0;
                    $whIns->execute([$salonId, $wd, '10:00:00', '21:00:00', $isClosed]);
                }

                // لاگین خودکار ادمین
                $_SESSION['admin_id'] = $adminId;
                $_SESSION['admin_user'] = $username;
                $_SESSION['admin_role'] = 'owner';
                $_SESSION['admin_salon_id'] = $salonId;
                $_SESSION['active_salon_slug'] = $slug;

                flash('ok', "تبریک! سالن «{$name}» با موفقیت راه‌اندازی شد و خدمات اولیه متناسب با لاین انتخابی آماده است.");
                redirect('admin/index.php');
            }
        }
    }
}

render_header('ثبت‌نام و راه‌اندازی سالن جدید', ['body_class' => 'register-page', 'nav' => 'register']);
?>
<div class="form-container" style="max-width:620px;margin:2rem auto;padding:0 1rem;">
  <div class="card" style="padding:2.2rem 2rem;border-radius:24px;">
    <div style="text-align:center;margin-bottom:2rem;">
      <span class="badge-saas">شروع فوری</span>
      <h1 style="font-size:1.8rem;font-weight:800;margin:0.75rem 0 0.5rem">ثبت‌نام سالن جدید در آرون</h1>
      <p style="color:var(--text-secondary);font-size:0.95rem;margin:0">
        مشخصات سالن خود را وارد کنید تا سایت و نوبت‌دهی اختصاصی شما در لحظه آماده شود.
      </p>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error" style="margin-bottom:1.5rem;border-radius:14px;"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('register.php')) ?>" class="form-grid">
      <?= csrf_field() ?>

      <!-- انتخاب جنسیت / نوع سالن -->
      <div style="margin-bottom:1.5rem">
        <label style="font-weight:700;display:block;margin-bottom:0.75rem">نوع فعالیت سالن شما چیست؟ *</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
          <label style="cursor:pointer;border:2px solid rgba(140,110,85,0.4);border-radius:18px;padding:1.2rem;text-align:center;display:block;background:rgba(20,18,16,0.3)">
            <input type="radio" name="gender" value="men" checked style="margin-bottom:0.5rem">
            <div style="font-size:1.8rem">💈</div>
            <div style="font-weight:800;margin-top:0.25rem">سالن آقایان</div>
            <div style="font-size:0.78rem;color:var(--muted)">باربرشاپ و استایل مردانه</div>
          </label>

          <label style="cursor:pointer;border:2px solid rgba(220,175,195,0.4);border-radius:18px;padding:1.2rem;text-align:center;display:block;background:rgba(255,240,245,0.3)">
            <input type="radio" name="gender" value="women" style="margin-bottom:0.5rem">
            <div style="font-size:1.8rem">💅</div>
            <div style="font-weight:800;margin-top:0.25rem">سالن بانوان</div>
            <div style="font-size:0.78rem;color:var(--muted)">زیبایی، ناخن و اسپا</div>
          </label>
        </div>
      </div>

      <label>نام رسمی سالن *
        <input type="text" name="salon_name" required placeholder="مثال: سالن زیبایی پرنسس / باربرکلاب رویال" value="<?= e($_POST['salon_name'] ?? '') ?>">
      </label>

      <label>آدرس اینترنتی سالن (اسلاگ انگلیسی) *
        <div style="display:flex;direction:ltr;align-items:center;background:var(--lg-fill-strong);border:1px solid var(--lg-stroke);border-radius:var(--radius-control);padding:0 0.75rem;">
          <span style="opacity:0.6;font-size:0.85rem">aron.ir/s/</span>
          <input type="text" name="slug" required placeholder="princess-salon" style="border:none;background:transparent;outline:none;width:100%;padding:0.75rem 0.5rem;direction:ltr" value="<?= e($_POST['slug'] ?? '') ?>">
        </div>
        <small style="color:var(--muted);display:block;margin-top:0.35rem">فقط حروف کوچک انگلیسی و خط فاصله</small>
      </label>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <label>شماره تماس سالن *
          <input type="tel" name="phone" required placeholder="09123456789" value="<?= e($_POST['phone'] ?? '') ?>">
        </label>
        <label>شهر / آدرس
          <input type="text" name="city" placeholder="تهران، ونک" value="<?= e($_POST['city'] ?? '') ?>">
        </label>
      </div>

      <hr style="border:none;border-top:1px solid var(--lg-stroke);margin:1rem 0;">

      <div style="margin-bottom:0.5rem;font-weight:700">اطلاعات ورود مدیر سالن</div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <label>نام کاربری مدیر *
          <input type="text" name="username" required placeholder="admin" value="<?= e($_POST['username'] ?? '') ?>">
        </label>
        <label>رمز عبور مدیر *
          <input type="password" name="password" required placeholder="حداقل ۶ کاراکتر">
        </label>
      </div>

      <button type="submit" class="btn btn-amber" style="width:100%;margin-top:1.5rem;padding:0.9rem;font-size:1.05rem;">
        🚀 ساخت سالن و ورود به پنل مدیریت
      </button>
    </form>
  </div>
</div>
<?php
render_footer();
