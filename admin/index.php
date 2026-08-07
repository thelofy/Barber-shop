<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$day = $_GET['day'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $day = date('Y-m-d');
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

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
        redirect('admin/index.php?day=' . urlencode($appt['appt_date']));
    }

    if ($action === 'reject' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'rejected' WHERE id = ?")->execute([$id]);
        Sms::send($appt['phone'], 'متأسفانه نوبت شما تایید نشد. لطفاً زمان دیگری رزرو کنید.', 'rejected');
        flash('ok', 'نوبت رد شد.');
        redirect('admin/index.php?day=' . urlencode($appt['appt_date']));
    }

    if ($action === 'done' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'done' WHERE id = ?")->execute([$id]);
        flash('ok', 'انجام‌شده ثبت شد.');
        redirect('admin/index.php?day=' . urlencode($appt['appt_date']));
    }

    if ($action === 'no_show' && $appt) {
        db()->prepare("UPDATE appointments SET status = 'no_show' WHERE id = ?")->execute([$id]);
        flash('ok', 'حاضر نشد ثبت شد.');
        redirect('admin/index.php?day=' . urlencode($appt['appt_date']));
    }

    if ($action === 'cancel' && $appt) {
        $date = $appt['appt_date'];
        db()->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        Sms::send($appt['phone'], 'نوبت شما لغو شد. در صورت نیاز دوباره رزرو کنید.', 'admin_cancel');
        BookingService::notifyWaitlistOnCancel($date);
        flash('ok', 'نوبت لغو و لیست انتظار مطلع شد.');
        redirect('admin/index.php?day=' . urlencode($date));
    }

    if ($action === 'move' && $appt) {
        $newDate = $_POST['new_date'] ?? '';
        $newTime = $_POST['new_time'] ?? '';
        $newDur = (int) ($_POST['new_duration'] ?? $appt['duration_minutes']);
        if (strlen($newTime) === 5) {
            $newTime .= ':00';
        }
        if (!BookingService::isSlotFree($newDate, $newTime, $newDur, $id)) {
            flash('error', 'بازه جدید تداخل دارد.');
            redirect('admin/index.php?day=' . urlencode($day));
        }
        db()->prepare(
            'UPDATE appointments SET appt_date = ?, start_time = ?, duration_minutes = ? WHERE id = ?'
        )->execute([$newDate, $newTime, $newDur, $id]);
        $msg = 'نوبت شما به ' . Jalali::formatFromGregorianDate($newDate) . ' ساعت ' . time_hm($newTime) . ' تغییر کرد.';
        $maps = setting('shop_maps_url', '');
        if ($maps) {
            $msg .= "\n" . $maps;
        }
        Sms::send($appt['phone'], $msg, 'moved');
        flash('ok', 'نوبت جابه‌جا شد.');
        redirect('admin/index.php?day=' . urlencode($newDate));
    }

    if ($action === 'duration' && $appt) {
        $newDur = max(15, (int) ($_POST['duration'] ?? 60));
        if (!BookingService::isSlotFree($appt['appt_date'], $appt['start_time'], $newDur, $id)) {
            flash('error', 'مدت جدید با نوبت دیگر تداخل دارد.');
            redirect('admin/index.php?day=' . urlencode($day));
        }
        db()->prepare('UPDATE appointments SET duration_minutes = ? WHERE id = ?')->execute([$newDur, $id]);
        flash('ok', 'مدت نوبت به‌روز شد.');
        redirect('admin/index.php?day=' . urlencode($appt['appt_date']));
    }

    if ($action === 'reschedule_decide') {
        $rid = (int) ($_POST['rid'] ?? 0);
        $decide = $_POST['decide'] ?? '';
        $r = db()->prepare(
            'SELECT r.*, a.customer_id, a.id AS appt_id, c.phone
             FROM reschedule_requests r
             JOIN appointments a ON a.id = r.appointment_id
             JOIN customers c ON c.id = a.customer_id
             WHERE r.id = ?'
        );
        $r->execute([$rid]);
        $req = $r->fetch();
        if ($req && $decide === 'approve') {
            $dur = (int) ($req['new_duration_minutes'] ?: 60);
            $a = db()->prepare('SELECT duration_minutes FROM appointments WHERE id = ?');
            $a->execute([$req['appt_id']]);
            $dur = (int) ($a->fetch()['duration_minutes'] ?? 60);
            if (!BookingService::isSlotFree($req['new_date'], $req['new_start_time'], $dur, (int) $req['appt_id'])) {
                flash('error', 'بازه درخواستی آزاد نیست.');
                redirect('admin/index.php?day=' . urlencode($day));
            }
            db()->prepare('UPDATE appointments SET appt_date = ?, start_time = ? WHERE id = ?')
                ->execute([$req['new_date'], $req['new_start_time'], $req['appt_id']]);
            db()->prepare("UPDATE reschedule_requests SET status = 'approved' WHERE id = ?")->execute([$rid]);
            Sms::send($req['phone'], 'درخواست جابه‌جایی نوبت تایید شد: ' . Jalali::formatFromGregorianDate($req['new_date']) . ' ساعت ' . time_hm($req['new_start_time']), 'reschedule_ok');
            flash('ok', 'جابه‌جایی تایید شد.');
        } elseif ($req && $decide === 'reject') {
            db()->prepare("UPDATE reschedule_requests SET status = 'rejected' WHERE id = ?")->execute([$rid]);
            Sms::send($req['phone'], 'درخواست جابه‌جایی نوبت رد شد.', 'reschedule_no');
            flash('ok', 'جابه‌جایی رد شد.');
        }
        redirect('admin/index.php?day=' . urlencode($day));
    }

    if ($action === 'quick_book') {
        $phone = normalize_phone($_POST['phone'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $serviceId = (int) ($_POST['service'] ?? 0);
        $time = $_POST['time'] ?? '';
        $date = $_POST['date'] ?? $day;
        $vip = !empty($_POST['is_vip']);
        if (strlen($time) === 5) {
            $time .= ':00';
        }
        if (!$phone || $name === '' || !$serviceId) {
            flash('error', 'اطلاعات ناقص است.');
            redirect('admin/index.php?day=' . urlencode($day));
        }
        $cid = BookingService::findOrCreateCustomer($phone, $name);
        if ($vip) {
            db()->prepare('UPDATE customers SET is_vip = 1 WHERE id = ?')->execute([$cid]);
        }
        $result = BookingService::createAppointment($cid, $serviceId, $date, $time);
        if (!$result['ok']) {
            flash('error', $result['error']);
            redirect('admin/index.php?day=' . urlencode($day));
        }
        db()->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")->execute([$result['id']]);
        $svc = db()->prepare('SELECT name FROM services WHERE id = ?');
        $svc->execute([$serviceId]);
        $svcName = $svc->fetch()['name'] ?? '';
        $apptRow = db()->prepare('SELECT * FROM appointments WHERE id = ?');
        $apptRow->execute([$result['id']]);
        $full = $apptRow->fetch();
        Sms::send($phone, Sms::confirmedMessage($full, ['name' => $name], $svcName), 'quick_book');
        flash('ok', 'نوبت سریع ثبت و تایید شد.');
        redirect('admin/index.php?day=' . urlencode($date));
    }
}

$stmt = db()->prepare(
    'SELECT a.*, c.name AS customer_name, c.phone, c.is_vip, c.id AS customer_id, s.name AS service_name
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     JOIN services s ON s.id = a.service_id
     WHERE a.appt_date = ?
     ORDER BY a.start_time'
);
$stmt->execute([$day]);
$rows = $stmt->fetchAll();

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

render_admin_header('نوبت‌های روز');
?>
<div class="actions-row" style="margin-bottom:1rem;align-items:center">
  <a class="btn btn-ghost btn-sm" href="?day=<?= e($prev) ?>">روز قبل</a>
  <strong><?= e(Jalali::formatFromGregorianDate($day)) ?></strong>
  <a class="btn btn-ghost btn-sm" href="?day=<?= e($next) ?>">روز بعد</a>
  <form method="get" style="display:flex;gap:0.4rem;margin-right:auto">
    <input type="date" name="day" value="<?= e($day) ?>">
    <button class="btn btn-sm" type="submit">برو</button>
  </form>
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
            <input type="hidden" name="action" value="reschedule_decide">
            <input type="hidden" name="rid" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="decide" value="approve">
            <button class="btn btn-sm btn-ok" type="submit">تایید جابه‌جایی</button>
          </form>
          <form method="post">
            <?= csrf_field() ?>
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
  <p class="empty">نوبتی برای این روز نیست.</p>
<?php else: ?>
  <?php foreach ($rows as $a): ?>
    <article class="panel">
      <div class="actions-row" style="justify-content:space-between">
        <strong><?= e(persian_digits(time_hm($a['start_time']))) ?> · <?= e($a['service_name']) ?></strong>
        <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
      </div>
      <p>
        <a href="<?= e(base_url('admin/customer.php?id=' . (int) $a['customer_id'])) ?>" style="color:var(--accent);text-decoration:none">
          <?= e($a['customer_name']) ?><?= $a['is_vip'] ? ' ★' : '' ?>
        </a>
        — <?= e($a['phone']) ?>
      </p>
      <p class="muted">مدت <?= e(persian_digits((string) $a['duration_minutes'])) ?> دقیقه · کد <?= e($a['code']) ?></p>
      <div class="actions-row" style="margin-top:0.75rem">
        <?php if ($a['status'] === 'pending'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-ok" type="submit">تایید</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">رد</button></form>
        <?php endif; ?>
        <?php if (in_array($a['status'], ['confirmed', 'pending'], true)): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="done"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm" type="submit">انجام شد</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="no_show"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-ghost" type="submit">حاضر نشد</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">لغو</button></form>
        <?php endif; ?>
      </div>
      <?php if (in_array($a['status'], ['pending', 'confirmed'], true)): ?>
        <details style="margin-top:0.75rem">
          <summary class="muted" style="cursor:pointer">تغییر مدت / جابه‌جایی</summary>
          <form method="post" class="form-grid" style="margin-top:0.75rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="duration">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <label>مدت (دقیقه)
              <input type="number" name="duration" min="15" step="15" value="<?= (int) $a['duration_minutes'] ?>">
            </label>
            <button class="btn btn-sm" type="submit">ذخیره مدت</button>
          </form>
          <form method="post" class="form-grid" style="margin-top:0.75rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <label>تاریخ جدید<input type="date" name="new_date" value="<?= e($a['appt_date']) ?>" required></label>
            <label>ساعت جدید<input type="time" name="new_time" value="<?= e(time_hm($a['start_time'])) ?>" required></label>
            <label>مدت<input type="number" name="new_duration" value="<?= (int) $a['duration_minutes'] ?>" min="15" step="15"></label>
            <button class="btn btn-sm" type="submit">جابه‌جایی</button>
          </form>
        </details>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<div class="panel" style="margin-top:1.5rem">
  <h2>ثبت سریع نوبت (مشتری ثابت / VIP)</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="quick_book">
    <input type="hidden" name="date" value="<?= e($day) ?>">
    <label>نام<input type="text" name="name" required></label>
    <label>موبایل<input type="tel" name="phone" required pattern="09[0-9]{9}"></label>
    <label>خدمت
      <select name="service" required>
        <?php foreach ($services as $s): ?>
          <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>ساعت<input type="time" name="time" required step="1800"></label>
    <label style="display:flex;align-items:center;gap:0.5rem;flex-direction:row">
      <input type="checkbox" name="is_vip" value="1"> VIP
    </label>
    <button class="btn" type="submit">ثبت و تایید</button>
  </form>
</div>
<?php render_admin_footer(); ?>
