<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Manage Departments';
$active = 'departments';
$error = null;

// ---- Handle form submissions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $short_name = trim($_POST['short_name'] ?? '');
        $dept_code = trim($_POST['dept_code'] ?? '');

        if ($name === '' || $short_name === '' || $dept_code === '') {
            $error = 'All fields are required.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare('INSERT INTO departments (name, short_name, dept_code) VALUES (?, ?, ?)');
                    $stmt->execute([$name, $short_name, $dept_code]);
                    flash('success', 'Department added successfully.');
                } else {
                    $id = (int) $_POST['id'];
                    $stmt = $pdo->prepare('UPDATE departments SET name=?, short_name=?, dept_code=? WHERE id=?');
                    $stmt->execute([$name, $short_name, $dept_code, $id]);
                    flash('success', 'Department updated successfully.');
                }
                header('Location: departments.php');
                exit;
            } catch (PDOException $e) {
                $error = 'That department code already exists.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) $_POST['id'];
        try {
            $stmt = $pdo->prepare('DELETE FROM departments WHERE id=?');
            $stmt->execute([$id]);
            flash('success', 'Department deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: employees are still assigned to this department.');
        }
        header('Location: departments.php');
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE name LIKE ? OR short_name LIKE ? OR dept_code LIKE ? ORDER BY id");
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like]);
    $departments = $stmt->fetchAll();
} else {
    $departments = $pdo->query('SELECT * FROM departments ORDER BY id')->fetchAll();
}

$success_msg = flash('success');
$error_msg = flash('error') ?? $error;

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start;">
    <div>
        <h1 class="page-title">Manage Departments</h1>
        <div class="breadcrumb">Dashboard / <span class="active">Departments</span></div>
    </div>
    <button class="btn-add" onclick="openModal('addModal')">+ Add Department</button>
</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error_msg): ?><div class="alert alert-error"><?php echo h($error_msg); ?></div><?php endif; ?>

<div class="card">
    <div class="table-toolbar">
        <div></div>
        <form method="get" class="search-box" style="width:320px;">
            <span>&#128269;</span><input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search department..." onchange="this.form.submit()">
        </form>
    </div>
    <table id="deptTable">
        <thead>
            <tr><th>#</th><th>Department Name</th><th>Short Name</th><th>Department Code</th><th>Created Date</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php if (!$departments): ?>
            <tr><td colspan="6" class="empty-state">No departments found.</td></tr>
        <?php endif; ?>
        <?php foreach ($departments as $i => $d): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($d['name']); ?></td>
                <td><?php echo h($d['short_name']); ?></td>
                <td><?php echo h($d['dept_code']); ?></td>
                <td><?php echo date('d M Y g:i A', strtotime($d['created_at'])); ?></td>
                <td>
                    <div class="row-actions">
                        <button class="icon-action edit" title="Edit"
                            onclick='openEdit(<?php echo json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>&#9998;</button>
                        <form method="post" style="display:inline" onsubmit="return confirmDelete('Delete this department?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int) $d['id']; ?>">
                            <button type="submit" class="icon-action delete" title="Delete">&#128465;</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="pagination">
        <span>Showing <?php echo count($departments); ?> of <?php echo count($departments); ?> entries</span>
    </div>
</div>

<!-- Add modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <h3>Add Department</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Department Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Short Name</label><input type="text" name="short_name" required></div>
            <div class="form-group"><label>Department Code</label><input type="text" name="dept_code" required></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add Department</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Department</h3>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Department Name</label><input type="text" name="name" id="edit_name" required></div>
            <div class="form-group"><label>Short Name</label><input type="text" name="short_name" id="edit_short_name" required></div>
            <div class="form-group"><label>Department Code</label><input type="text" name="dept_code" id="edit_dept_code" required></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(d) {
    document.getElementById('edit_id').value = d.id;
    document.getElementById('edit_name').value = d.name;
    document.getElementById('edit_short_name').value = d.short_name;
    document.getElementById('edit_dept_code').value = d.dept_code;
    openModal('editModal');
}
</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
