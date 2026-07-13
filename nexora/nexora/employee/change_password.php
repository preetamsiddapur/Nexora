<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_employee();

$page_title = 'Change Password';
$active = 'change_password';
$empId = $_SESSION['employee_id'];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM employees WHERE id=?');
    $stmt->execute([$empId]);
    $emp = $stmt->fetch();

    if (!$emp || !password_verify($current, $emp['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new !== $confirm) {
        $error = 'New password and confirmation do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $upd = $pdo->prepare('UPDATE employees SET password=? WHERE id=?');
        $upd->execute([$hash, $empId]);
        flash('success', 'Password updated successfully.');
        header('Location: change_password.php');
        exit;
    }
}

$success_msg = flash('success');
require __DIR__ . '/includes/layout_top.php';
?>
<h1 class="page-title">Change Password</h1>
<div class="breadcrumb">Update your account password</div>

<?php if ($success_msg): ?><div class="alert alert-success"><?php echo h($success_msg); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

<div class="pw-grid">
    <div class="pw-banner">
        <div class="shield">&#128274;</div>
        <h4>Keep your account secure</h4>
        <p>Use a strong password to protect your account from unauthorized access.</p>
    </div>
    <div class="card">
        <form method="post">
            <div class="form-group" style="position:relative;">
                <label>Current Password</label>
                <input type="password" name="current_password" id="cur" placeholder="Enter current password" required>
                <span class="toggle-eye" style="top:38px;" onclick="togglePassword('cur', this)">Show</span>
            </div>
            <div class="form-group" style="position:relative;">
                <label>New Password</label>
                <input type="password" name="new_password" id="np" placeholder="Enter new password" required minlength="6">
                <span class="toggle-eye" style="top:38px;" onclick="togglePassword('np', this)">Show</span>
            </div>
            <div class="form-group" style="position:relative;">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" id="cp" placeholder="Confirm new password" required minlength="6">
                <span class="toggle-eye" style="top:38px;" onclick="togglePassword('cp', this)">Show</span>
            </div>
            <button type="submit" class="btn-primary" style="width:auto; padding:12px 26px;">Update Password</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
