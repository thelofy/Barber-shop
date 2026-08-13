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
            if ($closed) {
                $start = '00:00:00';
                $end = '00:00:00';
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
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            flash('error', 'تاریخ شمسی را انتخاب کنید.');
            redirect('admin/hours.php');
        }
        if (strlen($start) === 5) {
            $start .= ':00';
        }
        if (strlen($end) === 5) {
            $end .= ':00';
        }
        if ($start >= $end) {
            flash('error', 'ساعت پایان باید بعد از شروع باشد.');
            redirect('admin/hours.php');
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

$slotNow = setting_int('default_slot_minutes', 60);
$slotChoices = [30, 45, 60, 90, 120];

render_admin_header('ساعات کاری');
?>
<form method="post" class="hours-form" data-hours-form>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="hours">

  <section class="panel hours-slot">
    <h2>مدت هر نوبت</h2>
    <p class="muted hours-lead">مشتری‌ها اسلات‌ها را با این فاصله می‌بینند.</p>
    <div class="hours-slot__choices" role="radiogroup" aria-label="مدت اسلات">
      <?php foreach ($slotChoices as $mins): ?>
        <label class="hours-chip">
          <input type="radio" name="default_slot" value="<?= (int) $mins ?>"<?= $slotNow === $mins ? ' checked' : '' ?>>
          <span><?= e(persian_digits((string) $mins)) ?> دقیقه</span>
        </label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <h2>ساعات هفتگی</h2>
    <p class="muted hours-lead">برای هر روز بازه را مشخص کن؛ با دکمهٔ باز / تعطیل وضعیت روز را عوض کن.</p>

    <div class="hours-days">
      <?php foreach ($weekdays as $i => $label): ?>
        <?php
          $h = $hours[$i] ?? ['start_time' => '10:00:00', 'end_time' => '20:00:00', 'is_closed' => 0];
          $closed = (int) $h['is_closed'] === 1;
        ?>
        <article class="hours-day<?= $closed ? ' is-closed' : '' ?>" data-hours-day>
          <header class="hours-day__head">
            <div>
              <strong class="hours-day__name"><?= e($label) ?></strong>
              <span class="hours-day__hint" data-hours-hint>
                <?= $closed
                  ? 'تعطیل'
                  : 'از ' . persian_digits(time_hm($h['start_time'])) . ' تا ' . persian_digits(time_hm($h['end_time'])) ?>
              </span>
            </div>
            <label class="hours-state">
              <input
                type="checkbox"
                name="closed[<?= $i ?>]"
                value="1"
                data-hours-closed
                <?= $closed ? 'checked' : '' ?>
              >
              <span class="hours-state__track" aria-hidden="true">
                <span class="hours-state__thumb"></span>
                <span class="hours-state__opt hours-state__opt--open">باز</span>
                <span class="hours-state__opt hours-state__opt--closed">تعطیل</span>
              </span>
            </label>
          </header>

          <div class="hours-day__times" data-hours-times<?= $closed ? ' hidden' : '' ?>>
            <label class="hours-field">
              <span>شروع کار</span>
              <?= input_time_fa("start[$i]", $closed ? '10:00' : $h['start_time'], ['step' => 30]) ?>
            </label>
            <span class="hours-day__sep" aria-hidden="true">تا</span>
            <label class="hours-field">
              <span>پایان کار</span>
              <?= input_time_fa("end[$i]", $closed ? '20:00' : $h['end_time'], ['step' => 30]) ?>
            </label>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <button class="btn btn-block hours-save" type="submit">ذخیره ساعات کاری</button>
  </section>
</form>

<section class="panel">
  <h2>بستن بازه خاص</h2>
  <p class="muted hours-lead">برای مرخصی یا تعطیلی موقت یک تاریخ شمسی و بازه ساعت ببند.</p>
  <form method="post" class="form-grid hours-block-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="block">
    <label class="hours-field">
      <span>تاریخ</span>
      <?= input_jalali_date('block_date', '', ['required' => true]) ?>
    </label>
    <div class="hours-day__times">
      <label class="hours-field">
        <span>از ساعت</span>
        <?= input_time_fa('block_start', '10:00', ['required' => true, 'step' => 30]) ?>
      </label>
      <span class="hours-day__sep" aria-hidden="true">تا</span>
      <label class="hours-field">
        <span>تا ساعت</span>
        <?= input_time_fa('block_end', '14:00', ['required' => true, 'step' => 30]) ?>
      </label>
    </div>
    <label class="hours-field">
      <span>دلیل (اختیاری)</span>
      <input type="text" name="reason" maxlength="255" placeholder="مثلاً مرخصی یا تعمیرات">
    </label>
    <button class="btn btn-block" type="submit">ثبت بلاک</button>
  </form>
</section>

<?php if ($blocks): ?>
  <section class="panel">
    <h2>بلاک‌های نزدیک</h2>
    <div class="hours-blocks">
      <?php foreach ($blocks as $b): ?>
        <article class="hours-block">
          <div>
            <strong><?= e(persian_digits(Jalali::formatFromGregorianDate($b['block_date']))) ?></strong>
            <p class="muted">
              <?= e(persian_digits(time_hm($b['start_time']))) ?> تا <?= e(persian_digits(time_hm($b['end_time']))) ?>
              <?php if (!empty($b['reason'])): ?> · <?= e($b['reason']) ?><?php endif; ?>
            </p>
          </div>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="unblock">
            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">حذف</button>
          </form>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
<?php render_admin_footer(); ?>
