<?php

require_once __DIR__ . '/jalali.php';

/**
 * منطق اسلات‌ها و رزرو
 */
final class BookingService
{
    public static function activeServices(): array
    {
        return db()->query(
            'SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id'
        )->fetchAll();
    }

    public static function workingHoursMap(): array
    {
        $rows = db()->query('SELECT * FROM working_hours ORDER BY weekday')->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['weekday']] = $r;
        }
        return $map;
    }

    public static function bookableDates(?int $daysAhead = null, bool $includeFull = false): array
    {
        $daysAhead = $daysAhead ?? setting_int('booking_days_ahead', 14);
        $minHours = setting_int('min_hours_before_book', 2);
        $hours = self::workingHoursMap();
        $out = [];
        $now = time();
        for ($i = 0; $i <= $daysAhead; $i++) {
            $ts = strtotime('today +' . $i . ' day') ?: $now;
            $date = date('Y-m-d', $ts);
            $wd = Jalali::weekdayFromTs($ts);
            $wh = $hours[$wd] ?? null;
            if (!$wh || (int) $wh['is_closed'] === 1) {
                continue;
            }
            $slots = self::slotsForDate($date);
            if (!$slots) {
                continue;
            }
            $available = [];
            $futureBookable = 0;
            foreach ($slots as $s) {
                $startTs = strtotime($date . ' ' . $s['start']);
                if ($startTs === false || $startTs < $now + ($minHours * 3600)) {
                    continue;
                }
                if (($s['reason'] ?? '') === 'بسته') {
                    continue;
                }
                $futureBookable++;
                if ($s['available']) {
                    $available[] = $s;
                }
            }
            if ($futureBookable === 0) {
                continue;
            }
            $isFull = count($available) === 0;
            if ($isFull && !$includeFull) {
                continue;
            }
            $out[] = [
                'gregorian' => $date,
                'jalali' => Jalali::gregorianToJalaliYmd($date),
                'label' => Jalali::formatFromGregorianDate($date, true),
                'weekday' => $wd,
                'weekday_name' => Jalali::weekdays()[$wd],
                'is_full' => $isFull,
                'free_count' => count($available),
            ];
        }
        return $out;
    }

    public static function slotsForDate(string $gregorianDate, ?int $durationMinutes = null, ?int $ignoreApptId = null): array
    {
        $durationMinutes = $durationMinutes ?? setting_int('default_slot_minutes', 60);
        $ts = strtotime($gregorianDate . ' 12:00:00');
        if ($ts === false) {
            return [];
        }
        $wd = Jalali::weekdayFromTs($ts);
        $hours = self::workingHoursMap();
        $wh = $hours[$wd] ?? null;
        if (!$wh || (int) $wh['is_closed'] === 1) {
            return [];
        }

        $start = strtotime($gregorianDate . ' ' . $wh['start_time']);
        $end = strtotime($gregorianDate . ' ' . $wh['end_time']);
        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $busy = self::busyIntervals($gregorianDate, $ignoreApptId);
        $blocked = self::blockedIntervals($gregorianDate);
        $slotSec = $durationMinutes * 60;
        $slots = [];
        $minHours = setting_int('min_hours_before_book', 2);
        $now = time();

        for ($t = $start; $t + $slotSec <= $end; $t += $slotSec) {
            $s = date('H:i:s', $t);
            $e = date('H:i:s', $t + $slotSec);
            $ok = true;
            $reason = null;
            if ($t < $now + ($minHours * 3600)) {
                $ok = false;
                $reason = 'گذشته';
            }
            if ($ok && self::overlapsAny($s, $e, $busy)) {
                $ok = false;
                $reason = 'رزرو شده';
            }
            if ($ok && self::overlapsAny($s, $e, $blocked)) {
                $ok = false;
                $reason = 'بسته';
            }
            $slots[] = [
                'start' => $s,
                'end' => $e,
                'label' => time_hm($s) . ' تا ' . time_hm($e),
                'available' => $ok,
                'reason' => $reason,
            ];
        }
        return $slots;
    }

    public static function busyIntervals(string $date, ?int $ignoreApptId = null): array
    {
        // done هم اسلات را اشغال می‌کند؛ فقط لغو/رد/حاضرنشد آزاد می‌کنند
        $sql = "SELECT start_time, duration_minutes FROM appointments
             WHERE appt_date = ? AND status IN ('pending','confirmed','done')";
        $params = [$date];
        if ($ignoreApptId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreApptId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $start = $row['start_time'];
            $endTs = strtotime($date . ' ' . $start) + ((int) $row['duration_minutes'] * 60);
            $out[] = ['start' => $start, 'end' => date('H:i:s', $endTs)];
        }
        return $out;
    }

    public static function blockedIntervals(string $date): array
    {
        $stmt = db()->prepare(
            'SELECT start_time, end_time FROM blocked_ranges WHERE block_date = ?'
        );
        $stmt->execute([$date]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = ['start' => $row['start_time'], 'end' => $row['end_time']];
        }
        return $out;
    }

    private static function overlapsAny(string $s, string $e, array $intervals): bool
    {
        foreach ($intervals as $iv) {
            if ($s < $iv['end'] && $e > $iv['start']) {
                return true;
            }
        }
        return false;
    }

    public static function isSlotFree(string $date, string $start, int $duration, ?int $ignoreApptId = null): bool
    {
        $endTs = strtotime($date . ' ' . $start) + ($duration * 60);
        $end = date('H:i:s', $endTs);
        $sql = "SELECT id, start_time, duration_minutes FROM appointments
                WHERE appt_date = ? AND status IN ('pending','confirmed','done')";
        $params = [$date];
        if ($ignoreApptId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreApptId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $aStart = $row['start_time'];
            $aEnd = date('H:i:s', strtotime($date . ' ' . $aStart) + ((int) $row['duration_minutes'] * 60));
            if ($start < $aEnd && $end > $aStart) {
                return false;
            }
        }
        foreach (self::blockedIntervals($date) as $iv) {
            if ($start < $iv['end'] && $end > $iv['start']) {
                return false;
            }
        }
        return true;
    }

    public static function findOrCreateCustomer(string $phone, string $name): int
    {
        $stmt = db()->prepare('SELECT id, name FROM customers WHERE phone = ?');
        $stmt->execute([$phone]);
        $row = $stmt->fetch();
        if ($row) {
            if ($name !== '' && $name !== $row['name']) {
                $u = db()->prepare('UPDATE customers SET name = ? WHERE id = ?');
                $u->execute([$name, $row['id']]);
            }
            return (int) $row['id'];
        }
        $ins = db()->prepare('INSERT INTO customers (phone, name) VALUES (?, ?)');
        $ins->execute([$phone, $name]);
        return (int) db()->lastInsertId();
    }

    public static function createAppointment(int $customerId, int $serviceId, string $date, string $start): array
    {
        $svc = db()->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
        $svc->execute([$serviceId]);
        $service = $svc->fetch();
        if (!$service) {
            return ['ok' => false, 'error' => 'خدمت معتبر نیست.'];
        }
        $duration = (int) $service['duration_minutes'];
        // برای خدمات کوتاه‌تر از اسلات پیش‌فرض، حداقل اسلات را پر می‌کنیم؟ 
        // طبق توافق: بازه‌ها ۱ ساعته؛ خدمت مدت خودش را دارد ولی در رزرو مشتری اسلات ۱ ساعته انتخاب می‌کند.
        // اگر خدمت ۱۲۰ دقیقه است، باید ۲ اسلات آزاد باشد.
        $slotDefault = setting_int('default_slot_minutes', 60);
        $bookDuration = max($duration, $slotDefault);
        // اگر خدمت کوتاه‌تر از اسلات است، همان اسلات ۱ ساعته رزرو می‌شود مگر ادمین بعداً تغییر دهد
        if ($duration <= $slotDefault) {
            $bookDuration = $slotDefault;
        }

        if (!self::isSlotFree($date, $start, $bookDuration)) {
            return ['ok' => false, 'error' => 'این بازه دیگر خالی نیست.'];
        }

        $code = generate_code();
        for ($i = 0; $i < 5; $i++) {
            try {
                $ins = db()->prepare(
                    'INSERT INTO appointments (code, customer_id, service_id, appt_date, start_time, duration_minutes, status)
                     VALUES (?, ?, ?, ?, ?, ?, \'pending\')'
                );
                $ins->execute([$code, $customerId, $serviceId, $date, $start, $bookDuration]);
                return [
                    'ok' => true,
                    'id' => (int) db()->lastInsertId(),
                    'code' => $code,
                ];
            } catch (PDOException $e) {
                $code = generate_code();
            }
        }
        return ['ok' => false, 'error' => 'خطا در ثبت نوبت.'];
    }

    public static function expireStalePending(): void
    {
        $hours = setting_int('pending_expire_hours', 6);
        if (db_is_sqlite()) {
            $sql = "UPDATE appointments SET status = 'cancelled', admin_note = 'انقضای خودکار'
                    WHERE status = 'pending'
                      AND (
                        created_at < datetime('now','localtime','-{$hours} hours')
                        OR (appt_date || ' ' || start_time) < datetime('now','localtime','+30 minutes')
                      )";
        } else {
            $sql = "UPDATE appointments SET status = 'cancelled', admin_note = 'انقضای خودکار'
                    WHERE status = 'pending'
                      AND (
                        created_at < (NOW() - INTERVAL {$hours} HOUR)
                        OR TIMESTAMP(appt_date, start_time) < (NOW() + INTERVAL 30 MINUTE)
                      )";
        }
        db()->exec($sql);
    }

    public static function canCustomerCancel(array $appt): bool
    {
        if (!in_array($appt['status'], ['pending', 'confirmed'], true)) {
            return false;
        }
        $hours = setting_int('cancel_hours_before', 4);
        $start = strtotime($appt['appt_date'] . ' ' . $appt['start_time']);
        return $start !== false && $start >= time() + ($hours * 3600);
    }

    public static function notifyWaitlistOnCancel(string $date): void
    {
        // فقط وقتی واقعاً جایی خالی شده اطلاع بده
        $slots = self::slotsForDate($date);
        $free = array_filter($slots, fn($s) => $s['available']);
        if (!$free) {
            return;
        }

        $stmt = db()->prepare(
            "SELECT w.*, c.phone, c.name, s.name AS service_name
             FROM waitlist w
             JOIN customers c ON c.id = w.customer_id
             JOIN services s ON s.id = w.service_id
             WHERE w.want_date = ? AND w.status = 'waiting'
             ORDER BY w.created_at ASC
             LIMIT 5"
        );
        $stmt->execute([$date]);
        $rows = $stmt->fetchAll();
        if (!$rows) {
            return;
        }

        $bookUrl = base_url('book.php?step=time&date=' . urlencode($date));
        foreach ($rows as $row) {
            Sms::sendTemplate($row['phone'], 'waitlist_open', [
                'name' => $row['name'],
                'service' => $row['service_name'],
                'date' => Jalali::formatFromGregorianDate($date),
                'url' => $bookUrl,
            ]);
            $u = db()->prepare('UPDATE waitlist SET status = \'notified\', notified_at = ' . sql_now() . ' WHERE id = ?');
            $u->execute([$row['id']]);
        }
    }

    /** ثبت در لیست انتظار — جلوگیری از تکراری */
    public static function joinWaitlist(int $customerId, int $serviceId, string $date): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'error' => 'تاریخ نامعتبر است.'];
        }
        $dup = db()->prepare(
            "SELECT id FROM waitlist WHERE customer_id = ? AND want_date = ? AND status IN ('waiting','notified') LIMIT 1"
        );
        $dup->execute([$customerId, $date]);
        if ($dup->fetch()) {
            return ['ok' => true, 'duplicate' => true];
        }
        $ins = db()->prepare(
            "INSERT INTO waitlist (customer_id, service_id, want_date, status) VALUES (?, ?, ?, 'waiting')"
        );
        $ins->execute([$customerId, $serviceId, $date]);
        return ['ok' => true, 'duplicate' => false];
    }
}
