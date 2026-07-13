<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'Leave History';
$active = 'leave_history';
$empId = $_SESSION['employee_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $id = (int) $_POST['id'];
    $stmt = $pdo->prepare("SELECT * FROM leaves WHERE id=? AND employee_id=?");
    $stmt->execute([$id, $empId]);
    $leave = $stmt->fetch();
    if ($leave && $leave['status'] === 'Pending') {
        $upd = $pdo->prepare("UPDATE leaves SET status='Cancelled' WHERE id=?");
        $upd->execute([$id]);
        flash('success', 'Leave application cancelled.');
    }
    header('Location: leave_history.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT l.*, lt.name AS leave_type_name FROM leaves l JOIN leave_types lt ON lt.id = l.leave_type_id WHERE l.employee_id = ?";
$params = [$empId];
if ($statusFilter !== '') {
    $sql .= " AND l.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY l.applied_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

function hist_badge($status) {
    $map = ['Approved' => 'green', 'Pending' => 'orange', 'Rejected' => 'red', 'Cancelled' => 'teal'];
    $cls = $map[$status] ?? 'orange';
    return "<span class='badge badge-{$cls}'>" . htmlspecialchars($status) . "</span>";
}

$success_msg = flash('success');
require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start;">
    <div>
        <h1 class="page-title">Leave History</h1>
        <div class="breadcrumb">Dashboard / <span class="active">Leave History</span></div>
    </div>
    <a href="apply_leave.php"><button class="btn-add">+ Apply Leave</button></a>
</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>

<div class="card">
    <div class="table-toolbar">
        <div></div>
        <form method="get">
            <select name="status" class="select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <?php foreach (['Pending', 'Approved', 'Rejected', 'Cancelled'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <table>
        <thead><tr><th>#</th><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th><th>LOP</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$leaves): ?>
            <tr><td colspan="9" class="empty-state">No leave applications found.</td></tr>
        <?php endif; ?>
        <?php foreach ($leaves as $i => $l):
            $days = (strtotime($l['to_date']) - strtotime($l['from_date'])) / 86400 + 1; ?>
            <tr class="<?php echo $l['is_lop'] ? 'lop-highlight' : ''; ?>">
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($l['leave_type_name']); ?></td>
                <td><?php echo date('d M Y', strtotime($l['from_date'])); ?></td>
                <td><?php echo date('d M Y', strtotime($l['to_date'])); ?></td>
                <td><?php echo (int) $days; ?></td>
                <td><?php echo h($l['reason']); ?></td>
                <td><?php echo hist_badge($l['status']); ?></td>
                <td>
                    <?php if ($l['is_lop']): ?>
                        <span class="badge-lop"><?php echo (int) $l['lop_days']; ?>d LOP</span>
                        <div style="font-size:11px; color:var(--red); margin-top:2px;">₹<?php echo number_format($l['salary_deduction'], 2); ?></div>
                    <?php else: ?>
                        <span style="color:var(--text-muted); font-size:12px;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($l['status'] === 'Pending'): ?>
                    <form method="post" onsubmit="return confirmDelete('Cancel this leave application?')">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                        <button type="submit" class="icon-action reject" title="Cancel">&#10005;</button>
                    </form>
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
