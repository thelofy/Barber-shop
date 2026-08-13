<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) {
    flash('error', 'مشتری پیدا نشد.');
    redirect('admin/customers.php');
}

$uploadDir = $GLOBALS['config']['upload']['dir'];
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        db()->prepare('UPDATE customers SET name = ?, notes = ? WHERE id = ?')
            ->execute([$name, $notes, $id]);
        flash('ok', 'پروفایل ذخیره شد.');
        redirect('admin/customer.php?id=' . $id);
    }

    if ($action === 'photo' && !empty($_FILES['photo']['tmp_name'])) {
        $file = $_FILES['photo'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'آپلود ناموفق بود.');
            redirect('admin/customer.php?id=' . $id);
        }
        if ($file['size'] > $GLOBALS['config']['upload']['max_bytes']) {
            flash('error', 'حجم فایل زیاد است.');
            redirect('admin/customer.php?id=' . $id);
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($map[$mime])) {
            flash('error', 'فقط JPG/PNG/WEBP.');
            redirect('admin/customer.php?id=' . $id);
        }
        $name = 'c' . $id . '_' . bin2hex(random_bytes(6)) . '.' . $map[$mime];
        $dest = rtrim($uploadDir, '/') . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            flash('error', 'ذخیره فایل ناموفق.');
            redirect('admin/customer.php?id=' . $id);
        }
        $caption = trim($_POST['caption'] ?? '');
        $taken = trim((string) ($_POST['taken_on'] ?? ''));
        if ($taken === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $taken)) {
            flash('error', 'تاریخ مراجعه را از لیست نوبت‌ها انتخاب کنید.');
            redirect('admin/customer.php?id=' . $id);
        }
        $chk = db()->prepare(
            'SELECT 1 FROM appointments WHERE customer_id = ? AND appt_date = ? LIMIT 1'
        );
        $chk->execute([$id, $taken]);
        if (!$chk->fetch()) {
            flash('error', 'این تاریخ جزو نوبت‌های این مشتری نیست.');
            redirect('admin/customer.php?id=' . $id);
        }
        $rel = $GLOBALS['config']['upload']['url'] . '/' . $name;
        db()->prepare(
            'INSERT INTO customer_photos (customer_id, file_path, caption, taken_on) VALUES (?, ?, ?, ?)'
        )->execute([$id, $rel, $caption ?: null, $taken]);
        flash('ok', 'عکس اضافه شد.');
        redirect('admin/customer.php?id=' . $id);
    }

    if ($action === 'del_photo') {
        $pid = (int) ($_POST['photo_id'] ?? 0);
        $p = db()->prepare('SELECT * FROM customer_photos WHERE id = ? AND customer_id = ?');
        $p->execute([$pid, $id]);
        $photo = $p->fetch();
        if ($photo) {
            $full = __DIR__ . '/../' . $photo['file_path'];
            if (is_file($full)) {
                @unlink($full);
            }
            db()->prepare('DELETE FROM customer_photos WHERE id = ?')->execute([$pid]);
        }
        flash('ok', 'عکس حذف شد.');
        redirect('admin/customer.php?id=' . $id);
    }
}

$appts = db()->prepare(
    'SELECT a.*, s.name AS service_name FROM appointments a
     JOIN services s ON s.id = a.service_id
     WHERE a.customer_id = ?
     ORDER BY a.appt_date DESC, a.start_time DESC LIMIT 30'
);
$appts->execute([$id]);
$history = $appts->fetchAll();

$last = null;
foreach ($history as $h) {
    if (in_array($h['status'], ['done', 'confirmed'], true)) {
        $last = $h;
        break;
    }
}

$photos = db()->prepare('SELECT * FROM customer_photos WHERE customer_id = ? ORDER BY created_at DESC');
$photos->execute([$id]);
$photoRows = $photos->fetchAll();

// تاریخ‌های یکتای نوبت همین مشتری (برای انتخاب تاریخ عکس)
$visitDates = [];
foreach ($history as $h) {
    $d = (string) $h['appt_date'];
    if ($d !== '' && !isset($visitDates[$d])) {
        $visitDates[$d] = $h;
    }
}

render_admin_header('پرونده ' . $customer['name']);
?>
<div class="panel form-grid">
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <label>نام<input type="text" name="name" value="<?= e($customer['name']) ?>" required></label>
    <p class="muted">موبایل: <?= e($customer['phone']) ?></p>
    <label>یادداشت آرایشگر
      <textarea name="notes" rows="4"><?= e($customer['notes'] ?? '') ?></textarea>
    </label>
    <?php if ($last): ?>
      <p>آخرین مراجعه مرتبط: <?= e(Jalali::formatFromGregorianDate($last['appt_date'])) ?> — <?= e($last['service_name']) ?></p>
    <?php else: ?>
      <p class="muted">هنوز مراجعه‌ای ثبت نشده.</p>
    <?php endif; ?>
    <button class="btn" type="submit">ذخیره</button>
  </form>
</div>

<div class="panel">
  <h2>عکس اصلاح‌های قبلی</h2>
  <?php if (!$visitDates): ?>
    <p class="muted">اول باید برای این مشتری نوبت ثبت شده باشد تا بتوانید تاریخ عکس را انتخاب کنید.</p>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="form-grid" style="margin-bottom:1rem">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="photo">
    <label>فایل<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
    <label>توضیح<input type="text" name="caption"></label>
    <label>تاریخ مراجعه
      <select name="taken_on" required>
        <option value="">انتخاب از نوبت‌های مشتری</option>
        <?php foreach ($visitDates as $ymd => $row): ?>
          <option value="<?= e($ymd) ?>">
            <?= e(Jalali::formatFromGregorianDate($ymd)) ?>
            — <?= e($row['service_name']) ?>
            (<?= e(status_label($row['status'])) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn btn-sm" type="submit">آپلود</button>
  </form>
  <?php endif; ?>
  <?php if ($photoRows): ?>
    <div class="photo-grid">
      <?php foreach ($photoRows as $p): ?>
        <div>
          <img src="<?= e(base_url($p['file_path'])) ?>" alt="<?= e($p['caption'] ?? '') ?>">
          <p class="muted" style="font-size:0.8rem">
            <?php if (!empty($p['taken_on'])): ?>
              <?= e(Jalali::formatFromGregorianDate($p['taken_on'])) ?>
              <?php if (!empty($p['caption'])): ?> · <?php endif; ?>
            <?php endif; ?>
            <?= e($p['caption'] ?? '') ?>
          </p>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="del_photo">
            <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">حذف</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted">عکسی نیست.</p>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>سابقه نوبت‌ها</h2>
  <?php if (!$history): ?>
    <p class="muted">خالی</p>
  <?php else: ?>
    <?php foreach ($history as $a): ?>
      <p>
        <?= e(Jalali::formatFromGregorianDate($a['appt_date'])) ?>
        <?= e(time_hm($a['start_time'])) ?>
        — <?= e($a['service_name']) ?>
        <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
      </p>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<p><a class="btn btn-ghost" href="<?= e(base_url('admin/customers.php')) ?>">بازگشت</a></p>
<?php render_admin_footer(); ?>
