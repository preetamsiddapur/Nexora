<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Leave Management';
$active = 'leave_management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    // ── Approve / Reject with Auto-LOP ──
    if (in_array($action, ['approve', 'reject'], true) && $id) {
        $stmt = $pdo->prepare('SELECT * FROM leaves WHERE id=?');
        $stmt->execute([$id]);
        $leave = $stmt->fetch();

        if ($leave && $leave['status'] === 'Pending') {
            $newStatus = $action === 'approve' ? 'Approved' : 'Rejected';
            $is_lop = 0;
            $lop_days = 0;
            $salary_deduction = 0.00;

            if ($newStatus === 'Approved') {
                $days = (strtotime($leave['to_date']) - strtotime($leave['from_date'])) / 86400 + 1;

                // Check leave balance
                $balStmt = $pdo->prepare('SELECT * FROM employee_leave_balance WHERE employee_id=? AND leave_type_id=?');
                $balStmt->execute([$leave['employee_id'], $leave['leave_type_id']]);
                $bal = $balStmt->fetch();

                $remaining = $bal ? ($bal['total_days'] - $bal['used_days']) : 0;

                // Get employee salary info for LOP calculation
                $empStmt = $pdo->prepare('SELECT monthly_salary, working_days FROM employees WHERE id=?');
                $empStmt->execute([$leave['employee_id']]);
                $emp = $empStmt->fetch();
                $daily_salary = ($emp && $emp['working_days'] > 0) ? $emp['monthly_salary'] / $emp['working_days'] : 0;

                if ($bal && $bal['total_days'] > 0 && $days > $remaining) {
                    // Auto-LOP: excess days beyond balance
                    $paid_days = max($remaining, 0);
                    $lop_days = $days - $paid_days;
                    $is_lop = 1;
                    $salary_deduction = round($daily_salary * $lop_days, 2);

                    // Use all remaining paid balance
                    if ($paid_days > 0) {
                        $balUpd = $pdo->prepare('UPDATE employee_leave_balance SET used_days = total_days WHERE employee_id=? AND leave_type_id=?');
                        $balUpd->execute([$leave['employee_id'], $leave['leave_type_id']]);
                    }
                } else {
                    // Normal approve — sufficient balance
                    if ($bal) {
                        $balUpd = $pdo->prepare('UPDATE employee_leave_balance SET used_days = used_days + ? WHERE employee_id=? AND leave_type_id=?');
                        $balUpd->execute([$days, $leave['employee_id'], $leave['leave_type_id']]);
                    }
                }
            }

            $upd = $pdo->prepare('UPDATE leaves SET status=?, is_lop=?, lop_days=?, salary_deduction=? WHERE id=?');
            $upd->execute([$newStatus, $is_lop, $lop_days, $salary_deduction, $id]);

            $msg = "Leave request {$newStatus}.";
            if ($is_lop) {
                $msg .= " {$lop_days} day(s) marked as LOP (₹" . number_format($salary_deduction, 2) . " deduction).";
            }
            flash('success', $msg);
        }
        header('Location: leave_management.php');
        exit;
    }

    // ── Manual LOP Toggle ──
    if ($action === 'mark_lop' && $id) {
        $stmt = $pdo->prepare('SELECT l.*, e.monthly_salary, e.working_days FROM leaves l JOIN employees e ON e.id = l.employee_id WHERE l.id=?');
        $stmt->execute([$id]);
        $leave = $stmt->fetch();

        if ($leave && $leave['status'] === 'Pending') {
            $days = (strtotime($leave['to_date']) - strtotime($leave['from_date'])) / 86400 + 1;
            $daily_salary = ($leave['working_days'] > 0) ? $leave['monthly_salary'] / $leave['working_days'] : 0;
            $salary_deduction = round($daily_salary * $days, 2);

            $upd = $pdo->prepare('UPDATE leaves SET status=?, is_lop=1, lop_days=?, salary_deduction=? WHERE id=?');
            $upd->execute(['Approved', $days, $salary_deduction, $id]);

            flash('success', "Leave marked as LOP — {$days} day(s), ₹" . number_format($salary_deduction, 2) . " deduction.");
        }
        header('Location: leave_management.php');
        exit;
    }
}

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT l.*, e.name AS emp_name, e.employee_code, lt.name AS leave_type_name
        FROM leaves l
        JOIN employees e ON e.id = l.employee_id
        JOIN leave_types lt ON lt.id = l.leave_type_id
        WHERE 1=1";
$params = [];
if ($statusFilter !== '') {
    $sql .= " AND l.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= " AND (e.name LIKE ? OR e.employee_code LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= " ORDER BY l.applied_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

function status_badge2($status) {
    $map = ['Approved' => 'green', 'Pending' => 'orange', 'Rejected' => 'red', 'Cancelled' => 'teal'];
    $cls = $map[$status] ?? 'orange';
    return "<span class='badge badge-{$cls}'>" . htmlspecialchars($status) . "</span>";
}

$success_msg = flash('success');

require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">Leave Management</h1>
<div class="breadcrumb">Dashboard / <span class="active">Leave Management</span></div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>

<div class="card">
    <div class="table-toolbar">
        <form method="get" class="search-box" style="width:320px;">
            <span>&#128269;</span><input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search employee..." onchange="this.form.submit()">
        </form>
        <form method="get">
            <input type="hidden" name="q" value="<?php echo h($search); ?>">
            <select name="status" class="select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Approved', 'Rejected', 'Cancelled'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <table id="leaveTable">
        <thead><tr><th>#</th><th>Employee</th><th>Leave Type</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>LOP</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$leaves): ?>
            <tr><td colspan="9" class="empty-state">No leave applications found.</td></tr>
        <?php endif; ?>
        <?php foreach ($leaves as $i => $l):
            $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1;
        ?>
            <tr class="<?php echo $l['is_lop'] ? 'lop-highlight' : ''; ?>">
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($l['emp_name']); ?> <span style="color:var(--text-muted); font-size:12px;">(<?php echo h($l['employee_code']); ?>)</span></td>
                <td><?php echo h($l['leave_type_name']); ?></td>
                <td><?php echo date('d M Y', strtotime($l['from_date'])); ?></td>
                <td><?php echo date('d M Y', strtotime($l['to_date'])); ?></td>
                <td><?php echo h($l['reason']); ?></td>
                <td><?php echo status_badge2($l['status']); ?></td>
                <td>
                    <?php if ($l['is_lop']): ?>
                        <span class="badge-lop"><?php echo (int) $l['lop_days']; ?>d LOP</span>
                        <div style="font-size:11px; color:var(--red); margin-top:3px;">₹<?php echo number_format($l['salary_deduction'], 2); ?></div>
                    <?php else: ?>
                        <span style="color:var(--text-muted); font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($l['status'] === 'Pending'): ?>
                    <div class="row-actions" style="flex-wrap:wrap; gap:4px;">
                        <form method="post" style="display:inline">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                            <button type="submit" class="icon-action approve" title="Approve">&#10003;</button>
                        </form>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                            <button type="submit" class="icon-action reject" title="Reject">&#10005;</button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('Mark entire leave as Loss of Pay?')">
                            <input type="hidden" name="action" value="mark_lop">
                            <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                            <button type="submit" class="btn-lop-toggle" title="Mark as LOP">LOP</button>
                        </form>
                    </div>
                    <?php else: ?>
                        <span style="color:var(--text-muted); font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
