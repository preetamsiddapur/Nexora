<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'Dashboard';
$active = 'dashboard';
$empId = $_SESSION['employee_id'];

$balances = $pdo->prepare("
    SELECT lt.name, lt.id AS type_id, elb.total_days, elb.used_days
    FROM employee_leave_balance elb
    JOIN leave_types lt ON lt.id = elb.leave_type_id
    WHERE elb.employee_id = ?
    ORDER BY lt.id
");
$balances->execute([$empId]);
$balances = $balances->fetchAll();

$totalLeaves = array_sum(array_column($balances, 'total_days'));
$usedLeaves = array_sum(array_column($balances, 'used_days'));

$year = date('Y');
$pendingStmt = $pdo->prepare("SELECT COUNT(*) c FROM leaves WHERE employee_id=? AND status='Pending'");
$pendingStmt->execute([$empId]);
$pendingCount = $pendingStmt->fetch()['c'];

$approvedStmt = $pdo->prepare("SELECT COUNT(*) c FROM leaves WHERE employee_id=? AND status='Approved' AND YEAR(from_date)=?");
$approvedStmt->execute([$empId, $year]);
$approvedCount = $approvedStmt->fetch()['c'];

$recentStmt = $pdo->prepare("
    SELECT l.*, lt.name AS leave_type_name
    FROM leaves l JOIN leave_types lt ON lt.id = l.leave_type_id
    WHERE l.employee_id = ?
    ORDER BY l.applied_at DESC LIMIT 5
");
$recentStmt->execute([$empId]);
$recent = $recentStmt->fetchAll();

$barColors = ['Casual Leave' => '#7c3aed', 'Sick Leave' => '#16a34a', 'Earned Leave' => '#f59e0b', 'Unpaid Leave' => '#0d9488'];

// LOP stats
$lopStmt = $pdo->prepare("SELECT COALESCE(SUM(lop_days),0) AS total_lop_days, COALESCE(SUM(salary_deduction),0) AS total_deduction FROM leaves WHERE employee_id=? AND is_lop=1");
$lopStmt->execute([$empId]);
$lopData = $lopStmt->fetch();
$lopDays = (int) $lopData['total_lop_days'];
$lopDeduction = (float) $lopData['total_deduction'];

// Check for LOP this month
$lopThisMonth = $pdo->prepare("SELECT COUNT(*) c FROM leaves WHERE employee_id=? AND is_lop=1 AND DATE_FORMAT(from_date, '%Y-%m') = ?");
$lopThisMonth->execute([$empId, date('Y-m')]);
$hasLopThisMonth = (int) $lopThisMonth->fetch()['c'] > 0;

function emp_status_badge($status) {
    $map = ['Approved' => 'green', 'Pending' => 'orange', 'Rejected' => 'red', 'Cancelled' => 'teal'];
    $cls = $map[$status] ?? 'orange';
    return "<span class='badge badge-{$cls}'>" . htmlspecialchars($status) . "</span>";
}

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
    <div>
        <h1 class="page-title">Welcome back, <?php echo h($_SESSION['employee_name']); ?>! &#128075;</h1>
        <div class="breadcrumb">Here's what's happening with your leaves today.</div>
    </div>
    <div class="date-card">
        <div style="font-size:13px; font-weight:700;"><?php echo date('l, j M Y'); ?></div>
        <div style="font-size:12px; color:var(--text-muted);"><?php echo date('g:i A'); ?></div>
    </div>
</div>

<?php if ($hasLopThisMonth): ?>
<div class="lop-warning">
    <span class="lop-icon">&#9888;</span>
    <span>You have leave(s) marked as <strong>Loss of Pay</strong> this month. <a href="lop_details.php" style="color:#92400e; text-decoration:underline; font-weight:700;">View LOP Details</a></span>
</div>
<?php endif; ?>

<div class="stat-grid-6">
    <div class="stat-card">
        <div><div class="label">Total Leaves</div><div class="value"><?php echo (int) $totalLeaves; ?></div><div class="delta muted">Available leaves</div></div>
        <div class="stat-icon" style="background:#ede9fe;">&#128203;</div>
    </div>
    <div class="stat-card">
        <div><div class="label">Used Leaves</div><div class="value"><?php echo (int) $usedLeaves; ?></div><div class="delta muted">This year</div></div>
        <div class="stat-icon" style="background:#e0e7ff;">&#10003;</div>
    </div>
    <div class="stat-card">
        <div><div class="label">Pending Leaves</div><div class="value"><?php echo (int) $pendingCount; ?></div><div class="delta muted">Awaiting approval</div></div>
        <div class="stat-icon" style="background:#fef3c7;">&#8987;</div>
    </div>
    <div class="stat-card">
        <div><div class="label">Approved Leaves</div><div class="value"><?php echo (int) $approvedCount; ?></div><div class="delta muted">This year</div></div>
        <div class="stat-icon" style="background:#dcfce7;">&#128077;</div>
    </div>
    <div class="stat-card">
        <div><div class="label">LOP Days</div><div class="value" style="color:#c2410c;"><?php echo $lopDays; ?></div><div class="delta muted">Loss of Pay</div></div>
        <div class="lop-stat-icon" style="background:#fff7ed;">&#128181;</div>
    </div>
    <div class="stat-card">
        <div><div class="label">LOP Deduction</div><div class="value" style="color:var(--red); font-size:20px;">₹<?php echo number_format($lopDeduction, 0); ?></div><div class="delta muted">Salary impact</div></div>
        <div class="lop-stat-icon" style="background:#fee2e2;">&#128200;</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Leave Balance</h3>
        <?php foreach ($balances as $b):
            $remaining = $b['total_days'] - $b['used_days'];
            $pct = $b['total_days'] > 0 ? round($remaining / $b['total_days'] * 100) : 0;
            $color = $barColors[$b['name']] ?? '#7c3aed'; ?>
        <div class="balance-item">
            <div class="top"><b><?php echo h($b['name']); ?></b><span><?php echo (int) $remaining; ?> / <?php echo (int) $b['total_days']; ?></span></div>
            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%; background:<?php echo $color; ?>;"></div></div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <h3>Latest Leave Applications</h3>
        <table>
            <thead><tr><th>Leave Type</th><th>From</th><th>To</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$recent): ?>
                <tr><td colspan="4" class="empty-state">No leave applications yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?php echo h($r['leave_type_name']); ?></td>
                    <td><?php echo date('d M Y', strtotime($r['from_date'])); ?></td>
                    <td><?php echo date('d M Y', strtotime($r['to_date'])); ?></td>
                    <td><?php echo emp_status_badge($r['status']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="leave_history.php"><button class="view-all-btn">View All Applications</button></a>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
