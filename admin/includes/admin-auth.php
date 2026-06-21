<?php
// ======================================================
// ADMIN AUTHENTICATION FILE
// ======================================================

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require database connection
require_once __DIR__ . '/../../config/db_connection.php';

// Check if user is logged in and is admin
function checkAdminAuth() {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['admin_error'] = 'Please login to access admin panel.';
        header('Location: ' . SITE_URL . 'admin/login.php');
        exit();
    }
    
    // Check if user has admin role
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['admin_error'] = 'You do not have permission to access admin panel.';
        header('Location: ' . SITE_URL . 'index.php');
        exit();
    }
    
    // Optional: Verify admin status in database
    $userId = $_SESSION['user_id'];
    $user = db_get_row("SELECT id, role, status FROM users WHERE id = ?", [$userId]);
    
    if (!$user) {
        session_destroy();
        header('Location: ' . SITE_URL . 'admin/login.php');
        exit();
    }
    
    if ($user['role'] !== 'admin') {
        $_SESSION['admin_error'] = 'Admin access required.';
        header('Location: ' . SITE_URL . 'index.php');
        exit();
    }
    
    if ($user['status'] !== 'active') {
        session_destroy();
        $_SESSION['admin_error'] = 'Your account is inactive. Contact support.';
        header('Location: ' . SITE_URL . 'admin/login.php');
        exit();
    }
    
    return true;
}

// Call the authentication check
checkAdminAuth();

// Function to get admin info
function getAdminInfo() {
    $userId = $_SESSION['user_id'];
    return db_get_row("SELECT id, name, email, role FROM users WHERE id = ?", [$userId]);
}

// Function to check admin permission
function hasPermission($permission) {
    // You can implement role-based permissions here
    // For now, just return true for admin
    return true;
}

// Function to log admin activity (optional)
function logAdminActivity($action, $details = null) {
    $adminId = $_SESSION['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    // Create activity log table if you want
    // db_insert('admin_logs', [
    //     'admin_id' => $adminId,
    //     'action' => $action,
    //     'details' => $details,
    //     'ip_address' => $ip,
    //     'user_agent' => $userAgent,
    //     'created_at' => date('Y-m-d H:i:s')
    // ]);
}
?>