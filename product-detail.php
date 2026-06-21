<?php
require_once 'includes/header.php';

// Get product ID
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$productId) {
    header('Location: ' . SITE_URL . 'product-list.php');
    exit();
}

// Get product details
$product = db_get_row("
    SELECT p.*, c.name as category_name, c.slug as category_slug 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.status = 1
", [$productId]);

if (!$product) {
    header('Location: ' . SITE_URL . 'product-list.php');
    exit();
}

$pageTitle = $product['name'] . ' - ' . SITE_NAME;

// Get product images
$images = db_get_rows("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order", [$productId]);

// Get product variations
$variations = db_get_rows("SELECT * FROM product_variations WHERE product_id = ? ORDER BY variation_name", [$productId]);

// Group variations by type
$variationsByType = [];
foreach ($variations as $variation) {
    $variationsByType[$variation['variation_name']][] = $variation;
}

// Get related products
$relatedProducts = db_get_rows("
    SELECT p.*, 
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p
    WHERE p.category_id = ? AND p.id != ? AND p.status = 1
    LIMIT 4
", [$product['category_id'], $productId]);

// Get reviews
$reviews = db_get_rows("
    SELECT r.*, u.name as user_name 
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? AND r.status = 'approved'
    ORDER BY r.created_at DESC
", [$productId]);

// Get review stats
$reviewStats = db_get_row("
    SELECT 
        COUNT(*) as total_reviews,
        AVG(rating) as avg_rating,
        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
        SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
        SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
        SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
        SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
    FROM reviews
    WHERE product_id = ? AND status = 'approved'
", [$productId]);

$avgRating = $reviewStats['avg_rating'] ? round($reviewStats['avg_rating'], 1) : 0;
$totalReviews = $reviewStats['total_reviews'];

// Check review eligibility (only delivered-order customers can review)
$userReviewed = false;
$canReview = false;
$hasDelivered = false;
$inWishlist = false;
if (isLoggedIn()) {
    $userId = getCurrentUserId();
    $userReviewed = userHasReviewedProduct($userId, $productId);
    $hasDelivered = userHasDeliveredProduct($userId, $productId);
    $canReview = userCanReviewProduct($userId, $productId);
    $wishlistRow = db_get_row("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", [$userId, $productId]);
    $inWishlist = (bool)$wishlistRow;
}
?>

<!-- ====================================================== -->
<!-- PRODUCT DETAIL PAGE -->
<!-- ====================================================== -->
<div class="product-detail-page">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="">Home</a></li>
                <li class="breadcrumb-item"><a href="product-list.php">Shop</a></li>
                <li class="breadcrumb-item"><a href="product-list.php?category=<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>

        <!-- Product Main Info -->
        <div class="product-main">
            <div class="row">
                <!-- Product Gallery -->
                <div class="col-md-6">
                    <div class="product-gallery">
                        <div class="main-image">
                            <img id="mainProductImage" 
                                 src="<?php echo !empty($images) ? resolveImageUrl($images[0]['image_url']) : SITE_URL . 'assets/images/placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="img-fluid">
                            <div class="image-zoom" id="imageZoom">
                                <i class="fas fa-search-plus"></i>
                            </div>
                        </div>
                        <div class="thumbnail-list">
                            <?php foreach ($images as $index => $image): ?>
                            <div class="thumbnail-item <?php echo $index === 0 ? 'active' : ''; ?>" data-image="<?php echo resolveImageUrl($image['image_url']); ?>">
                                <img src="<?php echo resolveImageUrl($image['image_url']); ?>" alt="Thumbnail <?php echo $index + 1; ?>">
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($images)): ?>
                            <div class="thumbnail-item active" data-image="assets/images/placeholder.jpg">
                                <img src="assets/images/placeholder.jpg" alt="Placeholder">
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Info -->
                <div class="col-md-6">
                    <div class="product-info">
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <div class="product-rating">
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= round($avgRating) ? 'active' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-value"><?php echo $avgRating; ?> out of 5</span>
                            <a href="#reviews" class="review-count">(<?php echo $totalReviews; ?> reviews)</a>
                        </div>
                        
                        <div class="product-price">
                            <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                            <span class="discount">
                                Save <?php echo formatPrice($product['compare_price'] - $product['price']); ?> 
                                (<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%)
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-stock">
                            <?php if ($product['stock'] > 0): ?>
                                <span class="in-stock">
                                    <i class="fas fa-check-circle"></i> In Stock 
                                    (<?php echo $product['stock']; ?> units available)
                                </span>
                            <?php else: ?>
                                <span class="out-of-stock">
                                    <i class="fas fa-times-circle"></i> Out of Stock
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-short-description">
                            <p><?php echo nl2br(htmlspecialchars($product['short_description'] ?: $product['description'])); ?></p>
                        </div>
                        
                        <!-- Variations -->
                        <?php foreach ($variationsByType as $type => $variationList): ?>
                        <div class="product-variation">
                            <label class="variation-label">Select <?php echo ucfirst($type); ?>:</label>
                            <div class="variation-options" data-type="<?php echo $type; ?>">
                                <?php foreach ($variationList as $variation): ?>
                                <button class="variation-btn <?php echo $type === 'color' ? 'color-btn' : ''; ?>" 
                                        data-variation-id="<?php echo $variation['id']; ?>"
                                        data-price-adjustment="<?php echo $variation['price_adjustment']; ?>"
                                        data-stock="<?php echo $variation['stock']; ?>">
                                    <?php if ($type === 'color'): ?>
                                    <span class="color-dot" style="background-color: <?php echo strtolower($variation['variation_value']); ?>"></span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($variation['variation_value']); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Quantity -->
                        <div class="product-quantity">
                            <label>Quantity:</label>
                            <div class="quantity-selector">
                                <button class="qty-btn minus" id="qtyMinus">-</button>
                                <input type="number" id="productQuantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                                <button class="qty-btn plus" id="qtyPlus">+</button>
                            </div>
                            <span class="stock-info"><?php echo $product['stock']; ?> pieces available</span>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="product-actions">
                            <?php if ($product['stock'] > 0): ?>
                            <button class="btn-add-to-cart-main" id="addToCartBtn">
                                <i class="fas fa-shopping-bag"></i> Add to Cart
                            </button>
                            <button class="btn-buy-now" id="buyNowBtn">
                                <i class="fas fa-bolt"></i> Buy Now
                            </button>
                            <?php else: ?>
                            <button class="btn-out-of-stock-main" disabled>
                                <i class="fas fa-times-circle"></i> Out of Stock
                            </button>
                            <?php endif; ?>
                            <button type="button" class="btn-wishlist wishlist-btn<?php echo $inWishlist ? ' active' : ''; ?>" id="wishlistBtn" data-product-id="<?php echo (int)$productId; ?>">
                                <i class="<?php echo $inWishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                                <?php echo $inWishlist ? 'In Wishlist' : 'Add to Wishlist'; ?>
                            </button>
                        </div>
                        
                        <!-- Product Meta -->
                        <div class="product-meta">
                            <div class="meta-item">
                                <i class="fas fa-tag"></i>
                                <span>SKU: <?php echo htmlspecialchars($product['sku']); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-folder"></i>
                                <span>Category: <a href="product-list.php?category=<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></span>
                            </div>
                        </div>
                        
                        <!-- Share -->
                        <div class="product-share">
                            <span>Share:</span>
                            <a href="#" class="share-link" data-platform="facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="share-link" data-platform="twitter"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="share-link" data-platform="pinterest"><i class="fab fa-pinterest"></i></a>
                            <a href="#" class="share-link" data-platform="whatsapp"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Tabs -->
        <div class="product-tabs">
            <ul class="nav nav-tabs" id="productTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab">
                        Description
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="specifications-tab" data-bs-toggle="tab" data-bs-target="#specifications" type="button" role="tab">
                        Specifications
                    </button>
                </li>
            </ul>
            <div class="tab-content" id="productTabContent">
                <!-- Description Tab -->
                <div class="tab-pane fade show active" id="description" role="tabpanel">
                    <div class="product-description">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </div>
                
                <!-- Specifications Tab -->
                <div class="tab-pane fade" id="specifications" role="tabpanel">
                    <div class="product-specifications">
                        <table class="specs-table">
                            <tr>
                                <th>Brand</th>
                                <td><?php echo SITE_NAME; ?></td>
                            </tr>
                            <tr>
                                <th>Model/SKU</th>
                                <td><?php echo htmlspecialchars($product['sku']); ?></td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Price</th>
                                <td><?php echo formatPrice($product['price']); ?></td>
                            </tr>
                            <?php if ($product['weight']): ?>
                            <tr>
                                <th>Weight</th>
                                <td><?php echo $product['weight']; ?> kg</td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Reviews Section (eBay / AliExpress style) -->
        <div class="product-reviews-block" id="reviews">
            <div class="reviews-block-header">
                <h2 class="section-title">Customer Reviews</h2>
                <span class="reviews-total-badge"><?php echo $totalReviews; ?> review<?php echo $totalReviews !== 1 ? 's' : ''; ?></span>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="review-summary">
                        <div class="summary-rating">
                            <div class="summary-score"><?php echo $avgRating; ?></div>
                            <div class="summary-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= round($avgRating) ? 'active' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="summary-count">Based on <?php echo $totalReviews; ?> verified purchase<?php echo $totalReviews !== 1 ? 's' : ''; ?></div>
                        </div>
                        <div class="rating-breakdown">
                            <?php
                            $ratings = [
                                5 => $reviewStats['five_star'],
                                4 => $reviewStats['four_star'],
                                3 => $reviewStats['three_star'],
                                2 => $reviewStats['two_star'],
                                1 => $reviewStats['one_star']
                            ];
                            foreach ($ratings as $star => $count):
                                $percentage = $totalReviews > 0 ? ($count / $totalReviews) * 100 : 0;
                            ?>
                            <div class="rating-bar-item">
                                <span class="rating-label"><?php echo $star; ?> <i class="fas fa-star"></i></span>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="rating-count"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="review-list">
                        <div class="review-list-header">
                            <?php if ($canReview): ?>
                            <button class="btn-write-review" data-bs-toggle="modal" data-bs-target="#writeReviewModal">
                                <i class="fas fa-pen"></i> Write a Review
                            </button>
                            <?php elseif (isLoggedIn() && $userReviewed): ?>
                            <span class="review-status-msg reviewed"><i class="fas fa-check-circle"></i> You reviewed this product</span>
                            <?php elseif (isLoggedIn() && !$hasDelivered): ?>
                            <span class="review-status-msg locked"><i class="fas fa-lock"></i> Only verified buyers (delivered orders) can review</span>
                            <?php elseif (!isLoggedIn()): ?>
                            <a href="<?php echo SITE_URL; ?>login.php?redirect=<?php echo urlencode('product-detail.php?id=' . $productId . '#reviews'); ?>" class="btn-write-review">
                                <i class="fas fa-sign-in-alt"></i> Login to Review
                            </a>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($reviews)): ?>
                        <div class="no-reviews">
                            <i class="fas fa-comment-dots"></i>
                            <p>No reviews yet. Verified buyers can be the first to review this product.</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                            <div class="review-card">
                                <div class="review-card-top">
                                    <div class="reviewer-info">
                                        <div class="reviewer-avatar"><?php echo strtoupper(substr($review['user_name'], 0, 1)); ?></div>
                                        <div>
                                            <strong><?php echo htmlspecialchars(maskReviewerName($review['user_name'])); ?></strong>
                                            <span class="verified-badge"><i class="fas fa-check-circle"></i> Verified Purchase</span>
                                            <div class="review-stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'active' : ''; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="review-date">
                                        <?php echo date('M j, Y', strtotime($review['created_at'])); ?>
                                    </div>
                                </div>
                                <?php if (!empty($review['title'])): ?>
                                <h4 class="review-title"><?php echo htmlspecialchars($review['title']); ?></h4>
                                <?php endif; ?>
                                <p class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                <div class="review-helpful">
                                    <button class="helpful-btn" data-review-id="<?php echo $review['id']; ?>">
                                        <i class="far fa-thumbs-up"></i> Helpful (<?php echo (int)$review['helpful_count']; ?>)
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($relatedProducts)): ?>
        <div class="related-products">
            <h3 class="section-title">You May Also Like</h3>
            <div class="row">
                <?php foreach ($relatedProducts as $related): ?>
                <div class="col-lg-3 col-md-4 col-6">
                    <div class="product-card">
                        <div class="product-image">
                            <a href="product-detail.php?id=<?php echo $related['id']; ?>">
                                <img src="<?php echo resolveImageUrl($related['primary_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($related['name']); ?>"
                                     class="img-fluid">
                            </a>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title">
                                <a href="product-detail.php?id=<?php echo $related['id']; ?>">
                                    <?php echo htmlspecialchars($related['name']); ?>
                                </a>
                            </h3>
                            <div class="product-price">
                                <span class="current-price"><?php echo formatPrice($related['price']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Write Review Modal -->
<div class="modal fade" id="writeReviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Write a Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="reviewForm">
                <div class="modal-body">
                    <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                    <div class="form-group">
                        <label>Rating <span class="text-danger">*</span></label>
                        <div class="rating-input">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="far fa-star rating-star" data-rating="<?php echo $i; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="reviewRating" required>
                    </div>
                    <div class="form-group">
                        <label>Review Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Your Review <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="comment" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let selectedVariations = {};
    let basePrice = <?php echo $product['price']; ?>;
    let currentPrice = basePrice;
    let selectedVariationIds = [];
    
    // Gallery thumbnail click
    $('.thumbnail-item').click(function() {
        let imageUrl = $(this).data('image');
        $('#mainProductImage').attr('src', imageUrl);
        $('.thumbnail-item').removeClass('active');
        $(this).addClass('active');
    });
    
    // Variation selection
    $('.variation-btn').click(function() {
        let type = $(this).closest('.variation-options').data('type');
        let variationId = $(this).data('variation-id');
        let priceAdjustment = parseFloat($(this).data('price-adjustment'));
        
        // Update selected variations
        selectedVariations[type] = variationId;
        selectedVariationIds.push(variationId);
        
        // Update UI
        $(this).closest('.variation-options').find('.variation-btn').removeClass('selected');
        $(this).addClass('selected');
        
        // Update price
        updatePrice();
    });
    
    function updatePrice() {
        let totalAdjustment = 0;
        $('.variation-btn.selected').each(function() {
            totalAdjustment += parseFloat($(this).data('price-adjustment'));
        });
        currentPrice = basePrice + totalAdjustment;
        $('.product-price .current-price').text(formatCurrency(currentPrice));
    }
    
    // Quantity selector
    $('#qtyMinus').click(function() {
        let qty = parseInt($('#productQuantity').val());
        if (qty > 1) {
            $('#productQuantity').val(qty - 1);
        }
    });
    
    $('#qtyPlus').click(function() {
        let qty = parseInt($('#productQuantity').val());
        let maxStock = <?php echo $product['stock']; ?>;
        if (qty < maxStock) {
            $('#productQuantity').val(qty + 1);
        } else {
            showToast('Maximum quantity available is ' + maxStock, 'error');
        }
    });
    
    $('#productQuantity').change(function() {
        let qty = parseInt($(this).val());
        let maxStock = <?php echo $product['stock']; ?>;
        if (qty < 1) {
            $(this).val(1);
        } else if (qty > maxStock) {
            $(this).val(maxStock);
            showToast('Maximum quantity available is ' + maxStock, 'error');
        }
    });
    
    // Add to cart
    $('#addToCartBtn').click(function() {
        let quantity = parseInt($('#productQuantity').val());
        let variationId = selectedVariationIds.length > 0 ? selectedVariationIds.join(',') : null;
        
        addToCart(<?php echo $productId; ?>, variationId, quantity);
    });
    
    // Buy now
    $('#buyNowBtn').click(function() {
        let quantity = parseInt($('#productQuantity').val());
        let variationId = selectedVariationIds.length > 0 ? selectedVariationIds.join(',') : null;
        
        // Add to cart and redirect to checkout
        $.ajax({
            url: SITE_URL + 'api/cart-ajax.php',
            method: 'POST',
            data: {
                action: 'add',
                product_id: <?php echo $productId; ?>,
                variation_id: variationId,
                quantity: quantity,
                redirect: true
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    window.location.href = SITE_URL + 'checkout.php';
                } else {
                    showToast(response.message, 'error');
                }
            }
        });
    });
    
    // Review form submission
    $('#reviewForm').submit(function(e) {
        e.preventDefault();
        
        let formData = $(this).serialize();
        
        $.ajax({
            url: SITE_URL + 'api/submit-review.php',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#writeReviewModal').modal('hide');
                    showToast('Review submitted successfully! It will appear after admin approval.', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showToast(response.message, 'error');
                }
            }
        });
    });
    
    // Star rating input
    $('.rating-star').hover(function() {
        let rating = $(this).data('rating');
        highlightStars(rating);
    });
    
    $('.rating-star').click(function() {
        let rating = $(this).data('rating');
        $('#reviewRating').val(rating);
        highlightStars(rating);
        $('.rating-star').addClass('selected');
    });
    
    function highlightStars(rating) {
        $('.rating-star').each(function() {
            let starRating = $(this).data('rating');
            if (starRating <= rating) {
                $(this).removeClass('far').addClass('fas');
            } else {
                $(this).removeClass('fas').addClass('far');
            }
        });
    }
    
    // Helpful button
    $('.helpful-btn').click(function() {
        let reviewId = $(this).data('review-id');
        let $btn = $(this);
        
        $.ajax({
            url: SITE_URL + 'api/review-helpful.php',
            method: 'POST',
            data: { review_id: reviewId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $btn.html('<i class="fas fa-thumbs-up"></i> Helpful (' + response.count + ')');
                    $btn.prop('disabled', true);
                    showToast('Thank you for your feedback!', 'success');
                }
            }
        });
    });
    
    // Share links
    $('.share-link').click(function(e) {
        e.preventDefault();
        let platform = $(this).data('platform');
        let url = encodeURIComponent(window.location.href);
        let title = encodeURIComponent('<?php echo addslashes($product['name']); ?>');
        let shareUrl = '';
        
        switch(platform) {
            case 'facebook':
                shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + url;
                break;
            case 'twitter':
                shareUrl = 'https://twitter.com/intent/tweet?url=' + url + '&text=' + title;
                break;
            case 'pinterest':
                shareUrl = 'https://pinterest.com/pin/create/button/?url=' + url + '&description=' + title;
                break;
            case 'whatsapp':
                shareUrl = 'https://wa.me/?text=' + title + ' ' + url;
                break;
        }
        
        window.open(shareUrl, '_blank', 'width=600,height=400');
    });
    
    // Image zoom
    $('#imageZoom').click(function() {
        // Open modal with zoomed image
        let modal = `
            <div class="modal fade zoom-modal" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body" style="text-align: center;">
                            <img src="${$('#mainProductImage').attr('src')}" class="img-fluid">
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('body').append(modal);
        $('.zoom-modal').modal('show');
        $('.zoom-modal').on('hidden.bs.modal', function() {
            $(this).remove();
        });
    });
});

function formatCurrency(amount) {
    return '<?php echo CURRENCY_SYMBOL; ?>' + amount.toFixed(2);
}
</script>

<style>
.product-detail-page {
    padding: 40px 0;
    background: #f8f9fc;
}

.product-gallery {
    position: sticky;
    top: 100px;
}

.main-image {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: white;
    margin-bottom: 20px;
}

.main-image img {
    width: 100%;
    cursor: zoom-in;
}

.image-zoom {
    position: absolute;
    bottom: 15px;
    right: 15px;
    background: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.thumbnail-list {
    display: flex;
    gap: 10px;
}

.thumbnail-item {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid transparent;
}

.thumbnail-item.active {
    border-color: #f77f00;
}

.thumbnail-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-info {
    background: white;
    border-radius: 16px;
    padding: 30px;
}

.product-title {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 15px;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.stars i {
    color: #ddd;
    font-size: 16px;
}

.stars i.active {
    color: #ffc107;
}

.product-price {
    margin-bottom: 20px;
}

.current-price {
    font-size: 32px;
    font-weight: 700;
    color: #f77f00;
}

.old-price {
    font-size: 18px;
    color: #999;
    text-decoration: line-through;
    margin-left: 10px;
}

.discount {
    display: inline-block;
    background: #ff4444;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 14px;
    margin-left: 10px;
}

.product-stock {
    margin-bottom: 20px;
}

.in-stock {
    color: #28a745;
}

.out-of-stock {
    color: #dc3545;
}

.variation-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.variation-btn {
    padding: 8px 16px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.variation-btn.selected {
    border-color: #f77f00;
    background: #fff3e0;
}

.color-btn {
    display: flex;
    align-items: center;
    gap: 8px;
}

.color-dot {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: inline-block;
}

.quantity-selector {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.qty-btn {
    width: 35px;
    height: 35px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 8px;
    cursor: pointer;
}

#productQuantity {
    width: 70px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 8px;
}

.product-actions {
    display: flex;
    gap: 15px;
    margin: 30px 0;
}

.btn-add-to-cart-main, .btn-buy-now, .btn-wishlist {
    flex: 1;
    padding: 12px;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-add-to-cart-main {
    background: #f77f00;
    color: white;
    border: none;
}

.btn-add-to-cart-main:hover {
    background: #e66a00;
}

.btn-buy-now {
    background: #28a745;
    color: white;
    border: none;
}

.btn-buy-now:hover {
    background: #218838;
}

.btn-wishlist {
    background: white;
    border: 1px solid #ddd;
}

.btn-wishlist:hover {
    border-color: #f77f00;
    color: #f77f00;
}

.product-reviews-block {
    background: white;
    border-radius: 16px;
    padding: 30px;
    margin-top: 30px;
    margin-bottom: 30px;
}

.reviews-block-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.reviews-block-header .section-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
}

.reviews-total-badge {
    background: #fff3e0;
    color: #f77f00;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
}

.review-count {
    color: #666;
    text-decoration: none;
}

.review-count:hover {
    color: #f77f00;
    text-decoration: underline;
}

.review-list-header {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
}

.btn-write-review {
    background: #f77f00;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-write-review:hover {
    background: #e66a00;
    color: white;
}

.review-status-msg {
    font-size: 14px;
    padding: 8px 14px;
    border-radius: 8px;
}

.review-status-msg.reviewed {
    background: #e8f5e9;
    color: #2e7d32;
}

.review-status-msg.locked {
    background: #fff3e0;
    color: #e65100;
}

.verified-badge {
    display: inline-block;
    font-size: 12px;
    color: #16a34a;
    margin-left: 8px;
}

.reviewer-info {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.reviewer-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #f77f00;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    flex-shrink: 0;
}

.review-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.no-reviews {
    text-align: center;
    padding: 40px 20px;
    color: #999;
}

.no-reviews i {
    font-size: 48px;
    margin-bottom: 15px;
    display: block;
}

.review-summary {
    background: #f8f9fc;
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    height: 100%;
}

.summary-score {
    font-size: 48px;
    font-weight: 700;
    color: #f77f00;
}

.rating-bar-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.rating-label {
    width: 50px;
}

.progress {
    flex: 1;
    height: 8px;
}

.progress-bar {
    background: #f77f00;
}

.review-card {
    background: white;
    border: 1px solid #eee;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
}

.review-stars i {
    color: #ffc107;
    font-size: 14px;
}

.review-title {
    font-size: 18px;
    margin-bottom: 10px;
}

.rating-input i {
    font-size: 30px;
    cursor: pointer;
    margin-right: 5px;
}

@media (max-width: 768px) {
    .product-gallery {
        position: static;
        margin-bottom: 30px;
    }
    
    .product-actions {
        flex-direction: column;
    }
    
    .review-card-top {
        flex-direction: column;
        gap: 10px;
    }

    .reviews-block-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>