<?php
require 'includes/functions.php';

if (!is_admin()) {
    go('login.php');
}

// Dashboard summary: all the numbers come from one query.
$count = query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Working'), 0) AS working,
            COALESCE(SUM(status = 'Faulty'), 0) AS faulty,
            COALESCE(SUM(status = 'Under Repair'), 0) AS repair,
            COALESCE(SUM(days_left <= 30), 0) AS due
     FROM v_equipment
     WHERE status <> 'Retired'"
)->fetch();

$faults = query(
    "SELECT * FROM v_faults
     WHERE status <> 'Fixed'
     ORDER BY FIELD(priority, 'High', 'Medium', 'Low'), reported_at"
)->fetchAll();

$due = query(
    "SELECT * FROM v_equipment
     WHERE status <> 'Retired' AND days_left <= 30
     ORDER BY days_left"
)->fetchAll();

// The filter buttons of the equipment board: name, number and SQL condition.
$filters = [
    'all'     => ['All', $count['total'], '1 = 1'],
    'working' => ['Working', $count['working'], "status = 'Working'"],
    'faulty'  => ['Faulty', $count['faulty'], "status = 'Faulty'"],
    'repair'  => ['Under repair', $count['repair'], "status = 'Under Repair'"],
    'service' => ['Service due', $count['due'], 'days_left <= 30'],
];

$show = $_GET['show'] ?? 'all';
if (!isset($filters[$show])) {
    $show = 'all';
}

// The chosen machines, grouped by department.
$board = query(
    "SELECT department_name, v_equipment.*
     FROM v_equipment
     WHERE status <> 'Retired' AND {$filters[$show][2]}
     ORDER BY department_name, asset_tag"
)->fetchAll(PDO::FETCH_GROUP);

$cost = query(
    "SELECT work_type, COUNT(*) AS jobs, SUM(cost) AS cost
     FROM maintenance
     WHERE work_date >= CURDATE() - INTERVAL 12 MONTH
     GROUP BY work_type"
)->fetchAll();

$title = 'Dashboard';
require 'includes/header.php';
?>
<div class="numbers">
    <a href="equipment.php"><b><?= $count['total'] ?></b><span>machines in use</span></a>
    <a href="equipment.php?status=Working" class="green"><b><?= $count['working'] ?></b><span>working</span></a>
    <a href="faults.php" class="red"><b><?= $count['faulty'] + $count['repair'] ?></b><span>faulty or under repair</span></a>
    <a href="service_due.php?days=30" class="orange"><b><?= $count['due'] ?></b><span>service late or due in 30 days</span></a>
</div>

<section id="board">
    <div class="board-top">
        <h2>Equipment board</h2>
        <div class="tabs">
            <?php foreach ($filters as $key => [$name, $number]): ?>
                <a href="index.php?show=<?= $key ?>#board" class="<?= $key === $show ? 'active' : '' ?>"><?= $name ?> (<?= $number ?>)</a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="board">
        <?php foreach ($board as $department => $machines): ?>
            <h3><?= e($department) ?></h3>
            <div class="machines">
                <?php foreach ($machines as $row): ?>
                    <?php
                    // Red: not usable. Orange: needs attention. Green: everything is fine.
                    if ($row['status'] !== 'Working') {
                        $colour = $row['status'] === 'Faulty' ? 'red' : 'orange';
                        $label  = $row['status'];
                    } elseif ($row['days_left'] <= 30) {
                        $colour = 'orange';
                        $label  = $row['days_left'] < 0 ? 'Service late' : 'Service soon';
                    } else {
                        $colour = 'green';
                        $label  = 'Working';
                    }
                    ?>
                    <a href="equipment_view.php?id=<?= $row['equipment_id'] ?>" class="machine-card <?= $colour ?>">
                        <b><?= e($row['asset_tag']) ?></b>
                        <span><?= e($row['equipment_name']) ?></span>
                        <small><?= $label ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (!$board && $show === 'all'): ?>
        <p>No equipment yet. <a href="equipment_form.php">Add the first machine</a>.</p>
    <?php elseif (!$board): ?>
        <p>No machine here right now. <a href="index.php#board">Show all machines</a>.</p>
    <?php endif; ?>
</section>

<section>
    <h2>Faults to fix</h2>
    <table>
        <tr><th>Equipment</th><th>Department</th><th>Problem</th><th>Priority</th><th>Progress</th></tr>
        <?php foreach ($faults as $row): ?>
            <tr>
                <td><?= asset_tag($row['asset_tag']) ?> <?= e($row['equipment_name']) ?></td>
                <td><?= e($row['department_name']) ?></td>
                <td><?= e($row['problem']) ?></td>
                <td><?= tag($row['priority']) ?></td>
                <td><?= repair_steps($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$faults): ?><tr><td colspan="5">All reported faults are fixed.</td></tr><?php endif; ?>
    </table>
</section>

<div class="two">
    <section>
        <h2>Service due soon</h2>
        <table>
            <tr><th>Equipment</th><th>Next service</th><th>Time</th></tr>
            <?php foreach ($due as $row): ?>
                <tr>
                    <td><?= asset_tag($row['asset_tag']) ?> <?= e($row['equipment_name']) ?></td>
                    <td class="nowrap"><?= show_date($row['next_service']) ?></td>
                    <td><?= due_tag($row['days_left']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$due): ?><tr><td colspan="3">No service is due in the next 30 days.</td></tr><?php endif; ?>
        </table>
    </section>
    <section>
        <h2>Cost in the last 12 months</h2>
        <table>
            <tr><th>Type</th><th class="right">Jobs</th><th class="right">Cost</th></tr>
            <?php foreach ($cost as $row): ?>
                <tr>
                    <td><?= e($row['work_type']) ?></td>
                    <td class="right"><?= $row['jobs'] ?></td>
                    <td class="right"><?= money($row['cost']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$cost): ?><tr><td colspan="3">No maintenance record yet.</td></tr><?php endif; ?>
        </table>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
