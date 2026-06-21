<?php
// ======================================================
// ADMIN HEADER FILE
// ======================================================

// Get admin info
$adminInfo = getAdminInfo();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-header {
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .admin-header-title h1 {
            font-size: 24px;
            margin: 0;
            color: #333;
        }
        
        .admin-header-title p {
            margin: 0;
            font-size: 13px;
            color: #666;
        }
        
        .admin-header-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .admin-user-info {
            text-align: right;
        }
        
        .admin-user-name {
            font-weight: 600;
            margin: 0;
        }
        
        .admin-user-role {
            font-size: 12px;
            color: #666;
            margin: 0;
        }
        
        .admin-logout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .admin-logout-btn:hover {
            background: #c82333;
            color: white;
        }
    </style>
</head>
<body>
<div class="admin-header">
    <div class="admin-header-title">
        <h1>Admin Dashboard</h1>
        <p><?php echo SITE_NAME; ?> - Management Panel</p>
    </div>
    <div class="admin-header-user">
        <div class="admin-user-info">
            <p class="admin-user-name"><?php echo htmlspecialchars($adminInfo['name'] ?? 'Admin'); ?></p>
            <p class="admin-user-role"><?php echo ucfirst($adminInfo['role'] ?? 'admin'); ?></p>
        </div>
        <a href="<?php echo SITE_URL; ?>logout.php" class="admin-logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>