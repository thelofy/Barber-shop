<?php
require __DIR__ . '/includes/bootstrap.php';

$salon = require_salon();
$salonId = (int) $salon['id'];
$staffList = BookingService::activeStaff($salonId);
$selectedStaff = (int) ($_GET['staff'] ?? ($_POST['staff'] ?? 0));

try {
    $step = $_GET['step'] ?? 'date';
    $dates = BookingService::bookableDates(null, true, $salonId, $selectedStaff ?: null);
    $services = BookingService::activeServices($salonId);
} catch (Throwable $e) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>خطای سیستم</title></head><body style="font-family:sans-serif;padding:2rem;line-height:1.8">';
    echo '<h1>سیستم در حال به‌روزرسانی است</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '</body></html>';
    exit;
}

$selectedDate = $_GET['date'] ?? ($_POST['date'] ?? '');
$selectedTime = $_GET['time'] ?? ($_POST['time'] ?? '');
$selectedService = (int) ($_GET['service'] ?? ($_POST['service'] ?? 0));

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? 'book';

    if ($action === 'waitlist') {
        $phone = normalize_phone($_POST['phone'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $date = $_POST['date'] ?? '';
        $serviceId = (int) ($_POST['service'] ?? 0);
        if (!$phone || $name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !$serviceId) {
            flash('error', 'اطلاعات لیست انتظار ناقص است.');
            redirect(salon_url($salon['slug'], 'book.php?step=waitlist&date=' . urlencode($date)));
        }
        $cid = BookingService::findOrCreateCustomer($phone, $name, $salonId);
        set_customer_phone_session($phone);
        $joined = BookingService::joinWaitlist($cid, $serviceId, $date, null, $salonId);
        if (!$joined['ok']) {
            flash('error', $joined['error'] ?? 'ثبت لیست انتظار ناموفق بود.');
            redirect(salon_url($salon['slug'], 'book.php?step=waitlist&date=' . urlencode($date)));
        }
        if (!empty($joined['duplicate'])) {
            flash('ok', 'قبلاً برای این روز ثبت شده‌اید. به‌محض خالی شدن، پیامک خودکار می‌گیرید.');
        } else {
            flash('ok', 'ثبت شد. به‌محض خالی شدن نوبت، پیامک خودکار با لینک رزرو برایتان می‌آید.');
        }
        redirect(salon_url($salon['slug'], 'book.php'));
    }

    $phone = normalize_phone($_POST['phone'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $serviceId = (int) ($_POST['service'] ?? 0);

    if (!$phone || $name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time) || !$serviceId) {
        flash('error', 'لطفاً همه فیلدها را درست پر کنید.');
        redirect(salon_url($salon['slug'], 'book.php'));
    }
    if (strlen($time) === 5) {
        $time .= ':00';
    }

    $cid = BookingService::findOrCreateCustomer($phone, $name, $salonId);
    set_customer_phone_session($phone);
    $result = BookingService::createAppointment($cid, $serviceId, $date, $time, $selectedStaff ?: null, $salonId);
    if (!$result['ok']) {
        flash('error', $result['error']);
        redirect(salon_url($salon['slug'], 'book.php?step=time&date=' . urlencode($date) . ($selectedStaff ? '&staff=' . $selectedStaff : '')));
    }

    $svcName = '';
    foreach ($services as $s) {
        if ((int) $s['id'] === $serviceId) {
            $svcName = $s['name'];
            break;
        }
    }
    Sms::sendTemplate($phone, 'pending', [
        'name' => $name,
        'service' => $svcName,
        'date' => Jalali::formatFromGregorianDate($date),
        'time' => time_hm($time),
    ]);
    set_customer_phone_session($phone);
    flash('ok', 'نوبت شما ثبت شد و در حال بررسی است. نتیجه از طریق پیامک اطلاع داده می‌شود.');
    redirect(salon_url($salon['slug'], 'account.php?code=' . urlencode($result['code'])));
}

// اگر روز پر است برای waitlist
$dayFull = false;
$slots = [];
if ($selectedDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $slots = BookingService::slotsForDate($selectedDate);
    $free = array_filter($slots, fn($s) => $s['available']);
    $dayFull = count($slots) > 0 && count($free) === 0;
}

render_header('رزرو نوبت', ['nav' => 'book']);

$stepIndex = match ($step) {
    'date', '' => 1,
    'time', 'waitlist' => 2,
    'service' => 3,
    'confirm' => 4,
    default => 1,
};

$months = [1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

$svcName = '';
if ($selectedService) {
    foreach ($services as $s) {
        if ((int) $s['id'] === $selectedService) {
            $svcName = $s['name'];
            break;
        }
    }
}
?>
<div class="wizard">
  <header class="page-head">
    <span class="page-kicker">رزرو آنلاین</span>
    <h1 class="page-title">نوبت بگیرید</h1>
    <p class="section-lead">در چند قدم ساده تاریخ، ساعت و خدمت را انتخاب کنید.</p>
  </header>

  <nav class="steps" aria-label="مراحل رزرو">
    <div class="step <?= $stepIndex > 1 ? 'is-done' : ($stepIndex === 1 ? 'is-current' : '') ?>"><span class="step__num"><?= $stepIndex > 1 ? '✓' : '۱' ?></span><strong>تاریخ</strong></div>
    <div class="step <?= $stepIndex > 2 ? 'is-done' : ($stepIndex === 2 ? 'is-current' : '') ?>"><span class="step__num"><?= $stepIndex > 2 ? '✓' : '۲' ?></span><strong>ساعت</strong></div>
    <div class="step <?= $stepIndex > 3 ? 'is-done' : ($stepIndex === 3 ? 'is-current' : '') ?>"><span class="step__num"><?= $stepIndex > 3 ? '✓' : '۳' ?></span><strong>خدمت</strong></div>
    <div class="step <?= $stepIndex === 4 ? 'is-current' : '' ?>"><span class="step__num">۴</span><strong>تایید</strong></div>
  </nav>

  <?php if ($selectedDate || $selectedTime || $svcName): ?>
  <div class="summary-bar">
    <?php if ($selectedDate): ?>
      <div class="chip"><span>تاریخ</span> <?= e(persian_digits(Jalali::formatFromGregorianDate($selectedDate))) ?>
        <?php if ($step !== 'date'): ?><a class="chip-edit" href="<?= e(base_url('book.php')) ?>">تغییر</a><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($selectedTime && in_array($step, ['service', 'confirm'], true)): ?>
      <div class="chip"><span>ساعت</span> <?= e(persian_digits($selectedTime)) ?>
        <a class="chip-edit" href="<?= e(base_url('book.php?step=time&date=' . urlencode($selectedDate))) ?>">تغییر</a>
      </div>
    <?php endif; ?>
    <?php if ($svcName && $step === 'confirm'): ?>
      <div class="chip"><span>خدمت</span> <?= e($svcName) ?>
        <a class="chip-edit" href="<?= e(base_url('book.php?step=service&date=' . urlencode($selectedDate) . '&time=' . urlencode($selectedTime))) ?>">تغییر</a>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

<?php if ($step === 'date' || $step === ''): ?>
  <section class="wizard-body">
    <?php if (count($staffList) > 1): ?>
      <div style="margin-bottom:1.5rem">
        <label style="font-size:0.9rem;font-weight:700;display:block;margin-bottom:0.6rem">
          ✂️ انتخاب متخصص دلخواه:
        </label>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
          <a class="chip <?= $selectedStaff === 0 ? 'is-active' : '' ?>" href="<?= e(salon_url($salon['slug'], 'book.php?step=date&staff=0')) ?>" style="<?= $selectedStaff === 0 ? 'background:var(--amber);color:#12100e;font-weight:700' : '' ?>">
            ✨ همه متخصصین (اولین وقت خالی)
          </a>
          <?php foreach ($staffList as $st): ?>
            <a class="chip <?= $selectedStaff === (int)$st['id'] ? 'is-active' : '' ?>" href="<?= e(salon_url($salon['slug'], 'book.php?step=date&staff=' . $st['id'])) ?>" style="<?= $selectedStaff === (int)$st['id'] ? 'background:var(--amber);color:#12100e;font-weight:700' : '' ?>">
              👤 <?= e($st['name']) ?> <small style="opacity:0.85">(<?= e($st['specialty']) ?>)</small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <h2>روز مورد نظر را انتخاب کنید</h2>
    <?php if (!$dates): ?>
      <p class="empty">فعلاً روز قابل رزروی نیست. بعداً دوباره سر بزنید یا تماس بگیرید.</p>
    <?php else: ?>
      <div class="date-grid">
        <?php
          $soonShown = false;
          foreach ($dates as $i => $d):
          [$jy, $jm, $jd] = array_map('intval', explode('-', $d['jalali']));
          $isFull = !empty($d['is_full']);
          $staffParam = $selectedStaff ? '&staff=' . $selectedStaff : '';
          $href = $isFull
            ? salon_url($salon['slug'], 'book.php?step=waitlist&date=' . urlencode($d['gregorian']) . $staffParam)
            : salon_url($salon['slug'], 'book.php?step=time&date=' . urlencode($d['gregorian']) . $staffParam);
          $isSoon = !$isFull && !$soonShown;
          if ($isSoon) {
              $soonShown = true;
          }
        ?>
          <a class="date-card<?= $isSoon ? ' is-soon' : '' ?><?= $isFull ? ' is-full' : '' ?>" href="<?= e($href) ?>">
            <?php if ($isFull): ?>
              <span class="date-card__tag date-card__tag--full">پر</span>
            <?php elseif ($isSoon): ?>
              <span class="date-card__tag">زودترین</span>
            <?php endif; ?>
            <span class="date-card__day"><?= e($d['weekday_name']) ?></span>
            <span class="date-card__num"><?= e(persian_digits((string) $jd)) ?></span>
            <span class="date-card__month"><?= e($months[$jm] ?? '') ?></span>
            <?php if ($isFull): ?>
              <span class="date-card__hint">خبرم کن</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

<?php elseif ($step === 'time' && $selectedDate): ?>
  <section class="wizard-body">
    <?php if ($dayFull): ?>
      <div class="full-notice">
        <h2>این روز پر است</h2>
        <p>اگر یکی از نوبت‌ها لغو یا آزاد شود، می‌توانیم با پیامک خبرتان کنیم تا همان لحظه رزرو کنید.</p>
        <div class="wizard-foot" style="justify-content:center">
          <a class="btn" href="<?= e(base_url('book.php?step=waitlist&date=' . urlencode($selectedDate))) ?>">اگر خالی شد خبرم کن</a>
          <a class="btn btn-ghost" href="<?= e(base_url('book.php')) ?>">روز دیگر</a>
        </div>
      </div>
    <?php else: ?>
      <h2>ساعت خالی را انتخاب کنید</h2>
      <div class="slot-grid" data-slot-picker data-date="<?= e($selectedDate) ?>">
        <?php foreach ($slots as $s): ?>
          <?php if ($s['available']): ?>
            <button
              type="button"
              class="slot-card"
              data-slot-value="<?= e(time_hm($s['start'])) ?>"
              aria-pressed="false"
            >
              <span class="slot-card__time"><?= e(persian_digits(time_hm($s['start']))) ?></span>
              <span class="slot-card__hint">تا <?= e(persian_digits(time_hm($s['end']))) ?></span>
              <span class="slot-card__check" aria-hidden="true">
                <svg viewBox="0 0 20 20" width="14" height="14" fill="none"><path d="M4.5 10.5l3.5 3.5 7.5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
            </button>
          <?php else: ?>
            <?php
              $busyLabel = $s['reason'] ?? 'پر';
              if ($busyLabel === 'رزرو شده') {
                  $busyLabel = 'رزرو شده';
              } elseif ($busyLabel === 'بسته') {
                  $busyLabel = 'بسته';
              } elseif ($busyLabel === 'گذشته') {
                  $busyLabel = 'گذشته';
              }
            ?>
            <button type="button" class="slot-card is-busy" disabled aria-disabled="true">
              <span class="slot-card__time"><?= e(persian_digits(time_hm($s['start']))) ?></span>
              <span class="slot-card__hint"><?= e($busyLabel) ?></span>
            </button>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <div class="wizard-foot slot-foot">
        <a class="btn btn-ghost btn-nav btn-nav--back" href="<?= e(base_url('book.php')) ?>">
          <svg class="btn-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M7.5 4.5L13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span>بازگشت</span>
        </a>
        <a class="btn btn-nav btn-nav--next is-disabled" id="slot-continue" href="#" aria-disabled="true">
          <span>ادامه</span>
          <svg class="btn-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M12.5 4.5L7 10l5.5 5.5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
      </div>
    <?php endif; ?>
  </section>

<?php elseif ($step === 'service' && $selectedDate && $selectedTime): ?>
  <section class="wizard-body">
    <h2>خدمت را انتخاب کنید</h2>
    <form method="get" action="<?= e(base_url('book.php')) ?>" class="service-list">
      <input type="hidden" name="step" value="confirm">
      <input type="hidden" name="date" value="<?= e($selectedDate) ?>">
      <input type="hidden" name="time" value="<?= e($selectedTime) ?>">
      <?php foreach ($services as $svc): ?>
        <button class="service-row" type="submit" name="service" value="<?= (int) $svc['id'] ?>">
          <span>
            <span class="service-row__name"><?= e($svc['name']) ?></span>
          </span>
          <span style="display:flex;align-items:center;gap:0.65rem">
            <span class="service-row__meta"><?= e(persian_digits((string) $svc['duration_minutes'])) ?> دقیقه</span>
            <span class="service-row__arrow" aria-hidden="true">‹</span>
          </span>
        </button>
      <?php endforeach; ?>
    </form>
    <div class="wizard-foot">
      <a class="btn btn-ghost btn-nav btn-nav--back" href="<?= e(base_url('book.php?step=time&date=' . urlencode($selectedDate))) ?>">
        <svg class="btn-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M7.5 4.5L13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>بازگشت</span>
      </a>
    </div>
  </section>

<?php elseif ($step === 'confirm' && $selectedDate && $selectedTime && $selectedService): ?>
  <?php
    $svcRow = null;
    foreach ($services as $s) {
        if ((int) $s['id'] === $selectedService) {
            $svcRow = $s;
            break;
        }
    }
    $prefillPhone = customer_phone_session() ?? '';
  ?>
  <section class="wizard-body">
    <h2>تایید و ثبت مشخصات</h2>
    <div class="confirm-card">
      <div class="confirm-row"><span>تاریخ</span><strong><?= e(persian_digits(Jalali::formatFromGregorianDate($selectedDate))) ?></strong></div>
      <div class="confirm-row"><span>ساعت</span><strong><?= e(persian_digits($selectedTime)) ?></strong></div>
      <div class="confirm-row"><span>خدمت</span><strong><?= e($svcRow['name'] ?? '') ?></strong></div>
    </div>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="date" value="<?= e($selectedDate) ?>">
      <input type="hidden" name="time" value="<?= e($selectedTime) ?>">
      <input type="hidden" name="service" value="<?= (int) $selectedService ?>">
      <label>نام
        <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="نام و نام خانوادگی">
      </label>
      <label>موبایل
        <input type="tel" name="phone" required pattern="09[0-9]{9}" placeholder="0912xxxxxxx" value="<?= e($prefillPhone) ?>" autocomplete="tel">
      </label>
      <button class="btn btn-block" type="submit">ثبت نوبت</button>
    </form>
    <div class="note-box">بعد از ثبت، نوبت در انتظار تایید آرایشگر می‌ماند و نتیجه با پیامک اعلام می‌شود.</div>
    <div class="wizard-foot">
      <a class="btn btn-ghost btn-nav btn-nav--back" href="<?= e(base_url('book.php?step=service&date=' . urlencode($selectedDate) . '&time=' . urlencode($selectedTime))) ?>">
        <svg class="btn-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M7.5 4.5L13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>بازگشت</span>
      </a>
    </div>
  </section>

<?php elseif ($step === 'waitlist' && $selectedDate): ?>
  <section class="wizard-body">
    <h2>اگر خالی شد خبرم کن</h2>
    <p class="muted" style="margin-top:0;margin-bottom:1rem">
      برای <?= e(persian_digits(Jalali::formatFromGregorianDate($selectedDate))) ?> ثبت می‌شوید.
      به‌محض آزاد شدن نوبت، پیامک با لینک رزرو می‌گیرید.
    </p>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="waitlist">
      <input type="hidden" name="date" value="<?= e($selectedDate) ?>">
      <label>خدمت مورد نظر
        <select name="service" required>
          <?php foreach ($services as $svc): ?>
            <option value="<?= (int) $svc['id'] ?>"><?= e($svc['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>نام
        <input type="text" name="name" required maxlength="120" autocomplete="name">
      </label>
      <label>موبایل
        <input type="tel" name="phone" required pattern="09[0-9]{9}" placeholder="0912xxxxxxx" value="<?= e(customer_phone_session() ?? '') ?>" autocomplete="tel">
      </label>
      <button class="btn btn-block" type="submit">ثبت و خبرم کن</button>
    </form>
    <div class="note-box">نیازی به پیگیری دستی نیست؛ به‌محض آزاد شدن نوبت، سامانه خودش پیامک می‌فرستد.</div>
    <div class="wizard-foot">
      <a class="btn btn-ghost btn-nav btn-nav--back" href="<?= e(base_url('book.php')) ?>">
        <svg class="btn-icon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M7.5 4.5L13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>بازگشت</span>
      </a>
    </div>
  </section>
<?php else: ?>
  <section class="wizard-body">
    <p class="empty">مسیر نامعتبر است.</p>
    <a class="btn" href="<?= e(base_url('book.php')) ?>">شروع مجدد</a>
  </section>
<?php endif; ?>
</div>

<?php render_footer(); ?>
