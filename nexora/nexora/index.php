<?php require_once __DIR__ . '/config/session.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Nexora | Employee Leave Management System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css?v=20260709-redesign">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card auth-single">
        <div class="auth-left">
            <div class="auth-logo"><img src="assets/images/logo-icon.svg" alt="Nexora Logo" style="width:34px; height:34px;"> Nexora</div>
            <h1>Smart Leave. Stronger Teams.</h1>
            <p>A sharper way to manage employee leaves, approvals, reports and salary impact in one polished workspace.</p>
        </div>
        <div class="auth-right">
            <h2>Welcome to Nexora</h2>
            <p class="auth-subtitle">Choose how you want to continue</p>
            <div class="auth-choice-list">
                <a href="employee_login.php" class="auth-choice">
                    <span class="auth-choice-icon">&#128101;</span>
                    <span><strong>Employee Login</strong><span>Access your profile, balances and leave requests.</span></span>
                    <span class="auth-choice-arrow">&#8594;</span>
                </a>
                <a href="admin_login.php" class="auth-choice">
                    <span class="auth-choice-icon">&#128737;</span>
                    <span><strong>Admin Login</strong><span>Manage employees, approvals, departments and reports.</span></span>
                    <span class="auth-choice-arrow">&#8594;</span>
                </a>
            </div>
            <div class="auth-footer">&copy; <?php echo date('Y'); ?> Nexora. All rights reserved.</div>
        </div>
    </div>
</div>
</body>
</html>
