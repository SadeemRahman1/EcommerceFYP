<?php
require_once 'config/db_connection.php';

startSession();

$role = getSession('user_role', 'customer');

// Clear auth-related session keys.
removeSession('user_id');
removeSession('user_name');
removeSession('user_email');
removeSession('user_role');
removeSession('temp_user_id');
removeSession('temp_user_email');

// Clear remember me cookie if present.
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Keep UX simple: admins go to admin login, customers go to site login.
if ($role === 'admin') {
    header('Location: ' . SITE_URL . 'admin/login.php');
} else {
    header('Location: ' . SITE_URL . 'login.php');
}
exit();
?>
