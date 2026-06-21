<?php
require_once '../config/db_connection.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . 'admin/login.php');
}

redirect(SITE_URL . 'admin/dashboard.php');
?>
