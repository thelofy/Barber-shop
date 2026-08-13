<?php

final class Sms
{
    /** کلید قالب‌ها، برچسب، توضیح و پیش‌فرض */
    public static function templateDefs(): array
    {
        return [
            'pending' => [
                'label' => 'ثبت نوبت (در انتظار تایید)',
                'hint' => 'بعد از رزرو مشتری — برای خود مشتری',
                'vars' => '{name} {service} {date} {time} {when} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "نوبت شما در {shop} با موفقیت ثبت شد و در صف بررسی است.\n"
                    . "خدمت: {service}\n"
                    . "زمان درخواستی: {when}\n"
                    . "به‌زودی نتیجه تایید از طریق پیامک اعلام می‌شود.",
            ],
            'admin_pending' => [
                'label' => 'اطلاع به ادمین — درخواست نوبت جدید',
                'hint' => 'هم‌زمان با رزرو مشتری، برای شماره ادمین ارسال می‌شود تا نوبت را در پنل تایید کند',
                'vars' => '{name} {phone} {service} {date} {time} {when} {code} {url} {shop}',
                'default' => "درخواست نوبت جدید در {shop}\n"
                    . "مشتری: {name}\n"
                    . "موبایل: {phone}\n"
                    . "خدمت: {service}\n"
                    . "زمان: {when}\n"
                    . "کد: {code}\n"
                    . "لطفاً وارد پنل ادمین شوید و نوبت را تایید کنید.\n"
                    . "{url}",
            ],
            'confirmed' => [
                'label' => 'تایید نوبت',
                'hint' => 'وقتی ادمین نوبت را تایید می‌کند یا ثبت دستی می‌زند',
                'vars' => '{name} {service} {date} {time} {when} {code} {maps} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "نوبت شما در {shop} تایید شد.\n"
                    . "خدمت: {service}\n"
                    . "تاریخ: {date}\n"
                    . "ساعت: {time}\n"
                    . "کد پیگیری: {code}\n"
                    . "لطفاً به‌موقع حضور داشته باشید.\n"
                    . "{maps}",
            ],
            'rejected' => [
                'label' => 'رد نوبت',
                'hint' => 'وقتی ادمین درخواست را رد می‌کند',
                'vars' => '{name} {service} {date} {time} {when} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "متأسفانه نوبت درخواستی شما در {shop} تایید نشد.\n"
                    . "خدمت: {service}\n"
                    . "زمان درخواستی: {when}\n"
                    . "لطفاً از طریق سایت زمان دیگری رزرو کنید.",
            ],
            'cancelled' => [
                'label' => 'لغو نوبت توسط سالن',
                'hint' => 'وقتی ادمین نوبت را لغو می‌کند',
                'vars' => '{name} {service} {date} {time} {when} {code} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "نوبت شما در {shop} لغو شد.\n"
                    . "خدمت: {service}\n"
                    . "زمان قبلی: {when}\n"
                    . "کد: {code}\n"
                    . "در صورت تمایل می‌توانید دوباره از سایت نوبت بگیرید.",
            ],
            'moved' => [
                'label' => 'جابه‌جایی نوبت توسط سالن',
                'hint' => 'وقتی ادمین زمان نوبت را عوض می‌کند',
                'vars' => '{name} {service} {date} {time} {when} {new_date} {new_time} {code} {maps} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "زمان نوبت شما در {shop} تغییر کرد.\n"
                    . "خدمت: {service}\n"
                    . "زمان جدید: {new_date} ساعت {new_time}\n"
                    . "کد پیگیری: {code}\n"
                    . "{maps}",
            ],
            'reschedule_ok' => [
                'label' => 'تایید درخواست جابه‌جایی مشتری',
                'hint' => 'وقتی درخواست جابه‌جایی مشتری قبول می‌شود',
                'vars' => '{name} {service} {new_date} {new_time} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "درخواست جابه‌جایی نوبت شما در {shop} تایید شد.\n"
                    . "خدمت: {service}\n"
                    . "زمان جدید: {new_date} ساعت {new_time}\n"
                    . "منتظر حضور شما هستیم.",
            ],
            'reschedule_no' => [
                'label' => 'رد درخواست جابه‌جایی مشتری',
                'hint' => 'وقتی درخواست جابه‌جایی رد می‌شود',
                'vars' => '{name} {service} {date} {time} {when} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "متأسفانه درخواست جابه‌جایی نوبت شما در {shop} تایید نشد.\n"
                    . "نوبت فعلی شما همچنان معتبر است.\n"
                    . "خدمت: {service}\n"
                    . "زمان: {when}",
            ],
            'waitlist_open' => [
                'label' => 'جای خالی شد',
                'hint' => 'خودکار وقتی نوبتی آزاد می‌شود برای کسانی که «خبرم کن» زده‌اند',
                'vars' => '{name} {service} {date} {url} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "یک نوبت در {shop} برای تاریخ {date} خالی شد.\n"
                    . "خدمت موردنظر شما: {service}\n"
                    . "اگر هنوز آزاد است، سریع از لینک زیر رزرو کنید:\n"
                    . "{url}",
            ],
            'reminder' => [
                'label' => 'یادآوری قبل از نوبت',
                'hint' => 'پیامک یادآوری کرون',
                'vars' => '{name} {service} {date} {time} {when} {code} {maps} {shop}',
                'default' => "سلام {name} عزیز\n"
                    . "یادآوری نوبت {shop}\n"
                    . "خدمت: {service}\n"
                    . "زمان: {when}\n"
                    . "کد پیگیری: {code}\n"
                    . "لطفاً چند دقیقه زودتر تشریف بیاورید.\n"
                    . "{maps}",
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

    /** آیا این نوع پیامک برای ارسال فعال است؟ (پیش‌فرض: فعال) */
    public static function isEnabled(string $key): bool
    {
        if (!isset(self::templateDefs()[$key])) {
            return true;
        }
        $v = setting('sms_on_' . $key, '1');
        return $v !== '0' && strtolower((string) $v) !== 'false';
    }

    /** کلید قالب برای بررسی فعال بودن از روی context لاگ/ارسال */
    public static function gateKey(?string $context): ?string
    {
        if ($context === null || $context === '') {
            return null;
        }
        if ($context === 'quick_book') {
            return 'confirmed';
        }
        return isset(self::templateDefs()[$context]) ? $context : null;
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
        if (!self::isEnabled($key)) {
            return false;
        }
        return self::send($phone, self::render($key, $vars), $key);
    }

    /** شماره ادمین برای پیامک‌های اطلاع‌رسانی پنل */
    public static function adminPhone(): ?string
    {
        $raw = trim((string) (setting('admin_phone', '') ?? ''));
        if ($raw === '') {
            // اگر جدا تنظیم نشده، از تلفن سالن استفاده کن
            $raw = trim((string) (setting('shop_phone', '') ?? ''));
        }
        return normalize_phone($raw);
    }

    /** ارسال قالب به شماره ادمین (اگر تنظیم شده باشد) */
    public static function notifyAdmin(string $key, array $vars = []): bool
    {
        $phone = self::adminPhone();
        if (!$phone) {
            return false;
        }
        return self::sendTemplate($phone, $key, $vars);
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
        $gate = self::gateKey($context);
        if ($gate !== null && !self::isEnabled($gate)) {
            return false;
        }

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
