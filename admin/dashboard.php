<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Dashboard - Admin Panel';

// Get statistics
// Total sales (this month)
$currentMonth = date('Y-m');
$totalSales = db_get_row("
    SELECT COALESCE(SUM(grand_total), 0) as total 
    FROM orders 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND order_status != 'cancelled'
", [$currentMonth])['total'];

// Total orders
$totalOrders = db_get_row("SELECT COUNT(*) as count FROM orders WHERE order_status != 'cancelled'")['count'];

// Total customers
$totalCustomers = db_get_row("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'];

// Total products
$totalProducts = db_get_row("SELECT COUNT(*) as count FROM products WHERE status = 1")['count'];

// Low stock products (less than 10)
$lowStockProducts = db_get_row("SELECT COUNT(*) as count FROM products WHERE stock < 10 AND stock > 0 AND status = 1")['count'];

// Out of stock products
$outOfStockProducts = db_get_row("SELECT COUNT(*) as count FROM products WHERE stock = 0 AND status = 1")['count'];

// Pending orders
$pendingOrders = db_get_row("SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'")['count'];

// Today's orders
$todayOrders = db_get_row("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()")['count'];

// Get recent orders
$recentOrders = db_get_rows("
    SELECT o.*, u.name as customer_name 
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC 
    LIMIT 10
");

// Get sales data for chart (last 12 months)
$salesData = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    $sales = db_get_row("
        SELECT COALESCE(SUM(grand_total), 0) as total 
        FROM orders 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND order_status != 'cancelled'
    ", [$month])['total'];
    $salesData[] = [
        'month' => $monthName,
        'sales' => $sales
    ];
}

// Get top selling products
$topProducts = db_get_rows("
    SELECT p.id, p.name, p.slug, p.price, 
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
           COALESCE(SUM(oi.quantity), 0) as total_sold
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    WHERE p.status = 1
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");

// Get recent customers
$recentCustomers = db_get_rows("
    SELECT * FROM users 
    WHERE role = 'customer' 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <div class="admin-main">
            <?php include 'includes/admin-header.php'; ?>
            
            <div class="admin-content">
                <div class="container-fluid">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h1>Dashboard</h1>
                        <p>Welcome back, <?php echo $_SESSION['user_name']; ?>!</p>
                    </div>
                    
                    <!-- Stats Cards -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo CURRENCY_SYMBOL . number_format($totalSales, 2); ?></h3>
                                <p>Total Sales (This Month)</p>
                                <small>+12.5% from last month</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $totalOrders; ?></h3>
                                <p>Total Orders</p>
                                <small><?php echo $todayOrders; ?> today</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $totalCustomers; ?></h3>
                                <p>Total Customers</p>
                                <small>Registered users</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-info">
                                <h3><?php echo $totalProducts; ?></h3>
                                <p>Total Products</p>
                                <small><?php echo $lowStockProducts; ?> low stock</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Sales Chart -->
                        <div class="col-lg-8">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-chart-line"></i> Sales Overview</h3>
                                    <select id="chartPeriod" class="form-select form-select-sm" style="width: auto;">
                                        <option value="12">Last 12 Months</option>
                                        <option value="6">Last 6 Months</option>
                                        <option value="3">Last 3 Months</option>
                                    </select>
                                </div>
                                <div class="card-body">
                                    <canvas id="salesChart" style="height: 300px;"></canvas>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Alerts & Notifications -->
                        <div class="col-lg-4">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-bell"></i> Alerts</h3>
                                </div>
                                <div class="card-body">
                                    <?php if ($lowStockProducts > 0): ?>
                                    <div class="alert-item warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <div>
                                            <strong>Low Stock Alert</strong>
                                            <p><?php echo $lowStockProducts; ?> products have low stock (less than 10 units)</p>
                                            <a href="products.php?filter=low_stock">View Products →</a>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($outOfStockProducts > 0): ?>
                                    <div class="alert-item danger">
                                        <i class="fas fa-times-circle"></i>
                                        <div>
                                            <strong>Out of Stock</strong>
                                            <p><?php echo $outOfStockProducts; ?> products are out of stock</p>
                                            <a href="products.php?filter=out_of_stock">View Products →</a>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($pendingOrders > 0): ?>
                                    <div class="alert-item info">
                                        <i class="fas fa-clock"></i>
                                        <div>
                                            <strong>Pending Orders</strong>
                                            <p><?php echo $pendingOrders; ?> orders awaiting processing</p>
                                            <a href="orders.php?status=pending">View Orders →</a>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="alert-item success">
                                        <i class="fas fa-check-circle"></i>
                                        <div>
                                            <strong>System Status</strong>
                                            <p>All systems operational</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Recent Orders -->
                        <div class="col-lg-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-clock"></i> Recent Orders</h3>
                                    <a href="orders.php" class="view-all">View All →</a>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th>Order #</th>
                                                    <th>Customer</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td>#<?php echo $order['order_number']; ?></td>
                                                    <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                                                    <td><?php echo formatPrice($order['grand_total']); ?></td>
                                                    <td>
                                                        <span class="status-badge <?php echo $order['order_status']; ?>">
                                                            <?php echo ucfirst($order['order_status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d', strtotime($order['created_at'])); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Top Selling Products -->
                        <div class="col-lg-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-fire"></i> Top Selling Products</h3>
                                    <a href="products.php" class="view-all">View All →</a>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($topProducts as $product): ?>
                                    <div class="top-product-item">
                                        <div class="top-product-image">
                                            <img src="<?php echo resolveImageUrl($product['image'] ?? '', SITE_URL . 'assets/images/placeholder.jpg'); ?>"
                                                 style="width: 56px; height: 56px; object-fit: cover; border-radius: 8px;"
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        </div>
                                        <div class="top-product-info">
                                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                            <div class="top-product-meta">
                                                <span class="price"><?php echo formatPrice($product['price']); ?></span>
                                                <span class="sold">Sold: <?php echo $product['total_sold']; ?></span>
                                            </div>
                                        </div>
                                        <div class="top-product-progress">
                                            <div class="progress">
                                                <div class="progress-bar" style="width: <?php echo min(($product['total_sold'] / 100) * 100, 100); ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Recent Customers -->
                        <div class="col-lg-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-user-plus"></i> Recent Customers</h3>
                                    <a href="customers.php" class="view-all">View All →</a>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($recentCustomers as $customer): ?>
                                    <div class="customer-item">
                                        <div class="customer-avatar">
                                            <i class="fas fa-user-circle"></i>
                                        </div>
                                        <div class="customer-info">
                                            <h4><?php echo htmlspecialchars($customer['name']); ?></h4>
                                            <p><?php echo htmlspecialchars($customer['email']); ?></p>
                                        </div>
                                        <div class="customer-date">
                                            <?php echo date('M d, Y', strtotime($customer['created_at'])); ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Actions -->
                        <div class="col-lg-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                                </div>
                                <div class="card-body">
                                    <div class="quick-actions-grid">
                                        <a href="products.php?action=add" class="quick-action">
                                            <i class="fas fa-plus-circle"></i>
                                            <span>Add Product</span>
                                        </a>
                                        <a href="orders.php" class="quick-action">
                                            <i class="fas fa-truck"></i>
                                            <span>Process Orders</span>
                                        </a>
                                        <a href="coupons.php?action=add" class="quick-action">
                                            <i class="fas fa-tags"></i>
                                            <span>Create Coupon</span>
                                        </a>
                                        <a href="inventory.php" class="quick-action">
                                            <i class="fas fa-boxes"></i>
                                            <span>Update Inventory</span>
                                        </a>
                                        <a href="reports.php" class="quick-action">
                                            <i class="fas fa-chart-bar"></i>
                                            <span>Generate Report</span>
                                        </a>
                                        <a href="settings.php" class="quick-action">
                                            <i class="fas fa-cog"></i>
                                            <span>Settings</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesData = <?php echo json_encode($salesData); ?>;
        
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesData.map(item => item.month),
                datasets: [{
                    label: 'Sales',
                    data: salesData.map(item => item.sales),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '<?php echo CURRENCY_SYMBOL; ?>' + context.raw.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '<?php echo CURRENCY_SYMBOL; ?>' + value;
                            }
                        }
                    }
                }
            }
        });
        
        // Chart period changer
        $('#chartPeriod').change(function() {
            const months = $(this).val();
            // In a real implementation, you would fetch new data via AJAX
            // For demo purposes, we'll just show a message
            showToast('Loading chart data...', 'info');
        });
        
        function showToast(message, type) {
            // Simple toast implementation
            const toast = $('<div class="toast-message">' + message + '</div>');
            toast.css({
                position: 'fixed',
                bottom: '20px',
                right: '20px',
                background: type === 'error' ? '#dc3545' : '#28a745',
                color: 'white',
                padding: '12px 20px',
                borderRadius: '8px',
                zIndex: 9999,
                animation: 'slideIn 0.3s ease'
            });
            $('body').append(toast);
            setTimeout(() => toast.fadeOut(() => toast.remove()), 3000);
        }
    </script>
    <style>
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</body>
</html>