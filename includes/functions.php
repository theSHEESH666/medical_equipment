<?php
// This file is included at the top of every page.
// It connects to MySQL and has the small functions that all pages share.

session_start();
require __DIR__ . '/config.php';
require __DIR__ . '/icons.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $error) {
    die('<h2>Cannot connect to the database</h2>
         <p>1. Is MySQL running?<br>
            2. Did you import <b>database/medical_equipment.sql</b>?<br>
            3. Are the settings in <b>includes/config.php</b> correct?</p>
         <p>MySQL says: ' . htmlspecialchars($error->getMessage()) . '</p>');
}

// Runs an SQL query safely. The values go in place of the ? marks.
function query($sql, $values = [])
{
    global $pdo;
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    return $statement;
}

// Makes text safe to show on a page.
function e($text)
{
    return htmlspecialchars((string) $text);
}

function money($amount)
{
    return '৳' . number_format((float) $amount, 2);
}

function show_date($date)
{
    return date('d M Y', strtotime($date));
}

// Saves a message, opens another page, and shows the message there once.
function go($page, $message = '', $type = 'success')
{
    if ($message !== '') {
        $_SESSION['message'] = ['text' => $message, 'type' => $type];
    }
    header('Location: ' . $page);
    exit;
}

function is_admin()
{
    return isset($_SESSION['admin_id']);
}

function require_admin()
{
    if (!is_admin()) {
        go('login.php', 'Please log in as admin to open that page.', 'error');
    }
}

// Gives the coloured label of a status, priority or due date.
function tag($text)
{
    $colours = [
        'Working' => 'green',  'Fixed'       => 'green',  'Low'          => 'grey',
        'Open'    => 'red',    'Faulty'      => 'red',    'High'         => 'red',
        'Medium'  => 'orange', 'In Progress' => 'orange', 'Under Repair' => 'orange',
    ];
    return '<span class="tag ' . ($colours[$text] ?? 'grey') . '">' . e($text) . '</span>';
}

// Shows an asset tag like the label that is stuck on the real machine.
function asset_tag($tag)
{
    return '<span class="asset">' . e($tag) . '</span>';
}

// Shows how far a repair has gone: reported, in repair, fixed.
function repair_steps($status)
{
    $step  = ['Open' => 1, 'In Progress' => 2, 'Fixed' => 3][$status];
    $names = [1 => 'Reported', 2 => 'In repair', 3 => 'Fixed'];
    return '<span class="steps step-' . $step . '"><i></i><i></i><i></i><b>' . $names[$step] . '</b></span>';
}

function due_tag($daysLeft)
{
    if ($daysLeft < 0) {
        return '<span class="tag red">' . abs($daysLeft) . ' days late</span>';
    }
    if ($daysLeft <= 30) {
        return '<span class="tag orange">' . $daysLeft . ' days left</span>';
    }
    return '<span class="tag green">' . $daysLeft . ' days left</span>';
}

// Deletes one row. MySQL refuses if other tables still use it.
function delete_row($sql, $id, $page, $name)
{
    try {
        query($sql, [$id]);
    } catch (PDOException $error) {
        go($page, "This $name cannot be deleted because other records use it.", 'error');
    }
    go($page, ucfirst($name) . ' deleted.');
}

// A secret code in every form, so other websites cannot send forms to this system.
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

function token_field()
{
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['token'] ?? '') !== $_SESSION['token']) {
    die('This form is too old. Please go back, refresh the page and try again.');
}
