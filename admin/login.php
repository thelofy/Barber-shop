<?php
require __DIR__ . '/../includes/bootstrap.php';

if (admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
if (is_post()) {
    verify_csrf();
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (attempt_admin_login($user, $pass)) {
        redirect('admin/index.php');
    }
    $error = 'نام کاربری یا رمز اشتباه است.';
}

?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ورود ادمین · Aron</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/fonts.css?v=adminnav1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=adminnav1')) ?>">
</head>
<body class="admin-body">
  <div class="noise" aria-hidden="true"></div>
  <main class="main">
    <form method="post" class="form-grid login-box">
      <h1 class="page-title" style="text-align:center;color:#fff">ورود ادمین</h1>
      <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <label>نام کاربری
        <input type="text" name="username" required autocomplete="username">
      </label>
      <label>رمز
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn" type="submit">ورود</button>
    </form>
  </main>
</body>
</html>
