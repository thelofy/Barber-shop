<?php
require __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['logout'])) {
    clear_customer_session();
    flash('ok', 'خارج شدید.');
    redirect('account.php');
}

if (isset($_GET['otp_reset'])) {
    clear_customer_otp_challenge();
    redirect('account.php');
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $phone = normalize_phone($_POST['phone'] ?? '');
        if (!$phone) {
            flash('error', 'شماره موبایل معتبر نیست.');
            redirect('account.php');
        }
        start_customer_login_otp($phone);
        flash('ok', 'کد تایید ساخته شد. فعلاً روی صفحه نمایش داده می‌شود.');
        redirect('account.php');
    }

    if ($action === 'verify_otp') {
        $phone = normalize_phone($_POST['phone'] ?? '');
        $code = trim((string) ($_POST['otp'] ?? ''));
        if (!$phone || $code === '') {
            flash('error', 'شماره و کد را وارد کنید.');
            redirect('account.php');
        }
        $result = verify_customer_login_otp($phone, $code);
        if (!$result['ok']) {
            flash('error', $result['error'] ?? 'کد نامعتبر است.');
            redirect('account.php');
        }
        flash('ok', 'ورود موفق بود.');
        redirect('account.php');
    }

    if ($action === 'resend_otp') {
        $pending = customer_otp_pending();
        $phone = $pending['phone'] ?? normalize_phone($_POST['phone'] ?? '');
        if (!$phone) {
            flash('error', 'شماره موبایل معتبر نیست.');
            redirect('account.php');
        }
        start_customer_login_otp($phone);
        flash('ok', 'کد جدید ساخته شد.');
        redirect('account.php');
    }

    $phone = customer_phone_session();
    if (!$phone || !customer_logged_in()) {
        flash('error', 'اول با موبایل و کد تایید وارد شوید.');
        redirect('account.php');
    }

    $cust = db()->prepare('SELECT * FROM customers WHERE phone = ?');
    $cust->execute([$phone]);
    $customer = $cust->fetch();
    if (!$customer) {
        flash('error', 'مشتری یافت نشد.');
        redirect('account.php');
    }

    if ($action === 'cancel') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM appointments WHERE id = ? AND customer_id = ?');
        $stmt->execute([$id, $customer['id']]);
        $appt = $stmt->fetch();
        if (!$appt || !BookingService::canCustomerCancel($appt)) {
            flash('error', 'امکان لغو این نوبت نیست. با سالن تماس بگیرید.');
            redirect('account.php');
        }
        $date = $appt['appt_date'];
        db()->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        BookingService::notifyWaitlistOnCancel($date);
        flash('ok', 'نوبت لغو شد.');
        redirect('account.php');
    }

    if ($action === 'reschedule') {
        $id = (int) ($_POST['id'] ?? 0);
        $newDate = $_POST['new_date'] ?? '';
        $newTime = $_POST['new_time'] ?? '';
        if (strlen($newTime) === 5) {
            $newTime .= ':00';
        }
        $stmt = db()->prepare('SELECT * FROM appointments WHERE id = ? AND customer_id = ?');
        $stmt->execute([$id, $customer['id']]);
        $appt = $stmt->fetch();
        if (!$appt || !BookingService::canCustomerCancel($appt)) {
            flash('error', 'امکان جابه‌جایی این نوبت نیست.');
            redirect('account.php');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $newTime)) {
            flash('error', 'تاریخ یا ساعت جدید معتبر نیست.');
            redirect('account.php');
        }
        $duration = (int) $appt['duration_minutes'];
        if (!BookingService::isSlotFree($newDate, $newTime, $duration, $id)) {
            flash('error', 'این ساعت خالی نیست. لطفاً یکی از ساعت‌های آزاد را انتخاب کنید.');
            redirect('account.php');
        }
        $minHours = setting_int('min_hours_before_book', 2);
        $startTs = strtotime($newDate . ' ' . $newTime);
        if ($startTs === false || $startTs < time() + ($minHours * 3600)) {
            flash('error', 'این ساعت دیگر قابل رزرو نیست.');
            redirect('account.php');
        }
        $chk = db()->prepare("SELECT id FROM reschedule_requests WHERE appointment_id = ? AND status = 'pending'");
        $chk->execute([$id]);
        if ($chk->fetch()) {
            flash('error', 'یک درخواست جابه‌جایی در انتظار تایید دارید.');
            redirect('account.php');
        }
        $ins = db()->prepare(
            'INSERT INTO reschedule_requests (appointment_id, new_date, new_start_time) VALUES (?, ?, ?)'
        );
        $ins->execute([$id, $newDate, $newTime]);
        flash('ok', 'درخواست جابه‌جایی ثبت شد و منتظر تایید آرایشگر است.');
        redirect('account.php');
    }
}

$loggedIn = customer_logged_in();
$phone = $loggedIn ? customer_phone_session() : null;
$otpPending = $loggedIn ? null : customer_otp_pending();
$appointments = [];
$customer = null;
$highlight = $_GET['code'] ?? '';

if ($phone) {
    $cust = db()->prepare('SELECT * FROM customers WHERE phone = ?');
    $cust->execute([$phone]);
    $customer = $cust->fetch();
        $salon = current_salon();
        $sql = 'SELECT a.*, s.name AS service_name, st.name AS staff_name, sal.name AS salon_name
                FROM appointments a
                JOIN services s ON s.id = a.service_id
                LEFT JOIN staff st ON st.id = a.staff_id
                LEFT JOIN salons sal ON sal.id = a.salon_id
                WHERE a.customer_id = ?';
        $params = [$customer['id']];
        if ($salon) {
            $sql .= ' AND a.salon_id = ?';
            $params[] = $salon['id'];
        }
        $sql .= ' ORDER BY a.appt_date DESC, a.start_time DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();
}

$bookable = BookingService::bookableDates();
$pendingResched = [];
if ($customer) {
    $pr = db()->prepare(
        "SELECT r.*, a.id AS appt_id
         FROM reschedule_requests r
         JOIN appointments a ON a.id = r.appointment_id
         WHERE a.customer_id = ? AND r.status = 'pending'"
    );
    $pr->execute([(int) $customer['id']]);
    foreach ($pr->fetchAll() as $row) {
        $pendingResched[(int) $row['appt_id']] = $row;
    }
}
render_header('نوبت‌های من', ['nav' => 'account', 'show_logout' => (bool) $phone]);
?>
<header class="page-head">
  <span class="page-kicker">حساب مشتری</span>
  <h1 class="page-title">نوبت‌های من</h1>
  <?php if (!$phone && !$otpPending): ?>
    <p class="section-lead">با همان شماره موبایلی که رزرو کردید وارد شوید. برای امنیت، کد تایید می‌گیرد.</p>
  <?php elseif ($otpPending): ?>
    <p class="section-lead">کد تایید را وارد کنید تا نوبت‌های شما نمایش داده شود.</p>
  <?php else: ?>
    <p class="account-phone">
      <span class="account-phone__label">وارد شده با</span>
      <span class="account-phone__num" dir="ltr"><?= e(persian_digits($phone)) ?></span>
    </p>
  <?php endif; ?>
</header>

<?php if ($otpPending): ?>
  <div class="auth-card">
    <div class="otp-demo" role="status">
      <span class="otp-demo__label">کد نمایشی (موقت)</span>
      <strong class="otp-demo__code" dir="ltr"><?= e(persian_digits($otpPending['demo_code'])) ?></strong>
      <p class="otp-demo__hint">فعلاً پیامک واقعی ارسال نمی‌شود؛ همین کد را وارد کنید. بعداً از پنل پیامکی می‌رود.</p>
    </div>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="verify_otp">
      <input type="hidden" name="phone" value="<?= e($otpPending['phone']) ?>">
      <p class="otp-phone muted">
        ارسال برای
        <span dir="ltr"><?= e(persian_digits($otpPending['phone'])) ?></span>
      </p>
      <label>کد تایید
        <input
          type="text"
          name="otp"
          inputmode="numeric"
          autocomplete="one-time-code"
          pattern="[0-9۰-۹]{4,8}"
          maxlength="8"
          placeholder="کد ۶ رقمی"
          required
          autofocus
          dir="ltr"
        >
      </label>
      <button class="btn btn-block" type="submit">تایید و ورود</button>
    </form>
    <div class="otp-actions">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend_otp">
        <input type="hidden" name="phone" value="<?= e($otpPending['phone']) ?>">
        <button class="btn btn-sm btn-ghost" type="submit">ارسال دوباره کد</button>
      </form>
      <a class="btn btn-sm btn-ghost" href="<?= e(base_url('account.php?otp_reset=1')) ?>">تغییر شماره</a>
    </div>
  </div>
<?php elseif (!$phone): ?>
  <div class="auth-card">
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="login">
      <label>موبایل
        <input type="tel" name="phone" required pattern="09[0-9]{9}" placeholder="0912xxxxxxx" autofocus dir="ltr" autocomplete="tel">
      </label>
      <button class="btn btn-block" type="submit">دریافت کد تایید</button>
    </form>
  </div>
<?php else: ?>
  <?php if (!$customer || !$appointments): ?>
    <div class="wizard-body">
      <p class="empty">هنوز نوبتی ثبت نشده.</p>
      <div style="text-align:center"><a class="btn" href="<?= e(base_url('book.php')) ?>">رزرو نوبت</a></div>
    </div>
  <?php else: ?>
    <?php foreach ($appointments as $a): ?>
      <article class="appt-card<?= $highlight && $highlight === $a['code'] ? ' is-highlight' : '' ?>">
        <div class="appt-card__top">
          <strong><?= e($a['service_name']) ?></strong>
          <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
        </div>
        <p><?= e(persian_digits(Jalali::formatFromGregorianDate($a['appt_date']))) ?> — ساعت <?= e(persian_digits(time_hm($a['start_time']))) ?></p>
        <p class="muted">مدت <?= e(persian_digits((string) $a['duration_minutes'])) ?> دقیقه · کد <?= e($a['code']) ?></p>

        <?php if (!empty($pendingResched[(int) $a['id']])):
          $pr = $pendingResched[(int) $a['id']];
        ?>
          <div class="resched-pending">
            <p><strong>درخواست جابه‌جایی در انتظار تایید</strong></p>
            <p>نوبت فعلی: <?= e(persian_digits(Jalali::formatFromGregorianDate($a['appt_date']))) ?> — ساعت <?= e(persian_digits(time_hm($a['start_time']))) ?></p>
            <p>درخواست جدید: <?= e(persian_digits(Jalali::formatFromGregorianDate($pr['new_date']))) ?> — ساعت <?= e(persian_digits(time_hm($pr['new_start_time']))) ?></p>
            <p class="muted">ثبت‌شده در <?= e(format_datetime_fa($pr['created_at'])) ?></p>
          </div>
        <?php elseif (BookingService::canCustomerCancel($a)): ?>
          <div class="actions-row" style="margin-top:0.85rem">
            <form method="post" onsubmit="return confirm('نوبت لغو شود؟')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">لغو نوبت</button>
            </form>
          </div>
          <details class="reschedule" style="margin-top:0.75rem" data-reschedule
            data-appt-id="<?= (int) $a['id'] ?>"
            data-duration="<?= (int) $a['duration_minutes'] ?>"
            data-slots-url="<?= e(base_url('api/slots.php')) ?>">
            <summary class="muted" style="cursor:pointer">درخواست جابه‌جایی</summary>
            <form method="post" class="form-grid reschedule-form" style="margin-top:0.75rem">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="reschedule">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <input type="hidden" name="new_time" value="" data-reschedule-time>
              <label>روز جدید
                <select name="new_date" data-reschedule-date required>
                  <option value="">انتخاب روز…</option>
                  <?php foreach ($bookable as $d): ?>
                    <option value="<?= e($d['gregorian']) ?>"><?= e(persian_digits($d['label'])) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div>
                <div class="muted" style="margin-bottom:0.45rem;font-weight:600">ساعت خالی را انتخاب کنید</div>
                <div class="slot-grid reschedule-slots" data-reschedule-slots>
                  <p class="empty" style="grid-column:1/-1;padding:0.6rem 0">اول روز را انتخاب کنید.</p>
                </div>
              </div>
              <button class="btn btn-sm is-disabled" type="submit" data-reschedule-submit disabled>ارسال درخواست</button>
            </form>
          </details>
        <?php elseif (in_array($a['status'], ['pending', 'confirmed'], true)): ?>
          <p class="muted" style="margin-top:0.55rem">کمتر از <?= e(persian_digits((string) setting_int('cancel_hours_before', 4))) ?> ساعت مانده — برای تغییر با سالن تماس بگیرید.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
<?php endif; ?>

<?php render_footer(); ?>
