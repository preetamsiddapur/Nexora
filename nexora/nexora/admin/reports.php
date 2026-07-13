<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Reports';
$active = 'reports';

$byDept = $pdo->query("
    SELECT d.name, COUNT(e.id) AS total
    FROM departments d
    LEFT JOIN employees e ON e.department_id = d.id
    GROUP BY d.id, d.name
    ORDER BY d.name
")->fetchAll();

$byType = $pdo->query("
    SELECT lt.name, COUNT(l.id) AS total
    FROM leave_types lt
    LEFT JOIN leaves l ON l.leave_type_id = lt.id
    GROUP BY lt.id, lt.name
    ORDER BY lt.name
")->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">Reports</h1>
<div class="breadcrumb">Dashboard / <span class="active">Reports</span></div>

<div class="grid-2">
    <div class="card">
        <h3>Employees by Department</h3>
        <table>
            <thead><tr><th>Department</th><th>Employees</th></tr></thead>
            <tbody>
            <?php foreach ($byDept as $row): ?>
                <tr><td><?php echo h($row['name']); ?></td><td><?php echo (int) $row['total']; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Leave Applications by Type</h3>
        <table>
            <thead><tr><th>Leave Type</th><th>Applications</th></tr></thead>
            <tbody>
            <?php foreach ($byType as $row): ?>
                <tr><td><?php echo h($row['name']); ?></td><td><?php echo (int) $row['total']; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
