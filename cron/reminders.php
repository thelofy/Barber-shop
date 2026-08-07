<?php
/**
 * کرون یادآوری — هر ۵ یا ۱۰ دقیقه اجرا شود
 */
require __DIR__ . '/../includes/bootstrap.php';

$secret = $GLOBALS['config']['cron_secret'] ?? '';
if (PHP_SAPI !== 'cli') {
    $key = $_GET['key'] ?? '';
    if ($secret === '' || !hash_equals($secret, $key)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$hours = setting_int('reminder_hours_before', 2);

if (db_is_sqlite()) {
    $sql = "SELECT a.*, c.phone, c.name AS customer_name, s.name AS service_name
            FROM appointments a
            JOIN customers c ON c.id = a.customer_id
            JOIN services s ON s.id = a.service_id
            WHERE a.status = 'confirmed'
              AND a.reminder_sent = 0
              AND (a.appt_date || ' ' || a.start_time) BETWEEN datetime('now','localtime')
                  AND datetime('now','localtime','+{$hours} hours')";
} else {
    $sql = "SELECT a.*, c.phone, c.name AS customer_name, s.name AS service_name
            FROM appointments a
            JOIN customers c ON c.id = a.customer_id
            JOIN services s ON s.id = a.service_id
            WHERE a.status = 'confirmed'
              AND a.reminder_sent = 0
              AND TIMESTAMP(a.appt_date, a.start_time) BETWEEN NOW()
                  AND (NOW() + INTERVAL {$hours} HOUR)";
}

$rows = db()->query($sql)->fetchAll();
$sent = 0;
foreach ($rows as $row) {
    $ok = Sms::send($row['phone'], Sms::reminderMessage($row, $row['service_name']), 'reminder');
    if ($ok) {
        db()->prepare('UPDATE appointments SET reminder_sent = 1 WHERE id = ?')->execute([$row['id']]);
        $sent++;
    }
}

BookingService::expireStalePending();

$message = 'reminders_sent=' . $sent;
if (PHP_SAPI === 'cli') {
    echo $message . PHP_EOL;
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
}
