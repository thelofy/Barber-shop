<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $dur = max(15, (int) ($_POST['duration'] ?? 60));
        if ($name === '') {
            flash('error', 'نام خدمت لازم است.');
            redirect('admin/services.php');
        }
        db()->prepare(
            'INSERT INTO services (name, duration_minutes, price, is_active, sort_order) VALUES (?, ?, 0, 1, 99)'
        )->execute([$name, $dur]);
        flash('ok', 'خدمت اضافه شد.');
        redirect('admin/services.php');
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $dur = max(15, (int) ($_POST['duration'] ?? 60));
        $active = !empty($_POST['is_active']) ? 1 : 0;
        $sort = (int) ($_POST['sort_order'] ?? 0);
        db()->prepare(
            'UPDATE services SET name = ?, duration_minutes = ?, is_active = ?, sort_order = ? WHERE id = ?'
        )->execute([$name, $dur, $active, $sort, $id]);
        flash('ok', 'خدمت به‌روز شد.');
        redirect('admin/services.php');
    }
}

$rows = db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
render_admin_header('خدمات');
?>
<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <h2>خدمت جدید</h2>
  <label>نام<input type="text" name="name" required></label>
  <label>مدت (دقیقه)<input type="number" name="duration" value="60" min="15" step="15"></label>
  <button class="btn" type="submit">افزودن</button>
</form>

<?php foreach ($rows as $s): ?>
  <form method="post" class="panel form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
    <label>نام<input type="text" name="name" value="<?= e($s['name']) ?>" required></label>
    <label>مدت<input type="number" name="duration" value="<?= (int) $s['duration_minutes'] ?>" min="15" step="15"></label>
    <label>ترتیب<input type="number" name="sort_order" value="<?= (int) $s['sort_order'] ?>"></label>
    <label class="svc-active">
      <span class="svc-active__caption">وضعیت نمایش</span>
      <span class="svc-active__control">
        <input
          type="checkbox"
          name="is_active"
          value="1"
          <?= (int) $s['is_active'] ? 'checked' : '' ?>
        >
        <span class="svc-active__track" aria-hidden="true">
          <span class="svc-active__thumb"></span>
          <span class="svc-active__opt svc-active__opt--on">فعال</span>
          <span class="svc-active__opt svc-active__opt--off">غیرفعال</span>
        </span>
      </span>
    </label>
    <button class="btn btn-sm" type="submit">ذخیره</button>
  </form>
<?php endforeach; ?>
<?php render_admin_footer(); ?>
