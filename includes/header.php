<?php
$current = basename($_SERVER['PHP_SELF']);

if (is_admin()) {
    $menu = [
        'index.php'       => ['Dashboard', 'board'],
        'equipment.php'   => ['Equipment', 'machine'],
        'departments.php' => ['Departments', 'building'],
        'faults.php'      => ['Fault reports', 'alert'],
        'maintenance.php' => ['Maintenance records', 'wrench'],
        'service_due.php' => ['Service due list', 'calendar'],
    ];
} else {
    // Hospital staff can use these pages without logging in.
    $menu = [
        'report_fault.php' => ['Report a fault', 'alert'],
        'faults.php'       => ['Track repairs', 'wrench'],
        'service_due.php'  => ['Service due list', 'calendar'],
        'login.php'        => ['Admin login', 'login'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Medical Equipment</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<aside class="sidebar">
    <a class="brand" href="index.php">Medical Equipment <span>Maintenance System</span></a>
    <nav>
        <?php foreach ($menu as $page => [$name, $icon]): ?>
            <a href="<?= $page ?>" class="<?= $page === $current ? 'active' : '' ?>"><?= icon($icon) ?><?= $name ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if (is_admin()): ?>
        <div class="account">
            <b><?= e($_SESSION['full_name']) ?></b>
            <span>Admin</span>
            <a href="logout.php">Log out</a>
        </div>
    <?php endif; ?>
</aside>
<main>
    <h1><?= e($title) ?></h1>
    <?php if (isset($note)): ?><p class="note"><?= e($note) ?></p><?php endif; ?>
    <?php if (isset($_SESSION['message'])): ?>
        <p class="message <?= $_SESSION['message']['type'] ?>"><?= e($_SESSION['message']['text']) ?></p>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
