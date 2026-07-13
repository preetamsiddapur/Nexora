<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['employee_id'])) {
    header('Location: employee/dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_code = trim($_POST['employee_code'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($employee_code === '' || $password === '') {
        $error = 'Please enter both Employee ID and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM employees WHERE employee_code = ? LIMIT 1');
        $stmt->execute([$employee_code]);
        $emp = $stmt->fetch();

        if (!$emp || !password_verify($password, $emp['password'])) {
            $error = 'Invalid Employee ID or password.';
        } elseif ($emp['status'] !== 'Active') {
            $error = 'Your account is inactive. Please contact the administrator.';
        } else {
            $_SESSION['employee_id'] = $emp['id'];
            $_SESSION['employee_name'] = $emp['name'];
            $_SESSION['employee_code'] = $emp['employee_code'];
            header('Location: employee/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Employee Login | Nexora</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css?v=20260709-redesign">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-left">
            <div class="auth-logo"><img src="assets/images/logo-icon.svg" alt="Nexora Logo" style="width:34px; height:34px;"> Nexora</div>
            <h1>Welcome Back</h1>
            <p>Track balances, request time off and keep your leave history beautifully organized.</p>
        </div>
        <div class="auth-right">
            <h2>Employee Login</h2>
            <p class="auth-subtitle">Login to your employee account</p>
            <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <div class="field">
                    <label>Employee ID</label>
                    <input type="text" name="employee_code" placeholder="Enter your employee ID" value="<?php echo h($_POST['employee_code'] ?? ''); ?>" required autofocus>
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password" id="pw" placeholder="Enter your password" required>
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
            <div class="auth-switch">Are you an administrator? <a href="admin_login.php">Admin Login</a></div>
            <div class="auth-footer">&copy; <?php echo date('Y'); ?> Nexora. All rights reserved.</div>
        </div>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
