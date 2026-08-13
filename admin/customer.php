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

<div class="panel customer-photos">
  <header class="customer-section__head">
    <h2>عکس اصلاح‌های قبلی</h2>
    <p class="muted customer-section__lead">عکس‌ها جدا از سابقه نوبت‌ها نگه داشته می‌شوند؛ برای دیدن، روی عکس بزن.</p>
  </header>
  <?php if (!$visitDates): ?>
    <p class="muted">اول باید برای این مشتری نوبت ثبت شده باشد تا بتوانید تاریخ عکس را انتخاب کنید.</p>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="form-grid customer-photos__upload">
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
        <?php
          $src = base_url($p['file_path']);
          $capParts = [];
          if (!empty($p['taken_on'])) {
              $capParts[] = Jalali::formatFromGregorianDate($p['taken_on']);
          }
          if (!empty($p['caption'])) {
              $capParts[] = $p['caption'];
          }
          $captionText = implode(' · ', $capParts);
          $fileName = basename((string) $p['file_path']);
        ?>
        <article class="photo-card">
          <button
            type="button"
            class="photo-card__thumb"
            data-photo-open
            data-photo-src="<?= e($src) ?>"
            data-photo-caption="<?= e($captionText) ?>"
            aria-label="باز کردن عکس"
          >
            <img src="<?= e($src) ?>" alt="<?= e($p['caption'] ?? 'عکس مشتری') ?>" loading="lazy">
          </button>
          <div class="photo-card__meta">
            <?php if (!empty($p['taken_on'])): ?>
              <strong><?= e(Jalali::formatFromGregorianDate($p['taken_on'])) ?></strong>
            <?php endif; ?>
            <?php if (!empty($p['caption'])): ?>
              <span><?= e($p['caption']) ?></span>
            <?php endif; ?>
          </div>
          <div class="photo-card__actions">
            <a class="btn btn-sm btn-ghost" href="<?= e($src) ?>" target="_blank" rel="noopener">باز کردن</a>
            <a class="btn btn-sm btn-ghost" href="<?= e($src) ?>" download="<?= e($fileName) ?>">دانلود</a>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="del_photo">
              <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">حذف</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted">عکسی نیست.</p>
  <?php endif; ?>
</div>

<div class="panel customer-history">
  <header class="customer-section__head">
    <h2>سابقه نوبت‌ها</h2>
    <p class="muted customer-section__lead">لیست نوبت‌های ثبت‌شده برای این مشتری.</p>
  </header>
  <?php if (!$history): ?>
    <p class="muted">خالی</p>
  <?php else: ?>
    <div class="history-list">
      <?php foreach ($history as $a): ?>
        <article class="history-item">
          <div class="history-item__main">
            <strong><?= e(Jalali::formatFromGregorianDate($a['appt_date'])) ?></strong>
            <span class="history-item__time"><?= e(persian_digits(time_hm($a['start_time']))) ?></span>
            <span class="history-item__service"><?= e($a['service_name']) ?></span>
          </div>
          <span class="badge badge-<?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="photo-lightbox" data-photo-lightbox hidden>
  <button type="button" class="photo-lightbox__backdrop" data-photo-close aria-label="بستن"></button>
  <div class="photo-lightbox__dialog" role="dialog" aria-modal="true" aria-label="نمایش عکس">
    <button type="button" class="photo-lightbox__x" data-photo-close aria-label="بستن">×</button>
    <img class="photo-lightbox__img" data-photo-img alt="">
    <p class="photo-lightbox__caption" data-photo-caption-el></p>
    <div class="photo-lightbox__actions">
      <a class="btn btn-sm btn-ghost" data-photo-open-tab href="#" target="_blank" rel="noopener">باز کردن در تب</a>
      <a class="btn btn-sm" data-photo-download href="#" download>دانلود</a>
      <button type="button" class="btn btn-sm btn-ghost" data-photo-close>بستن</button>
    </div>
  </div>
</div>

<p><a class="btn btn-ghost" href="<?= e(base_url('admin/customers.php')) ?>">بازگشت</a></p>
<?php render_admin_footer(); ?>
