<?php

final class Sms
{
    /** کلید قالب‌ها، برچسب، توضیح و پیش‌فرض */
    public static function templateDefs(): array
    {
        return [
            'pending' => [
                'label' => 'ثبت نوبت (در انتظار تایید)',
                'hint' => 'بعد از رزرو مشتری',
                'vars' => '{name} {shop}',
                'default' => "سلام {name}\nنوبت شما در {shop} ثبت شد و در حال بررسی است. نتیجه از طریق پیامک اطلاع داده می‌شود.",
            ],
            'confirmed' => [
                'label' => 'تایید نوبت',
                'hint' => 'وقتی ادمین نوبت را تایید می‌کند یا ثبت دستی می‌زند',
                'vars' => '{name} {service} {date} {time} {when} {code} {maps} {shop}',
                'default' => "نوبت شما تایید شد.\nخدمت: {service}\nزمان: {when}\nکد پیگیری: {code}\n{maps}",
            ],
            'rejected' => [
                'label' => 'رد نوبت',
                'hint' => 'وقتی ادمین درخواست را رد می‌کند',
                'vars' => '{name} {service} {date} {time} {shop}',
                'default' => "متأسفانه نوبت شما تایید نشد. لطفاً زمان دیگری رزرو کنید.",
            ],
            'cancelled' => [
                'label' => 'لغو نوبت توسط سالن',
                'hint' => 'وقتی ادمین نوبت را لغو می‌کند',
                'vars' => '{name} {service} {date} {time} {shop}',
                'default' => "نوبت شما لغو شد. در صورت نیاز دوباره رزرو کنید.",
            ],
            'moved' => [
                'label' => 'جابه‌جایی نوبت توسط سالن',
                'hint' => 'وقتی ادمین زمان نوبت را عوض می‌کند',
                'vars' => '{name} {service} {date} {time} {when} {new_date} {new_time} {maps} {shop}',
                'default' => "نوبت شما به {new_date} ساعت {new_time} تغییر کرد.\n{maps}",
            ],
            'reschedule_ok' => [
                'label' => 'تایید درخواست جابه‌جایی مشتری',
                'hint' => 'وقتی درخواست جابه‌جایی مشتری قبول می‌شود',
                'vars' => '{name} {service} {new_date} {new_time} {shop}',
                'default' => "درخواست جابه‌جایی نوبت تایید شد: {new_date} ساعت {new_time}",
            ],
            'reschedule_no' => [
                'label' => 'رد درخواست جابه‌جایی مشتری',
                'hint' => 'وقتی درخواست جابه‌جایی رد می‌شود',
                'vars' => '{name} {service} {shop}',
                'default' => "درخواست جابه‌جایی نوبت رد شد.",
            ],
            'waitlist_open' => [
                'label' => 'جای خالی (لیست انتظار)',
                'hint' => 'خودکار وقتی نوبتی آزاد می‌شود',
                'vars' => '{name} {service} {date} {url} {shop}',
                'default' => "سلام {name}\nیک نوبت در تاریخ {date} خالی شد.\nهمین الان وارد سایت شوید و نوبت بگیرید:\n{url}",
            ],
            'waitlist_manual' => [
                'label' => 'خبر دستی لیست انتظار',
                'hint' => 'دکمه «خبر بده» در پنل ادمین',
                'vars' => '{name} {service} {date} {url} {shop}',
                'default' => "سلام {name}\nجای خالی برای تاریخ {date} هست.\nهمین الان رزرو کنید:\n{url}",
            ],
            'reminder' => [
                'label' => 'یادآوری قبل از نوبت',
                'hint' => 'پیامک یادآوری کرون',
                'vars' => '{name} {service} {date} {time} {when} {code} {maps} {shop}',
                'default' => "یادآوری نوبت {shop}\n{service}\n{when}\n{maps}",
            ],
        ];
    }

    public static function template(string $key): string
    {
        $defs = self::templateDefs();
        if (!isset($defs[$key])) {
            return '';
        }
        $saved = setting('sms_tpl_' . $key, null);
        if ($saved !== null && trim($saved) !== '') {
            return $saved;
        }
        return $defs[$key]['default'];
    }

    public static function render(string $key, array $vars = []): string
    {
        $tpl = self::template($key);
        $base = [
            'shop' => setting('shop_name', 'Aron') ?? 'Aron',
            'maps' => setting('shop_maps_url', '') ?? '',
            'name' => '',
            'phone' => '',
            'service' => '',
            'date' => '',
            'time' => '',
            'when' => '',
            'code' => '',
            'url' => '',
            'new_date' => '',
            'new_time' => '',
            'old_date' => '',
            'old_time' => '',
        ];
        $vars = array_merge($base, $vars);
        if ($vars['when'] === '' && ($vars['date'] !== '' || $vars['time'] !== '')) {
            $vars['when'] = trim($vars['date'] . ($vars['time'] !== '' ? ' ساعت ' . $vars['time'] : ''));
        }

        $msg = preg_replace_callback('/\{([a-z_]+)\}/', static function ($m) use ($vars) {
            $k = $m[1];
            return array_key_exists($k, $vars) ? (string) $vars[$k] : $m[0];
        }, $tpl);

        // خطوط خالی اضافه بعد از جای خالی maps/url را جمع کن
        $msg = preg_replace("/[ \t]+\n/", "\n", (string) $msg);
        $msg = preg_replace("/\n{3,}/", "\n\n", (string) $msg);
        return trim((string) $msg);
    }

    public static function sendTemplate(string $phone, string $key, array $vars = []): bool
    {
        return self::send($phone, self::render($key, $vars), $key);
    }

    /** متغیرهای رایج از روی نوبت */
    public static function apptVars(array $appt, array $extra = []): array
    {
        $date = $appt['appt_date'] ?? '';
        $time = isset($appt['start_time']) ? time_hm($appt['start_time']) : '';
        $vars = [
            'name' => $extra['name'] ?? ($appt['customer_name'] ?? $appt['name'] ?? ''),
            'phone' => $extra['phone'] ?? ($appt['phone'] ?? ''),
            'service' => $extra['service'] ?? ($appt['service_name'] ?? ''),
            'date' => $date !== '' ? Jalali::formatFromGregorianDate($date) : '',
            'time' => $time,
            'code' => $appt['code'] ?? '',
        ];
        return array_merge($vars, $extra);
    }

    public static function send(string $phone, string $message, ?string $context = null): bool
    {
        $cfg = $GLOBALS['config']['sms'];
        $ok = false;

        if (!empty($cfg['enabled'])) {
            $ok = self::melipayamak($phone, $message, $cfg);
        } else {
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
        return is_array($data) && isset($data['RetStatus']) && (int) $data['RetStatus'] === 1;
    }

    /** سازگاری با کدهای قبلی */
    public static function confirmedMessage(array $appt, array $customer, string $serviceName): string
    {
        return self::render('confirmed', self::apptVars($appt, [
            'name' => $customer['name'] ?? '',
            'service' => $serviceName,
        ]));
    }

    public static function pendingMessage(string $name): string
    {
        return self::render('pending', ['name' => $name]);
    }

    public static function reminderMessage(array $appt, string $serviceName): string
    {
        return self::render('reminder', self::apptVars($appt, [
            'service' => $serviceName,
            'name' => $appt['customer_name'] ?? $appt['name'] ?? '',
        ]));
    }
}
