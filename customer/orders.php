<?php
require_once '../config/db_connection.php';
requireLogin();

$pageTitle = 'My Orders';
$userId = getCurrentUserId();

$statusFilter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');

$where = ["o.user_id = ?"];
$params = [$userId];

if ($statusFilter !== '') {
    $where[] = "o.order_status = ?";
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = "(o.order_number LIKE ?)";
    $params[] = '%' . $search . '%';
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

$orders = db_get_rows("
    SELECT o.*,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o
    $whereClause
    ORDER BY o.created_at DESC
", $params);

require_once '../includes/header.php';
?>

<div class="orders-page py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h1 class="h3 mb-0">My Orders</h1>
            <a href="<?php echo SITE_URL; ?>product-list.php" class="btn btn-outline-primary">
                <i class="fas fa-shopping-bag"></i> Continue Shopping
            </a>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="search"
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Search by order number">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">All statuses</option>
                            <?php foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-primary">Filter Orders</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="fas fa-box-open fs-1 text-muted mb-3"></i>
                    <h3 class="h5">No orders found</h3>
                    <p class="text-muted mb-0">Try changing filters or place your first order.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <?php
                $items = db_get_rows("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC", [$order['id']]);
                ?>
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                            <div>
                                <div class="fw-semibold">Order #<?php echo htmlspecialchars($order['order_number']); ?></div>
                                <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge rounded-pill bg-light text-dark border text-capitalize me-2">
                                    <?php echo htmlspecialchars($order['payment_status']); ?>
                                </span>
                                <span class="badge rounded-pill order-status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>">
                                    <?php echo ucfirst(htmlspecialchars($order['order_status'])); ?>
                                </span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><strong>Items:</strong> <?php echo (int)$order['item_count']; ?></div>
                            <div class="col-md-4"><strong>Total:</strong> <?php echo formatPrice($order['grand_total']); ?></div>
                            <div class="col-md-4"><strong>Payment:</strong> <?php echo strtoupper(htmlspecialchars($order['payment_method'])); ?></div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Variation</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $canReviewItem = $order['order_status'] === 'delivered'
                                            && $order['payment_status'] === 'paid'
                                            && !userHasReviewedProduct($userId, (int)$item['product_id']);
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$item['product_id']; ?>">
                                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                                </a>
                                                <?php if ($canReviewItem): ?>
                                                <div class="mt-1">
                                                    <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$item['product_id']; ?>#reviews"
                                                       class="badge bg-warning text-dark text-decoration-none">
                                                        <i class="fas fa-star"></i> Write Review
                                                    </a>
                                                </div>
                                                <?php elseif ($order['order_status'] === 'delivered' && userHasReviewedProduct($userId, (int)$item['product_id'])): ?>
                                                <div class="mt-1">
                                                    <span class="badge bg-success"><i class="fas fa-check"></i> Reviewed</span>
                                                </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($item['variation_details'] ?? '-')); ?></td>
                                            <td class="text-center"><?php echo (int)$item['quantity']; ?></td>
                                            <td class="text-end"><?php echo formatPrice($item['price']); ?></td>
                                            <td class="text-end"><?php echo formatPrice($item['total']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2 flex-wrap">
                            <a class="btn btn-outline-secondary btn-sm"
                               href="<?php echo SITE_URL; ?>customer/generate-invoice.php?id=<?php echo (int)$order['id']; ?>">
                                <i class="fas fa-eye"></i> View Invoice
                            </a>
                            <a class="btn btn-primary btn-sm"
                               href="<?php echo SITE_URL; ?>customer/generate-invoice.php?id=<?php echo (int)$order['id']; ?>&download=1">
                                <i class="fas fa-download"></i> Download Invoice
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.order-status-badge {
    color: #fff;
}
.status-pending { background: #f59e0b; }
.status-confirmed { background: #3b82f6; }
.status-processing { background: #6366f1; }
.status-shipped { background: #0ea5e9; }
.status-delivered { background: #16a34a; }
.status-cancelled { background: #ef4444; }
</style>

<?php require_once '../includes/footer.php'; ?>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="../assets/js/script.js"></script>