<?php
require_once 'includes/header.php';

$pageTitle = 'Order Success - Thank You';

// Get order ID from URL
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$orderId) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

// Get order details with safe ownership check for customer/guest.
if (isLoggedIn()) {
    $order = db_get_row("
        SELECT o.*, u.name as user_name, u.email as user_email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ", [$orderId, getCurrentUserId()]);
} else {
    $lastOrderId = isset($_SESSION['last_order_id']) ? (int)$_SESSION['last_order_id'] : 0;
    $order = db_get_row("
        SELECT o.*, NULL as user_name, o.guest_email as user_email
        FROM orders o
        WHERE o.id = ? AND o.user_id IS NULL
    ", [$orderId]);
    if (!$order || $lastOrderId !== $orderId) {
        $order = null;
    }
}

if (!$order) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

// Get order items
$orderItems = db_get_rows("
    SELECT oi.*, p.id as product_id, p.slug
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
", [$orderId]);

// Get estimated delivery date
$estimatedDelivery = date('F j, Y', strtotime($order['created_at'] . ' + 7 days'));

// Generate invoice PDF link
$invoiceLink = SITE_URL . "generate-invoice.php?id=" . $orderId;

// Send order confirmation notification (if not already sent)
$notificationSent = isset($_SESSION['order_notification_sent']) ? $_SESSION['order_notification_sent'] : false;
if (!$notificationSent && $order['user_id']) {
    // Create notification for user
    db_insert('notifications', [
        'user_id' => $order['user_id'],
        'type' => 'order',
        'title' => 'Order Confirmed',
        'message' => 'Your order #' . $order['order_number'] . ' has been confirmed and is being processed.',
        'link' => SITE_URL . 'customer/orders.php?id=' . $orderId,
        'created_at' => date('Y-m-d H:i:s')
    ]);
    $_SESSION['order_notification_sent'] = true;
}
?>

<!-- ====================================================== -->
<!-- ORDER SUCCESS PAGE -->
<!-- ====================================================== -->
<div class="order-success-page">
    <div class="container">
        <!-- Success Message -->
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Thank You for Your Order!</h1>
            <p>Your order has been successfully placed and is being processed.</p>
            <div class="order-number">
                Order #: <strong><?php echo $order['order_number']; ?></strong>
            </div>
        </div>

        <!-- Order Status -->
        <div class="order-status-tracker">
            <h3>Order Status</h3>
            <div class="status-timeline">
                <div class="status-step <?php echo in_array($order['order_status'], ['pending', 'confirmed', 'processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="status-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="status-label">Order Placed</div>
                    <div class="status-date"><?php echo date('M j', strtotime($order['created_at'])); ?></div>
                </div>
                <div class="status-step <?php echo in_array($order['order_status'], ['confirmed', 'processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="status-icon">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="status-label">Confirmed</div>
                </div>
                <div class="status-step <?php echo in_array($order['order_status'], ['processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="status-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="status-label">Processing</div>
                </div>
                <div class="status-step <?php echo in_array($order['order_status'], ['shipped', 'delivered']) ? 'completed' : ''; ?>">
                    <div class="status-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="status-label">Shipped</div>
                </div>
                <div class="status-step <?php echo $order['order_status'] == 'delivered' ? 'completed' : ''; ?>">
                    <div class="status-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="status-label">Delivered</div>
                </div>
            </div>
            
            <?php if ($order['tracking_number']): ?>
            <div class="tracking-info">
                <i class="fas fa-map-marker-alt"></i>
                <span>Tracking Number: <strong><?php echo $order['tracking_number']; ?></strong></span>
                <a href="#" class="track-link">Track Order <i class="fas fa-external-link-alt"></i></a>
            </div>
            <?php endif; ?>
            
            <div class="estimated-delivery">
                <i class="fas fa-calendar-alt"></i>
                <span>Estimated Delivery: <strong><?php echo $estimatedDelivery; ?></strong></span>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- Order Items -->
                <div class="order-summary-card">
                    <h3>Order Summary</h3>
                    <div class="table-responsive">
                        <table class="order-items-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="order-product">
                                            <div class="order-product-name">
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                                <?php if ($item['variation_details']): ?>
                                                <small><?php echo htmlspecialchars($item['variation_details']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo formatPrice($item['price']); ?></td>
                                    <td><?php echo formatPrice($item['total']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                </tr>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Discount:</strong></td>
                                    <td class="discount">-<?php echo formatPrice($order['discount_amount']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Shipping:</strong></td>
                                    <td><?php echo $order['shipping_charge'] > 0 ? formatPrice($order['shipping_charge']) : 'Free'; ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Tax:</strong></td>
                                    <td><?php echo formatPrice($order['tax_amount']); ?></td>
                                </tr>
                                <tr class="grand-total">
                                    <td colspan="3" class="text-end"><strong>Grand Total:</strong></td>
                                    <td><strong><?php echo formatPrice($order['grand_total']); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Shipping & Billing Information -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-card">
                            <h3><i class="fas fa-truck"></i> Shipping Address</h3>
                            <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-card">
                            <h3><i class="fas fa-file-invoice"></i> Billing Address</h3>
                            <p><?php echo nl2br(htmlspecialchars($order['billing_address'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Order Information -->
                <div class="info-card">
                    <h3>Order Information</h3>
                    <div class="info-row">
                        <span>Order Date:</span>
                        <strong><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></strong>
                    </div>
                    <div class="info-row">
                        <span>Payment Method:</span>
                        <strong><?php echo strtoupper(str_replace('_', ' ', $order['payment_method'])); ?></strong>
                    </div>
                    <div class="info-row">
                        <span>Payment Status:</span>
                        <span class="badge <?php echo $order['payment_status'] == 'paid' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span>Order Status:</span>
                        <span class="badge <?php echo getOrderStatusBadgeClass($order['order_status']); ?>">
                            <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="action-buttons">
                    <a href="<?php echo $invoiceLink; ?>" class="btn-invoice" target="_blank">
                        <i class="fas fa-download"></i> Download Invoice (PDF)
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                    <a href="customer/orders.php" class="btn-orders">
                        <i class="fas fa-history"></i> View All Orders
                    </a>
                    <?php endif; ?>
                    
                    <a href="product-list.php" class="btn-shop">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                </div>

                <!-- Need Help -->
                <div class="help-card">
                    <i class="fas fa-headset"></i>
                    <h4>Need Help?</h4>
                    <p>If you have any questions about your order, please contact our customer support.</p>
                    <a href="contact.php" class="btn-help">
                        Contact Support <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Email Confirmation Message -->
        <div class="email-confirmation">
            <i class="fas fa-envelope"></i>
            <p>A confirmation email has been sent to <strong><?php echo htmlspecialchars($order['user_email'] ?: 'your email'); ?></strong></p>
            <small>Didn't receive the email? <a href="#">Resend confirmation</a></small>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Track order view for analytics
    if (typeof gtag !== 'undefined') {
        gtag('event', 'purchase', {
            'transaction_id': '<?php echo $order['order_number']; ?>',
            'value': <?php echo $order['grand_total']; ?>,
            'currency': 'USD',
            'items': <?php echo json_encode(array_map(function($item) {
                return ['id' => $item['product_id'], 'name' => $item['product_name'], 'quantity' => $item['quantity']];
            }, $orderItems)); ?>
        });
    }
    
    // Resend confirmation email
    $('.email-confirmation a').click(function(e) {
        e.preventDefault();
        $.ajax({
            url: SITE_URL + 'api/resend-order-email.php',
            method: 'POST',
            data: { order_id: <?php echo $orderId; ?> },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('Confirmation email resent successfully!', 'success');
                } else {
                    showToast('Failed to resend email. Please try again.', 'error');
                }
            }
        });
    });
});

function getOrderStatusBadgeClass($status) {
    switch($status) {
        case 'pending': return 'badge-warning';
        case 'confirmed': return 'badge-info';
        case 'processing': return 'badge-primary';
        case 'shipped': return 'badge-info';
        case 'delivered': return 'badge-success';
        case 'cancelled': return 'badge-danger';
        default: return 'badge-secondary';
    }
}
</script>

<style>
.order-success-page {
    padding: 60px 0;
    background: #f8f9fc;
    min-height: 100vh;
}

.success-header {
    text-align: center;
    margin-bottom: 40px;
}

.success-icon {
    font-size: 80px;
    color: #28a745;
    margin-bottom: 20px;
}

.success-header h1 {
    font-size: 32px;
    margin-bottom: 10px;
}

.order-number {
    margin-top: 15px;
    font-size: 18px;
}

.order-status-tracker {
    background: white;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
}

.order-status-tracker h3 {
    margin-bottom: 20px;
}

.status-timeline {
    display: flex;
    justify-content: space-between;
    margin-bottom: 30px;
    position: relative;
}

.status-timeline::before {
    content: '';
    position: absolute;
    top: 25px;
    left: 0;
    right: 0;
    height: 2px;
    background: #e0e0e0;
    z-index: 1;
}

.status-step {
    text-align: center;
    position: relative;
    z-index: 2;
    flex: 1;
}

.status-icon {
    width: 50px;
    height: 50px;
    background: white;
    border: 2px solid #e0e0e0;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    background: white;
    position: relative;
}

.status-step.completed .status-icon {
    border-color: #28a745;
    background: #28a745;
    color: white;
}

.status-step.completed .status-icon i {
    color: white;
}

.status-label {
    font-size: 12px;
    font-weight: 500;
}

.status-date {
    font-size: 11px;
    color: #999;
    margin-top: 5px;
}

.tracking-info, .estimated-delivery {
    padding: 10px;
    background: #f8f9fc;
    border-radius: 8px;
    margin-bottom: 10px;
}

.tracking-info i, .estimated-delivery i {
    margin-right: 10px;
    color: #f77f00;
}

.track-link {
    float: right;
    color: #f77f00;
    text-decoration: none;
}

.order-summary-card {
    background: white;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
}

.order-summary-card h3 {
    margin-bottom: 20px;
}

.order-items-table {
    width: 100%;
}

.order-items-table th,
.order-items-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.order-items-table tfoot td {
    border-bottom: none;
    padding: 8px 12px;
}

.order-items-table .grand-total td {
    border-top: 2px solid #eee;
    padding-top: 15px;
    font-size: 18px;
}

.discount {
    color: #28a745;
}

.info-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
}

.info-card h3 {
    font-size: 16px;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.info-card h3 i {
    color: #f77f00;
    margin-right: 8px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
}

.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
}

.badge-success {
    background: #28a745;
    color: white;
}

.badge-warning {
    background: #ffc107;
    color: #333;
}

.badge-info {
    background: #17a2b8;
    color: white;
}

.badge-primary {
    background: #007bff;
    color: white;
}

.badge-danger {
    background: #dc3545;
    color: white;
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 20px;
}

.btn-invoice, .btn-orders, .btn-shop {
    padding: 12px;
    text-align: center;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.btn-invoice {
    background: #f77f00;
    color: white;
}

.btn-invoice:hover {
    background: #e66a00;
    color: white;
}

.btn-orders {
    background: #6c757d;
    color: white;
}

.btn-orders:hover {
    background: #5a6268;
    color: white;
}

.btn-shop {
    background: #28a745;
    color: white;
}

.btn-shop:hover {
    background: #218838;
    color: white;
}

.help-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 16px;
    padding: 25px;
    text-align: center;
}

.help-card i {
    font-size: 48px;
    margin-bottom: 15px;
}

.help-card h4 {
    margin-bottom: 10px;
}

.help-card p {
    margin-bottom: 20px;
    opacity: 0.9;
}

.btn-help {
    display: inline-block;
    background: white;
    color: #667eea;
    padding: 10px 20px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 500;
}

.btn-help:hover {
    transform: translateY(-2px);
}

.email-confirmation {
    text-align: center;
    margin-top: 40px;
    padding: 20px;
    background: white;
    border-radius: 16px;
}

.email-confirmation i {
    font-size: 32px;
    color: #f77f00;
    margin-bottom: 10px;
}

@media (max-width: 768px) {
    .status-timeline {
        flex-direction: column;
        gap: 20px;
    }
    
    .status-timeline::before {
        display: none;
    }
    
    .status-step {
        display: flex;
        align-items: center;
        gap: 15px;
        text-align: left;
    }
    
    .status-icon {
        margin: 0;
    }
}
</style>

<?php
function getOrderStatusBadgeClass($status) {
    switch($status) {
        case 'pending': return 'badge-warning';
        case 'confirmed': return 'badge-info';
        case 'processing': return 'badge-primary';
        case 'shipped': return 'badge-info';
        case 'delivered': return 'badge-success';
        case 'cancelled': return 'badge-danger';
        default: return 'badge-secondary';
    }
}
?>

<?php require_once 'includes/footer.php'; ?>