<?php
// Hospital staff can open this page without logging in.
require 'includes/functions.php';

$error = '';

$equipment = query(
    "SELECT equipment_id, asset_tag, equipment_name, department_name
     FROM v_equipment
     WHERE status <> 'Retired'
     ORDER BY asset_tag"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($_POST['equipment_id'], array_column($equipment, 'equipment_id'))) {
        $error = 'Please choose the equipment from the list.';
    } else {
        try {
            // After this INSERT, a trigger changes the equipment status to Faulty.
            query(
                'INSERT INTO faults (equipment_id, reported_by, problem, priority) VALUES (?, ?, ?, ?)',
                [$_POST['equipment_id'], trim($_POST['reported_by']), trim($_POST['problem']), $_POST['priority']]
            );
            go('faults.php', 'Thank you. Your fault report number is ' . $pdo->lastInsertId() . '.');
        } catch (PDOException $problem) {
            $error = 'Could not save the report. Please check the form.';
        }
    }
}

$title = 'Report a fault';
$note  = 'Tell us which machine has a problem. The maintenance team will see it immediately.';
require 'includes/header.php';
?>
<?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
<section class="narrow">
    <form method="post" class="fields">
        <?= token_field() ?>
        <label>Which equipment has a problem?
            <select name="equipment_id" required>
                <option value="">Choose the equipment</option>
                <?php foreach ($equipment as $row): ?>
                    <option value="<?= $row['equipment_id'] ?>" <?= $row['equipment_id'] == ($_POST['equipment_id'] ?? '') ? 'selected' : '' ?>>
                        <?= e($row['asset_tag'] . ' ' . $row['equipment_name'] . ' (' . $row['department_name'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>What is the problem?
            <textarea name="problem" rows="3" required maxlength="255"><?= e($_POST['problem'] ?? '') ?></textarea>
        </label>
        <label>How urgent is it?
            <select name="priority">
                <?php foreach (['Low', 'Medium', 'High'] as $name): ?>
                    <option <?= $name === ($_POST['priority'] ?? 'Medium') ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Your name
            <input name="reported_by" required maxlength="100" value="<?= e($_POST['reported_by'] ?? $_SESSION['full_name'] ?? '') ?>">
        </label>
        <div class="buttons"><button>Send report</button></div>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
