<?php
/**
 * Admin layout - top.
 * Expects $page_title (string) and $active (string key) to be set before include.
 * Include config/session.php + config/db.php + require_admin() BEFORE this file.
 */
$admin_name = $_SESSION['admin_name'] ?? 'Admin';
$admin_avatar = '../assets/images/avatar-admin.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo h($page_title ?? 'Dashboard'); ?> | Nexora Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css?v=20260709-redesign">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-logo"><img src="../assets/images/logo-icon.svg" alt="Nexora Logo" style="width:34px; height:34px;"> Nexora</div>
        <div class="sidebar-profile">
            <div class="sidebar-avatar" style="padding:0; overflow:hidden;"><img src="<?php echo h($admin_avatar); ?>" alt="Admin" style="width:100%; height:100%; object-fit:cover;"></div>
            <div class="name"><?php echo h($admin_name); ?></div>
            <div class="role">Super Administrator</div>
        </div>
        <ul class="nav">
            <li><a href="dashboard.php" class="<?php echo ($active ?? '') === 'dashboard' ? 'active' : ''; ?>"><span class="ic">&#9635;</span> Dashboard</a></li>
            <li><a href="departments.php" class="<?php echo ($active ?? '') === 'departments' ? 'active' : ''; ?>"><span class="ic">&#127970;</span> Departments</a></li>
            <li><a href="employees.php" class="<?php echo ($active ?? '') === 'employees' ? 'active' : ''; ?>"><span class="ic">&#128101;</span> Employees</a></li>
            <li><a href="leave_types.php" class="<?php echo ($active ?? '') === 'leave_types' ? 'active' : ''; ?>"><span class="ic">&#127991;</span> Leave Types</a></li>
            <li><a href="leave_management.php" class="<?php echo ($active ?? '') === 'leave_management' ? 'active' : ''; ?>"><span class="ic">&#128203;</span> Leave Management</a></li>
            <li><a href="lop_management.php" class="<?php echo ($active ?? '') === 'lop_management' ? 'active' : ''; ?>"><span class="ic">&#128181;</span> LOP Management</a></li>
            <li><a href="reports.php" class="<?php echo ($active ?? '') === 'reports' ? 'active' : ''; ?>"><span class="ic">&#128202;</span> Reports</a></li>
            <li><a href="change_password.php" class="<?php echo ($active ?? '') === 'change_password' ? 'active' : ''; ?>"><span class="ic">&#9881;</span> Change Password</a></li>
            <li><a href="settings.php" class="<?php echo ($active ?? '') === 'settings' ? 'active' : ''; ?>"><span class="ic">&#9881;</span> Settings</a></li>
            <li><a href="../logout.php"><span class="ic">&#8618;</span> Logout</a></li>
        </ul>
    </aside>
    <div class="main">
        <div class="topbar">
            <div class="search-box"><span>&#128269;</span><input type="text" placeholder="Search here..."></div>
            <div class="icon-btn">&#128276;<span class="dot">1</span></div>
            <div class="icon-btn">&#128276;<span class="dot">3</span></div>
            <div class="admin-chip"><div class="av" style="padding:0; overflow:hidden;"><img src="<?php echo h($admin_avatar); ?>" alt="Admin" style="width:100%; height:100%; object-fit:cover;"></div> <?php echo h($admin_name); ?> &#9662;</div>
        </div>
        <div class="content">
