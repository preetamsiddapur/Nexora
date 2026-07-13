<?php
/**
 * Session bootstrap + auth guard helpers.
 * Include this at the very top of every protected page (before any HTML output).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_admin() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . base_url('admin_login.php'));
        exit;
    }
}

function require_employee() {
    if (empty($_SESSION['employee_id'])) {
        header('Location: ' . base_url('employee_login.php'));
        exit;
    }
}

/**
 * Builds a path relative to the app root regardless of whether the
 * current script lives in / , /admin , or /employee.
 */
function base_url($path = '') {
    // Detect how many levels deep we are (admin/ or employee/ subfolder)
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    if (strpos($script, '/admin/') !== false || strpos($script, '/employee/') !== false) {
        return '../' . $path;
    }
    return $path;
}

function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
