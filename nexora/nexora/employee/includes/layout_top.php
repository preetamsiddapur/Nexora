<?php
/**
 * Employee layout - top.
 * Expects $page_title (string) and $active (string key) to be set before include.
 * Include config/session.php + config/db.php + require_employee() BEFORE this file.
 */
$emp_name = $_SESSION['employee_name'] ?? 'Employee';
$emp_code = $_SESSION['employee_code'] ?? '';
// Fetch employee gender for avatar
$empIdForAvatar = $_SESSION['employee_id'] ?? 0;
$avatarPath = '../assets/images/avatar-male.png'; // fallback
if ($empIdForAvatar && isset($pdo)) {
    $gStmt = $pdo->prepare("SELECT gender FROM employees WHERE id = ?");
    $gStmt->execute([$empIdForAvatar]);
    $empGender = $gStmt->fetch()['gender'] ?? 'Male';
    $avatarPath = '../assets/images/' . ($empGender === 'Female' ? 'avatar-female.png' : 'avatar-male.png');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo h($page_title ?? 'Dashboard'); ?> | Nexora</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="../assets/css/style.css?v=20260709-redesign">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-logo"><img src="../assets/images/logo-icon.svg" alt="Nexora Logo" style="width:34px; height:34px;"> Nexora</div>
        <div class="sidebar-profile">
            <div class="sidebar-avatar" style="padding:0; overflow:hidden;"><img src="<?php echo h($avatarPath); ?>" alt="Avatar" style="width:100%; height:100%; object-fit:cover;"></div>
            <div class="name"><?php echo h($emp_name); ?></div>
            <div class="role">Employee - <?php echo h($emp_code); ?></div>
        </div>
        <ul class="nav">
            <li><a href="dashboard.php" class="<?php echo ($active ?? '') === 'dashboard' ? 'active' : ''; ?>"><span class="ic">&#9635;</span> Dashboard</a></li>
            <li><a href="profile.php" class="<?php echo ($active ?? '') === 'profile' ? 'active' : ''; ?>"><span class="ic">&#128100;</span> My Profile</a></li>
            <li><a href="apply_leave.php" class="<?php echo ($active ?? '') === 'apply_leave' ? 'active' : ''; ?>"><span class="ic">&#128221;</span> Apply Leave</a></li>
            <li><a href="leave_history.php" class="<?php echo ($active ?? '') === 'leave_history' ? 'active' : ''; ?>"><span class="ic">&#128337;</span> Leave History</a></li>
            <li><a href="lop_details.php" class="<?php echo ($active ?? '') === 'lop_details' ? 'active' : ''; ?>"><span class="ic">&#128181;</span> LOP Details</a></li>
            <li><a href="change_password.php" class="<?php echo ($active ?? '') === 'change_password' ? 'active' : ''; ?>"><span class="ic">&#9881;</span> Change Password</a></li>
            <li><a href="../logout.php"><span class="ic">&#8618;</span> Logout</a></li>
        </ul>
    </aside>
    <div class="main">
        <div class="topbar">
            <div class="search-box"><span>&#128269;</span><input type="text" placeholder="Search here..."></div>
            <div class="icon-btn">&#128276;<span class="dot">1</span></div>
            <div class="admin-chip"><div class="av" style="padding:0; overflow:hidden;"><img src="<?php echo h($avatarPath); ?>" alt="Avatar" style="width:100%; height:100%; object-fit:cover;"></div> <?php echo h($emp_name); ?> &#9662;</div>
        </div>
        <div class="content">
