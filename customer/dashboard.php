<link rel="stylesheet" href="../assets/css/style.css">
<script src="../assets/js/script.js"></script>
<?php
require_once '../includes/header.php';

// Require login
requireLogin();

$pageTitle = 'My Dashboard - Customer Area';
$userId = getCurrentUserId();
$user = getCurrentUser();

// Get statistics
$totalOrders = db_get_row("SELECT COUNT(*) as count FROM orders WHERE user_id = ?", [$userId])['count'];
$totalSpent = db_get_row("SELECT COALESCE(SUM(grand_total), 0) as total FROM orders WHERE user_id = ? AND order_status != 'cancelled'", [$userId])['total'];
$wishlistCount = db_get_row("SELECT COUNT(*) as count FROM wishlists WHERE user_id = ?", [$userId])['count'];
$pendingOrders = db_get_row("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND order_status IN ('pending', 'confirmed', 'processing')", [$userId])['count'];

// Get recent orders
$recentOrders = db_get_rows("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
", [$userId]);

// Get recent notifications
$recentNotifications = db_get_rows("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
", [$userId]);

// Mark notifications as read
db_update('notifications', ['is_read' => 1], "user_id = ? AND is_read = 0", [$userId]);
?>

<!-- ====================================================== -->
<!-- CUSTOMER DASHBOARD -->
<!-- ====================================================== -->
<div class="dashboard-page">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="dashboard-sidebar">
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    
                    <nav class="dashboard-nav">
                        <a href="dashboard.php" class="nav-link active">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="orders.php" class="nav-link">
                            <i class="fas fa-box"></i> My Orders
                        </a>
                        <a href="wishlist.php" class="nav-link">
                            <i class="fas fa-heart"></i> Wishlist
                        </a>
                        <a href="#" class="nav-link">
                            <i class="fas fa-user-edit"></i> Profile Settings
                        </a>
                        <a href="#" class="nav-link">
                            <i class="fas fa-map-marker-alt"></i> Address Book
                        </a>
                        <a href="reviews.php" class="nav-link">
                            <i class="fas fa-star"></i> My Reviews
                        </a>
                        <a href="../logout.php" class="nav-link logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9">
                <!-- Welcome Banner -->
                <div class="welcome-banner">
                    <h2>Welcome back, <?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>!</h2>
                    <p>Here's what's happening with your account today.</p>
                </div>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalOrders; ?></h3>
                            <p>Total Orders</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo formatPrice($totalSpent); ?></h3>
                            <p>Total Spent</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $wishlistCount; ?></h3>
                            <p>Wishlist Items</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $pendingOrders; ?></h3>
                            <p>Pending Orders</p>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Recent Orders -->
                    <div class="col-md-7">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3><i class="fas fa-clock"></i> Recent Orders</h3>
                                <a href="orders.php" class="view-all">View All</a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recentOrders)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-shopping-bag"></i>
                                    <p>No orders yet</p>
                                    <a href="product-list.php" class="btn-shop-now">Shop Now</a>
                                </div>
                                <?php else: ?>
                                <div class="orders-list">
                                    <?php foreach ($recentOrders as $order): ?>
                                    <div class="order-item">
                                        <div class="order-info">
                                            <div class="order-number">#<?php echo $order['order_number']; ?></div>
                                            <div class="order-date"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                                        </div>
                                        <div class="order-status">
                                            <span class="status-badge <?php echo $order['order_status']; ?>">
                                                <?php echo ucfirst($order['order_status']); ?>
                                            </span>
                                        </div>
                                        <div class="order-total">
                                            <?php echo formatPrice($order['grand_total']); ?>
                                        </div>
                                        <a href="../order-success.php?id=<?php echo $order['id']; ?>" class="order-link">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Notifications -->
                    <div class="col-md-5">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h3><i class="fas fa-bell"></i> Notifications</h3>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recentNotifications)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-bell-slash"></i>
                                    <p>No notifications</p>
                                </div>
                                <?php else: ?>
                                <div class="notifications-list">
                                    <?php foreach ($recentNotifications as $notification): ?>
                                    <div class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>">
                                        <div class="notification-icon">
                                            <i class="fas <?php echo $notification['type'] == 'order' ? 'fa-box' : 'fa-tag'; ?>"></i>
                                        </div>
                                        <div class="notification-content">
                                            <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                                            <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                            <small><?php echo timeAgo($notification['created_at']); ?></small>
                                        </div>
                                        <?php if ($notification['link']): ?>
                                        <a href="<?php echo $notification['link']; ?>" class="notification-link">
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <div class="actions-grid">
                        <a href="product-list.php" class="action-card">
                            <i class="fas fa-search"></i>
                            <span>Continue Shopping</span>
                        </a>
                        <a href="wishlist.php" class="action-card">
                            <i class="fas fa-heart"></i>
                            <span>View Wishlist</span>
                        </a>
                        <a href="customer/profile.php" class="action-card">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="customer/addresses.php" class="action-card">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add New Address</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Auto-refresh notifications (optional)
    setInterval(function() {
        // Notification endpoint is not available yet; keep UI stable until implemented.
    }, 30000); // Reserved for future notification polling
});

function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return minutes + ' minutes ago';
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + ' hours ago';
    const days = Math.floor(hours / 24);
    if (days < 7) return days + ' days ago';
    return date.toLocaleDateString();
}
</script>

<style>
.dashboard-page {
    padding: 40px 0;
    background: #f8f9fc;
    min-height: 100vh;
}

.dashboard-sidebar {
    background: white;
    border-radius: 16px;
    padding: 25px;
    position: sticky;
    top: 100px;
}

.user-info {
    text-align: center;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
    margin-bottom: 20px;
}

.user-avatar i {
    font-size: 80px;
    color: #f77f00;
}

.user-info h4 {
    margin: 10px 0 5px;
    font-size: 18px;
}

.user-info p {
    color: #666;
    font-size: 14px;
}

.dashboard-nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.dashboard-nav .nav-link {
    padding: 12px 15px;
    color: #666;
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 10px;
}

.dashboard-nav .nav-link i {
    width: 20px;
}

.dashboard-nav .nav-link:hover,
.dashboard-nav .nav-link.active {
    background: #fff3e0;
    color: #f77f00;
}

.dashboard-nav .nav-link.logout {
    color: #dc3545;
}

.dashboard-nav .nav-link.logout:hover {
    background: #f8d7da;
}

.welcome-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 25px;
}

.welcome-banner h2 {
    margin-bottom: 10px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: #fff3e0;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-icon i {
    font-size: 24px;
    color: #f77f00;
}

.stat-info h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
}

.stat-info p {
    margin: 5px 0 0;
    color: #666;
    font-size: 14px;
}

.dashboard-card {
    background: white;
    border-radius: 16px;
    margin-bottom: 25px;
    overflow: hidden;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.view-all {
    color: #f77f00;
    text-decoration: none;
    font-size: 14px;
}

.card-body {
    padding: 20px;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
}

.empty-state i {
    font-size: 48px;
    color: #ccc;
    margin-bottom: 15px;
}

.empty-state p {
    color: #666;
    margin-bottom: 20px;
}

.btn-shop-now {
    display: inline-block;
    background: #f77f00;
    color: white;
    padding: 8px 20px;
    border-radius: 20px;
    text-decoration: none;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.order-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px;
    background: #f8f9fc;
    border-radius: 12px;
    transition: all 0.3s;
}

.order-item:hover {
    background: #fff3e0;
}

.order-info {
    flex: 1;
}

.order-number {
    font-weight: 600;
    margin-bottom: 5px;
}

.order-date {
    font-size: 12px;
    color: #666;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.status-badge.pending { background: #ffc107; color: #333; }
.status-badge.confirmed { background: #17a2b8; color: white; }
.status-badge.processing { background: #007bff; color: white; }
.status-badge.shipped { background: #6f42c1; color: white; }
.status-badge.delivered { background: #28a745; color: white; }
.status-badge.cancelled { background: #dc3545; color: white; }

.order-total {
    font-weight: 600;
    margin: 0 15px;
}

.order-link {
    color: #f77f00;
    text-decoration: none;
}

.notifications-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.notification-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: #f8f9fc;
    border-radius: 12px;
    position: relative;
}

.notification-item.unread {
    background: #fff3e0;
}

.notification-icon {
    width: 40px;
    height: 40px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-icon i {
    color: #f77f00;
}

.notification-content {
    flex: 1;
}

.notification-content h4 {
    margin: 0 0 5px;
    font-size: 14px;
}

.notification-content p {
    margin: 0 0 5px;
    font-size: 13px;
    color: #666;
}

.notification-content small {
    font-size: 11px;
    color: #999;
}

.notification-link {
    color: #f77f00;
}

.quick-actions {
    background: white;
    border-radius: 16px;
    padding: 25px;
}

.quick-actions h3 {
    margin-bottom: 20px;
    font-size: 18px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.action-card {
    background: #f8f9fc;
    padding: 20px;
    text-align: center;
    text-decoration: none;
    border-radius: 12px;
    transition: all 0.3s;
}

.action-card:hover {
    background: #fff3e0;
    transform: translateY(-3px);
}

.action-card i {
    font-size: 32px;
    color: #f77f00;
    margin-bottom: 10px;
    display: block;
}

.action-card span {
    color: #333;
    font-size: 14px;
}

@media (max-width: 768px) {
    .dashboard-sidebar {
        position: static;
        margin-bottom: 25px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .order-item {
        flex-wrap: wrap;
    }
    
    .order-total {
        margin: 10px 0;
    }
}
</style>

<?php
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $timestamp);
}
?>

<?php require_once '../includes/footer.php'; ?>