<?php

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . base_url($path));
    exit;
}

function base_url(string $path = ''): string
{
    $configured = trim((string) ($GLOBALS['config']['app']['base_url'] ?? ''));
    if ($configured !== '') {
        return rtrim($configured, '/') . '/' . ltrim($path, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    // اگر داخل /admin هستیم یک سطح بالا
    if (str_ends_with($dir, '/admin')) {
        $dir = substr($dir, 0, -6);
    }
    $base = $scheme . '://' . $host . ($dir === '' || $dir === '/' ? '' : $dir);
    return $base . '/' . ltrim($path, '/');
}

function get_salon_by_slug(string $slug): ?array
{
    static $cache = [];
    if (isset($cache[$slug])) {
        return $cache[$slug];
    }
    $stmt = db()->prepare('SELECT * FROM salons WHERE slug = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $cache[$slug] = ($row ?: null);
}

function get_salon_by_id(int $id): ?array
{
    static $cache = [];
    if (isset($cache[$id])) {
        return $cache[$id];
    }
    $stmt = db()->prepare('SELECT * FROM salons WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $cache[$id] = ($row ?: null);
}

function current_salon(): ?array
{
    static $current = false;
    if ($current !== false) {
        return $current;
    }

    // 1. از پارامتر GET (مثلاً salon=aron-barber یا slug=aron-barber)
    $slug = trim((string) ($_GET['salon'] ?? ($_GET['slug'] ?? '')));
    if ($slug !== '') {
        $salon = get_salon_by_slug($slug);
        if ($salon) {
            return $current = $salon;
        }
    }

    // 2. تنها در صورتی که داخل پوشه /admin هستیم از نشست ادمین استفاده شود
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (str_contains($script, '/admin') && !empty($_SESSION['admin_salon_id'])) {
        $salon = get_salon_by_id((int) $_SESSION['admin_salon_id']);
        if ($salon) {
            return $current = $salon;
        }
    }

    return $current = null;
}

function require_salon(): array
{
    $s = current_salon();
    if (!$s) {
        // سالن اول را به عنوان پیش‌فرض برگردانیم یا به لندینگ هدایت کنیم
        $first = db()->query('SELECT * FROM salons WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetch();
        if ($first) {
            return $first;
        }
        redirect('index.php');
    }
    return $s;
}

function salon_url(string $slug, string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '' || $cleanPath === 'index.php') {
        return base_url("salon.php?slug={$slug}");
    }
    $separator = str_contains($cleanPath, '?') ? '&' : '?';
    return base_url("{$cleanPath}{$separator}salon={$slug}");
}

function setting(string $key, ?string $default = null, ?int $salonId = null): ?string
{
    if ($salonId === null) {
        $cs = current_salon();
        $salonId = $cs ? (int) $cs['id'] : 1;
    }
    static $cache = [];
    if (!isset($cache[$salonId])) {
        $cache[$salonId] = [];
        try {
            $stmt = db()->prepare('SELECT setting_key, setting_value FROM settings WHERE salon_id = ?');
            $stmt->execute([$salonId]);
            $rows = $stmt->fetchAll();
            foreach ($rows as $row) {
                $cache[$salonId][$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return $cache[$salonId][$key] ?? $default;
}

function setting_int(string $key, int $default, ?int $salonId = null): int
{
    return (int) (setting($key, (string) $default, $salonId) ?? $default);
}

function set_setting(string $key, string $value, ?int $salonId = null): void
{
    if ($salonId === null) {
        $cs = current_salon();
        $salonId = $cs ? (int) $cs['id'] : 1;
    }
    if (db_is_sqlite()) {
        $stmt = db()->prepare(
            'INSERT INTO settings (salon_id, setting_key, setting_value) VALUES (?, ?, ?)
             ON CONFLICT(salon_id, setting_key) DO UPDATE SET setting_value = excluded.setting_value'
        );
    } else {
        $stmt = db()->prepare(
            'INSERT INTO settings (salon_id, setting_key, setting_value) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
    }
    $stmt->execute([$salonId, $key, $value]);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function normalize_instagram_username(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    // Accept full URL, @handle, or bare username
    if (preg_match('~(?:instagram\.com/|instagr\.am/)(@?[\w.]+)~i', $raw, $m)) {
        $raw = $m[1];
    }
    $raw = ltrim($raw, '@');
    $raw = strtok($raw, '/?#') ?: $raw;
    $raw = strtolower(trim($raw));
    if (!preg_match('/^[a-z0-9._]{1,30}$/', $raw)) {
        return '';
    }
    return $raw;
}

function normalize_phone(string $phone): ?string
{
    $phone = preg_replace('/\D+/', '', $phone) ?? '';
    if (str_starts_with($phone, '98') && strlen($phone) === 12) {
        $phone = '0' . substr($phone, 2);
    }
    if (preg_match('/^09\d{9}$/', $phone)) {
        return $phone;
    }
    return null;
}

function generate_code(int $len = 8): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

function time_hm(string $time): string
{
    return substr($time, 0, 5);
}

/** نمایش تاریخ‌ساعت میلادی به صورت شمسی خوانا */
function format_datetime_fa(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return persian_digits($datetime);
    }
    $date = date('Y-m-d', $ts);
    $hm = date('H:i', $ts);
    return persian_digits(Jalali::formatFromGregorianDate($date) . ' — ساعت ' . $hm);
}

function persian_digits(string $s): string
{
    return strtr($s, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

function latin_digits(string $s): string
{
    return strtr($s, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
}

/**
 * انتخابگر تاریخ شمسی — مقدار ارسالی فرم همیشه میلادی Y-m-d است
 */
function input_jalali_date(string $name, ?string $gregorianYmd = '', array $opts = []): string
{
    $required = !empty($opts['required']);
    $id = $opts['id'] ?? ('jd_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
    $value = $gregorianYmd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $gregorianYmd) ? $gregorianYmd : '';
    $label = $value !== '' ? persian_digits(Jalali::formatFromGregorianDate($value, true)) : 'انتخاب تاریخ شمسی';
    $req = $required ? ' required' : '';
    return '<div class="fa-date" data-fa-date>'
        . '<input type="hidden" name="' . e($name) . '" id="' . e($id) . '" value="' . e($value) . '"' . $req . ' data-fa-date-value>'
        . '<button type="button" class="fa-date__btn" data-fa-date-btn aria-haspopup="dialog">'
        . '<span data-fa-date-label>' . e($label) . '</span>'
        . '</button>'
        . '</div>';
}

/**
 * انتخابگر ساعت ایران (۲۴ ساعته) — مقدار ارسالی HH:MM
 */
function input_time_fa(string $name, ?string $hm = '', array $opts = []): string
{
    $required = !empty($opts['required']);
    $step = max(5, (int) ($opts['step'] ?? 30));
    $hm = $hm ? time_hm($hm) : '';
    $id = $opts['id'] ?? ('tm_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
    $req = $required ? ' required' : '';
    $label = $hm !== '' ? persian_digits($hm) : 'انتخاب ساعت';
    return '<div class="fa-time" data-fa-time data-step="' . (int) $step . '">'
        . '<input type="hidden" name="' . e($name) . '" id="' . e($id) . '" value="' . e($hm) . '"' . $req . ' data-fa-time-value>'
        . '<button type="button" class="fa-time__btn" data-fa-time-btn aria-haspopup="dialog">'
        . '<span data-fa-time-label>' . e($label) . '</span>'
        . '</button>'
        . '</div>';
}

function status_label(string $status): string
{
    return match ($status) {
        'pending' => 'در انتظار تایید',
        'confirmed' => 'تایید شده',
        'rejected' => 'رد شده',
        'done' => 'انجام شده',
        'no_show' => 'حاضر نشد',
        'cancelled' => 'لغو شده',
        default => $status,
    };
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('درخواست نامعتبر است.');
    }
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function is_post(): bool
{
    return request_method() === 'POST';
}
