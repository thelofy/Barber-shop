<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$today = date('Y-m-d');
$ahead = setting_int('booking_days_ahead', 14);
$period = $_GET['period'] ?? 'this_week';
// سازگاری با لینک‌های قدیمی
$period = match ($period) {
    '7d' => 'this_week',
    '30d' => 'last_7',
    'month' => 'mtd',
    default => $period,
};
$allowedPeriods = ['today', 'this_week', 'last_week', 'mtd', 'last_month', 'last_7'];
if (!in_array($period, $allowedPeriods, true)) {
    $period = 'this_week';
}

[$from, $to, $periodLabel, $periodHint] = match ($period) {
    'today' => [$today, $today, 'امروز', 'وضعیت همین روز'],
    'this_week' => (static function () use ($today): array {
        [$wFrom, $wTo] = Jalali::currentJalaliWeekGregorianRange($today);
        return [$wFrom, $wTo, 'این هفته', 'شنبه تا جمعه · شامل نوبت‌های باقی‌مانده هفته'];
    })(),
    'last_week' => (static function () use ($today): array {
        [$wFrom, $wTo] = Jalali::previousJalaliWeekGregorianRange($today);
        return [$wFrom, $wTo, 'هفته گذشته', 'شنبه تا جمعه هفته قبل · برای مقایسه عملکرد'];
    })(),
    'mtd' => (static function () use ($today): array {
        [$mFrom] = Jalali::currentJalaliMonthGregorianRange();
        return [$mFrom, $today, 'این ماه تا امروز', 'از اول ماه شمسی تا امروز'];
    })(),
    'last_month' => (static function () use ($today): array {
        [$mFrom, $mTo] = Jalali::previousJalaliMonthGregorianRange($today);
        return [$mFrom, $mTo, 'ماه گذشته', 'ماه شمسی کامل قبلی'];
    })(),
    default => [ // last_7
        date('Y-m-d', strtotime($today . ' -6 days')),
        $today,
        '۷ روز اخیر',
        'امروز و ۶ روز قبل · روند کوتاه‌مدت',
    ],
};
$countBetween = static function (string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};

$fetchAll = static function (string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
};

// —— نمای سریع امروز ——
$todayByStatus = $fetchAll(
    "SELECT status, COUNT(*) AS cnt FROM appointments WHERE appt_date = ? GROUP BY status",
    [$today]
);
$todayMap = [
    'pending' => 0,
    'confirmed' => 0,
    'done' => 0,
    'cancelled' => 0,
    'rejected' => 0,
    'no_show' => 0,
];
foreach ($todayByStatus as $r) {
    if (isset($todayMap[$r['status']])) {
        $todayMap[$r['status']] = (int) $r['cnt'];
    }
}
$todayActive = $todayMap['pending'] + $todayMap['confirmed'] + $todayMap['done'];
$todayMinutes = $countBetween(
    "SELECT COALESCE(SUM(duration_minutes),0) FROM appointments
     WHERE appt_date = ? AND status IN ('pending','confirmed','done')",
    [$today]
);
$todaySlots = BookingService::slotsForDate($today);
$todayFree = count(array_filter($todaySlots, fn($s) => $s['available']));
$todayTotalSlots = count($todaySlots);
$pendingResched = $countBetween("SELECT COUNT(*) FROM reschedule_requests WHERE status = 'pending'");
$waitWaiting = $countBetween("SELECT COUNT(*) FROM waitlist WHERE status = 'waiting'");
$waitNotified = $countBetween("SELECT COUNT(*) FROM waitlist WHERE status = 'notified'");

// —— آمار بازه ——
$statusRows = $fetchAll(
    "SELECT status, COUNT(*) AS cnt FROM appointments
     WHERE appt_date BETWEEN ? AND ? GROUP BY status",
    [$from, $to]
);
$statusMap = [
    'pending' => 0,
    'confirmed' => 0,
    'done' => 0,
    'cancelled' => 0,
    'rejected' => 0,
    'no_show' => 0,
];
foreach ($statusRows as $r) {
    if (isset($statusMap[$r['status']])) {
        $statusMap[$r['status']] = (int) $r['cnt'];
    }
}
$periodTotal = array_sum($statusMap);
$periodMinutes = $countBetween(
    "SELECT COALESCE(SUM(duration_minutes),0) FROM appointments
     WHERE appt_date BETWEEN ? AND ? AND status IN ('confirmed','done')",
    [$from, $to]
);
$periodHours = round($periodMinutes / 60, 1);

$doneLike = $statusMap['done'] + $statusMap['confirmed'] + $statusMap['no_show'];
$completionRate = $doneLike > 0
    ? (int) round(100 * $statusMap['done'] / $doneLike)
    : 0;
$noShowRate = $doneLike > 0
    ? (int) round(100 * $statusMap['no_show'] / $doneLike)
    : 0;
$cancelRate = $periodTotal > 0
    ? (int) round(100 * ($statusMap['cancelled'] + $statusMap['rejected']) / $periodTotal)
    : 0;

// روند: ۷ روز گذشته + ۷ روز آینده
$trendFrom = date('Y-m-d', strtotime($today . ' -6 days'));
$trendTo = date('Y-m-d', strtotime($today . ' +7 days'));
$trendRows = $fetchAll(
    "SELECT appt_date, status, COUNT(*) AS cnt FROM appointments
     WHERE appt_date BETWEEN ? AND ?
     GROUP BY appt_date, status",
    [$trendFrom, $trendTo]
);
$trend = [];
for ($i = -6; $i <= 7; $i++) {
    $d = date('Y-m-d', strtotime($today . ($i >= 0 ? " +$i days" : " $i days")));
    $trend[$d] = ['active' => 0, 'done' => 0, 'lost' => 0];
}
foreach ($trendRows as $r) {
    $d = $r['appt_date'];
    if (!isset($trend[$d])) {
        continue;
    }
    $c = (int) $r['cnt'];
    if (in_array($r['status'], ['pending', 'confirmed'], true)) {
        $trend[$d]['active'] += $c;
    } elseif ($r['status'] === 'done') {
        $trend[$d]['done'] += $c;
    } elseif (in_array($r['status'], ['cancelled', 'rejected', 'no_show'], true)) {
        $trend[$d]['lost'] += $c;
    }
}
$trendMax = 1;
foreach ($trend as $t) {
    $trendMax = max($trendMax, $t['active'] + $t['done'] + $t['lost']);
}

// خدمات — همه وضعیت‌های رزروشده در بازه
$services = $fetchAll(
    "SELECT s.name, COUNT(*) AS cnt, COALESCE(SUM(a.duration_minutes),0) AS mins
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     WHERE a.appt_date BETWEEN ? AND ?
     GROUP BY s.id, s.name
     ORDER BY cnt DESC",
    [$from, $to]
);
$svcMax = 1;
foreach ($services as $s) {
    $svcMax = max($svcMax, (int) $s['cnt']);
}

// شلوغ‌ترین ساعت‌ها
$hourRows = $fetchAll(
    "SELECT substr(start_time,1,2) AS hh, COUNT(*) AS cnt
     FROM appointments
     WHERE appt_date BETWEEN ? AND ?
       AND status IN ('pending','confirmed','done')
     GROUP BY substr(start_time,1,2)
     ORDER BY hh",
    [$from, $to]
);
$hourMax = 1;
foreach ($hourRows as $h) {
    $hourMax = max($hourMax, (int) $h['cnt']);
}

// شلوغ‌ترین روزهای هفته
$weekdayRows = $fetchAll(
    "SELECT appt_date, COUNT(*) AS cnt
     FROM appointments
     WHERE appt_date BETWEEN ? AND ?
       AND status IN ('pending','confirmed','done')
     GROUP BY appt_date",
    [$from, $to]
);
$weekdayNames = Jalali::weekdays();
$weekdayCounts = array_fill(0, 7, 0);
foreach ($weekdayRows as $r) {
    $ts = strtotime($r['appt_date'] . ' 12:00:00');
    if ($ts === false) {
        continue;
    }
    $wd = Jalali::weekdayFromTs($ts);
    $weekdayCounts[$wd] += (int) $r['cnt'];
}
$wdMax = max(1, ...$weekdayCounts);

// مشتریان
$newCustomers = $countBetween(
    'SELECT COUNT(*) FROM customers WHERE date(created_at) BETWEEN ? AND ?',
    [$from, $to]
);
$totalCustomers = $countBetween('SELECT COUNT(*) FROM customers');
$returning = $fetchAll(
    "SELECT c.name, c.phone, COUNT(*) AS cnt
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     WHERE a.appt_date BETWEEN ? AND ?
       AND a.status IN ('confirmed','done')
     GROUP BY c.id, c.name, c.phone
     HAVING COUNT(*) >= 2
     ORDER BY cnt DESC
     LIMIT 8",
    [$from, $to]
);
$topCustomers = $fetchAll(
    "SELECT c.id, c.name, c.phone, COUNT(*) AS cnt
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     WHERE a.appt_date BETWEEN ? AND ?
       AND a.status IN ('confirmed','done','pending')
     GROUP BY c.id, c.name, c.phone
     ORDER BY cnt DESC
     LIMIT 8",
    [$from, $to]
);

// پیامک
$smsTotal = $countBetween(
    'SELECT COUNT(*) FROM sms_log WHERE date(created_at) BETWEEN ? AND ?',
    [$from, $to]
);
$smsOk = $countBetween(
    'SELECT COUNT(*) FROM sms_log WHERE date(created_at) BETWEEN ? AND ? AND success = 1',
    [$from, $to]
);
$smsRate = $smsTotal > 0 ? (int) round(100 * $smsOk / $smsTotal) : 0;

// نوبت‌های آینده
$upcoming = $countBetween(
    "SELECT COUNT(*) FROM appointments
     WHERE appt_date > ? AND status IN ('pending','confirmed')",
    [$today]
);
$upcomingToday = $todayMap['pending'] + $todayMap['confirmed'];

// برنامه روزهای بعد (فردا به بعد)
$agendaTo = date('Y-m-d', strtotime($today . ' +' . max(7, $ahead) . ' days'));
$agendaRows = $fetchAll(
    "SELECT a.appt_date, a.start_time, a.status, a.duration_minutes, a.code,
            c.name AS customer_name, c.phone, c.id AS customer_id, s.name AS service_name
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     JOIN services s ON s.id = a.service_id
     WHERE a.appt_date > ? AND a.appt_date <= ?
       AND a.status IN ('pending','confirmed','done','cancelled','rejected','no_show')
     ORDER BY a.appt_date ASC, a.start_time ASC",
    [$today, $agendaTo]
);
$agendaByDay = [];
foreach ($agendaRows as $row) {
    $agendaByDay[$row['appt_date']][] = $row;
}
$tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
$dayAfter = date('Y-m-d', strtotime($today . ' +2 days'));

$dayTitle = static function (string $date) use ($tomorrow, $dayAfter): string {
    $base = persian_digits(Jalali::formatFromGregorianDate($date, true));
    if ($date === $tomorrow) {
        return 'فردا · ' . $base;
    }
    if ($date === $dayAfter) {
        return 'پس‌فردا · ' . $base;
    }
    return $base;
};

$pct = static function (int $n, int $max): int {
    return (int) round(100 * $n / max(1, $max));
};

$periods = [
    'today' => 'امروز',
    'this_week' => 'این هفته',
    'last_week' => 'هفته گذشته',
    'mtd' => 'این ماه',
    'last_month' => 'ماه گذشته',
    'last_7' => '۷ روز اخیر',
];

render_admin_header('آمار');
?>

<nav class="stats-periods" aria-label="بازه گزارش">
  <?php foreach ($periods as $key => $label): ?>
    <a class="stats-period<?= $period === $key ? ' is-active' : '' ?>"
       href="<?= e(base_url('admin/stats.php?period=' . $key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<p class="stats-period-note muted">
  <strong><?= e($periodLabel) ?></strong>
  · از <?= e(persian_digits(Jalali::formatFromGregorianDate($from, false))) ?>
  تا <?= e(persian_digits(Jalali::formatFromGregorianDate($to, false))) ?>
  <?php if (!empty($periodHint)): ?>
    <span class="stats-period-note__hint">— <?= e($periodHint) ?></span>
  <?php endif; ?>
</p>

<section class="stats-section">
  <header class="stats-section__head">
    <h2>وضعیت امروز</h2>
    <a class="btn btn-sm btn-ghost" href="<?= e(base_url('admin/index.php?view=day&day=' . urlencode($today))) ?>">نوبت‌های امروز</a>
  </header>
  <div class="stats-grid">
    <div class="stat"><strong><?= e(persian_digits((string) $todayActive)) ?></strong><span>نوبت فعال امروز</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $upcomingToday)) ?></strong><span>باقی‌مانده امروز</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $todayMap['done'])) ?></strong><span>انجام‌شده امروز</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $todayFree)) ?>/<?= e(persian_digits((string) $todayTotalSlots)) ?></strong><span>اسلات خالی</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $waitWaiting)) ?></strong><span>منتظر جای خالی</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $todayMinutes)) ?></strong><span>دقیقه رزرو امروز</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $pendingResched)) ?></strong><span>درخواست جابه‌جایی</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $upcoming)) ?></strong><span>نوبت روزهای بعد</span></div>
  </div>
</section>

<section class="stats-section panel" id="upcoming-days">
  <header class="stats-section__head">
    <h2>برنامه روزهای بعد</h2>
    <p class="muted">فردا تا <?= e(persian_digits((string) max(7, $ahead))) ?> روز آینده</p>
  </header>

  <?php if (!$agendaByDay): ?>
    <p class="empty">برای روزهای بعد نوبتی ثبت نشده.</p>
  <?php else: ?>
    <div class="stats-day-chips">
      <?php foreach ($agendaByDay as $dateKey => $dayAppts):
        $activeCnt = 0;
        foreach ($dayAppts as $a) {
            if (in_array($a['status'], ['pending', 'confirmed'], true)) {
                $activeCnt++;
            }
        }
        $chipLabel = $dateKey === $tomorrow ? 'فردا' : ($dateKey === $dayAfter ? 'پس‌فردا' : persian_digits((string) (int) explode('-', Jalali::gregorianToJalaliYmd($dateKey))[2]));
      ?>
        <a class="stats-day-chip<?= $dateKey === $tomorrow ? ' is-tomorrow' : '' ?>" href="#day-<?= e($dateKey) ?>">
          <strong><?= e($chipLabel) ?></strong>
          <span><?= e(persian_digits((string) $activeCnt)) ?> فعال · <?= e(persian_digits((string) count($dayAppts))) ?> کل</span>
        </a>
      <?php endforeach; ?>
    </div>

    <?php foreach ($agendaByDay as $dateKey => $dayAppts):
      $activeCnt = 0;
      $mins = 0;
      foreach ($dayAppts as $a) {
          if (in_array($a['status'], ['pending', 'confirmed'], true)) {
              $activeCnt++;
              $mins += (int) $a['duration_minutes'];
          }
      }
    ?>
      <article class="stats-day" id="day-<?= e($dateKey) ?>">
        <header class="stats-day__head">
          <div>
            <h3><?= e($dayTitle($dateKey)) ?></h3>
            <p class="muted"><?= e(persian_digits((string) $activeCnt)) ?> نوبت فعال · <?= e(persian_digits((string) $mins)) ?> دقیقه</p>
          </div>
          <a class="btn btn-sm btn-ghost" href="<?= e(base_url('admin/index.php?view=day&day=' . urlencode($dateKey))) ?>">باز کردن روز</a>
        </header>
        <ul class="stats-day__list">
          <?php foreach ($dayAppts as $a): ?>
            <li class="stats-day__item">
              <div class="stats-day__when">
                <strong dir="ltr"><?= e(persian_digits(time_hm($a['start_time']))) ?></strong>
                <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
              </div>
              <div class="stats-day__body">
                <strong><?= e($a['service_name']) ?></strong>
                <a href="<?= e(base_url('admin/customer.php?id=' . (int) $a['customer_id'])) ?>"><?= e($a['customer_name']) ?></a>
                <span class="muted" dir="ltr"><?= e($a['phone']) ?></span>
                <span class="muted"><?= e(persian_digits((string) $a['duration_minutes'])) ?> دقیقه · <?= e($a['code']) ?></span>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<section class="stats-section">
  <header class="stats-section__head">
    <h2>خلاصه <?= e($periodLabel) ?></h2>
  </header>
  <div class="stats-grid">
    <div class="stat"><strong><?= e(persian_digits((string) $periodTotal)) ?></strong><span>کل نوبت‌ها</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['done'])) ?></strong><span>انجام‌شده</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['confirmed'])) ?></strong><span>تایید شده</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['pending'])) ?></strong><span>در انتظار تایید</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['cancelled'])) ?></strong><span>لغو شده</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['rejected'])) ?></strong><span>رد شده</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $statusMap['no_show'])) ?></strong><span>حاضر نشد</span></div>
    <div class="stat"><strong><?= e(persian_digits((string) $periodHours)) ?></strong><span>ساعت کار تقریبی</span></div>
  </div>
  <div class="stats-rates">
    <div class="stats-rate">
      <span class="stats-rate__label">نرخ انجام</span>
      <strong><?= e(persian_digits((string) $completionRate)) ?>٪</strong>
      <div class="stats-bar"><i style="width:<?= (int) $completionRate ?>%"></i></div>
    </div>
    <div class="stats-rate">
      <span class="stats-rate__label">نرخ حاضرنشدن</span>
      <strong><?= e(persian_digits((string) $noShowRate)) ?>٪</strong>
      <div class="stats-bar stats-bar--warn"><i style="width:<?= (int) $noShowRate ?>%"></i></div>
    </div>
    <div class="stats-rate">
      <span class="stats-rate__label">نرخ لغو/رد</span>
      <strong><?= e(persian_digits((string) $cancelRate)) ?>٪</strong>
      <div class="stats-bar stats-bar--danger"><i style="width:<?= (int) $cancelRate ?>%"></i></div>
    </div>
  </div>
</section>

<section class="stats-section panel">
  <header class="stats-section__head">
    <h2>روند ۲ هفته</h2>
    <p class="muted">۷ روز گذشته تا ۷ روز آینده</p>
  </header>
  <div class="stats-trend" role="img" aria-label="نمودار روند نوبت‌ها">
    <?php foreach ($trend as $d => $t):
      $sum = $t['done'] + $t['active'] + $t['lost'];
      $h = $sum > 0 ? max(12, $pct($sum, $trendMax)) : 4;
      $isToday = $d === $today;
      $label = persian_digits(Jalali::formatFromGregorianDate($d, false));
      $parts = explode('-', Jalali::gregorianToJalaliYmd($d));
      $dayNum = persian_digits((string) (int) ($parts[2] ?? '0'));
    ?>
      <div class="stats-trend__col<?= $isToday ? ' is-today' : '' ?><?= $sum > 0 ? ' has-data' : '' ?>" title="<?= e($label . ' · ' . persian_digits((string) $sum) . ' نوبت') ?>">
        <div class="stats-trend__stack<?= $sum === 0 ? ' is-empty' : '' ?>" style="height:<?= (int) $h ?>%">
          <?php if ($t['done']): ?><span class="is-done" style="flex:<?= (int) $t['done'] ?>"></span><?php endif; ?>
          <?php if ($t['active']): ?><span class="is-active" style="flex:<?= (int) $t['active'] ?>"></span><?php endif; ?>
          <?php if ($t['lost']): ?><span class="is-lost" style="flex:<?= (int) $t['lost'] ?>"></span><?php endif; ?>
        </div>
        <em><?= e($dayNum) ?></em>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="stats-legend">
    <span><i class="is-done"></i> انجام‌شده</span>
    <span><i class="is-active"></i> فعال</span>
    <span><i class="is-lost"></i> لغو/رد/غایب</span>
  </div>
</section>

<div class="stats-split">
  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>خدمات در <?= e($periodLabel) ?></h2>
    </header>
    <?php if (!$services): ?>
      <p class="empty">نوبتی در این بازه نیست.</p>
    <?php else: ?>
      <ul class="stats-rank">
        <?php foreach ($services as $s): ?>
          <li>
            <div class="stats-rank__row">
              <strong><?= e($s['name']) ?></strong>
              <span><?= e(persian_digits((string) $s['cnt'])) ?> نوبت · <?= e(persian_digits((string) $s['mins'])) ?> دقیقه</span>
            </div>
            <div class="stats-bar"><i style="width:<?= $pct((int) $s['cnt'], $svcMax) ?>%"></i></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>وضعیت نوبت‌ها</h2>
    </header>
    <ul class="stats-rank">
      <?php
        $statusLabels = [
          'done' => 'انجام‌شده',
          'confirmed' => 'تایید شده',
          'pending' => 'در انتظار',
          'cancelled' => 'لغو شده',
          'rejected' => 'رد شده',
          'no_show' => 'حاضر نشد',
        ];
        $stMax = max(1, ...array_values($statusMap));
        foreach ($statusLabels as $key => $label):
          $n = $statusMap[$key];
      ?>
        <li>
          <div class="stats-rank__row">
            <strong><?= e($label) ?></strong>
            <span><?= e(persian_digits((string) $n)) ?></span>
          </div>
          <div class="stats-bar"><i style="width:<?= $pct($n, $stMax) ?>%"></i></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<div class="stats-split">
  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>شلوغ‌ترین ساعت‌ها</h2>
    </header>
    <?php if (!$hourRows): ?>
      <p class="empty">داده‌ای نیست.</p>
    <?php else: ?>
      <ul class="stats-rank">
        <?php foreach ($hourRows as $h):
          $hh = persian_digits(str_pad($h['hh'], 2, '0', STR_PAD_LEFT) . ':۰۰');
        ?>
          <li>
            <div class="stats-rank__row">
              <strong dir="ltr"><?= e($hh) ?></strong>
              <span><?= e(persian_digits((string) $h['cnt'])) ?> نوبت</span>
            </div>
            <div class="stats-bar"><i style="width:<?= $pct((int) $h['cnt'], $hourMax) ?>%"></i></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>شلوغ‌ترین روز هفته</h2>
    </header>
    <ul class="stats-rank">
      <?php for ($w = 0; $w < 7; $w++): ?>
        <li>
          <div class="stats-rank__row">
            <strong><?= e($weekdayNames[$w]) ?></strong>
            <span><?= e(persian_digits((string) $weekdayCounts[$w])) ?> نوبت</span>
          </div>
          <div class="stats-bar"><i style="width:<?= $pct($weekdayCounts[$w], $wdMax) ?>%"></i></div>
        </li>
      <?php endfor; ?>
    </ul>
  </section>
</div>

<div class="stats-split">
  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>مشتریان</h2>
    </header>
    <div class="stats-grid stats-grid--tight">
      <div class="stat"><strong><?= e(persian_digits((string) $totalCustomers)) ?></strong><span>کل مشتریان</span></div>
      <div class="stat"><strong><?= e(persian_digits((string) $newCustomers)) ?></strong><span>جدید در بازه</span></div>
      <div class="stat"><strong><?= e(persian_digits((string) count($returning))) ?></strong><span>بازدید مجدد (≥۲)</span></div>
    </div>
    <h3 class="stats-subhead">پرمراجعه‌ترین‌ها</h3>
    <?php if (!$topCustomers): ?>
      <p class="empty">داده‌ای نیست.</p>
    <?php else: ?>
      <ul class="stats-people">
        <?php foreach ($topCustomers as $c): ?>
          <li>
            <a href="<?= e(base_url('admin/customer.php?id=' . (int) $c['id'])) ?>">
              <strong><?= e($c['name']) ?></strong>
              <span dir="ltr"><?= e($c['phone']) ?></span>
            </a>
            <em><?= e(persian_digits((string) $c['cnt'])) ?> نوبت</em>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="stats-section panel">
    <header class="stats-section__head">
      <h2>عملیات و پیامک</h2>
    </header>
    <div class="stats-grid stats-grid--tight">
      <div class="stat"><strong><?= e(persian_digits((string) $smsTotal)) ?></strong><span>پیامک بازه</span></div>
      <div class="stat"><strong><?= e(persian_digits((string) $smsRate)) ?>٪</strong><span>موفقیت ارسال</span></div>
      <div class="stat"><strong><?= e(persian_digits((string) $waitWaiting)) ?></strong><span>منتظر جای خالی</span></div>
      <div class="stat"><strong><?= e(persian_digits((string) $waitNotified)) ?></strong><span>خبر خودکار داده‌شده</span></div>
    </div>
    <div class="stats-actions">
      <a class="btn btn-sm btn-ghost" href="<?= e(base_url('admin/index.php?view=all&status=pending')) ?>">نوبت‌های در انتظار</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(base_url('admin/customers.php')) ?>">مشتریان</a>
    </div>
  </section>
</div>

<?php render_admin_footer(); ?>
