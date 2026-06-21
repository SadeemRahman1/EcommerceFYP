<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Orders Management - Admin Panel';
$message = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = sanitize($_POST['order_status']);
    $trackingNumber = sanitize($_POST['tracking_number'] ?? '');
    
    // Get current order status
    $currentOrder = db_get_row("SELECT order_status, user_id, order_number FROM orders WHERE id = ?", [$orderId]);
    
    if ($currentOrder) {
        db_update('orders', [
            'order_status' => $newStatus,
            'tracking_number' => $trackingNumber,
            'updated_at' => date('Y-m-d H:i:s')
        ], "id = ?", [$orderId]);
        
        // Send notification to customer
        if ($currentOrder['user_id']) {
            db_insert('notifications', [
                'user_id' => $currentOrder['user_id'],
                'type' => 'order',
                'title' => 'Order Status Updated',
                'message' => 'Your order #' . $currentOrder['order_number'] . ' is now ' . ucfirst($newStatus),
                'link' => SITE_URL . 'customer/order-detail.php?id=' . $orderId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Send email notification
            $user = db_get_row("SELECT email, name FROM users WHERE id = ?", [$currentOrder['user_id']]);
            if ($user) {
                sendOrderStatusEmail($user['email'], $user['name'], $currentOrder['order_number'], $newStatus);
            }
        }
        
        $message = 'Order status updated successfully!';
    }
}

// Handle payment status update
if (isset($_GET['update_payment']) && is_numeric($_GET['update_payment'])) {
    $orderId = (int)$_GET['update_payment'];
    $paymentStatus = sanitize($_GET['payment_status']);
    
    db_update('orders', ['payment_status' => $paymentStatus], "id = ?", [$orderId]);
    $message = 'Payment status updated successfully!';
}

// Get filter parameters
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$paymentStatus = isset($_GET['payment_status']) ? sanitize($_GET['payment_status']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$dateFrom = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$dateTo = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = [];
$params = [];

if ($status) {
    $whereConditions[] = "o.order_status = ?";
    $params[] = $status;
}

if ($paymentStatus) {
    $whereConditions[] = "o.payment_status = ?";
    $params[] = $paymentStatus;
}

if ($search) {
    $whereConditions[] = "(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($dateFrom) {
    $whereConditions[] = "DATE(o.created_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $whereConditions[] = "DATE(o.created_at) <= ?";
    $params[] = $dateTo;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total orders count
$countSql = "SELECT COUNT(*) as total FROM orders o 
             LEFT JOIN users u ON o.user_id = u.id 
             $whereClause";
$totalResult = db_get_row($countSql, $params);
$totalOrders = $totalResult['total'];
$totalPages = ceil($totalOrders / $perPage);

// Get orders
$sql = "SELECT o.*, u.name as customer_name, u.email as customer_email,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        $whereClause
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $perPage;
$params[] = $offset;
$orders = db_get_rows($sql, $params);

// Get status counts for dashboard
$statusCounts = db_get_rows("
    SELECT order_status, COUNT(*) as count 
    FROM orders 
    GROUP BY order_status
");

$statusCountMap = [];
foreach ($statusCounts as $sc) {
    $statusCountMap[$sc['order_status']] = $sc['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                        <div>
                            <h1>Orders Management</h1>
                            <p>Manage and track customer orders</p>
                        </div>
                    </div>
                    
                    <!-- Messages -->
                    <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Status Filter Tabs -->
                    <div class="status-tabs">
                        <a href="?status=" class="status-tab <?php echo !$status ? 'active' : ''; ?>">
                            All Orders <span class="badge"><?php echo array_sum($statusCountMap); ?></span>
                        </a>
                        <a href="?status=pending" class="status-tab <?php echo $status == 'pending' ? 'active' : ''; ?>">
                            Pending <span class="badge"><?php echo $statusCountMap['pending'] ?? 0; ?></span>
                        </a>
                        <a href="?status=confirmed" class="status-tab <?php echo $status == 'confirmed' ? 'active' : ''; ?>">
                            Confirmed <span class="badge"><?php echo $statusCountMap['confirmed'] ?? 0; ?></span>
                        </a>
                        <a href="?status=processing" class="status-tab <?php echo $status == 'processing' ? 'active' : ''; ?>">
                            Processing <span class="badge"><?php echo $statusCountMap['processing'] ?? 0; ?></span>
                        </a>
                        <a href="?status=shipped" class="status-tab <?php echo $status == 'shipped' ? 'active' : ''; ?>">
                            Shipped <span class="badge"><?php echo $statusCountMap['shipped'] ?? 0; ?></span>
                        </a>
                        <a href="?status=delivered" class="status-tab <?php echo $status == 'delivered' ? 'active' : ''; ?>">
                            Delivered <span class="badge"><?php echo $statusCountMap['delivered'] ?? 0; ?></span>
                        </a>
                        <a href="?status=cancelled" class="status-tab <?php echo $status == 'cancelled' ? 'active' : ''; ?>">
                            Cancelled <span class="badge"><?php echo $statusCountMap['cancelled'] ?? 0; ?></span>
                        </a>
                    </div>
                    
                    <!-- Filters -->
                    <div class="filter-bar">
                        <form method="GET" class="filter-form">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search by order #, customer..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-2">
                                    <select name="payment_status" class="form-select">
                                        <option value="">All Payment Status</option>
                                        <option value="pending" <?php echo $paymentStatus == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="paid" <?php echo $paymentStatus == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                        <option value="failed" <?php echo $paymentStatus == 'failed' ? 'selected' : ''; ?>>Failed</option>
                                        <option value="refunded" <?php echo $paymentStatus == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_from" class="form-control" placeholder="Date From" 
                                           value="<?php echo $dateFrom; ?>">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_to" class="form-control" placeholder="Date To" 
                                           value="<?php echo $dateTo; ?>">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn-filter">
                                        <i class="fas fa-search"></i> Apply Filters
                                    </button>
                                    <a href="orders.php" class="btn-reset">Reset</a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Orders Table -->
                    <div class="data-card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Payment</th>
                                        <th>Order Status</th>
                                        <th>Date</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No orders found</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td>
                                                <strong>#<?php echo $order['order_number']; ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($order['customer_name']): ?>
                                                    <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong><br>
                                                    <small><?php echo htmlspecialchars($order['customer_email']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">Guest</span><br>
                                                    <small><?php echo htmlspecialchars($order['guest_email'] ?: 'N/A'); ?></small>
                                                <?php endif; ?>
                                             </td>
                                            <td><?php echo $order['item_count']; ?> items</td>
                                            <td><strong><?php echo formatPrice($order['grand_total']); ?></strong></td>
                                            <td>
                                                <span class="payment-status-badge <?php echo $order['payment_status']; ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                                <br>
                                                <small class="text-muted"><?php echo strtoupper(str_replace('_', ' ', $order['payment_method'])); ?></small>
                                             </td>
                                            <td>
                                                <span class="status-badge <?php echo $order['order_status']; ?>">
                                                    <?php echo ucfirst($order['order_status']); ?>
                                                </span>
                                             </td>
                                            <td>
                                                <?php echo date('M d, Y g:i A', strtotime($order['created_at'])); ?>
                                             </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button type="button" 
                                                            class="btn-icon view-order" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#orderModal"
                                                            data-order-id="<?php echo $order['id']; ?>"
                                                            data-order-number="<?php echo $order['order_number']; ?>"
                                                            data-customer-name="<?php echo htmlspecialchars($order['customer_name'] ?: 'Guest'); ?>"
                                                            data-customer-email="<?php echo htmlspecialchars($order['customer_email'] ?: $order['guest_email']); ?>"
                                                            data-total="<?php echo formatPrice($order['grand_total']); ?>"
                                                            data-payment-method="<?php echo $order['payment_method']; ?>"
                                                            data-payment-status="<?php echo $order['payment_status']; ?>"
                                                            data-order-status="<?php echo $order['order_status']; ?>"
                                                            data-shipping-address="<?php echo htmlspecialchars($order['shipping_address']); ?>"
                                                            data-billing-address="<?php echo htmlspecialchars($order['billing_address']); ?>"
                                                            data-tracking-number="<?php echo htmlspecialchars($order['tracking_number']); ?>"
                                                            data-created="<?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>"
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn-icon edit-status" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#statusModal"
                                                            data-order-id="<?php echo $order['id']; ?>"
                                                            data-order-number="<?php echo $order['order_number']; ?>"
                                                            data-current-status="<?php echo $order['order_status']; ?>"
                                                            data-tracking-number="<?php echo htmlspecialchars($order['tracking_number']); ?>"
                                                            title="Update Status">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="../generate-invoice.php?id=<?php echo $order['id']; ?>" 
                                                       class="btn-icon" target="_blank" title="Download Invoice">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                </div>
                                             </td>
                                         </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                        <div class="pagination-wrapper">
                            <nav>
                                <ul class="pagination">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>&payment_status=<?php echo $paymentStatus; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>">
                                            Previous
                                        </a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&payment_status=<?php echo $paymentStatus; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>&payment_status=<?php echo $paymentStatus; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>">
                                            Next
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Details Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details - #<span id="modalOrderNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-section">
                                <h6>Customer Information</h6>
                                <p><strong>Name:</strong> <span id="modalCustomerName"></span></p>
                                <p><strong>Email:</strong> <span id="modalCustomerEmail"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-section">
                                <h6>Order Information</h6>
                                <p><strong>Date:</strong> <span id="modalOrderDate"></span></p>
                                <p><strong>Total:</strong> <span id="modalOrderTotal"></span></p>
                                <p><strong>Payment Method:</strong> <span id="modalPaymentMethod"></span></p>
                                <p><strong>Payment Status:</strong> <span id="modalPaymentStatus"></span></p>
                                <p><strong>Order Status:</strong> <span id="modalOrderStatus"></span></p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-section">
                                <h6>Shipping Address</h6>
                                <p id="modalShippingAddress"></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-section">
                                <h6>Billing Address</h6>
                                <p id="modalBillingAddress"></p>
                            </div>
                        </div>
                    </div>
                    <div class="info-section">
                        <h6>Tracking Information</h6>
                        <p><strong>Tracking Number:</strong> <span id="modalTrackingNumber"></span></p>
                    </div>
                    <div class="info-section">
                        <h6>Order Items</h6>
                        <div id="modalOrderItems"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="order_id" id="statusOrderId">
                        
                        <div class="form-group">
                            <label>Order #<span id="statusOrderNumber"></span></label>
                        </div>
                        
                        <div class="form-group">
                            <label>Order Status</label>
                            <select name="order_status" id="orderStatusSelect" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tracking Number</label>
                            <input type="text" name="tracking_number" id="trackingNumberInput" class="form-control" placeholder="Enter tracking number">
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i> Customer will be notified via email and SMS about status change.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // View order details
            $('.view-order').click(function() {
                const orderId = $(this).data('order-id');
                
                $('#modalOrderNumber').text($(this).data('order-number'));
                $('#modalCustomerName').text($(this).data('customer-name'));
                $('#modalCustomerEmail').text($(this).data('customer-email'));
                $('#modalOrderDate').text($(this).data('created'));
                $('#modalOrderTotal').text($(this).data('total'));
                $('#modalPaymentMethod').text($(this).data('payment-method').toUpperCase());
                $('#modalPaymentStatus').html(getStatusBadge($(this).data('payment-status'), 'payment'));
                $('#modalOrderStatus').html(getStatusBadge($(this).data('order-status'), 'order'));
                $('#modalShippingAddress').text($(this).data('shipping-address'));
                $('#modalBillingAddress').text($(this).data('billing-address'));
                $('#modalTrackingNumber').text($(this).data('tracking-number') || 'Not provided');
                
                // Load order items
                $.ajax({
                    url: '../api/get-order-items.php',
                    method: 'POST',
                    data: { order_id: orderId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            let html = '<table class="table table-sm"><thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>';
                            response.items.forEach(function(item) {
                                html += '<tr>';
                                html += '<td>' + item.product_name + (item.variation_details ? '<br><small>' + item.variation_details + '</small>' : '') + '</td>';
                                html += '<td>' + item.quantity + '</td>';
                                html += '<td>' + item.price + '</td>';
                                html += '<td>' + item.total + '</td>';
                                html += '</tr>';
                            });
                            html += '</tbody></table>';
                            $('#modalOrderItems').html(html);
                        }
                    }
                });
            });
            
            // Edit status modal
            $('.edit-status').click(function() {
                $('#statusOrderId').val($(this).data('order-id'));
                $('#statusOrderNumber').text(' #' + $(this).data('order-number'));
                $('#orderStatusSelect').val($(this).data('current-status'));
                $('#trackingNumberInput').val($(this).data('tracking-number'));
            });
            
            function getStatusBadge(status, type) {
                let badgeClass = '';
                if (type === 'payment') {
                    badgeClass = 'payment-status-badge ' + status;
                } else {
                    badgeClass = 'status-badge ' + status;
                }
                return '<span class="' + badgeClass + '">' + status.charAt(0).toUpperCase() + status.slice(1) + '</span>';
            }
        });
    </script>
</body>
</html>

<?php
function sendOrderStatusEmail($email, $name, $orderNumber, $status) {
    $subject = "Order Status Update - #$orderNumber";
    $statusText = ucfirst($status);
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .status { display: inline-block; padding: 8px 16px; background: #28a745; color: white; border-radius: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Order Status Update</h2>
            </div>
            <div class='content'>
                <h3>Hello $name,</h3>
                <p>Your order #$orderNumber status has been updated to:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <span class='status'>$statusText</span>
                </div>
                <p>You can track your order by logging into your account.</p>
                <p>Thank you for shopping with us!</p>
            </div>
        </div>
    </body>
    </html>
    ";
    sendEmail($email, $subject, $body);
}
?>