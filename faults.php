<?php
// Everyone can see the reports here. Only the admin can change them.
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();

    if ($_POST['action'] === 'delete') {
        delete_row('DELETE FROM faults WHERE fault_id = ?', $_POST['id'], 'faults.php', 'fault report');
    }

    // A trigger changes the equipment status to Under Repair.
    query("UPDATE faults SET status = 'In Progress' WHERE fault_id = ? AND status = 'Open'", [$_POST['id']]);
    go('faults.php', 'Repair started.');
}

$status = $_GET['status'] ?? '';

$faults = query(
    "SELECT * FROM v_faults
     WHERE ? = '' OR status = ?
     ORDER BY FIELD(status, 'Open', 'In Progress', 'Fixed'), FIELD(priority, 'High', 'Medium', 'Low'), reported_at DESC",
    [$status, $status]
)->fetchAll();

$title = is_admin() ? 'Fault reports' : 'Track repairs';
require 'includes/header.php';
?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach (['' => 'All', 'Open' => 'Reported', 'In Progress' => 'In repair', 'Fixed' => 'Fixed'] as $value => $name): ?>
            <a href="faults.php?status=<?= urlencode($value) ?>" class="<?= $value === $status ? 'active' : '' ?>"><?= $name ?></a>
        <?php endforeach; ?>
    </div>
    <a class="button" href="report_fault.php">Report a fault</a>
</div>
<section>
    <table>
        <tr><th>No.</th><th>Equipment</th><th>Problem</th><th>Reported</th><th>Priority</th><th>Progress</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr>
        <?php foreach ($faults as $row): ?>
            <tr>
                <td class="muted"><?= $row['fault_id'] ?></td>
                <td><?= asset_tag($row['asset_tag']) ?><br><?= e($row['equipment_name']) ?><br><small><?= e($row['department_name']) ?></small></td>
                <td><?= e($row['problem']) ?></td>
                <td><span class="nowrap"><?= show_date($row['reported_at']) ?></span><br><small><?= e($row['reported_by']) ?></small></td>
                <td><?= tag($row['priority']) ?></td>
                <td><?= repair_steps($row['status']) ?></td>
                <?php if (is_admin()): ?>
                    <td class="actions">
                        <?php if ($row['status'] === 'Open'): ?>
                            <form method="post">
                                <?= token_field() ?>
                                <input type="hidden" name="action" value="start">
                                <input type="hidden" name="id" value="<?= $row['fault_id'] ?>">
                                <button class="link blue">Start repair</button>
                            </form>
                        <?php elseif ($row['status'] === 'In Progress'): ?>
                            <a href="maintenance_form.php?fault=<?= $row['fault_id'] ?>">Record repair</a>
                        <?php endif; ?>
                        <?php if ($row['status'] !== 'Fixed'): ?>
                            <form method="post" onsubmit="return confirm('Delete this fault report?')">
                                <?= token_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['fault_id'] ?>">
                                <button class="link">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$faults): ?><tr><td colspan="7">No fault report here.</td></tr><?php endif; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
