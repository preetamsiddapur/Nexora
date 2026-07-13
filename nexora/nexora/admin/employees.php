<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Manage Employees';
$active = 'employees';
$error = null;

$departments = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();

// ---- Handle form submissions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $employee_code = trim($_POST['employee_code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department_id = (int) ($_POST['department_id'] ?? 0) ?: null;
        $designation = trim($_POST['designation'] ?? 'Employee');
        $status = $_POST['status'] ?? 'Active';
        $password = $_POST['password'] ?? '';
        $monthly_salary = (float) ($_POST['monthly_salary'] ?? 26400);
        $working_days = (int) ($_POST['working_days'] ?? 22);
        $gender = $_POST['gender'] ?? 'Male';

        if ($employee_code === '' || $name === '' || $email === '') {
            $error = 'Employee ID, name and email are required.';
        } else {
            try {
                if ($action === 'add') {
                    if ($password === '') { $password = 'employee123'; }
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare('INSERT INTO employees (employee_code, name, email, password, department_id, designation, status, monthly_salary, working_days, gender) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([$employee_code, $name, $email, $hash, $department_id, $designation, $status, $monthly_salary, $working_days, $gender]);
                    $newId = $pdo->lastInsertId();
                    // seed leave balances for the 3 standard leave types
                    $lts = $pdo->query("SELECT id, default_days FROM leave_types WHERE name IN ('Casual Leave','Sick Leave','Earned Leave')")->fetchAll();
                    $ins = $pdo->prepare('INSERT INTO employee_leave_balance (employee_id, leave_type_id, total_days, used_days) VALUES (?,?,?,0)');
                    foreach ($lts as $lt) { $ins->execute([$newId, $lt['id'], $lt['default_days']]); }
                    flash('success', 'Employee added successfully.');
                } else {
                    $id = (int) $_POST['id'];
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare('UPDATE employees SET employee_code=?, name=?, email=?, password=?, department_id=?, designation=?, status=?, monthly_salary=?, working_days=?, gender=? WHERE id=?');
                        $stmt->execute([$employee_code, $name, $email, $hash, $department_id, $designation, $status, $monthly_salary, $working_days, $gender, $id]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE employees SET employee_code=?, name=?, email=?, department_id=?, designation=?, status=?, monthly_salary=?, working_days=?, gender=? WHERE id=?');
                        $stmt->execute([$employee_code, $name, $email, $department_id, $designation, $status, $monthly_salary, $working_days, $gender, $id]);
                    }
                    flash('success', 'Employee updated successfully.');
                }
                header('Location: employees.php');
                exit;
            } catch (PDOException $e) {
                $error = 'That Employee ID or email is already in use.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('DELETE FROM employees WHERE id=?');
        $stmt->execute([$id]);
        flash('success', 'Employee deleted.');
        header('Location: employees.php');
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
$dept_filter = (int) ($_GET['dept'] ?? 0);

$sql = "SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id = e.department_id WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (e.name LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like]);
}
if ($dept_filter > 0) {
    $sql .= " AND e.department_id = ?";
    $params[] = $dept_filter;
}
$sql .= " ORDER BY e.id";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

$success_msg = flash('success');
$error_msg = flash('error') ?? $error;

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start;">
    <div>
        <h1 class="page-title">Manage Employees</h1>
        <div class="breadcrumb">Dashboard / <span class="active">Employees</span></div>
    </div>
    <button class="btn-add" onclick="openModal('addModal')">+ Add Employee</button>
</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error_msg): ?><div class="alert alert-error"><?php echo h($error_msg); ?></div><?php endif; ?>

<div class="card">
    <div class="table-toolbar">
        <form method="get" class="search-box" style="width:320px;">
            <span>&#128269;</span><input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search employee..." onchange="this.form.submit()">
        </form>
        <form method="get">
            <input type="hidden" name="q" value="<?php echo h($search); ?>">
            <select name="dept" class="select" onchange="this.form.submit()">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo $dept_filter == $d['id'] ? 'selected' : ''; ?>><?php echo h($d['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <table id="empTable">
        <thead>
            <tr><th>#</th><th>Employee ID</th><th>Full Name</th><th>Gender</th><th>Department</th><th>Email</th><th>Salary</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php if (!$employees): ?>
            <tr><td colspan="9" class="empty-state">No employees found.</td></tr>
        <?php endif; ?>
        <?php foreach ($employees as $i => $e): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($e['employee_code']); ?></td>
                <td>
                    <div class="employee-name-cell">
                        <img class="employee-avatar-inline" src="../assets/images/avatar-<?php echo $e['gender'] === 'Female' ? 'female' : 'male'; ?>.png" alt="<?php echo h($e['gender']); ?> avatar">
                        <span><strong><?php echo h($e['name']); ?></strong><small><?php echo h($e['designation']); ?></small></span>
                    </div>
                </td>
                <td><?php echo h($e['gender']); ?></td>
                <td><?php echo h($e['dept_name'] ?? '—'); ?></td>
                <td><?php echo h($e['email']); ?></td>
                <td>₹<?php echo number_format($e['monthly_salary'], 0); ?></td>
                <td><span class="badge <?php echo $e['status'] === 'Active' ? 'badge-green' : 'badge-red'; ?>"><?php echo h($e['status']); ?></span></td>
                <td>
                    <div class="row-actions">
                        <button class="icon-action edit" title="Edit"
                            onclick='openEdit(<?php echo json_encode($e, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>&#9998;</button>
                        <form method="post" style="display:inline" onsubmit="return confirmDelete('Delete this employee? This will also remove their leave history.')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int) $e['id']; ?>">
                            <button type="submit" class="icon-action delete" title="Delete">&#128465;</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="pagination">
        <span>Showing <?php echo count($employees); ?> of <?php echo count($employees); ?> entries</span>
    </div>
</div>

<!-- Add modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <h3>Add Employee</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Employee ID</label><input type="text" name="employee_code" placeholder="e.g. NEX106" required></div>
            <div class="form-group"><label>Full Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Department</label>
                <select name="department_id">
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo h($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Designation</label><input type="text" name="designation" placeholder="e.g. Software Engineer"></div>
            <div class="form-grid">
                <div class="form-group"><label>Gender</label>
                    <select name="gender"><option value="Male">Male</option><option value="Female">Female</option></select>
                </div>
                <div class="form-group"><label>Status</label>
                    <select name="status"><option value="Active">Active</option><option value="Inactive">Inactive</option></select>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>Monthly Salary (₹)</label><input type="number" name="monthly_salary" value="26400" min="0" step="100"></div>
                <div class="form-group"><label>Working Days/Month</label><input type="number" name="working_days" value="22" min="1" max="31"></div>
            </div>
            <div class="form-group"><label>Password (leave blank for default: employee123)</label><input type="text" name="password" placeholder="employee123"></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add Employee</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Employee</h3>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Employee ID</label><input type="text" name="employee_code" id="edit_employee_code" required></div>
            <div class="form-group"><label>Full Name</label><input type="text" name="name" id="edit_name" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" id="edit_email" required></div>
            <div class="form-group"><label>Department</label>
                <select name="department_id" id="edit_department_id">
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo h($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Designation</label><input type="text" name="designation" id="edit_designation"></div>
            <div class="form-grid">
                <div class="form-group"><label>Gender</label>
                    <select name="gender" id="edit_gender"><option value="Male">Male</option><option value="Female">Female</option></select>
                </div>
                <div class="form-group"><label>Status</label>
                    <select name="status" id="edit_status"><option value="Active">Active</option><option value="Inactive">Inactive</option></select>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>Monthly Salary (₹)</label><input type="number" name="monthly_salary" id="edit_monthly_salary" min="0" step="100"></div>
                <div class="form-group"><label>Working Days/Month</label><input type="number" name="working_days" id="edit_working_days" min="1" max="31"></div>
            </div>
            <div class="form-group"><label>Reset Password (leave blank to keep current)</label><input type="text" name="password" placeholder="Leave blank to keep current password"></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(e) {
    document.getElementById('edit_id').value = e.id;
    document.getElementById('edit_employee_code').value = e.employee_code;
    document.getElementById('edit_name').value = e.name;
    document.getElementById('edit_email').value = e.email;
    document.getElementById('edit_department_id').value = e.department_id;
    document.getElementById('edit_designation').value = e.designation;
    document.getElementById('edit_gender').value = e.gender;
    document.getElementById('edit_monthly_salary').value = e.monthly_salary;
    document.getElementById('edit_working_days').value = e.working_days;
    document.getElementById('edit_status').value = e.status;
    openModal('editModal');
}
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
