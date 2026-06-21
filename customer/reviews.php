<link rel="stylesheet" href="../assets/css/style.css">
<script src="../assets/js/script.js"></script>
<?php
require_once '../config/db_connection.php';
requireLogin();

$pageTitle = 'My Reviews';
$userId = getCurrentUserId();

$reviews = db_get_rows("
    SELECT r.*, p.name as product_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as product_image
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
", [$userId]);

$reviewableProducts = db_get_rows("
    SELECT DISTINCT p.id, p.name,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as product_image
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE o.user_id = ?
      AND o.order_status = 'delivered'
      AND o.payment_status = 'paid'
      AND p.id NOT IN (SELECT product_id FROM reviews WHERE user_id = ?)
    ORDER BY o.created_at DESC
", [$userId, $userId]);

require_once '../includes/header.php';
?>

<div class="reviews-page py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h1 class="h3 mb-0">My Reviews</h1>
            <a href="<?php echo SITE_URL; ?>customer/orders.php" class="btn btn-outline-primary">
                <i class="fas fa-box"></i> My Orders
            </a>
        </div>

        <?php if (!empty($reviewableProducts)): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-pen text-warning"></i> Products Ready to Review</h5>
                <small class="text-muted">Only delivered products can be reviewed</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($reviewableProducts as $product): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="d-flex align-items-center gap-3 p-3 border rounded">
                            <img src="<?php echo resolveImageUrl($product['product_image']); ?>"
                                 alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                                 class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                            <div class="flex-grow-1">
                                <div class="fw-semibold small"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$product['id']; ?>#reviews"
                                   class="btn btn-sm btn-primary mt-1">
                                    Write Review
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
                <i class="fas fa-star fs-1 text-muted mb-3"></i>
                <h3 class="h5">No reviews yet</h3>
                <p class="text-muted">After your order is delivered, you can review products here.</p>
                <a href="<?php echo SITE_URL; ?>customer/orders.php" class="btn btn-primary">View My Orders</a>
            </div>
        </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                    <div class="d-flex gap-3 flex-wrap">
                        <img src="<?php echo resolveImageUrl($review['product_image']); ?>"
                             alt="<?php echo htmlspecialchars($review['product_name']); ?>"
                             class="rounded" style="width: 80px; height: 80px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div>
                                    <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$review['product_id']; ?>#reviews"
                                       class="fw-semibold text-decoration-none">
                                        <?php echo htmlspecialchars($review['product_name']); ?>
                                    </a>
                                    <div class="my-1">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="badge rounded-pill bg-<?php
                                    echo $review['status'] === 'approved' ? 'success' : ($review['status'] === 'pending' ? 'warning text-dark' : 'danger');
                                ?> text-capitalize">
                                    <?php echo htmlspecialchars($review['status']); ?>
                                </span>
                            </div>
                            <?php if (!empty($review['title'])): ?>
                            <h6 class="mt-2 mb-1"><?php echo htmlspecialchars($review['title']); ?></h6>
                            <?php endif; ?>
                            <p class="text-muted mb-1"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
