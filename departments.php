<?php
require 'includes/functions.php';
require_admin();

$error = '';
$edit  = ['department_id' => '', 'department_name' => '', 'location' => '', 'phone' => ''];

if (isset($_GET['edit'])) {
    $edit = query('SELECT * FROM departments WHERE department_id = ?', [$_GET['edit']])->fetch() ?: $edit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'delete') {
        delete_row('DELETE FROM departments WHERE department_id = ?', $_POST['id'], 'departments.php', 'department');
    }

    $edit = [
        'department_id'   => $_POST['id'],
        'department_name' => trim($_POST['department_name']),
        'location'        => trim($_POST['location']),
        'phone'           => trim($_POST['phone']),
    ];

    try {
        if ($edit['department_id']) {
            query(
                'UPDATE departments SET department_name = ?, location = ?, phone = ? WHERE department_id = ?',
                [$edit['department_name'], $edit['location'], $edit['phone'], $edit['department_id']]
            );
            go('departments.php', 'Department updated.');
        }
        query(
            'INSERT INTO departments (department_name, location, phone) VALUES (?, ?, ?)',
            [$edit['department_name'], $edit['location'], $edit['phone']]
        );
        go('departments.php', 'Department added.');
    } catch (PDOException $problem) {
        $error = 'Could not save. This department name may already be used.';
    }
}

$departments = query(
    'SELECT d.*, COUNT(e.equipment_id) AS machines
     FROM departments d
     LEFT JOIN equipment e ON e.department_id = d.department_id
     GROUP BY d.department_id, d.department_name, d.location, d.phone
     ORDER BY d.department_name'
)->fetchAll();

$title = 'Departments';
require 'includes/header.php';
?>
<?php if ($error): ?><p class="message error"><?= e($error) ?></p><?php endif; ?>
<section>
    <h2><?= $edit['department_id'] ? 'Edit department' : 'Add department' ?></h2>
    <form method="post" class="fields grid">
        <?= token_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($edit['department_id']) ?>">
        <label>Name
            <input name="department_name" required maxlength="80" value="<?= e($edit['department_name']) ?>">
        </label>
        <label>Location
            <input name="location" required maxlength="80" value="<?= e($edit['location']) ?>">
        </label>
        <label>Phone
            <input name="phone" maxlength="20" value="<?= e($edit['phone']) ?>">
        </label>
        <div class="buttons">
            <button>Save</button>
            <?php if ($edit['department_id']): ?><a class="button light" href="departments.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</section>
<section>
    <table>
        <tr><th>Department</th><th>Location</th><th>Phone</th><th class="right">Equipment</th><th></th></tr>
        <?php foreach ($departments as $row): ?>
            <tr>
                <td><b><?= e($row['department_name']) ?></b></td>
                <td><?= e($row['location']) ?></td>
                <td><?= e($row['phone']) ?></td>
                <td class="right"><?= $row['machines'] ?></td>
                <td class="actions">
                    <a href="equipment.php?department=<?= $row['department_id'] ?>">View equipment</a>
                    <a href="departments.php?edit=<?= $row['department_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this department?')">
                        <?= token_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['department_id'] ?>">
                        <button class="link">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
