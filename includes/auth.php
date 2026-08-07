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
    return true;
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_user']);
}

function customer_phone_session(): ?string
{
    return $_SESSION['customer_phone'] ?? null;
}

function customer_logged_in(): bool
{
    return !empty($_SESSION['customer_phone']) && !empty($_SESSION['customer_verified']);
}

/**
 * ورود مشتری با موبایل + کد پیگیری نوبت
 * @return array{customer: array, appointment: array}|null
 */
function verify_customer_login(string $phone, string $code): ?array
{
    $phone = normalize_phone($phone);
    $code = strtoupper(trim($code));
    $code = preg_replace('/[^A-Z0-9]/', '', $code) ?? '';
    if (!$phone || strlen($code) < 4) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT a.*, c.id AS customer_id, c.name AS customer_name, c.phone
         FROM appointments a
         JOIN customers c ON c.id = a.customer_id
         WHERE c.phone = ? AND UPPER(a.code) = ?
         LIMIT 1'
    );
    $stmt->execute([$phone, $code]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    return [
        'customer' => [
            'id' => (int) $row['customer_id'],
            'name' => $row['customer_name'],
            'phone' => $row['phone'],
        ],
        'appointment' => $row,
    ];
}

function set_customer_phone_session(string $phone): void
{
    // فقط برای پیش‌پر کردن فرم رزرو — ورود به حساب نیست
    $_SESSION['customer_phone'] = $phone;
    unset($_SESSION['customer_verified'], $_SESSION['customer_login_code']);
}

function set_customer_verified_session(string $phone, ?string $code = null): void
{
    $_SESSION['customer_phone'] = $phone;
    $_SESSION['customer_verified'] = 1;
    if ($code !== null && $code !== '') {
        $_SESSION['customer_login_code'] = strtoupper($code);
    }
}

function clear_customer_session(): void
{
    unset($_SESSION['customer_phone'], $_SESSION['customer_verified'], $_SESSION['customer_login_code']);
}
