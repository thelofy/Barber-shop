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
    return !empty($_SESSION['customer_phone']);
}

function set_customer_phone_session(string $phone): void
{
    $_SESSION['customer_phone'] = $phone;
    unset($_SESSION['customer_verified'], $_SESSION['customer_login_code']);
}

function set_customer_verified_session(string $phone, ?string $code = null): void
{
    // سازگاری با فراخوانی‌های قبلی — ورود همان موبایل است
    set_customer_phone_session($phone);
}

function clear_customer_session(): void
{
    unset($_SESSION['customer_phone'], $_SESSION['customer_verified'], $_SESSION['customer_login_code']);
}
