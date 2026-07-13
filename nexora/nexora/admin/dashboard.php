<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Dashboard';
$active = 'dashboard';

// ── Handle Reset All Leaves POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_all_leaves') {
    $pdo->exec("UPDATE employee_leave_balance SET used_days = 0");
    $pdo->exec("DELETE FROM leaves");
    flash('success', 'All employee leaves have been reset successfully.');
    header('Location: dashboard.php');
    exit;
}

$totalEmployees = $pdo->query("SELECT COUNT(*) c FROM employees")->fetch()['c'];
$totalDepartments = $pdo->query("SELECT COUNT(*) c FROM departments")->fetch()['c'];
$totalLeaveTypes = $pdo->query("SELECT COUNT(*) c FROM leave_types")->fetch()['c'];
$totalLeaves = $pdo->query("SELECT COUNT(*) c FROM leaves")->fetch()['c'];

// LOP aggregates
$lopStats = $pdo->query("SELECT COALESCE(SUM(lop_days),0) AS total_lop_days, COALESCE(SUM(salary_deduction),0) AS total_deduction FROM leaves WHERE is_lop=1")->fetch();
$totalLopDays = (int) $lopStats['total_lop_days'];
$totalDeduction = (float) $lopStats['total_deduction'];

$statusCounts = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Cancelled' => 0];
foreach ($pdo->query("SELECT status, COUNT(*) c FROM leaves GROUP BY status") as $row) {
    $statusCounts[$row['status']] = (int) $row['c'];
}
$totalForChart = max(array_sum($statusCounts), 1);

$colors = ['Approved' => '#7c3aed', 'Pending' => '#f59e0b', 'Rejected' => '#ef4444', 'Cancelled' => '#0d9488'];

// Build conic-gradient stops
$gradientParts = [];
$cursor = 0;
foreach ($statusCounts as $label => $count) {
    $pct = $count / $totalForChart * 100;
    $start = $cursor;
    $end = $cursor + $pct;
    $gradientParts[] = "{$colors[$label]} {$start}% {$end}%";
    $cursor = $end;
}
$gradientCss = implode(', ', $gradientParts);

$recent = $pdo->query("
    SELECT l.*, e.name AS emp_name, e.gender AS emp_gender, lt.name AS leave_type_name
    FROM leaves l
    JOIN employees e ON e.id = l.employee_id
    JOIN leave_types lt ON lt.id = l.leave_type_id
    ORDER BY l.applied_at DESC
    LIMIT 5
")->fetchAll();

function status_badge($status) {
    $map = ['Approved' => 'green', 'Pending' => 'orange', 'Rejected' => 'red', 'Cancelled' => 'teal'];
    $cls = $map[$status] ?? 'orange';
    return "<span class='badge badge-{$cls}'>" . htmlspecialchars($status) . "</span>";
}

$success_msg = flash('success');

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:4px;">
    <div>
        <h1 class="page-title" style="margin-bottom:2px;">Dashboard</h1>
        <div class="breadcrumb" style="margin-bottom:0;">Overview</div>
    </div>
    <button type="button" class="btn-reset-leaves" id="btnResetLeaves" onclick="document.getElementById('resetModal').classList.add('show')">
        &#8635; Reset All Leaves
    </button>
</div>

<?php if ($success_msg): ?>
<div class="alert alert-success" id="resetSuccessAlert"><?php echo h($success_msg); ?></div>
<?php endif; ?>

<div class="stat-grid-6">
    <div class="stat-card">
        <div>
            <div class="label">Total Employees</div>
            <div class="value"><?php echo (int) $totalEmployees; ?></div>
            <div class="delta">&#8593; Active workforce</div>
        </div>
        <div class="stat-icon" style="background:#e0e7ff;">&#128101;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="label">Departments</div>
            <div class="value"><?php echo (int) $totalDepartments; ?></div>
            <div class="delta muted">Across the company</div>
        </div>
        <div class="stat-icon" style="background:#ede9fe;">&#127970;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="label">Leave Types</div>
            <div class="value"><?php echo (int) $totalLeaveTypes; ?></div>
            <div class="delta muted">No change</div>
        </div>
        <div class="stat-icon" style="background:#dcfce7;">&#127991;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="label">Total Leaves</div>
            <div class="value"><?php echo (int) $totalLeaves; ?></div>
            <div class="delta">&#8593; All applications</div>
        </div>
        <div class="stat-icon" style="background:#fee2e2;">&#128203;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="label">LOP Days</div>
            <div class="value" style="color:#c2410c;"><?php echo $totalLopDays; ?></div>
            <div class="delta muted">Loss of Pay</div>
        </div>
        <div class="lop-stat-icon" style="background:#fff7ed;">&#128181;</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="label">LOP Deductions</div>
            <div class="value" style="color:var(--red); font-size:20px;">₹<?php echo number_format($totalDeduction, 0); ?></div>
            <div class="delta muted">Salary impact</div>
        </div>
        <div class="lop-stat-icon" style="background:#fee2e2;">&#128200;</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Leave Overview</h3>
        <div class="donut-wrap">
            <div class="donut" style="background: conic-gradient(<?php echo $gradientCss; ?>);">
                <div class="donut-center">
                    <b><?php echo (int) $totalLeaves; ?></b>
                    <span>Total Leaves</span>
                </div>
            </div>
            <ul class="legend">
                <?php foreach ($statusCounts as $label => $count):
                    $pct = round($count / $totalForChart * 100, 1); ?>
                <li><span class="sw" style="background:<?php echo $colors[$label]; ?>"></span> <?php echo h($label); ?> &nbsp; <?php echo (int) $count; ?> (<?php echo $pct; ?>%)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="card">
        <h3>Recent Leave Applications</h3>
        <table>
            <thead><tr><th>Employee</th><th>Leave Type</th><th>From</th><th>To</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$recent): ?>
                <tr><td colspan="5" class="empty-state">No leave applications yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td>
                        <div class="employee-name-cell">
                            <img class="employee-avatar-inline" src="../assets/images/avatar-<?php echo $r['emp_gender'] === 'Female' ? 'female' : 'male'; ?>.png" alt="Employee avatar">
                            <span><strong><?php echo h($r['emp_name']); ?></strong></span>
                        </div>
                    </td>
                    <td><?php echo h($r['leave_type_name']); ?></td>
                    <td><?php echo date('d M Y', strtotime($r['from_date'])); ?></td>
                    <td><?php echo date('d M Y', strtotime($r['to_date'])); ?></td>
                    <td><?php echo status_badge($r['status']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="leave_management.php"><button class="view-all-btn">View All</button></a>
    </div>
</div>

<!-- ── Reset All Leaves Confirmation Modal ── -->
<div class="modal-overlay" id="resetModal">
    <div class="modal-box" style="text-align:center;">
        <div class="reset-modal-icon">&#9888;</div>
        <h3 style="margin:0 0 8px; font-size:20px;">Reset All Employee Leaves?</h3>
        <p style="color:var(--text-muted); font-size:14px; margin:0 0 24px; line-height:1.6;">
            This will set <strong>all employees' used leave days back to 0</strong> and
            <strong>delete every leave application</strong> (Pending, Approved, Rejected, Cancelled).<br>
            This action <strong>cannot be undone</strong>.
        </p>
        <div class="modal-actions">
            <button type="button" class="btn-secondary" onclick="document.getElementById('resetModal').classList.remove('show')">Cancel</button>
            <form method="post" style="flex:1;">
                <input type="hidden" name="action" value="reset_all_leaves">
                <button type="submit" class="btn-danger-confirm">Yes, Reset All</button>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-dismiss the success alert after 4 seconds
(function() {
    var alert = document.getElementById('resetSuccessAlert');
    if (alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function() { alert.remove(); }, 400);
        }, 4000);
    }
})();
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
