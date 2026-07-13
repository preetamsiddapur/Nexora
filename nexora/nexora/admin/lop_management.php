<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'LOP Management';
$active = 'lop_management';

// ── Handle Edit LOP ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_lop') {
    $id = (int) ($_POST['id'] ?? 0);
    $lop_days = (int) ($_POST['lop_days'] ?? 0);
    $salary_deduction = (float) ($_POST['salary_deduction'] ?? 0);

    if ($id && $lop_days >= 0) {
        $upd = $pdo->prepare('UPDATE leaves SET lop_days=?, salary_deduction=?, is_lop=? WHERE id=?');
        $is_lop = ($lop_days > 0) ? 1 : 0;
        $upd->execute([$lop_days, $salary_deduction, $is_lop, $id]);
        flash('success', 'LOP record updated successfully.');
    }
    header('Location: lop_management.php');
    exit;
}

// ── Filters ──
$search = trim($_GET['q'] ?? '');
$monthFilter = $_GET['month'] ?? '';
$empFilter = (int) ($_GET['emp'] ?? 0);

$sql = "SELECT l.*, e.name AS emp_name, e.employee_code, e.monthly_salary, e.working_days,
               lt.name AS leave_type_name
        FROM leaves l
        JOIN employees e ON e.id = l.employee_id
        JOIN leave_types lt ON lt.id = l.leave_type_id
        WHERE l.is_lop = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (e.name LIKE ? OR e.employee_code LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($monthFilter !== '') {
    $sql .= " AND DATE_FORMAT(l.from_date, '%Y-%m') = ?";
    $params[] = $monthFilter;
}
if ($empFilter > 0) {
    $sql .= " AND l.employee_id = ?";
    $params[] = $empFilter;
}

$sql .= " ORDER BY l.applied_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lopRecords = $stmt->fetchAll();

// Aggregates
$totalLopDays = 0;
$totalDeduction = 0;
foreach ($lopRecords as $r) {
    $totalLopDays += $r['lop_days'];
    $totalDeduction += $r['salary_deduction'];
}

// Get all employees for filter dropdown
$allEmployees = $pdo->query('SELECT id, name, employee_code FROM employees ORDER BY name')->fetchAll();

// Get distinct months that have LOP records
$months = $pdo->query("SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') AS m FROM leaves WHERE is_lop=1 ORDER BY m DESC")->fetchAll();

$success_msg = flash('success');

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 class="page-title">LOP Management</h1>
        <div class="breadcrumb">Dashboard / <span class="active">Loss of Pay</span></div>
    </div>
    <div style="display:flex; gap:8px;">
        <button class="btn-export csv" onclick="exportTableToCSV('lopTable', 'lop_report')">&#128196; Export CSV</button>
        <button class="btn-export pdf" onclick="exportToPDF()">&#128424; Export PDF</button>
    </div>
</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>

<!-- Summary Cards -->
<div class="lop-summary-cards">
    <div class="lop-summary-card">
        <div>
            <div class="label">Total LOP Records</div>
            <div class="value"><?php echo count($lopRecords); ?></div>
            <div class="sub">Across all employees</div>
        </div>
        <div class="lop-stat-icon" style="background:#fff7ed;">&#128203;</div>
    </div>
    <div class="lop-summary-card">
        <div>
            <div class="label">Total LOP Days</div>
            <div class="value"><?php echo (int) $totalLopDays; ?></div>
            <div class="sub">Unpaid leave days</div>
        </div>
        <div class="lop-stat-icon" style="background:#fef3c7;">&#128197;</div>
    </div>
    <div class="lop-summary-card">
        <div>
            <div class="label">Total Salary Deduction</div>
            <div class="value" style="color:var(--red);">₹<?php echo number_format($totalDeduction, 2); ?></div>
            <div class="sub">Cumulative deductions</div>
        </div>
        <div class="lop-stat-icon" style="background:#fee2e2;">&#128181;</div>
    </div>
</div>

<!-- Filters & Table -->
<div class="card">
    <div class="table-toolbar" style="flex-wrap:wrap;">
        <form method="get" class="search-box" style="width:280px;">
            <span>&#128269;</span><input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search employee..." onchange="this.form.submit()">
        </form>
        <form method="get" style="display:flex; gap:8px;">
            <input type="hidden" name="q" value="<?php echo h($search); ?>">
            <select name="month" class="select" onchange="this.form.submit()">
                <option value="">All Months</option>
                <?php foreach ($months as $m): ?>
                    <option value="<?php echo $m['m']; ?>" <?php echo $monthFilter === $m['m'] ? 'selected' : ''; ?>><?php echo date('F Y', strtotime($m['m'] . '-01')); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="emp" class="select" onchange="this.form.submit()">
                <option value="0">All Employees</option>
                <?php foreach ($allEmployees as $ae): ?>
                    <option value="<?php echo $ae['id']; ?>" <?php echo $empFilter == $ae['id'] ? 'selected' : ''; ?>><?php echo h($ae['name']); ?> (<?php echo h($ae['employee_code']); ?>)</option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <table id="lopTable">
        <thead>
            <tr>
                <th>#</th>
                <th>Employee</th>
                <th>Leave Type</th>
                <th>From</th>
                <th>To</th>
                <th>Total Days</th>
                <th>LOP Days</th>
                <th>Daily Rate</th>
                <th>Deduction</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$lopRecords): ?>
            <tr><td colspan="11" class="empty-state">No LOP records found.</td></tr>
        <?php endif; ?>
        <?php foreach ($lopRecords as $i => $r):
            $totalDays = (strtotime($r['to_date']) - strtotime($r['from_date'])) / 86400 + 1;
            $dailyRate = ($r['working_days'] > 0) ? $r['monthly_salary'] / $r['working_days'] : 0;
        ?>
            <tr class="lop-highlight">
                <td><?php echo $i + 1; ?></td>
                <td>
                    <?php echo h($r['emp_name']); ?>
                    <div style="font-size:11px; color:var(--text-muted);"><?php echo h($r['employee_code']); ?></div>
                </td>
                <td><?php echo h($r['leave_type_name']); ?></td>
                <td><?php echo date('d M Y', strtotime($r['from_date'])); ?></td>
                <td><?php echo date('d M Y', strtotime($r['to_date'])); ?></td>
                <td><?php echo (int) $totalDays; ?></td>
                <td><span class="badge-lop"><?php echo (int) $r['lop_days']; ?> days</span></td>
                <td>₹<?php echo number_format($dailyRate, 2); ?></td>
                <td style="color:var(--red); font-weight:700;">₹<?php echo number_format($r['salary_deduction'], 2); ?></td>
                <td><span class="badge badge-green">Approved</span></td>
                <td>
                    <button class="icon-action edit" title="Edit LOP"
                        onclick='openLopEdit(<?php echo json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>&#9998;</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="pagination">
        <span>Showing <?php echo count($lopRecords); ?> LOP record(s)</span>
    </div>
</div>

<!-- Edit LOP Modal -->
<div class="modal-overlay" id="editLopModal">
    <div class="modal-box">
        <h3>Edit LOP Record</h3>
        <form method="post">
            <input type="hidden" name="action" value="edit_lop">
            <input type="hidden" name="id" id="lop_edit_id">
            <div class="form-group">
                <label>Employee</label>
                <input type="text" id="lop_edit_emp" disabled style="background:#f1f0f8;">
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>LOP Days</label>
                    <input type="number" name="lop_days" id="lop_edit_days" min="0" required>
                </div>
                <div class="form-group">
                    <label>Salary Deduction (₹)</label>
                    <input type="number" name="salary_deduction" id="lop_edit_deduction" min="0" step="0.01" required>
                </div>
            </div>
            <div id="lopCalcHint" style="font-size:12px; color:var(--text-muted); margin-bottom:12px;"></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('editLopModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
var currentLopRecord = null;
function openLopEdit(r) {
    currentLopRecord = r;
    document.getElementById('lop_edit_id').value = r.id;
    document.getElementById('lop_edit_emp').value = r.emp_name + ' (' + r.employee_code + ')';
    document.getElementById('lop_edit_days').value = r.lop_days;
    document.getElementById('lop_edit_deduction').value = r.salary_deduction;
    updateLopCalcHint();
    openModal('editLopModal');
}

document.getElementById('lop_edit_days').addEventListener('input', function() {
    if (currentLopRecord) {
        var dailyRate = currentLopRecord.working_days > 0 ? currentLopRecord.monthly_salary / currentLopRecord.working_days : 0;
        var days = parseInt(this.value) || 0;
        var deduction = (dailyRate * days).toFixed(2);
        document.getElementById('lop_edit_deduction').value = deduction;
        updateLopCalcHint();
    }
});

function updateLopCalcHint() {
    if (!currentLopRecord) return;
    var dailyRate = currentLopRecord.working_days > 0 ? currentLopRecord.monthly_salary / currentLopRecord.working_days : 0;
    document.getElementById('lopCalcHint').innerHTML =
        'Daily salary: ₹' + dailyRate.toFixed(2) +
        ' (₹' + Number(currentLopRecord.monthly_salary).toLocaleString() +
        ' ÷ ' + currentLopRecord.working_days + ' days)';
}
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
