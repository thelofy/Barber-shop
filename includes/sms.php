<?php

final class Sms
{
    public static function send(string $phone, string $message, ?string $context = null): bool
    {
        $cfg = $GLOBALS['config']['sms'];
        $ok = false;

        if (!empty($cfg['enabled'])) {
            $ok = self::melipayamak($phone, $message, $cfg);
        } else {
            // حالت توسعه: فقط لاگ
            $ok = true;
        }

        $stmt = db()->prepare(
            'INSERT INTO sms_log (phone, message, context, success) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$phone, $message, $context, $ok ? 1 : 0]);
        return $ok;
    }

    private static function melipayamak(string $phone, string $message, array $cfg): bool
    {
        if ($cfg['username'] === '' || $cfg['password'] === '') {
            return false;
        }
        $url = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
        $payload = [
            'username' => $cfg['username'],
            'password' => $cfg['password'],
            'to' => $phone,
            'from' => $cfg['from'],
            'text' => $message,
            'isflash' => false,
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 15,
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            return false;
        }
        $data = json_decode((string) $res, true);
        // Melipayamak معمولاً Value عددی برمی‌گرداند
        return is_array($data) && isset($data['RetStatus']) && (int) $data['RetStatus'] === 1;
    }

    public static function confirmedMessage(array $appt, array $customer, string $serviceName): string
    {
        $maps = setting('shop_maps_url', '');
        $when = Jalali::formatFromGregorianDate($appt['appt_date']) . ' ساعت ' . time_hm($appt['start_time']);
        $msg = "نوبت شما تایید شد.\n"
            . "خدمت: {$serviceName}\n"
            . "زمان: {$when}\n"
            . 'کد پیگیری: ' . $appt['code'];
        if ($maps) {
            $msg .= "\nمسیریابی:\n" . $maps;
        }
        return $msg;
    }

    public static function pendingMessage(string $name): string
    {
        return "سلام {$name}\nنوبت شما ثبت شد و در حال بررسی است. نتیجه از طریق پیامک اطلاع داده می‌شود.";
    }

    public static function reminderMessage(array $appt, string $serviceName): string
    {
        $maps = setting('shop_maps_url', '');
        $when = Jalali::formatFromGregorianDate($appt['appt_date']) . ' ساعت ' . time_hm($appt['start_time']);
        $msg = "یادآوری نوبت Aron\n{$serviceName}\n{$when}";
        if ($maps) {
            $msg .= "\n" . $maps;
        }
        return $msg;
    }
}
