<?php
// Everyone can see this list. The next service date is calculated by the view v_equipment.
require 'includes/functions.php';

$days = (int) ($_GET['days'] ?? 60);

$equipment = query(
    "SELECT * FROM v_equipment
     WHERE status <> 'Retired' AND days_left <= ?
     ORDER BY days_left",
    [$days]
)->fetchAll();

$title = 'Service due list';
$note  = 'Machines that need a regular service, the most urgent first.';
require 'includes/header.php';
?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach ([-1 => 'Late', 30 => 'Next 30 days', 60 => 'Next 60 days', 365 => 'Next 12 months'] as $value => $name): ?>
            <a href="service_due.php?days=<?= $value ?>" class="<?= $value === $days ? 'active' : '' ?>"><?= $name ?></a>
        <?php endforeach; ?>
    </div>
    <button class="light" onclick="window.print()">Print list</button>
</div>
<section>
    <table>
        <tr><th>Equipment</th><th>Department</th><th>Last service</th><th>Next service</th><th>Time</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr>
        <?php foreach ($equipment as $row): ?>
            <tr>
                <td><?= asset_tag($row['asset_tag']) ?> <?= e($row['equipment_name']) ?></td>
                <td><?= e($row['department_name']) ?></td>
                <td class="nowrap"><?= $row['last_service'] ? show_date($row['last_service']) : 'Never' ?></td>
                <td class="nowrap"><?= show_date($row['next_service']) ?></td>
                <td><?= due_tag($row['days_left']) ?></td>
                <?php if (is_admin()): ?>
                    <td class="actions"><a href="maintenance_form.php?equipment=<?= $row['equipment_id'] ?>">Record service</a></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$equipment): ?><tr><td colspan="6">No service is due in this time.</td></tr><?php endif; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
