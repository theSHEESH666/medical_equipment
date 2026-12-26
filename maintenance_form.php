<?php
// Two ways to open this page:
//   maintenance_form.php?fault=6   records the repair of a reported fault
//   maintenance_form.php           records a regular service or another repair
require 'includes/functions.php';
require_admin();

$error = '';
$today = query('SELECT CURDATE()')->fetchColumn();
$fault = null;

if (isset($_GET['fault'])) {
    $fault = query("SELECT * FROM v_faults WHERE fault_id = ? AND status = 'In Progress'", [$_GET['fault']])->fetch();
    if (!$fault) {
        go('faults.php', 'Start the repair first, then record it.', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['work_date'] > $today) {
        $error = 'The date cannot be in the future.';
    } else {
        try {
            // If the work fixes a fault, a trigger changes that fault to Fixed.
            query(
                'INSERT INTO maintenance (equipment_id, fault_id, work_type, work_date, technician, work_done, cost)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $fault ? $fault['equipment_id'] : $_POST['equipment_id'],
                    $fault ? $fault['fault_id'] : null,
                    $fault ? 'Repair' : $_POST['work_type'],
                    $_POST['work_date'],
                    trim($_POST['technician']),
                    trim($_POST['work_done']),
                    $_POST['cost'],
                ]
            );
            go('maintenance.php', $fault ? 'Repair recorded. The fault is now fixed.' : 'Record added.');
        } catch (PDOException $problem) {
            $error = 'Could not save. Please check the form.';
        }
    }
}

$equipment = query("SELECT equipment_id, asset_tag, equipment_name FROM equipment WHERE status <> 'Retired' ORDER BY asset_tag")->fetchAll();
$selected  = $_POST['equipment_id'] ?? $_GET['equipment'] ?? '';

$title = $fault ? 'Record repair' : 'Add maintenance record';
require 'includes/header.php';
?>
<?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
<section class="narrow">
    <form method="post" class="fields">
        <?= token_field() ?>
        <?php if ($fault): ?>
            <p class="fault-info">
                <b><?= e($fault['asset_tag'] . ' ' . $fault['equipment_name']) ?></b><br>
                Fault no. <?= $fault['fault_id'] ?>: <?= e($fault['problem']) ?>
            </p>
        <?php else: ?>
            <label>Equipment
                <select name="equipment_id" required>
                    <option value="">Choose the equipment</option>
                    <?php foreach ($equipment as $row): ?>
                        <option value="<?= $row['equipment_id'] ?>" <?= $row['equipment_id'] == $selected ? 'selected' : '' ?>>
                            <?= e($row['asset_tag'] . ' ' . $row['equipment_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Type of work
                <select name="work_type">
                    <option>Service</option>
                    <option <?= ($_POST['work_type'] ?? '') === 'Repair' ? 'selected' : '' ?>>Repair</option>
                </select>
            </label>
        <?php endif; ?>
        <label>Date
            <input name="work_date" type="date" required max="<?= $today ?>" value="<?= e($_POST['work_date'] ?? $today) ?>">
        </label>
        <label>Technician
            <input name="technician" required maxlength="100" value="<?= e($_POST['technician'] ?? '') ?>">
        </label>
        <label>What work was done?
            <textarea name="work_done" rows="3" required maxlength="255"><?= e($_POST['work_done'] ?? '') ?></textarea>
        </label>
        <label>Cost (৳)
            <input name="cost" type="number" step="0.01" min="0" required value="<?= e($_POST['cost'] ?? 0) ?>">
        </label>
        <div class="buttons">
            <button>Save</button>
            <a class="button light" href="<?= $fault ? 'faults.php' : 'maintenance.php' ?>">Cancel</a>
        </div>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
