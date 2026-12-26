<?php
require 'includes/functions.php';
require_admin();

$item = query('SELECT * FROM v_equipment WHERE equipment_id = ?', [$_GET['id'] ?? 0])->fetch();
if (!$item) {
    go('equipment.php', 'Equipment not found.', 'error');
}

$faults = query('SELECT * FROM faults WHERE equipment_id = ? ORDER BY reported_at DESC', [$item['equipment_id']])->fetchAll();
$works  = query('SELECT * FROM maintenance WHERE equipment_id = ? ORDER BY work_date DESC', [$item['equipment_id']])->fetchAll();

$title = $item['equipment_name'];
require 'includes/header.php';
?>
<div class="machine">
    <section>
        <dl class="details">
            <div><dt>Status</dt><dd><?= tag($item['status']) ?></dd></div>
            <div><dt>Department</dt><dd><?= e($item['department_name']) ?></dd></div>
            <div><dt>Brand</dt><dd><?= e($item['brand']) ?></dd></div>
            <div><dt>Model</dt><dd><?= e($item['model']) ?></dd></div>
            <div><dt>Purchase date</dt><dd><?= show_date($item['purchase_date']) ?></dd></div>
            <div><dt>Total maintenance cost</dt><dd><?= money(array_sum(array_column($works, 'cost'))) ?></dd></div>
        </dl>
        <div class="buttons">
            <a class="button" href="maintenance_form.php?equipment=<?= $item['equipment_id'] ?>">Add maintenance record</a>
            <a class="button light" href="equipment_form.php?id=<?= $item['equipment_id'] ?>">Edit equipment</a>
        </div>
    </section>

    <?php if ($item['status'] !== 'Retired'): ?>
        <?php $colour = $item['days_left'] < 0 ? 'red' : ($item['days_left'] <= 30 ? 'orange' : 'green'); ?>
        <aside class="sticker <?= $colour ?>">
            <h2><?= ['red' => 'Service is late', 'orange' => 'Service due soon', 'green' => 'Service up to date'][$colour] ?></h2>
            <p class="sticker-tag"><?= e($item['asset_tag']) ?></p>
            <dl>
                <div><dt>Last service</dt><dd><?= $item['last_service'] ? show_date($item['last_service']) : 'Never' ?></dd></div>
                <div><dt>Next service</dt><dd><?= show_date($item['next_service']) ?></dd></div>
                <div><dt>Repeat every</dt><dd><?= $item['service_months'] ?> months</dd></div>
            </dl>
        </aside>
    <?php endif; ?>
</div>
<section>
    <h2>Fault history</h2>
    <table>
        <tr><th>Reported</th><th>By</th><th>Problem</th><th>Priority</th><th>Progress</th></tr>
        <?php foreach ($faults as $row): ?>
            <tr>
                <td class="nowrap"><?= show_date($row['reported_at']) ?></td>
                <td><?= e($row['reported_by']) ?></td>
                <td><?= e($row['problem']) ?></td>
                <td><?= tag($row['priority']) ?></td>
                <td><?= repair_steps($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$faults): ?><tr><td colspan="5">No fault was reported for this machine.</td></tr><?php endif; ?>
    </table>
</section>
<section>
    <h2>Repair and maintenance history</h2>
    <table>
        <tr><th>Date</th><th>Type</th><th>Work done</th><th>Technician</th><th class="right">Cost</th></tr>
        <?php foreach ($works as $row): ?>
            <tr>
                <td class="nowrap"><?= show_date($row['work_date']) ?></td>
                <td><?= e($row['work_type']) ?></td>
                <td><?= e($row['work_done']) ?></td>
                <td><?= e($row['technician']) ?></td>
                <td class="right"><?= money($row['cost']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$works): ?><tr><td colspan="5">No maintenance record yet.</td></tr><?php endif; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
