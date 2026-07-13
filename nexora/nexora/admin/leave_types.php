<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Leave Types';
$active = 'leave_types';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $default_days = (int) ($_POST['default_days'] ?? 0);
        if ($name === '') {
            $error = 'Leave type name is required.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare('INSERT INTO leave_types (name, default_days) VALUES (?, ?)');
                    $stmt->execute([$name, $default_days]);
                    flash('success', 'Leave type added.');
                } else {
                    $id = (int) $_POST['id'];
                    $stmt = $pdo->prepare('UPDATE leave_types SET name=?, default_days=? WHERE id=?');
                    $stmt->execute([$name, $default_days, $id]);
                    flash('success', 'Leave type updated.');
                }
                header('Location: leave_types.php');
                exit;
            } catch (PDOException $e) {
                $error = 'That leave type already exists.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) $_POST['id'];
        try {
            $stmt = $pdo->prepare('DELETE FROM leave_types WHERE id=?');
            $stmt->execute([$id]);
            flash('success', 'Leave type deleted.');
        } catch (PDOException $e) {
            flash('error', 'Cannot delete: this leave type is used in existing leave applications.');
        }
        header('Location: leave_types.php');
        exit;
    }
}

$leaveTypes = $pdo->query('SELECT * FROM leave_types ORDER BY id')->fetchAll();
$success_msg = flash('success');
$error_msg = flash('error') ?? $error;

require __DIR__ . '/includes/layout_top.php';
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start;">
    <div>
        <h1 class="page-title">Leave Types</h1>
        <div class="breadcrumb">Dashboard / <span class="active">Leave Types</span></div>
    </div>
    <button class="btn-add" onclick="openModal('addModal')">+ Add Leave Type</button>
</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error_msg): ?><div class="alert alert-error"><?php echo h($error_msg); ?></div><?php endif; ?>

<div class="card">
    <table>
        <thead><tr><th>#</th><th>Leave Type</th><th>Default Days / Year</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$leaveTypes): ?>
            <tr><td colspan="4" class="empty-state">No leave types found.</td></tr>
        <?php endif; ?>
        <?php foreach ($leaveTypes as $i => $lt): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($lt['name']); ?></td>
                <td><?php echo (int) $lt['default_days']; ?></td>
                <td>
                    <div class="row-actions">
                        <button class="icon-action edit" onclick='openEdit(<?php echo json_encode($lt, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>&#9998;</button>
                        <form method="post" style="display:inline" onsubmit="return confirmDelete('Delete this leave type?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int) $lt['id']; ?>">
                            <button type="submit" class="icon-action delete">&#128465;</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="modal-overlay" id="addModal">
    <div class="modal-box">
        <h3>Add Leave Type</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Leave Type Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Default Days / Year</label><input type="number" name="default_days" min="0" value="12" required></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-box">
        <h3>Edit Leave Type</h3>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Leave Type Name</label><input type="text" name="name" id="edit_name" required></div>
            <div class="form-group"><label>Default Days / Year</label><input type="number" name="default_days" id="edit_default_days" min="0" required></div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEdit(lt) {
    document.getElementById('edit_id').value = lt.id;
    document.getElementById('edit_name').value = lt.name;
    document.getElementById('edit_default_days').value = lt.default_days;
    openModal('editModal');
}
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
