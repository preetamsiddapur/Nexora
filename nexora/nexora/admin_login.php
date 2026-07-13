<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password'])) {
            $error = 'Invalid username or password.';
        } else {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            header('Location: admin/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login | Nexora</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css?v=20260709-redesign">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-left">
            <div class="auth-logo"><img src="assets/images/logo-icon.svg" alt="Nexora Logo" style="width:34px; height:34px;"> Nexora</div>
            <h1>Powerful Control. Seamless Management.</h1>
            <p>Review workforce leave, LOP deductions, departments and reports from one modern admin console.</p>
        </div>
        <div class="auth-right">
            <h2>Admin Login</h2>
            <p class="auth-subtitle">Secure login for administrators</p>
            <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <div class="field">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Enter username" value="<?php echo h($_POST['username'] ?? ''); ?>" required autofocus>
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password" id="pw" placeholder="Enter password" required>
                    <span class="toggle-eye" onclick="togglePassword('pw', this)">Show</span>
                </div>
                <div class="auth-row">
                    <label style="display:flex; align-items:center; gap:6px; font-weight:400;">
                        <input type="checkbox" name="remember" style="width:auto;"> Remember me
                    </label>
                    <a href="#">Forgot Password?</a>
                </div>
                <button type="submit" class="btn-primary">Login &#8594;</button>
            </form>
            <div class="auth-switch">Are you an employee? <a href="employee_login.php">Employee Login</a></div>
            <div class="auth-footer">&copy; <?php echo date('Y'); ?> Nexora. All rights reserved.</div>
        </div>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
