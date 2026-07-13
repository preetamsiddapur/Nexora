<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'Apply Leave';
$active = 'apply_leave';
$empId = $_SESSION['employee_id'];
$error = null;

$leaveTypes = $pdo->query('SELECT * FROM leave_types ORDER BY name')->fetchAll();

$balStmt = $pdo->prepare("SELECT leave_type_id, total_days, used_days FROM employee_leave_balance WHERE employee_id=?");
$balStmt->execute([$empId]);
$balanceMap = [];
foreach ($balStmt->fetchAll() as $b) { $balanceMap[$b['leave_type_id']] = $b; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_type_id = (int) ($_POST['leave_type_id'] ?? 0);
    $from_date = $_POST['from_date'] ?? '';
    $to_date = $_POST['to_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (!$leave_type_id || !$from_date || !$to_date || $reason === '') {
        $error = 'Please fill in all fields.';
    } elseif (strtotime($to_date) < strtotime($from_date)) {
        $error = 'End date cannot be before the start date.';
    } else {
        $days = (strtotime($to_date) - strtotime($from_date)) / 86400 + 1;
        $bal = $balanceMap[$leave_type_id] ?? null;
        $remaining = $bal ? ($bal['total_days'] - $bal['used_days']) : null;

        // Warn about LOP but still allow submission
        $stmt = $pdo->prepare('INSERT INTO leaves (employee_id, leave_type_id, from_date, to_date, reason, status) VALUES (?,?,?,?,?,\'Pending\')');
        $stmt->execute([$empId, $leave_type_id, $from_date, $to_date, $reason]);

        if ($bal !== null && $remaining !== null && $bal['total_days'] > 0 && $days > $remaining) {
            $lopDays = $days - max($remaining, 0);
            flash('success', "Leave application submitted. Note: {$lopDays} day(s) may be marked as Loss of Pay upon approval.");
        } else {
            flash('success', 'Leave application submitted successfully. Awaiting approval.');
        }
        header('Location: apply_leave.php');
        exit;
    }
}

$success_msg = flash('success');
require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">Apply Leave</h1>
<div class="breadcrumb">Dashboard / <span class="active">Apply Leave</span></div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h3>New Leave Application</h3>
        <form method="post">
            <div class="form-group">
                <label>Leave Type</label>
                <select name="leave_type_id" required onchange="updateLopPreview()">
                    <option value="">Select leave type</option>
                    <?php foreach ($leaveTypes as $lt):
                        $bal = $balanceMap[$lt['id']] ?? null;
                        $remaining = $bal ? $bal['total_days'] - $bal['used_days'] : $lt['default_days'];
                        $total = $bal ? $bal['total_days'] : $lt['default_days']; ?>
                        <option value="<?php echo $lt['id']; ?>"
                            data-remaining="<?php echo (int) $remaining; ?>"
                            data-total="<?php echo (int) $total; ?>">
                            <?php echo h($lt['name']); ?> (<?php echo (int) $remaining; ?> day<?php echo $remaining == 1 ? '' : 's'; ?> left)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>From Date</label><input type="date" name="from_date" required onchange="updateLopPreview()"></div>
                <div class="form-group"><label>To Date</label><input type="date" name="to_date" required onchange="updateLopPreview()"></div>
            </div>
            <div class="lop-warning" id="lopPreview" style="display:none;"></div>
            <div class="form-group"><label>Reason</label><textarea name="reason" rows="4" placeholder="Briefly describe the reason for leave" required></textarea></div>
            <button type="submit" class="btn-primary" style="width:auto; padding:12px 26px;">Submit Application</button>
        </form>
    </div>
    <div class="card">
        <h3>Your Leave Balance</h3>
        <?php foreach ($leaveTypes as $lt):
            $bal = $balanceMap[$lt['id']] ?? null;
            if (!$bal) continue;
            $remaining = $bal['total_days'] - $bal['used_days'];
            $pct = $bal['total_days'] > 0 ? round($remaining / $bal['total_days'] * 100) : 0; ?>
        <div class="balance-item">
            <div class="top"><b><?php echo h($lt['name']); ?></b><span><?php echo (int) $remaining; ?> / <?php echo (int) $bal['total_days']; ?></span></div>
            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $pct; ?>%; background:#7c3aed;"></div></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
