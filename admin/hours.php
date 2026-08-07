<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$weekdays = Jalali::weekdays();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? 'hours';

    if ($action === 'hours') {
        foreach ($weekdays as $i => $label) {
            $closed = !empty($_POST['closed'][$i]);
            $start = $_POST['start'][$i] ?? '10:00';
            $end = $_POST['end'][$i] ?? '20:00';
            if (strlen($start) === 5) {
                $start .= ':00';
            }
            if (strlen($end) === 5) {
                $end .= ':00';
            }
            if (db_is_sqlite()) {
                $stmt = db()->prepare(
                    'INSERT INTO working_hours (weekday, start_time, end_time, is_closed) VALUES (?, ?, ?, ?)
                     ON CONFLICT(weekday) DO UPDATE SET
                       start_time = excluded.start_time,
                       end_time = excluded.end_time,
                       is_closed = excluded.is_closed'
                );
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO working_hours (weekday, start_time, end_time, is_closed) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time), is_closed = VALUES(is_closed)'
                );
            }
            $stmt->execute([$i, $start, $end, $closed ? 1 : 0]);
        }
        $slot = max(15, (int) ($_POST['default_slot'] ?? 60));
        set_setting('default_slot_minutes', (string) $slot);
        flash('ok', 'ساعات کاری ذخیره شد.');
        redirect('admin/hours.php');
    }

    if ($action === 'block') {
        $date = $_POST['block_date'] ?? '';
        $start = $_POST['block_start'] ?? '';
        $end = $_POST['block_end'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        if (strlen($start) === 5) {
            $start .= ':00';
        }
        if (strlen($end) === 5) {
            $end .= ':00';
        }
        db()->prepare(
            'INSERT INTO blocked_ranges (block_date, start_time, end_time, reason) VALUES (?, ?, ?, ?)'
        )->execute([$date, $start, $end, $reason ?: null]);
        flash('ok', 'بازه بسته شد.');
        redirect('admin/hours.php');
    }

    if ($action === 'unblock') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM blocked_ranges WHERE id = ?')->execute([$id]);
        flash('ok', 'بلاک حذف شد.');
        redirect('admin/hours.php');
    }
}

$hours = BookingService::workingHoursMap();
if (db_is_sqlite()) {
    $blocks = db()->query(
        "SELECT * FROM blocked_ranges WHERE block_date >= date('now','localtime','-1 day') ORDER BY block_date, start_time"
    )->fetchAll();
} else {
    $blocks = db()->query(
        'SELECT * FROM blocked_ranges WHERE block_date >= CURDATE() - INTERVAL 1 DAY ORDER BY block_date, start_time'
    )->fetchAll();
}

render_admin_header('ساعات کاری و بلاک');
?>
<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="hours">
  <label>مدت اسلات پیش‌فرض (دقیقه)
    <input type="number" name="default_slot" value="<?= e((string) setting_int('default_slot_minutes', 60)) ?>" min="15" step="15">
  </label>
  <?php foreach ($weekdays as $i => $label): ?>
    <?php $h = $hours[$i] ?? ['start_time' => '10:00:00', 'end_time' => '20:00:00', 'is_closed' => 0]; ?>
    <div style="display:grid;gap:0.5rem;padding:0.75rem 0;border-top:1px solid var(--line)">
      <strong><?= e($label) ?></strong>
      <label style="display:flex;flex-direction:row;align-items:center;gap:0.5rem">
        <input type="checkbox" name="closed[<?= $i ?>]" value="1" <?= (int) $h['is_closed'] ? 'checked' : '' ?>> تعطیل
      </label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem">
        <label>از<?= input_time_fa("start[$i]", $h['start_time'], ['step' => 30]) ?></label>
        <label>تا<?= input_time_fa("end[$i]", $h['end_time'], ['step' => 30]) ?></label>
      </div>
    </div>
  <?php endforeach; ?>
  <button class="btn" type="submit">ذخیره ساعات</button>
</form>

<div class="panel">
  <h2>بستن بازه خاص</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="block">
    <label>تاریخ<?= input_jalali_date('block_date', '', ['required' => true]) ?></label>
    <label>از<?= input_time_fa('block_start', '', ['required' => true, 'step' => 30]) ?></label>
    <label>تا<?= input_time_fa('block_end', '', ['required' => true, 'step' => 30]) ?></label>
    <label>دلیل<input type="text" name="reason" maxlength="255"></label>
    <button class="btn" type="submit">بلاک کن</button>
  </form>
</div>

<?php if ($blocks): ?>
  <div class="panel">
    <h2>بلاک‌های نزدیک</h2>
    <?php foreach ($blocks as $b): ?>
      <div class="actions-row" style="justify-content:space-between;margin-bottom:0.5rem">
        <span><?= e(persian_digits(Jalali::formatFromGregorianDate($b['block_date']))) ?> · <?= e(persian_digits(time_hm($b['start_time']))) ?>–<?= e(persian_digits(time_hm($b['end_time']))) ?> <?= e($b['reason'] ?? '') ?></span>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="unblock">
          <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">حذف</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php render_admin_footer(); ?>
