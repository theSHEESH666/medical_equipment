<?php
require 'includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    delete_row('DELETE FROM maintenance WHERE maintenance_id = ?', $_POST['id'], 'maintenance.php', 'record');
}

$type = $_GET['type'] ?? '';

$works = query(
    "SELECT m.*, e.asset_tag, e.equipment_name
     FROM maintenance m
     JOIN equipment e ON e.equipment_id = m.equipment_id
     WHERE ? = '' OR m.work_type = ?
     ORDER BY m.work_date DESC, m.maintenance_id DESC",
    [$type, $type]
)->fetchAll();

$title = 'Maintenance records';
require 'includes/header.php';
?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach (['' => 'All', 'Service' => 'Service', 'Repair' => 'Repair'] as $value => $name): ?>
            <a href="maintenance.php?type=<?= $value ?>" class="<?= $value === $type ? 'active' : '' ?>"><?= $name ?></a>
        <?php endforeach; ?>
    </div>
    <a class="button" href="maintenance_form.php">Add record</a>
</div>
<section>
    <table>
        <tr><th>Date</th><th>Equipment</th><th>Type</th><th>Work done</th><th>Technician</th><th class="right">Cost</th><th></th></tr>
        <?php foreach ($works as $row): ?>
            <tr>
                <td class="nowrap"><?= show_date($row['work_date']) ?></td>
                <td><?= asset_tag($row['asset_tag']) ?> <?= e($row['equipment_name']) ?></td>
                <td><?= e($row['work_type']) ?><?= $row['fault_id'] ? '<br><small class="nowrap">Fault no. ' . $row['fault_id'] . '</small>' : '' ?></td>
                <td><?= e($row['work_done']) ?></td>
                <td><?= e($row['technician']) ?></td>
                <td class="right"><?= money($row['cost']) ?></td>
                <td class="actions">
                    <form method="post" onsubmit="return confirm('Delete this record?')">
                        <?= token_field() ?>
                        <input type="hidden" name="id" value="<?= $row['maintenance_id'] ?>">
                        <button class="link">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$works): ?><tr><td colspan="7">No record here.</td></tr><?php endif; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
