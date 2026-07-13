<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'My Profile';
$active = 'profile';
$empId = $_SESSION['employee_id'];
$error = null;

$stmt = $pdo->prepare("SELECT e.*, d.name AS dept_name FROM employees e LEFT JOIN departments d ON d.id = e.department_id WHERE e.id=?");
$stmt->execute([$empId]);
$emp = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || $email === '') {
        $error = 'Name and email are required.';
    } else {
        try {
            $upd = $pdo->prepare('UPDATE employees SET name=?, email=? WHERE id=?');
            $upd->execute([$name, $email, $empId]);
            $_SESSION['employee_name'] = $name;
            flash('success', 'Profile updated successfully.');
            header('Location: profile.php');
            exit;
        } catch (PDOException $e) {
            $error = 'That email is already in use by another account.';
        }
    }
}

$success_msg = flash('success');
require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">My Profile</h1>
<div class="breadcrumb">Dashboard / <span class="active">My Profile</span></div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

<div class="grid-2">
    <div class="card" style="text-align:center;">
        <div class="sidebar-avatar" style="width:90px; height:90px; margin:0 auto 16px; padding:0; overflow:hidden; border: 3px solid var(--purple-100);">
            <img src="../assets/images/avatar-<?php echo $emp['gender'] === 'Female' ? 'female' : 'male'; ?>.png" alt="Avatar" style="width:100%; height:100%; object-fit:cover;">
        </div>
        <h3 style="margin-bottom:4px;"><?php echo h($emp['name']); ?></h3>
        <div style="color:var(--text-muted); font-size:13px; margin-bottom:16px;"><?php echo h($emp['designation']); ?></div>
        <table style="text-align:left;">
            <tbody>
                <tr><td style="color:var(--text-muted);">Employee ID</td><td><b><?php echo h($emp['employee_code']); ?></b></td></tr>
                <tr><td style="color:var(--text-muted);">Department</td><td><?php echo h($emp['dept_name'] ?? '—'); ?></td></tr>
                <tr><td style="color:var(--text-muted);">Status</td><td><span class="badge <?php echo $emp['status'] === 'Active' ? 'badge-green' : 'badge-red'; ?>"><?php echo h($emp['status']); ?></span></td></tr>
                <tr><td style="color:var(--text-muted);">Joined</td><td><?php echo date('d M Y', strtotime($emp['created_at'])); ?></td></tr>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Edit Profile</h3>
        <form method="post">
            <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?php echo h($emp['name']); ?>" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo h($emp['email']); ?>" required></div>
            <button type="submit" class="btn-primary" style="width:auto; padding:12px 26px;">Save Changes</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
