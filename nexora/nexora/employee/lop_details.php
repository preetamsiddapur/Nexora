<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'LOP Details';
$active = 'lop_details';
$empId = $_SESSION['employee_id'];

// Get employee salary info
$empStmt = $pdo->prepare('SELECT monthly_salary, working_days FROM employees WHERE id=?');
$empStmt->execute([$empId]);
$emp = $empStmt->fetch();
$dailySalary = ($emp && $emp['working_days'] > 0) ? $emp['monthly_salary'] / $emp['working_days'] : 0;

// LOP summary
$lopSummary = $pdo->prepare("SELECT COALESCE(SUM(lop_days),0) AS total_lop_days, COALESCE(SUM(salary_deduction),0) AS total_deduction, COUNT(*) AS lop_count FROM leaves WHERE employee_id=? AND is_lop=1");
$lopSummary->execute([$empId]);
$summary = $lopSummary->fetch();

// Remaining leave balance
$balStmt = $pdo->prepare("SELECT SUM(total_days - used_days) AS remaining FROM employee_leave_balance WHERE employee_id=?");
$balStmt->execute([$empId]);
$remainingBalance = (int) ($balStmt->fetch()['remaining'] ?? 0);

// LOP records
$lopStmt = $pdo->prepare("
    SELECT l.*, lt.name AS leave_type_name
    FROM leaves l
    JOIN leave_types lt ON lt.id = l.leave_type_id
    WHERE l.employee_id = ? AND l.is_lop = 1
    ORDER BY l.from_date DESC
");
$lopStmt->execute([$empId]);
$lopRecords = $lopStmt->fetch() ? [] : []; // reset
$lopStmt->execute([$empId]);
$lopRecords = $lopStmt->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">LOP Details</h1>
<div class="breadcrumb">Dashboard / <span class="active">Loss of Pay</span></div>

<?php if ((int)$summary['lop_count'] > 0): ?>
<div class="lop-warning">
    <span class="lop-icon">&#9888;</span>
    <span>You have <strong><?php echo (int)$summary['total_lop_days']; ?> LOP day(s)</strong> with a total salary deduction of <strong>₹<?php echo number_format($summary['total_deduction'], 2); ?></strong>.</span>
</div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="lop-summary-cards">
    <div class="lop-summary-card">
        <div>
            <div class="label">Total LOP Days</div>
            <div class="value" style="color:#c2410c;"><?php echo (int) $summary['total_lop_days']; ?></div>
            <div class="sub">Unpaid leave days</div>
        </div>
        <div class="lop-stat-icon" style="background:#fff7ed;">&#128197;</div>
    </div>
    <div class="lop-summary-card">
        <div>
            <div class="label">Salary Deduction</div>
            <div class="value" style="color:var(--red);">₹<?php echo number_format($summary['total_deduction'], 2); ?></div>
            <div class="sub">Daily rate: ₹<?php echo number_format($dailySalary, 2); ?></div>
        </div>
        <div class="lop-stat-icon" style="background:#fee2e2;">&#128181;</div>
    </div>
    <div class="lop-summary-card">
        <div>
            <div class="label">Remaining Balance</div>
            <div class="value" style="color:var(--green);"><?php echo $remainingBalance; ?> days</div>
            <div class="sub">Across all leave types</div>
        </div>
        <div class="lop-stat-icon" style="background:#dcfce7;">&#128203;</div>
    </div>
</div>

<!-- LOP History Table -->
<div class="card">
    <h3>LOP Leave History</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Leave Type</th>
                <th>From</th>
                <th>To</th>
                <th>Total Days</th>
                <th>LOP Days</th>
                <th>Deduction</th>
                <th>Applied</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$lopRecords): ?>
            <tr><td colspan="8" class="empty-state">No LOP records found. &#127881; You're all clear!</td></tr>
        <?php endif; ?>
        <?php foreach ($lopRecords as $i => $r):
            $totalDays = (strtotime($r['to_date']) - strtotime($r['from_date'])) / 86400 + 1;
        ?>
            <tr class="lop-highlight">
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($r['leave_type_name']); ?></td>
                <td><?php echo date('d M Y', strtotime($r['from_date'])); ?></td>
                <td><?php echo date('d M Y', strtotime($r['to_date'])); ?></td>
                <td><?php echo (int) $totalDays; ?></td>
                <td><span class="badge-lop"><?php echo (int) $r['lop_days']; ?> days</span></td>
                <td style="color:var(--red); font-weight:700;">₹<?php echo number_format($r['salary_deduction'], 2); ?></td>
                <td><?php echo date('d M Y', strtotime($r['applied_at'])); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
