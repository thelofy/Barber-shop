<?php

require_once __DIR__ . '/jalali.php';

/**
 * منطق اسلات‌ها، رزرو و چندپرسنلی (Multi-Tenant & Multi-Staff BookingService)
 */
final class BookingService
{
    public static function activeServices(?int $salonId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $stmt = db()->prepare(
            'SELECT * FROM services WHERE salon_id = ? AND is_active = 1 ORDER BY sort_order, id'
        );
        $stmt->execute([$salonId]);
        return $stmt->fetchAll();
    }

    public static function activeStaff(?int $salonId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $stmt = db()->prepare(
            'SELECT * FROM staff WHERE salon_id = ? AND is_active = 1 ORDER BY sort_order, id'
        );
        $stmt->execute([$salonId]);
        return $stmt->fetchAll();
    }

    public static function workingHoursMap(?int $salonId = null, ?int $staffId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        if ($staffId) {
            $stmt = db()->prepare('SELECT * FROM working_hours WHERE salon_id = ? AND staff_id = ? ORDER BY weekday');
            $stmt->execute([$salonId, $staffId]);
            $rows = $stmt->fetchAll();
            if ($rows) {
                $map = [];
                foreach ($rows as $r) {
                    $map[(int) $r['weekday']] = $r;
                }
                return $map;
            }
        }
        $stmt = db()->prepare('SELECT * FROM working_hours WHERE salon_id = ? AND staff_id IS NULL ORDER BY weekday');
        $stmt->execute([$salonId]);
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['weekday']] = $r;
        }
        return $map;
    }

    public static function bookableDates(?int $daysAhead = null, bool $includeFull = false, ?int $salonId = null, ?int $staffId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $daysAhead = $daysAhead ?? setting_int('booking_days_ahead', 14, $salonId);
        $minHours = setting_int('min_hours_before_book', 2, $salonId);
        $hours = self::workingHoursMap($salonId, $staffId);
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
            $slots = self::slotsForDate($date, null, null, $salonId, $staffId);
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

    public static function slotsForDate(string $gregorianDate, ?int $durationMinutes = null, ?int $ignoreApptId = null, ?int $salonId = null, ?int $staffId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $durationMinutes = $durationMinutes ?? setting_int('default_slot_minutes', 60, $salonId);
        $ts = strtotime($gregorianDate . ' 12:00:00');
        if ($ts === false) {
            return [];
        }
        $wd = Jalali::weekdayFromTs($ts);
        $hours = self::workingHoursMap($salonId, $staffId);
        $wh = $hours[$wd] ?? null;
        if (!$wh || (int) $wh['is_closed'] === 1) {
            return [];
        }

        $start = strtotime($gregorianDate . ' ' . $wh['start_time']);
        $end = strtotime($gregorianDate . ' ' . $wh['end_time']);
        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $busy = self::busyIntervals($gregorianDate, $ignoreApptId, $salonId, $staffId);
        $blocked = self::blockedIntervals($gregorianDate, $salonId, $staffId);
        $slotSec = $durationMinutes * 60;
        $slots = [];
        $minHours = setting_int('min_hours_before_book', 2, $salonId);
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

    public static function busyIntervals(string $date, ?int $ignoreApptId = null, ?int $salonId = null, ?int $staffId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $sql = "SELECT start_time, duration_minutes FROM appointments
             WHERE salon_id = ? AND appt_date = ? AND status IN ('pending','confirmed','done')";
        $params = [$salonId, $date];
        if ($staffId) {
            $sql .= ' AND staff_id = ?';
            $params[] = $staffId;
        }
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

    public static function blockedIntervals(string $date, ?int $salonId = null, ?int $staffId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $sql = 'SELECT start_time, end_time FROM blocked_ranges WHERE salon_id = ? AND block_date = ?';
        $params = [$salonId, $date];
        if ($staffId) {
            $sql .= ' AND (staff_id = ? OR staff_id IS NULL)';
            $params[] = $staffId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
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

    public static function isSlotFree(string $date, string $start, int $duration, ?int $ignoreApptId = null, ?int $salonId = null, ?int $staffId = null): bool
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $endTs = strtotime($date . ' ' . $start) + ($duration * 60);
        $end = date('H:i:s', $endTs);
        $sql = "SELECT id, start_time, duration_minutes FROM appointments
                WHERE salon_id = ? AND appt_date = ? AND status IN ('pending','confirmed','done')";
        $params = [$salonId, $date];
        if ($staffId) {
            $sql .= ' AND staff_id = ?';
            $params[] = $staffId;
        }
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
        foreach (self::blockedIntervals($date, $salonId, $staffId) as $iv) {
            if ($start < $iv['end'] && $end > $iv['start']) {
                return false;
            }
        }
        return true;
    }

    public static function findOrCreateCustomer(string $phone, string $name, ?int $salonId = null): int
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $stmt = db()->prepare('SELECT id, name FROM customers WHERE salon_id = ? AND phone = ?');
        $stmt->execute([$salonId, $phone]);
        $row = $stmt->fetch();
        if ($row) {
            if ($name !== '' && $name !== $row['name']) {
                $u = db()->prepare('UPDATE customers SET name = ? WHERE id = ?');
                $u->execute([$name, $row['id']]);
            }
            return (int) $row['id'];
        }
        $ins = db()->prepare('INSERT INTO customers (salon_id, phone, name) VALUES (?, ?, ?)');
        $ins->execute([$salonId, $phone, $name]);
        return (int) db()->lastInsertId();
    }

    public static function createAppointment(int $customerId, int $serviceId, string $date, string $start, ?int $staffId = null, ?int $salonId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $svc = db()->prepare('SELECT * FROM services WHERE id = ? AND salon_id = ? AND is_active = 1');
        $svc->execute([$serviceId, $salonId]);
        $service = $svc->fetch();
        if (!$service) {
            return ['ok' => false, 'error' => 'خدمت معتبر نیست.'];
        }
        $duration = (int) $service['duration_minutes'];
        $slotDefault = setting_int('default_slot_minutes', 60, $salonId);
        $bookDuration = max($duration, $slotDefault);

        if (!self::isSlotFree($date, $start, $bookDuration, null, $salonId, $staffId)) {
            return ['ok' => false, 'error' => 'این بازه دیگر خالی نیست.'];
        }

        $code = generate_code();
        for ($i = 0; $i < 5; $i++) {
            try {
                $ins = db()->prepare(
                    'INSERT INTO appointments (salon_id, staff_id, code, customer_id, service_id, appt_date, start_time, duration_minutes, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pending\')'
                );
                $ins->execute([$salonId, $staffId, $code, $customerId, $serviceId, $date, $start, $bookDuration]);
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
        $hours = 6;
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
        $hours = setting_int('cancel_hours_before', 4, (int)$appt['salon_id']);
        $start = strtotime($appt['appt_date'] . ' ' . $appt['start_time']);
        return $start !== false && $start >= time() + ($hours * 3600);
    }

    public static function joinWaitlist(int $customerId, int $serviceId, string $date, ?string $preferredTime = null, ?int $salonId = null): array
    {
        $salonId = $salonId ?? (current_salon()['id'] ?? 1);
        $check = db()->prepare(
            'SELECT id FROM waitlist WHERE salon_id = ? AND customer_id = ? AND want_date = ? AND status = \'waiting\''
        );
        $check->execute([$salonId, $customerId, $date]);
        if ($check->fetch()) {
            return ['ok' => true, 'duplicate' => true];
        }
        $ins = db()->prepare(
            'INSERT INTO waitlist (salon_id, customer_id, service_id, want_date, preferred_time) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$salonId, $customerId, $serviceId, $date, $preferredTime]);
        return ['ok' => true, 'duplicate' => false];
    }
}
