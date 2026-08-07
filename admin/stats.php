<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('today -6 days'));
$monthAgo = date('Y-m-d', strtotime('today -30 days'));

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM appointments WHERE appt_date = ? AND status IN ('pending','confirmed','done')"
);
$stmt->execute([$today]);
$todayCount = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM appointments WHERE appt_date BETWEEN ? AND ? AND status IN ('confirmed','done','pending')"
);
$stmt->execute([$weekStart, $today]);
$weekCount = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM appointments WHERE status = 'no_show' AND appt_date >= ?"
);
$stmt->execute([$monthAgo]);
$noShow = (int) $stmt->fetchColumn();

$pending = (int) db()->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();

$stmt = db()->prepare(
    "SELECT s.name, COUNT(*) AS cnt
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     WHERE a.appt_date >= ?
       AND a.status IN ('confirmed','done')
     GROUP BY s.id, s.name
     ORDER BY cnt DESC
     LIMIT 5"
);
$stmt->execute([$monthAgo]);
$popular = $stmt->fetchAll();

render_admin_header('آمار');
?>
<div class="stats-grid">
  <div class="stat"><strong><?= e(persian_digits((string) $todayCount)) ?></strong><span>نوبت امروز</span></div>
  <div class="stat"><strong><?= e(persian_digits((string) $weekCount)) ?></strong><span>۷ روز اخیر</span></div>
  <div class="stat"><strong><?= e(persian_digits((string) $pending)) ?></strong><span>در انتظار تایید</span></div>
  <div class="stat"><strong><?= e(persian_digits((string) $noShow)) ?></strong><span>حاضر نشد (۳۰ روز)</span></div>
</div>

<div class="panel">
  <h2>محبوب‌ترین خدمات (۳۰ روز)</h2>
  <?php if (!$popular): ?>
    <p class="muted">داده‌ای نیست.</p>
  <?php else: ?>
    <?php foreach ($popular as $p): ?>
      <p><?= e($p['name']) ?> — <?= e(persian_digits((string) $p['cnt'])) ?></p>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php render_admin_footer(); ?>
