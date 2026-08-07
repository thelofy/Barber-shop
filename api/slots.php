<?php
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$date = $_GET['date'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'تاریخ نامعتبر است.', 'slots' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$duration = max(15, (int) ($_GET['duration'] ?? setting_int('default_slot_minutes', 60)));
$ignore = (int) ($_GET['ignore'] ?? 0);
$ignoreId = $ignore > 0 ? $ignore : null;

$slots = BookingService::slotsForDate($date, $duration, $ignoreId);
$out = [];
foreach ($slots as $s) {
    $out[] = [
        'start' => time_hm($s['start']),
        'end' => time_hm($s['end']),
        'available' => (bool) $s['available'],
        'reason' => $s['reason'],
        'label' => persian_digits(time_hm($s['start'])),
    ];
}

echo json_encode(['ok' => true, 'date' => $date, 'slots' => $out], JSON_UNESCAPED_UNICODE);
