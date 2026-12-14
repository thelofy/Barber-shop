<?php

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect('admin/login.php');
    }
}

function attempt_admin_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }
    $_SESSION['admin_id'] = (int) $row['id'];
    $_SESSION['admin_user'] = $row['username'];
    $_SESSION['admin_role'] = $row['role'] ?? 'owner';
    $_SESSION['admin_salon_id'] = !empty($row['salon_id']) ? (int) $row['salon_id'] : null;
    return true;
}

function admin_logout(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_user'],
        $_SESSION['admin_role'],
        $_SESSION['admin_salon_id']
    );
}

function customer_phone_session(): ?string
{
    return $_SESSION['customer_phone'] ?? null;
}

function customer_logged_in(): bool
{
    return !empty($_SESSION['customer_phone']) && !empty($_SESSION['customer_verified']);
}

/** ورود بعد از رزرو موفق — مالکیت شماره همین الان ثابت شده */
function set_customer_phone_session(string $phone): void
{
    $_SESSION['customer_phone'] = $phone;
    $_SESSION['customer_verified'] = true;
    clear_customer_otp_challenge();
}

function set_customer_verified_session(string $phone, ?string $code = null): void
{
    unset($code);
    set_customer_phone_session($phone);
}

function clear_customer_otp_challenge(): void
{
    unset(
        $_SESSION['customer_otp_phone'],
        $_SESSION['customer_otp_code'],
        $_SESSION['customer_otp_expires'],
        $_SESSION['customer_otp_attempts'],
        $_SESSION['customer_otp_demo']
    );
}

function clear_customer_session(): void
{
    unset($_SESSION['customer_phone'], $_SESSION['customer_verified']);
    clear_customer_otp_challenge();
}

/** شروع چالش کد ورود به نوبت‌های من — کد را برمی‌گرداند (فعلاً نمایشی) */
function start_customer_login_otp(string $phone): string
{
    $code = (string) random_int(100000, 999999);
    $_SESSION['customer_otp_phone'] = $phone;
    $_SESSION['customer_otp_code'] = $code;
    $_SESSION['customer_otp_expires'] = time() + 300; // ۵ دقیقه
    $_SESSION['customer_otp_attempts'] = 0;
    $_SESSION['customer_otp_demo'] = $code; // نمایش موقت تا اتصال پنل پیامک
    // تا تایید موفق، دسترسی به نوبت‌ها نده
    unset($_SESSION['customer_phone'], $_SESSION['customer_verified']);
    return $code;
}

function customer_otp_pending(): ?array
{
    $phone = $_SESSION['customer_otp_phone'] ?? null;
    $expires = (int) ($_SESSION['customer_otp_expires'] ?? 0);
    if (!$phone || $expires < time()) {
        if ($phone) {
            clear_customer_otp_challenge();
        }
        return null;
    }
    return [
        'phone' => $phone,
        'expires' => $expires,
        'demo_code' => (string) ($_SESSION['customer_otp_demo'] ?? ''),
        'attempts' => (int) ($_SESSION['customer_otp_attempts'] ?? 0),
    ];
}

/**
 * @return array{ok:bool,error?:string}
 */
function verify_customer_login_otp(string $phone, string $code): array
{
    $pending = customer_otp_pending();
    if (!$pending) {
        return ['ok' => false, 'error' => 'کد منقضی شده. دوباره درخواست کنید.'];
    }
    if ($pending['phone'] !== $phone) {
        return ['ok' => false, 'error' => 'شماره با درخواست کد هم‌خوانی ندارد.'];
    }

    $attempts = (int) ($_SESSION['customer_otp_attempts'] ?? 0);
    if ($attempts >= 5) {
        clear_customer_otp_challenge();
        return ['ok' => false, 'error' => 'تعداد تلاش زیاد بود. دوباره کد بگیرید.'];
    }

    $code = preg_replace('/\D+/', '', $code) ?? '';
    // ارقام فارسی → انگلیسی
    $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $code = str_replace($fa, $en, $code);

    if ($code !== (string) ($_SESSION['customer_otp_code'] ?? '')) {
        $_SESSION['customer_otp_attempts'] = $attempts + 1;
        $left = 5 - ($attempts + 1);
        return [
            'ok' => false,
            'error' => $left > 0
                ? 'کد نادرست است. ' . persian_digits((string) $left) . ' تلاش باقی مانده.'
                : 'کد نادرست است. دوباره کد بگیرید.',
        ];
    }

    set_customer_phone_session($phone);
    return ['ok' => true];
}
