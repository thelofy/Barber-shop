<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = db()->prepare(
        'SELECT * FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY updated_at DESC LIMIT 100'
    );
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like]);
} else {
    $stmt = db()->query('SELECT * FROM customers ORDER BY is_vip DESC, updated_at DESC LIMIT 100');
}
$rows = $stmt->fetchAll();

render_admin_header('مشتریان');
?>
<form method="get" class="form-grid" style="margin-bottom:1rem">
  <label>جستجو
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="نام یا موبایل">
  </label>
  <button class="btn" type="submit">بگرد</button>
</form>

<?php if (!$rows): ?>
  <p class="empty">مشتری‌ای نیست.</p>
<?php else: ?>
  <div class="table-wrap panel">
    <table>
      <thead>
        <tr><th>نام</th><th>موبایل</th><th>VIP</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $c): ?>
          <tr>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['phone']) ?></td>
            <td><?= $c['is_vip'] ? '★' : '—' ?></td>
            <td><a class="btn btn-sm btn-ghost" href="<?= e(base_url('admin/customer.php?id=' . (int) $c['id'])) ?>">پرونده</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php render_admin_footer(); ?>
