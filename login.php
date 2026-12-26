<?php
require 'includes/functions.php';

if (is_admin()) {
    go('index.php');
}

$error = $_SESSION['message']['text'] ?? '';
unset($_SESSION['message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin = query('SELECT * FROM admins WHERE username = ?', [trim($_POST['username'])])->fetch();

    if ($admin && password_verify($_POST['password'], $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id']  = $admin['admin_id'];
        $_SESSION['full_name'] = $admin['full_name'];
        go('index.php');
    }

    $error = 'Wrong username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login | Medical Equipment</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<div class="sign">
    <h1>Medical Equipment <span>Maintenance System</span></h1>
    <p>Hospital staff can use these without logging in.</p>
    <nav>
        <a href="report_fault.php"><?= icon('alert') ?>Report a fault</a>
        <a href="faults.php"><?= icon('wrench') ?>Track repairs</a>
        <a href="service_due.php"><?= icon('calendar') ?>Service due list</a>
    </nav>
</div>
<form method="post" class="login-box">
    <h2>Admin login</h2>
    <?php if ($error): ?>
        <p class="message error"><?= e($error) ?></p>
    <?php endif; ?>
    <?= token_field() ?>
    <label>Username
        <input name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
    </label>
    <label>Password
        <input name="password" type="password" required>
    </label>
    <button>Log in as admin</button>
</form>
</body>
</html>
