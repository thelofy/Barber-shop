<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$statusLabel = static function (string $status): string {
    return match ($status) {
        'waiting' => 'در انتظار',
        'notified' => 'خبر داده شده',
        'booked' => 'رزرو شد',
        'cancelled' => 'حذف‌شده',
        default => $status,
    };
};

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'cancel') {
        db()->prepare("UPDATE waitlist SET status = 'cancelled' WHERE id = ?")->execute([$id]);
        flash('ok', 'از لیست انتظار حذف شد.');
    }
    if ($action === 'notify') {
        $stmt = db()->prepare(
            'SELECT w.*, c.phone, c.name, s.name AS service_name
             FROM waitlist w
             JOIN customers c ON c.id = w.customer_id
             JOIN services s ON s.id = w.service_id
             WHERE w.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $bookUrl = base_url('book.php?step=time&date=' . urlencode($row['want_date']));
            Sms::sendTemplate($row['phone'], 'waitlist_manual', [
                'name' => $row['name'],
                'service' => $row['service_name'] ?? '',
                'date' => Jalali::formatFromGregorianDate($row['want_date']),
                'url' => $bookUrl,
            ]);
            db()->prepare('UPDATE waitlist SET status = \'notified\', notified_at = ' . sql_now() . ' WHERE id = ?')->execute([$id]);
            flash('ok', 'پیام ارسال شد.');
        }
    }
    redirect('admin/waitlist.php');
}

$rows = db()->query(
    "SELECT w.*, c.name, c.phone, s.name AS service_name
     FROM waitlist w
     JOIN customers c ON c.id = w.customer_id
     JOIN services s ON s.id = w.service_id
     WHERE w.status IN ('waiting','notified')
     ORDER BY w.want_date, w.created_at"
)->fetchAll();

render_admin_header('لیست انتظار');
?>
<?php if (!$rows): ?>
  <p class="empty">کسی در انتظار نیست.</p>
<?php else: ?>
  <?php foreach ($rows as $w): ?>
    <article class="panel">
      <strong><?= e($w['name']) ?></strong> — <span dir="ltr"><?= e($w['phone']) ?></span>
      <p><?= e(persian_digits(Jalali::formatFromGregorianDate($w['want_date']))) ?> · <?= e($w['service_name']) ?></p>
      <p class="muted">وضعیت: <?= e($statusLabel($w['status'])) ?></p>
      <div class="actions-row">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="notify"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><button class="btn btn-sm" type="submit">خبر بده</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $w['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">حذف</button></form>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
<?php render_admin_footer(); ?>
