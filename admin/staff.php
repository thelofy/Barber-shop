<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$salon = current_salon();
$salonId = $salon ? (int) $salon['id'] : 1;

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $specialty = trim($_POST['specialty'] ?? '');
        $phone = normalize_phone($_POST['phone'] ?? '');
        $commission = max(0, min(100, (int) ($_POST['commission_rate'] ?? 50)));

        if ($name === '') {
            flash('error', 'نام پرسنل الزامی است.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO staff (salon_id, name, phone, specialty, commission_rate) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$salonId, $name, $phone, $specialty, $commission]);
            flash('ok', "پرسنل «{$name}» با موفقیت افزوده شد.");
        }
        redirect('admin/staff.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT id, is_active FROM staff WHERE id = ? AND salon_id = ?');
        $st->execute([$id, $salonId]);
        $row = $st->fetch();
        if ($row) {
            $newStatus = $row['is_active'] ? 0 : 1;
            db()->prepare('UPDATE staff SET is_active = ? WHERE id = ?')->execute([$newStatus, $id]);
            flash('ok', 'وضعیت پرسنل به‌روز شد.');
        }
        redirect('admin/staff.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM staff WHERE id = ? AND salon_id = ?')->execute([$id, $salonId]);
        flash('ok', 'پرسنل حذف شد.');
        redirect('admin/staff.php');
    }
}

// لیست پرسنل
$stmt = db()->prepare('SELECT * FROM staff WHERE salon_id = ? ORDER BY sort_order, id');
$stmt->execute([$salonId]);
$staffMembers = $stmt->fetchAll();

// آمار کارکرد هر پرسنل در ماه جاری
$currentMonth = date('Y-m');
$statsStmt = db()->prepare(
    "SELECT a.staff_id, COUNT(a.id) as total_done, SUM(s.price) as total_revenue
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     WHERE a.salon_id = ? AND a.status = 'done' AND a.appt_date LIKE ?
     GROUP BY a.staff_id"
);
$statsStmt->execute([$salonId, "{$currentMonth}%"]);
$performance = [];
foreach ($statsStmt->fetchAll() as $p) {
    if ($p['staff_id']) {
        $performance[(int) $p['staff_id']] = $p;
    }
}

render_admin_header('مدیریت پرسنل و صندلی‌ها');
?>
<div class="page-head">
  <span class="page-kicker">تیم و آرایشگران</span>
  <h1 class="page-title">مدیریت پرسنل و محاسبه سهم</h1>
  <p class="section-lead">
    آرایشگران و متخصصین سالن را مدیریت کنید. درصد پورسانت هر شخص برای محاسبه سهم ماهانه لحاظ می‌شود.
  </p>
</div>

<div class="layout-2col" style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start;">
  <!-- لیست پرسنل -->
  <div class="panel">
    <h2 style="font-size:1.2rem;margin-bottom:1.25rem;">لیست پرسنل فعال (<?= count($staffMembers) ?> نفر)</h2>
    
    <?php if (empty($staffMembers)): ?>
      <p style="color:var(--muted);text-align:center;padding:2rem;">هنوز پرسنلی ثبت نشده است.</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:1rem;">
        <?php foreach ($staffMembers as $st): ?>
          <?php
            $perf = $performance[(int) $st['id']] ?? ['total_done' => 0, 'total_revenue' => 0];
            $commRate = (int) $st['commission_rate'];
            $staffShare = round(((int)$perf['total_revenue'] * $commRate) / 100);
            $salonShare = (int)$perf['total_revenue'] - $staffShare;
          ?>
          <div class="card" style="padding:1.25rem;border-radius:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
            <div>
              <div style="display:flex;align-items:center;gap:0.75rem;">
                <span style="font-size:1.5rem">✂️</span>
                <div>
                  <strong style="font-size:1.1rem;display:block"><?= e($st['name']) ?></strong>
                  <span style="font-size:0.85rem;color:var(--text-secondary);"><?= e($st['specialty'] ?: 'متخصص سالن') ?></span>
                  <?php if (!empty($st['phone'])): ?>
                    <span style="font-size:0.8rem;color:var(--muted);margin-right:0.5rem">· <?= e($st['phone']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- خلاصه کارکرد مالی ماه -->
              <div style="margin-top:0.75rem;font-size:0.82rem;background:rgba(0,0,0,0.15);padding:0.4rem 0.8rem;border-radius:10px;display:inline-flex;gap:1rem;">
                <span>نوبت‌های انجام‌شده: <strong><?= persian_digits($perf['total_done']) ?></strong></span>
                <span>درصد سهم: <strong><?= persian_digits($commRate) ?>٪</strong></span>
                <span>سهم پرسنل این ماه: <strong style="color:var(--amber)"><?= persian_digits(number_format($staffShare)) ?> تومان</strong></span>
              </div>
            </div>

            <div style="display:flex;gap:0.5rem;align-items:center;">
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= e($st['id']) ?>">
                <button type="submit" class="btn btn-sm <?= $st['is_active'] ? 'btn-ghost' : 'btn-warn' ?>">
                  <?= $st['is_active'] ? 'فعال' : 'غیرفعال' ?>
                </button>
              </form>

              <form method="post" onsubmit="return confirm('آیا از حذف این پرسنل اطمینان دارید؟');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= e($st['id']) ?>">
                <button type="submit" class="btn btn-sm btn-ghost" style="color:var(--danger)">حذف</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- فرم افزودن پرسنل جدید -->
  <div class="panel">
    <h2 style="font-size:1.15rem;margin-bottom:1rem;">افزودن آرایشگر / متخصص جدید</h2>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <label>نام و نام خانوادگی *
        <input type="text" name="name" required placeholder="مثال: آرش نوری / شبنم راد">
      </label>

      <label>تخصص یا لاین کاری
        <input type="text" name="specialty" placeholder="مثال: استایلیست هیرکات / متخصص ناخن">
      </label>

      <label>شماره تماس پرسنل
        <input type="tel" name="phone" placeholder="0912...">
      </label>

      <label>درصد پورسانت پرسنل (از ۱۰۰) *
        <input type="number" name="commission_rate" min="0" max="100" value="50" required>
        <small style="color:var(--muted);display:block;margin-top:0.25rem">مثلاً ۵۰ یعنی ۵۰٪ از قیمت خدمت به پرسنل و ۵۰٪ به سالن می‌رسد.</small>
      </label>

      <button type="submit" class="btn btn-amber" style="width:100%;margin-top:0.5rem;">
        + ثبت پرسنل
      </button>
    </form>
  </div>
</div>

<?php
render_admin_footer();
