<?php
require 'includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    delete_row('DELETE FROM equipment WHERE equipment_id = ?', $_POST['id'], 'equipment.php', 'equipment');
}

// Search by text, department and status.
$search       = trim($_GET['search'] ?? '');
$departmentId = $_GET['department'] ?? '';
$status       = $_GET['status'] ?? '';

$sql    = 'SELECT * FROM v_equipment
           WHERE (asset_tag LIKE ? OR equipment_name LIKE ? OR brand LIKE ? OR model LIKE ?)';
$values = ["%$search%", "%$search%", "%$search%", "%$search%"];

if ($departmentId !== '') {
    $sql     .= ' AND department_id = ?';
    $values[] = $departmentId;
}
if ($status !== '') {
    $sql     .= ' AND status = ?';
    $values[] = $status;
}

$equipment   = query($sql . ' ORDER BY asset_tag', $values)->fetchAll();
$departments = query('SELECT * FROM departments ORDER BY department_name')->fetchAll();

$title = 'Equipment';
require 'includes/header.php';
?>
<div class="toolbar">
    <form>
        <input name="search" value="<?= e($search) ?>" placeholder="Tag, name, brand or model" aria-label="Search equipment">
        <select name="department" aria-label="Department">
            <option value="">All departments</option>
            <?php foreach ($departments as $row): ?>
                <option value="<?= $row['department_id'] ?>" <?= $row['department_id'] == $departmentId ? 'selected' : '' ?>><?= e($row['department_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            <?php foreach (['Working', 'Faulty', 'Under Repair', 'Retired'] as $name): ?>
                <option <?= $name === $status ? 'selected' : '' ?>><?= $name ?></option>
            <?php endforeach; ?>
        </select>
        <button class="light">Search</button>
    </form>
    <a class="button" href="equipment_form.php">Add equipment</a>
</div>
<section>
    <table>
        <tr><th>Tag</th><th>Equipment</th><th>Brand and model</th><th>Department</th><th>Next service</th><th>Status</th><th></th></tr>
        <?php foreach ($equipment as $row): ?>
            <tr>
                <td class="nowrap"><?= asset_tag($row['asset_tag']) ?></td>
                <td><b><?= e($row['equipment_name']) ?></b></td>
                <td><?= e($row['brand'] . ' ' . $row['model']) ?></td>
                <td><?= e($row['department_name']) ?></td>
                <td class="nowrap"><?= $row['status'] === 'Retired' ? '-' : show_date($row['next_service']) ?></td>
                <td><?= tag($row['status']) ?></td>
                <td class="actions">
                    <a href="equipment_view.php?id=<?= $row['equipment_id'] ?>">View</a>
                    <a href="equipment_form.php?id=<?= $row['equipment_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this equipment?')">
                        <?= token_field() ?>
                        <input type="hidden" name="id" value="<?= $row['equipment_id'] ?>">
                        <button class="link">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$equipment): ?><tr><td colspan="7">No equipment found.</td></tr><?php endif; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
