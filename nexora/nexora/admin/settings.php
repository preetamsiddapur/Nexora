<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_admin();

$page_title = 'Settings';
$active = 'settings';
$error = null;

$stmt = $pdo->prepare('SELECT * FROM admins WHERE id=?');
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || $email === '') {
        $error = 'Name and email are required.';
    } else {
        $upd = $pdo->prepare('UPDATE admins SET name=?, email=? WHERE id=?');
        $upd->execute([$name, $email, $admin['id']]);
        $_SESSION['admin_name'] = $name;
        flash('success', 'Profile updated successfully.');
        header('Location: settings.php');
        exit;
    }
}

$success_msg = flash('success');
require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">Settings</h1>
<div class="breadcrumb">Dashboard / <span class="active">Settings</span></div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

<div class="card" style="max-width:520px;">
    <h3>Account Settings</h3>
    <form method="post">
        <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?php echo h($admin['name']); ?>" required></div>
        <div class="form-group"><label>Username</label><input type="text" value="<?php echo h($admin['username']); ?>" disabled></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo h($admin['email']); ?>" required></div>
        <button type="submit" class="btn-primary" style="width:auto; padding:12px 26px;">Save Changes</button>
    </form>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
