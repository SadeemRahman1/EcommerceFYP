<link rel="stylesheet" href="../assets/css/style.css">
<script src="../assets/js/script.js"></script>
<?php
require_once '../config/db_connection.php';
requireLogin();

$pageTitle = 'My Wishlist';
$userId = getCurrentUserId();
$user = getCurrentUser();

$wishlistItems = db_get_rows("
    SELECT w.id AS wishlist_id,
           w.created_at AS saved_at,
           p.id,
           p.name,
           p.slug,
           p.price,
           p.compare_price,
           p.stock,
           p.status,
           COALESCE(AVG(r.rating), 0) AS avg_rating,
           COUNT(DISTINCT r.id) AS review_count,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS primary_image
    FROM wishlists w
    INNER JOIN products p ON w.product_id = p.id
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE w.user_id = ?
    GROUP BY w.id, p.id
    ORDER BY w.created_at DESC
", [$userId]);

require_once '../includes/header.php';
?>

<div class="wishlist-page py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h1 class="h3 mb-1">My Wishlist</h1>
                <p class="text-muted mb-0"><?php echo count($wishlistItems); ?> item(s) saved for <?php echo htmlspecialchars($user['name']); ?></p>
            </div>
            <a href="<?php echo SITE_URL; ?>product-list.php" class="btn btn-outline-primary">
                <i class="fas fa-shopping-bag"></i> Continue Shopping
            </a>
        </div>

        <?php if (empty($wishlistItems)): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5">
                    <i class="far fa-heart fs-1 text-muted mb-3"></i>
                    <h3 class="h5">Your wishlist is empty</h3>
                    <p class="text-muted">Save products you love and they will appear here.</p>
                    <a href="<?php echo SITE_URL; ?>product-list.php" class="btn btn-primary mt-2">Browse Products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4" id="wishlistGrid">
                <?php foreach ($wishlistItems as $item): ?>
                    <?php
                    $isActive = (int)$item['status'] === 1;
                    $outOfStock = (int)$item['stock'] <= 0;
                    $imageUrl = resolveImageUrl($item['primary_image']);
                    ?>
                    <div class="col-md-6 col-lg-4 wishlist-item" data-product-id="<?php echo (int)$item['id']; ?>">
                        <div class="card h-100 shadow-sm border-0 wishlist-card">
                            <div class="position-relative">
                                <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$item['id']; ?>">
                                    <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         class="card-img-top wishlist-card-img">
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-light wishlist-remove-btn"
                                        data-product-id="<?php echo (int)$item['id']; ?>"
                                        title="Remove from wishlist">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php if (!$isActive): ?>
                                    <span class="badge bg-secondary position-absolute top-0 start-0 m-2">Unavailable</span>
                                <?php elseif ($outOfStock): ?>
                                    <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h3 class="h6 card-title mb-2">
                                    <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$item['id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </a>
                                </h3>
                                <div class="mb-2">
                                    <?php
                                    $avgRating = (int)round($item['avg_rating']);
                                    for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $avgRating ? 'text-warning' : 'text-muted'; ?>" style="font-size:12px;"></i>
                                    <?php endfor; ?>
                                    <small class="text-muted">(<?php echo (int)$item['review_count']; ?>)</small>
                                </div>
                                <div class="mb-3">
                                    <strong class="text-primary"><?php echo formatPrice($item['price']); ?></strong>
                                    <?php if (!empty($item['compare_price']) && $item['compare_price'] > $item['price']): ?>
                                        <del class="text-muted ms-2"><?php echo formatPrice($item['compare_price']); ?></del>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted mb-3">Saved <?php echo date('M d, Y', strtotime($item['saved_at'])); ?></small>
                                <div class="mt-auto d-grid gap-2">
                                    <?php if ($isActive && !$outOfStock): ?>
                                        <button type="button"
                                                class="btn btn-primary btn-sm add-to-cart-wishlist"
                                                data-product-id="<?php echo (int)$item['id']; ?>">
                                            <i class="fas fa-shopping-cart"></i> Add to Cart
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-secondary btn-sm" disabled>
                                            <?php echo !$isActive ? 'Not Available' : 'Out of Stock'; ?>
                                        </button>
                                    <?php endif; ?>
                                    <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$item['id']; ?>"
                                       class="btn btn-outline-secondary btn-sm">View Product</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.wishlist-card-img {
    height: 220px;
    object-fit: cover;
}
.wishlist-remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    border-radius: 50%;
    width: 34px;
    height: 34px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}
.wishlist-icon {
    position: relative;
}
</style>

<script>
$(document).ready(function() {
    $('.wishlist-remove-btn').on('click', function() {
        const productId = $(this).data('product-id');
        const $card = $(this).closest('.wishlist-item');

        $.ajax({
            url: SITE_URL + 'api/wishlist-ajax.php',
            method: 'POST',
            global: false,
            data: { action: 'remove', product_id: productId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $card.fadeOut(300, function() {
                        $(this).remove();
                        if ($('.wishlist-item').length === 0) {
                            location.reload();
                        }
                    });
                    if (typeof updateWishlistCount === 'function') {
                        updateWishlistCount(response.count);
                    }
                    showToast('Removed from wishlist', 'info');
                } else {
                    showToast(response.message || 'Could not remove item', 'error');
                }
            }
        });
    });

    $('.add-to-cart-wishlist').on('click', function() {
        const productId = $(this).data('product-id');
        const $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: SITE_URL + 'api/cart-ajax.php',
            method: 'POST',
            global: false,
            data: { action: 'add', product_id: productId, quantity: 1 },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('Added to cart!', 'success');
                    if (typeof updateCartCount === 'function') {
                        updateCartCount();
                    }
                } else {
                    showToast(response.message || 'Could not add to cart', 'error');
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
