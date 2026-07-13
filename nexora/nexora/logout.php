<?php
require_once __DIR__ . '/config/session.php';

$was_admin = !empty($_SESSION['admin_id']);

$_SESSION = [];
session_unset();
session_destroy();

session_start();
header('Location: ' . ($was_admin ? 'admin_login.php' : 'employee_login.php'));
exit;
