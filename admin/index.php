<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$view = $_GET['view'] ?? 'day';
if (!in_array($view, ['day', 'all'], true)) {
    $view = 'day';
}

$today = date('Y-m-d');
$day = $_GET['day'] ?? $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $day = $today;
}

$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'confirmed', 'done', 'cancelled', 'rejected', 'no_show'];
if ($statusFilter !== '' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

function admin_appts_url(string $view, string $day, string $status = ''): string
{
    $q = ['view' => $view];
    if ($view === 'day') {
        $q['day'] = $day;
    }
    if ($status !== '') {
        $q['status'] = $status;
    }
    return 'admin/index.php?' . http_build_query($q);
}

function admin_appts_redirect(string $view, string $day, string $status = ''): never
{
    redirect(admin_appts_url($view, $day, $status));
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $returnView = $_POST['return_view'] ?? $view;
    if (!in_array($returnView, ['day', 'all'], true)) {
        $returnView = 'day';
    }
    $returnDay = $_POST['return_day'] ?? $day;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDay)) {
        $returnDay = $today;
    }
    $returnStatus = $_POST['return_status'] ?? $statusFilter;
    if ($returnStatus !== '' && !in_array($returnStatus, $allowedStatuses, true)) {
        $returnStatus = '';
    }

    $stmt = db()->prepare(
        'SELECT a.*, c.phone, c.name AS customer_name, s.name AS service_name
         FROM appointments a
         JOIN customers c ON c.id = a.customer_id
         JOIN services s ON s.id = a.service_id
         WHERE a.id = ?'
    );
    $stmt->execute([$id]);
    $appt = $stmt->fetch();

    if ($action === 'confirm' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")->execute([$id]);
        $appt['status'] = 'confirmed';
        Sms::send($appt['phone'], Sms::confirmedMessage($appt, ['name' => $appt['customer_name']], $appt['service_name']), 'confirmed');
        flash('ok', 'نوبت تایید و پیامک ارسال شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $appt['appt_date'] : $returnDay, $returnStatus);
    }

    if ($action === 'reject' && $appt) {
        $date = $appt['appt_date'];
        db()->prepare("UPDATE appointments SET status = 'rejected' WHERE id = ?")->execute([$id]);
        Sms::sendTemplate($appt['phone'], 'rejected', Sms::apptVars($appt));
        BookingService::notifyWaitlistOnCancel($date);
        flash('ok', 'نوبت رد شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $date : $returnDay, $returnStatus);
    }

    if ($action === 'done' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'done' WHERE id = ?")->execute([$id]);
        flash('ok', 'انجام‌شده ثبت شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $appt['appt_date'] : $returnDay, $returnStatus);
    }

    if ($action === 'no_show' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'no_show' WHERE id = ?")->execute([$id]);
        flash('ok', 'حاضر نشد ثبت شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $appt['appt_date'] : $returnDay, $returnStatus);
    }

    if ($action === 'cancel' && $appt) {
        $date = $appt['appt_date'];
        db()->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        Sms::sendTemplate($appt['phone'], 'cancelled', Sms::apptVars($appt));
        BookingService::notifyWaitlistOnCancel($date);
        flash('ok', 'نوبت لغو شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $date : $returnDay, $returnStatus);
    }

    if ($action === 'move' && $appt) {
        $oldDate = $appt['appt_date'];
        $newDate = $_POST['new_date'] ?? '';
        $newTime = $_POST['new_time'] ?? '';
        $newDur = (int) ($_POST['new_duration'] ?? $appt['duration_minutes']);
        if (strlen($newTime) === 5) {
            $newTime .= ':00';
        }
        if (!BookingService::isSlotFree($newDate, $newTime, $newDur, $id)) {
            flash('error', 'بازه جدید تداخل دارد.');
            admin_appts_redirect($returnView, $returnDay, $returnStatus);
        }
        db()->prepare(
            'UPDATE appointments SET appt_date = ?, start_time = ?, duration_minutes = ? WHERE id = ?'
        )->execute([$newDate, $newTime, $newDur, $id]);
        Sms::sendTemplate($appt['phone'], 'moved', Sms::apptVars($appt, [
            'new_date' => Jalali::formatFromGregorianDate($newDate),
            'new_time' => time_hm($newTime),
            'date' => Jalali::formatFromGregorianDate($newDate),
            'time' => time_hm($newTime),
            'code' => $appt['code'] ?? '',
        ]));
        if ($oldDate !== $newDate) {
            BookingService::notifyWaitlistOnCancel($oldDate);
        }
        flash('ok', 'نوبت جابه‌جا شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $newDate : $returnDay, $returnStatus);
    }

    if ($action === 'duration' && $appt) {
        $newDur = max(15, (int) ($_POST['duration'] ?? 60));
        if (!BookingService::isSlotFree($appt['appt_date'], $appt['start_time'], $newDur, $id)) {
            flash('error', 'مدت جدید با نوبت دیگر تداخل دارد.');
            admin_appts_redirect($returnView, $returnDay, $returnStatus);
        }
        db()->prepare('UPDATE appointments SET duration_minutes = ? WHERE id = ?')->execute([$newDur, $id]);
        flash('ok', 'مدت نوبت به‌روز شد.');
        admin_appts_redirect($returnView, $returnView === 'day' ? $appt['appt_date'] : $returnDay, $returnStatus);
    }

    if ($action === 'reschedule_decide') {
        $rid = (int) ($_POST['rid'] ?? 0);
        $decide = $_POST['decide'] ?? '';
        $r = db()->prepare(
            'SELECT r.*, a.customer_id, a.id AS appt_id, a.appt_date AS old_date, a.start_time AS old_start_time,
                    c.phone, c.name AS customer_name, s.name AS service_name
             FROM reschedule_requests r
             JOIN appointments a ON a.id = r.appointment_id
             JOIN customers c ON c.id = a.customer_id
             JOIN services s ON s.id = a.service_id
             WHERE r.id = ?'
        );
        $r->execute([$rid]);
        $req = $r->fetch();
        if ($req && $decide === 'approve') {
            $a = db()->prepare('SELECT duration_minutes FROM appointments WHERE id = ?');
            $a->execute([$req['appt_id']]);
            $dur = (int) ($a->fetch()['duration_minutes'] ?? 60);
            if (!BookingService::isSlotFree($req['new_date'], $req['new_start_time'], $dur, (int) $req['appt_id'])) {
                flash('error', 'بازه درخواستی آزاد نیست.');
                admin_appts_redirect($returnView, $returnDay, $returnStatus);
            }
            $oldDate = $req['old_date'];
            db()->prepare('UPDATE appointments SET appt_date = ?, start_time = ? WHERE id = ?')
                ->execute([$req['new_date'], $req['new_start_time'], $req['appt_id']]);
            db()->prepare("UPDATE reschedule_requests SET status = 'approved' WHERE id = ?")->execute([$rid]);
            Sms::sendTemplate($req['phone'], 'reschedule_ok', [
                'name' => $req['customer_name'],
                'service' => $req['service_name'],
                'new_date' => Jalali::formatFromGregorianDate($req['new_date']),
                'new_time' => time_hm($req['new_start_time']),
            ]);
            if ($oldDate !== $req['new_date']) {
                BookingService::notifyWaitlistOnCancel($oldDate);
            }
            flash('ok', 'جابه‌جایی تایید شد.');
        } elseif ($req && $decide === 'reject') {
            db()->prepare("UPDATE reschedule_requests SET status = 'rejected' WHERE id = ?")->execute([$rid]);
            Sms::sendTemplate($req['phone'], 'reschedule_no', [
                'name' => $req['customer_name'],
                'service' => $req['service_name'],
                'date' => Jalali::formatFromGregorianDate($req['old_date']),
                'time' => time_hm($req['old_start_time']),
            ]);
            flash('ok', 'جابه‌جایی رد شد.');
        }
        admin_appts_redirect($returnView, $returnDay, $returnStatus);
    }

    if ($action === 'quick_book') {
        $phone = normalize_phone($_POST['phone'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $serviceId = (int) ($_POST['service'] ?? 0);
        $time = $_POST['time'] ?? '';
        $date = $_POST['date'] ?? '';
        if (strlen($time) === 5) {
            $time .= ':00';
        }
        if (!$phone || $name === '' || !$serviceId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            flash('error', 'نام، موبایل، خدمت، تاریخ و ساعت خالی را کامل کنید.');
            admin_appts_redirect($view, $view === 'day' ? $day : $date, $statusFilter);
        }
        $svc = db()->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
        $svc->execute([$serviceId]);
        $svcRow = $svc->fetch();
        if (!$svcRow) {
            flash('error', 'خدمت معتبر نیست.');
            admin_appts_redirect($view, $day, $statusFilter);
        }
        $duration = (int) $svcRow['duration_minutes'];
        if (!BookingService::isSlotFree($date, $time, $duration)) {
            flash('error', 'این ساعت خالی نیست. ساعت دیگری انتخاب کنید.');
            admin_appts_redirect('day', $date, $statusFilter);
        }
        $cid = BookingService::findOrCreateCustomer($phone, $name);
        $result = BookingService::createAppointment($cid, $serviceId, $date, $time);
        if (!$result['ok']) {
            flash('error', $result['error']);
            admin_appts_redirect('day', $date, $statusFilter);
        }
        db()->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")->execute([$result['id']]);
        $apptRow = db()->prepare('SELECT * FROM appointments WHERE id = ?');
        $apptRow->execute([$result['id']]);
        $full = $apptRow->fetch();
        Sms::send($phone, Sms::confirmedMessage($full, ['name' => $name], $svcRow['name']), 'quick_book');
        flash('ok', 'نوبت دستی ثبت و تایید شد.');
        admin_appts_redirect('day', $date, $statusFilter);
    }
}

$baseSelect = 'SELECT a.*, c.name AS customer_name, c.phone, c.id AS customer_id, s.name AS service_name
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     JOIN services s ON s.id = a.service_id';

if ($view === 'all') {
    $sql = $baseSelect . ' WHERE a.appt_date >= ?';
    $params = [$today];
    if ($statusFilter !== '') {
        $sql .= ' AND a.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY a.appt_date ASC, a.start_time ASC LIMIT 300';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} else {
    $stmt = db()->prepare($baseSelect . ' WHERE a.appt_date = ? ORDER BY a.start_time');
    $stmt->execute([$day]);
    $rows = $stmt->fetchAll();
}

$resched = db()->query(
    "SELECT r.*, a.code, a.appt_date AS old_date, a.start_time AS old_start_time,
            a.duration_minutes AS old_duration, s.name AS service_name,
            c.name AS customer_name, c.phone
     FROM reschedule_requests r
     JOIN appointments a ON a.id = r.appointment_id
     JOIN services s ON s.id = a.service_id
     JOIN customers c ON c.id = a.customer_id
     WHERE r.status = 'pending'
     ORDER BY r.created_at DESC"
)->fetchAll();

$services = BookingService::activeServices();
$prev = date('Y-m-d', strtotime($day . ' -1 day'));
$next = date('Y-m-d', strtotime($day . ' +1 day'));
$pageTitle = $view === 'all' ? 'همه نوبت‌ها' : 'نوبت‌های روز';

render_admin_header($pageTitle);

$returnFields = static function () use ($view, $day, $statusFilter): void {
    echo '<input type="hidden" name="return_view" value="' . e($view) . '">';
    echo '<input type="hidden" name="return_day" value="' . e($day) . '">';
    if ($statusFilter !== '') {
        echo '<input type="hidden" name="return_status" value="' . e($statusFilter) . '">';
    }
};
?>
<nav class="view-tabs" aria-label="نمای نوبت‌ها">
  <a class="view-tab<?= $view === 'day' ? ' is-active' : '' ?>" href="<?= e(base_url(admin_appts_url('day', $today))) ?>">نوبت‌های امروز</a>
  <a class="view-tab<?= $view === 'all' ? ' is-active' : '' ?>" href="<?= e(base_url(admin_appts_url('all', $today))) ?>">همه نوبت‌ها</a>
</nav>

<?php if ($view === 'day'): ?>
<div class="day-switch panel">
  <div class="day-switch__nav">
    <a class="btn btn-ghost btn-sm" href="<?= e(base_url(admin_appts_url('day', $prev))) ?>">روز قبل</a>
    <div class="day-switch__label">
      <strong><?= e(persian_digits(Jalali::formatFromGregorianDate($day))) ?></strong>
      <?php if ($day === $today): ?><span class="badge badge-confirmed">امروز</span><?php endif; ?>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(base_url(admin_appts_url('day', $next))) ?>">روز بعد</a>
  </div>
  <form method="get" class="day-switch__jump">
    <input type="hidden" name="view" value="day">
    <label>رفتن به روز
      <?= input_jalali_date('day', $day, ['required' => true]) ?>
    </label>
    <button class="btn btn-sm" type="submit">برو</button>
    <?php if ($day !== $today): ?>
      <a class="btn btn-sm btn-ghost" href="<?= e(base_url(admin_appts_url('day', $today))) ?>">برو به امروز</a>
    <?php endif; ?>
  </form>
</div>
<?php else: ?>
<div class="panel day-switch">
  <form method="get" class="day-switch__jump">
    <input type="hidden" name="view" value="all">
    <label>فیلتر وضعیت
      <select name="status" onchange="this.form.submit()">
        <option value="">همه وضعیت‌ها</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= e($st) ?>"<?= $statusFilter === $st ? ' selected' : '' ?>><?= e(status_label($st)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>
  <p class="muted" style="margin:0.55rem 0 0">تا ۳۰۰ نوبت اخیر نمایش داده می‌شود.</p>
</div>
<?php endif; ?>

<?php
$serviceDurations = [];
foreach ($services as $s) {
    $serviceDurations[(int) $s['id']] = (int) $s['duration_minutes'];
}
$manualOpen = isset($_GET['manual']);
$manualDate = $view === 'day' ? $day : $today;
?>
<div class="manual-book" data-manual-book
  data-slots-url="<?= e(base_url('api/slots.php')) ?>"
  data-durations="<?= e(json_encode($serviceDurations, JSON_UNESCAPED_UNICODE)) ?>">
  <button type="button" class="btn btn-block manual-book__toggle" data-manual-toggle aria-expanded="<?= $manualOpen ? 'true' : 'false' ?>">
    ثبت دستی نوبت
  </button>
  <section class="panel manual-book__panel" data-manual-panel<?= $manualOpen ? '' : ' hidden' ?>>
    <div class="manual-book__head">
      <div>
        <h2>ثبت دستی نوبت</h2>
        <p class="muted hours-lead">تاریخ و فقط ساعت‌های خالی را انتخاب کن، بعد مشخصات مشتری را وارد کن.</p>
      </div>
      <button type="button" class="btn btn-sm btn-ghost" data-manual-close>بستن</button>
    </div>
    <form method="post" class="form-grid" data-manual-form>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="quick_book">
      <input type="hidden" name="time" value="" data-manual-time>
      <label class="hours-field">
        <span>تاریخ نوبت</span>
        <?= input_jalali_date('date', $manualDate, ['required' => true]) ?>
      </label>
      <label class="hours-field">
        <span>خدمت</span>
        <select name="service" required data-manual-service>
          <?php foreach ($services as $s): ?>
            <option value="<?= (int) $s['id'] ?>" data-duration="<?= (int) $s['duration_minutes'] ?>">
              <?= e($s['name']) ?> · <?= e(persian_digits((string) $s['duration_minutes'])) ?> دقیقه
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <div>
        <div class="muted" style="margin-bottom:0.45rem;font-weight:600">ساعت‌های خالی</div>
        <div class="slot-grid" data-manual-slots>
          <p class="empty" style="grid-column:1/-1;padding:0.6rem 0">تاریخ را انتخاب کنید.</p>
        </div>
      </div>
      <label class="hours-field">
        <span>نام مشتری</span>
        <input type="text" name="name" required maxlength="120" placeholder="نام و نام خانوادگی" autocomplete="name">
      </label>
      <label class="hours-field">
        <span>موبایل</span>
        <input type="tel" name="phone" required pattern="09[0-9]{9}" placeholder="0912xxxxxxx" autocomplete="tel">
      </label>
      <button class="btn btn-block is-disabled" type="submit" data-manual-submit disabled>ثبت و تایید نوبت</button>
    </form>
  </section>
</div>

<?php if ($resched): ?>
  <div class="panel">
    <h2>درخواست‌های جابه‌جایی</h2>
    <?php foreach ($resched as $r): ?>
      <article class="resched-card">
        <div class="resched-card__head">
          <strong><?= e($r['customer_name']) ?></strong>
          <span class="badge badge-pending">در انتظار بررسی</span>
        </div>
        <p class="muted"><?= e($r['phone']) ?> · <?= e($r['service_name']) ?> · کد <?= e($r['code']) ?></p>

        <div class="resched-compare">
          <div class="resched-box resched-box--old">
            <span class="resched-box__label">نوبت فعلی</span>
            <strong><?= e(persian_digits(Jalali::formatFromGregorianDate($r['old_date']))) ?></strong>
            <span>ساعت <?= e(persian_digits(time_hm($r['old_start_time']))) ?></span>
            <span class="muted">مدت <?= e(persian_digits((string) $r['old_duration'])) ?> دقیقه</span>
          </div>
          <div class="resched-arrow" aria-hidden="true">←</div>
          <div class="resched-box resched-box--new">
            <span class="resched-box__label">درخواست جدید</span>
            <strong><?= e(persian_digits(Jalali::formatFromGregorianDate($r['new_date']))) ?></strong>
            <span>ساعت <?= e(persian_digits(time_hm($r['new_start_time']))) ?></span>
          </div>
        </div>

        <p class="resched-meta">ثبت درخواست: <?= e(format_datetime_fa($r['created_at'])) ?></p>

        <div class="actions-row">
          <form method="post">
            <?= csrf_field() ?>
            <?php $returnFields(); ?>
            <input type="hidden" name="action" value="reschedule_decide">
            <input type="hidden" name="rid" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="decide" value="approve">
            <button class="btn btn-sm btn-ok" type="submit">تایید جابه‌جایی</button>
          </form>
          <form method="post">
            <?= csrf_field() ?>
            <?php $returnFields(); ?>
            <input type="hidden" name="action" value="reschedule_decide">
            <input type="hidden" name="rid" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="decide" value="reject">
            <button class="btn btn-sm btn-danger" type="submit">رد</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!$rows): ?>
  <p class="empty"><?= $view === 'all' ? 'نوبتی ثبت نشده.' : 'نوبتی برای این روز نیست.' ?></p>
<?php else: ?>
<?php
$renderApptCard = static function (array $a) use ($returnFields, $view): void {
    ?>
    <article class="appt-item panel">
      <div class="appt-item__top">
        <div class="appt-item__when">
          <strong class="appt-item__time"><?= e(persian_digits(time_hm($a['start_time']))) ?></strong>
          <span class="appt-item__service"><?= e($a['service_name']) ?></span>
        </div>
        <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
      </div>
      <p class="appt-item__customer">
        <a href="<?= e(base_url('admin/customer.php?id=' . (int) $a['customer_id'])) ?>">
          <?= e($a['customer_name']) ?>
        </a>
        <span dir="ltr"><?= e($a['phone']) ?></span>
      </p>
      <p class="muted appt-item__meta">مدت <?= e(persian_digits((string) $a['duration_minutes'])) ?> دقیقه · کد <?= e($a['code']) ?></p>
      <div class="actions-row appt-item__actions">
        <?php if ($a['status'] === 'pending'): ?>
          <form method="post"><?= csrf_field() ?><?php $returnFields(); ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-ok" type="submit">تایید</button></form>
          <form method="post"><?= csrf_field() ?><?php $returnFields(); ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">رد</button></form>
        <?php endif; ?>
        <?php if (in_array($a['status'], ['confirmed', 'pending'], true)): ?>
          <form method="post"><?= csrf_field() ?><?php $returnFields(); ?><input type="hidden" name="action" value="done"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm" type="submit">انجام شد</button></form>
          <form method="post"><?= csrf_field() ?><?php $returnFields(); ?><input type="hidden" name="action" value="no_show"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-ghost" type="submit">حاضر نشد</button></form>
          <form method="post"><?= csrf_field() ?><?php $returnFields(); ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">لغو</button></form>
        <?php endif; ?>
      </div>
      <?php if (in_array($a['status'], ['pending', 'confirmed'], true)): ?>
        <details class="appt-item__more" data-reschedule
          data-appt-id="<?= (int) $a['id'] ?>"
          data-duration="<?= (int) $a['duration_minutes'] ?>"
          data-slots-url="<?= e(base_url('api/slots.php')) ?>">
          <summary>تغییر مدت / جابه‌جایی</summary>
          <form method="post" class="form-grid" style="margin-top:0.75rem">
            <?= csrf_field() ?>
            <?php $returnFields(); ?>
            <input type="hidden" name="action" value="duration">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <label>مدت (دقیقه)
              <input type="number" name="duration" min="15" step="15" value="<?= (int) $a['duration_minutes'] ?>">
            </label>
            <button class="btn btn-sm" type="submit">ذخیره مدت</button>
          </form>
          <form method="post" class="form-grid reschedule-form" style="margin-top:0.75rem">
            <?= csrf_field() ?>
            <?php $returnFields(); ?>
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <input type="hidden" name="new_time" value="" data-reschedule-time>
            <label>تاریخ جدید<?= input_jalali_date('new_date', $a['appt_date'], ['required' => true]) ?></label>
            <label>مدت (دقیقه)
              <input type="number" name="new_duration" value="<?= (int) $a['duration_minutes'] ?>" min="15" step="15" data-reschedule-duration>
            </label>
            <div>
              <div class="muted" style="margin-bottom:0.45rem;font-weight:600">ساعت‌های خالی</div>
              <div class="slot-grid" data-reschedule-slots>
                <p class="empty" style="grid-column:1/-1;padding:0.6rem 0">در حال آماده‌سازی…</p>
              </div>
            </div>
            <button class="btn btn-sm is-disabled" type="submit" data-reschedule-submit disabled>جابه‌جایی</button>
          </form>
        </details>
      <?php endif; ?>
    </article>
    <?php
};

if ($view === 'all') {
    $byDate = [];
    foreach ($rows as $a) {
        $byDate[$a['appt_date']][] = $a;
    }
    foreach ($byDate as $dateKey => $dayRows):
        $count = count($dayRows);
        $isToday = $dateKey === $today;
        ?>
    <section class="appt-day-group<?= $isToday ? ' is-today' : '' ?>">
      <header class="appt-day-group__head">
        <div>
          <h2><?= e(persian_digits(Jalali::formatFromGregorianDate($dateKey))) ?></h2>
          <p class="muted"><?= e(persian_digits((string) $count)) ?> نوبت<?= $isToday ? ' · امروز' : '' ?></p>
        </div>
        <a class="btn btn-sm btn-ghost" href="<?= e(base_url(admin_appts_url('day', $dateKey))) ?>">باز کردن روز</a>
      </header>
      <div class="appt-day-group__list">
        <?php foreach ($dayRows as $a) {
            $renderApptCard($a);
        } ?>
      </div>
    </section>
        <?php
    endforeach;
} else {
    $groups = [
        'action' => ['title' => 'نیازمند اقدام', 'hint' => 'در انتظار تایید', 'items' => []],
        'active' => ['title' => 'نوبت‌های فعال', 'hint' => 'تایید شده‌ها', 'items' => []],
        'done' => ['title' => 'انجام‌شده و بسته', 'hint' => 'انجام / لغو / رد / حاضر نشد', 'items' => []],
    ];
    foreach ($rows as $a) {
        if ($a['status'] === 'pending') {
            $groups['action']['items'][] = $a;
        } elseif ($a['status'] === 'confirmed') {
            $groups['active']['items'][] = $a;
        } else {
            $groups['done']['items'][] = $a;
        }
    }
    foreach ($groups as $key => $group):
        if (!$group['items']) {
            continue;
        }
        ?>
    <section class="appt-status-group appt-status-group--<?= e($key) ?>">
      <header class="appt-status-group__head">
        <div>
          <h2><?= e($group['title']) ?></h2>
          <p class="muted"><?= e($group['hint']) ?> · <?= e(persian_digits((string) count($group['items']))) ?> مورد</p>
        </div>
      </header>
      <div class="appt-status-group__list">
        <?php foreach ($group['items'] as $a) {
            $renderApptCard($a);
        } ?>
      </div>
    </section>
        <?php
    endforeach;
}
?>
<?php endif; ?>
<?php render_admin_footer(); ?>
