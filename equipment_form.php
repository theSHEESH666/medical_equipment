<?php
// This page is used to add new equipment and also to edit it (equipment_form.php?id=5).
require 'includes/functions.php';
require_admin();

$id    = (int) ($_GET['id'] ?? 0);
$error = '';
$today = query('SELECT CURDATE()')->fetchColumn();
$row   = [
    'asset_tag' => '', 'equipment_name' => '', 'brand' => '', 'model' => '',
    'department_id' => '', 'purchase_date' => $today, 'service_months' => 6, 'status' => 'Working',
];

if ($id) {
    $row = query('SELECT * FROM equipment WHERE equipment_id = ?', [$id])->fetch();
    if (!$row) {
        go('equipment.php', 'Equipment not found.', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        trim($_POST['asset_tag']),
        trim($_POST['equipment_name']),
        trim($_POST['brand']),
        trim($_POST['model']),
        $_POST['department_id'],
        $_POST['purchase_date'],
        $_POST['service_months'],
    ];
    $row = array_merge($row, $_POST);

    if ($_POST['purchase_date'] > $today) {
        $error = 'The purchase date cannot be in the future.';
    } else {
        try {
            if ($id) {
                query(
                    'UPDATE equipment
                     SET asset_tag = ?, equipment_name = ?, brand = ?, model = ?,
                         department_id = ?, purchase_date = ?, service_months = ?
                     WHERE equipment_id = ?',
                    [...$values, $id]
                );

                // The admin only decides if the machine is retired.
                // Working, Faulty and Under Repair are set by MySQL from the fault reports.
                query('UPDATE equipment SET status = ? WHERE equipment_id = ?', [isset($_POST['retired']) ? 'Retired' : 'Working', $id]);
                query('CALL sp_update_status(?)', [$id]);
                go('equipment.php', 'Equipment updated.');
            }

            query(
                'INSERT INTO equipment (asset_tag, equipment_name, brand, model, department_id, purchase_date, service_months)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $values
            );
            go('equipment.php', 'Equipment added.');
        } catch (PDOException $problem) {
            $error = 'Could not save. Check the form. This asset tag may already be used.';
        }
    }
}

$departments = query('SELECT * FROM departments ORDER BY department_name')->fetchAll();

$title = $id ? 'Edit equipment' : 'Add equipment';
require 'includes/header.php';
?>
<?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
<section class="medium">
    <form method="post" class="fields grid">
        <?= token_field() ?>
        <label>Asset tag, like ICU-004
            <input name="asset_tag" required maxlength="20" value="<?= e($row['asset_tag']) ?>">
        </label>
        <label>Equipment name
            <input name="equipment_name" required maxlength="100" value="<?= e($row['equipment_name']) ?>">
        </label>
        <label>Brand
            <input name="brand" required maxlength="60" value="<?= e($row['brand']) ?>">
        </label>
        <label>Model
            <input name="model" required maxlength="60" value="<?= e($row['model']) ?>">
        </label>
        <label>Department
            <select name="department_id" required>
                <option value="">Choose a department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= $department['department_id'] ?>" <?= $department['department_id'] == $row['department_id'] ? 'selected' : '' ?>>
                        <?= e($department['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Purchase date
            <input name="purchase_date" type="date" required max="<?= $today ?>" value="<?= e($row['purchase_date']) ?>">
        </label>
        <label>Service needed every (months)
            <input name="service_months" type="number" min="1" max="60" required value="<?= e($row['service_months']) ?>">
        </label>
        <?php if ($id): ?>
            <label class="check">
                <input type="checkbox" name="retired" <?= $row['status'] === 'Retired' ? 'checked' : '' ?>>
                Retired (this machine is not used any more)
            </label>
        <?php endif; ?>
        <div class="buttons">
            <button>Save</button>
            <a class="button light" href="equipment.php">Cancel</a>
        </div>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
