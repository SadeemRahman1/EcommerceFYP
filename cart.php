<?php
require_once 'includes/header.php';

$pageTitle = 'Shopping Cart';

// Initialize cart if not exists
if (!isset($_SESSION['cart']) && !isLoggedIn()) {
    $_SESSION['cart'] = [];
}

// Process cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update' && isset($_POST['cart_id']) && isset($_POST['quantity'])) {
        $cartId = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        if (isLoggedIn()) {
            if ($quantity > 0) {
                db_update('cart', ['quantity' => $quantity, 'updated_at' => date('Y-m-d H:i:s')], "id = ? AND user_id = ?", [$cartId, getCurrentUserId()]);
            } else {
                db_delete('cart', "id = ? AND user_id = ?", [$cartId, getCurrentUserId()]);
            }
        } else {
            if (isset($_SESSION['cart'][$cartId])) {
                if ($quantity > 0) {
                    $_SESSION['cart'][$cartId]['quantity'] = $quantity;
                } else {
                    unset($_SESSION['cart'][$cartId]);
                }
            }
        }
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
    
    if ($action === 'remove' && isset($_POST['cart_id'])) {
        $cartId = (int)$_POST['cart_id'];
        
        if (isLoggedIn()) {
            db_delete('cart', "id = ? AND user_id = ?", [$cartId, getCurrentUserId()]);
        } else {
            unset($_SESSION['cart'][$cartId]);
        }
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
    
    if ($action === 'apply_coupon' && isset($_POST['coupon_code'])) {
        $couponCode = strtoupper(sanitize($_POST['coupon_code']));
        validateCoupon($couponCode);
    }
    
    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        unset($_SESSION['coupon_discount']);
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
}

// Get cart items
$cartItems = [];
$subtotal = 0;
$totalItems = 0;

if (isLoggedIn()) {
    // Get cart from database
    $cartItems = db_get_rows("
        SELECT c.*, p.name, p.slug, p.price, p.compare_price,
               (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
               pv.variation_value as variation_detail
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN product_variations pv ON c.variation_id = pv.id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ", [getCurrentUserId()]);
    
    foreach ($cartItems as &$item) {
        $itemPrice = $item['price'];
        if ($item['variation_id']) {
            $variation = db_get_row("SELECT price_adjustment FROM product_variations WHERE id = ?", [$item['variation_id']]);
            if ($variation) {
                $itemPrice += $variation['price_adjustment'];
            }
        }
        $item['actual_price'] = $itemPrice;
        $itemTotal = $itemPrice * $item['quantity'];
        $subtotal += $itemTotal;
        $totalItems += $item['quantity'];
    }
} else {
    // Get cart from session
    foreach (($_SESSION['cart'] ?? []) as $cartId => $item) {
        $product = db_get_row("SELECT p.*, (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image FROM products p WHERE id = ?", [$item['product_id']]);
        if ($product) {
            $itemPrice = $product['price'];
            $variationDetail = '';
            if ($item['variation_id']) {
                $variation = db_get_row("SELECT variation_value, price_adjustment FROM product_variations WHERE id = ?", [$item['variation_id']]);
                if ($variation) {
                    $itemPrice += $variation['price_adjustment'];
                    $variationDetail = $variation['variation_value'];
                }
            }
            $cartItems[] = [
                'id' => $cartId,
                'product_id' => $product['id'],
                'name' => $product['name'],
                'slug' => $product['slug'],
                'price' => $product['price'],
                'actual_price' => $itemPrice,
                'quantity' => $item['quantity'],
                'image' => $product['image'],
                'variation_id' => $item['variation_id'],
                'variation_detail' => $variationDetail
            ];
            $subtotal += $itemPrice * $item['quantity'];
            $totalItems += $item['quantity'];
        }
    }
}

// Calculate totals
$discountAmount = 0;
$couponCode = '';
$couponDiscount = 0;

if (isset($_SESSION['coupon']) && isset($_SESSION['coupon_discount'])) {
    $couponCode = $_SESSION['coupon'];
    $couponDiscount = (float)$_SESSION['coupon_discount'];
    $discountAmount = min($couponDiscount, $subtotal);
}

$payableSubtotal = max(0, $subtotal - $discountAmount);
$shippingCharge = $payableSubtotal > 100 ? 0 : 10;
$taxAmount = $payableSubtotal * 0.1; // 10% tax
$grandTotal = $payableSubtotal + $shippingCharge + $taxAmount;

// Function to validate coupon
function validateCoupon($code) {
    $coupon = db_get_row("SELECT * FROM coupons WHERE code = ? AND status = 1 AND expiry_date > NOW()", [$code]);
    
    if (!$coupon) {
        $_SESSION['cart_error'] = 'Invalid or expired coupon code.';
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
    
    // Check minimum cart value
    $subtotal = getCartSubtotal();
    if ($subtotal < $coupon['min_cart_value']) {
        $_SESSION['cart_error'] = 'Minimum cart value of ' . formatPrice($coupon['min_cart_value']) . ' required for this coupon.';
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
    
    // Check usage limit
    if ($coupon['usage_limit'] && $coupon['used_count'] >= $coupon['usage_limit']) {
        $_SESSION['cart_error'] = 'This coupon has reached its usage limit.';
        header('Location: ' . SITE_URL . 'cart.php');
        exit();
    }
    
    // Calculate discount
    if ($coupon['type'] === 'percentage') {
        $discount = ($subtotal * $coupon['value']) / 100;
        if ($coupon['max_discount'] && $discount > $coupon['max_discount']) {
            $discount = $coupon['max_discount'];
        }
    } else {
        $discount = $coupon['value'];
    }
    
    $_SESSION['coupon'] = $coupon['code'];
    $_SESSION['coupon_discount'] = $discount;
    $_SESSION['coupon_id'] = $coupon['id'];
    $_SESSION['cart_success'] = 'Coupon applied successfully!';
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

function getCartSubtotal() {
    $subtotal = 0;
    if (isLoggedIn()) {
        $items = db_get_rows("
            SELECT c.*, p.price 
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?", [getCurrentUserId()]);
        foreach ($items as $item) {
            $price = $item['price'];
            if ($item['variation_id']) {
                $variation = db_get_row("SELECT price_adjustment FROM product_variations WHERE id = ?", [$item['variation_id']]);
                if ($variation) {
                    $price += $variation['price_adjustment'];
                }
            }
            $subtotal += $price * $item['quantity'];
        }
    } else {
        foreach (($_SESSION['cart'] ?? []) as $item) {
            $product = db_get_row("SELECT price FROM products WHERE id = ?", [$item['product_id']]);
            if ($product) {
                $price = $product['price'];
                if ($item['variation_id']) {
                    $variation = db_get_row("SELECT price_adjustment FROM product_variations WHERE id = ?", [$item['variation_id']]);
                    if ($variation) {
                        $price += $variation['price_adjustment'];
                    }
                }
                $subtotal += $price * $item['quantity'];
            }
        }
    }
    return $subtotal;
}
?>

<!-- ====================================================== -->
<!-- SHOPPING CART PAGE -->
<!-- ====================================================== -->
<div class="cart-page">
    <div class="container">
        <h1 class="cart-title">Shopping Cart</h1>
        
        <?php if (isset($_SESSION['cart_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo $_SESSION['cart_success']; unset($_SESSION['cart_success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['cart_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['cart_error']; unset($_SESSION['cart_error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (empty($cartItems)): ?>
        <!-- Empty Cart -->
        <div class="empty-cart">
            <div class="empty-cart-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any items to your cart yet.</p>
            <a href="product-list.php" class="btn-continue-shopping">
                <i class="fas fa-arrow-left"></i> Continue Shopping
            </a>
        </div>
        <?php else: ?>
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Cart Items -->
                <div class="cart-items">
                    <div class="cart-header">
                        <div class="row">
                            <div class="col-5">Product</div>
                            <div class="col-2 text-center">Price</div>
                            <div class="col-3 text-center">Quantity</div>
                            <div class="col-2 text-end">Total</div>
                        </div>
                    </div>
                    
                    <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item">
                        <div class="row align-items-center">
                            <div class="col-5">
                                <div class="cart-product">
                                    <div class="cart-product-image">
                                        <img src="<?php echo resolveImageUrl($item['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </div>
                                    <div class="cart-product-info">
                                        <h4>
                                            <a href="product-detail.php?id=<?php echo $item['product_id']; ?>">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h4>
                                        <?php if ($item['variation_detail']): ?>
                                        <p class="cart-product-variation">
                                            Variation: <?php echo htmlspecialchars($item['variation_detail']); ?>
                                        </p>
                                        <?php endif; ?>
                                        <button class="cart-remove-btn" data-cart-id="<?php echo $item['id']; ?>">
                                            <i class="fas fa-trash-alt"></i> Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-2 text-center">
                                <div class="cart-price"><?php echo formatPrice($item['actual_price']); ?></div>
                            </div>
                            <div class="col-3 text-center">
                                <form method="POST" class="cart-quantity-form" data-cart-id="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <div class="quantity-selector">
                                        <button type="button" class="qty-btn minus" data-id="<?php echo $item['id']; ?>">-</button>
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="99" class="qty-input" data-id="<?php echo $item['id']; ?>">
                                        <button type="button" class="qty-btn plus" data-id="<?php echo $item['id']; ?>">+</button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-2 text-end">
                                <div class="cart-item-total">
                                    <?php echo formatPrice($item['actual_price'] * $item['quantity']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Continue Shopping Link -->
                <div class="continue-shopping">
                    <a href="product-list.php">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal (<?php echo $totalItems; ?> items)</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <?php if ($discountAmount > 0): ?>
                    <div class="summary-row discount">
                        <span>Discount <small>(<?php echo htmlspecialchars($couponCode); ?>)</small></span>
                        <span>-<?php echo formatPrice($discountAmount); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span><?php echo $shippingCharge > 0 ? formatPrice($shippingCharge) : 'Free'; ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Tax (10%)</span>
                        <span><?php echo formatPrice($taxAmount); ?></span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Grand Total</span>
                        <span><?php echo formatPrice($grandTotal); ?></span>
                    </div>
                    
                    <!-- Coupon Code -->
                    <div class="coupon-section">
                        <h4>Apply Coupon</h4>
                        <form method="POST" class="coupon-form">
                            <input type="hidden" name="action" value="apply_coupon">
                            <div class="input-group">
                                <input type="text" name="coupon_code" class="form-control" 
                                       placeholder="Enter coupon code" value="<?php echo htmlspecialchars($couponCode); ?>">
                                <button type="submit" class="btn-apply-coupon">
                                    <?php echo $couponCode ? 'Change' : 'Apply'; ?>
                                </button>
                            </div>
                        </form>
                        <?php if ($couponCode): ?>
                        <form method="POST" class="remove-coupon-form">
                            <input type="hidden" name="action" value="remove_coupon">
                            <button type="submit" class="btn-remove-coupon">
                                <i class="fas fa-times"></i> Remove Coupon
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Checkout Button -->
                    <a href="checkout.php" class="btn-checkout">
                        Proceed to Checkout <i class="fas fa-arrow-right"></i>
                    </a>
                    
                    <!-- Payment Methods -->
                    <div class="payment-methods-info">
                        <p>We accept:</p>
                        <div class="payment-icons">
                            <i class="fab fa-cc-visa"></i>
                            <i class="fab fa-cc-mastercard"></i>
                            <i class="fab fa-cc-amex"></i>
                            <i class="fab fa-cc-paypal"></i>
                            <i class="fab fa-apple-pay"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Quantity update handlers
    $('.qty-btn').click(function() {
        let id = $(this).data('id');
        let input = $(`.qty-input[data-id="${id}"]`);
        let currentVal = parseInt(input.val());
        let newVal = currentVal;
        
        if ($(this).hasClass('minus') && currentVal > 1) {
            newVal = currentVal - 1;
        } else if ($(this).hasClass('plus') && currentVal < 99) {
            newVal = currentVal + 1;
        }
        
        if (newVal !== currentVal) {
            input.val(newVal);
            // Submit the form to update cart
            let form = $(`.cart-quantity-form[data-cart-id="${id}"]`);
            let formData = form.serialize();
            
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: formData,
                success: function() {
                    location.reload();
                }
            });
        }
    });
    
    // Manual quantity input change
    $('.qty-input').change(function() {
        let id = $(this).data('id');
        let form = $(`.cart-quantity-form[data-cart-id="${id}"]`);
        let formData = form.serialize();
        
        $.ajax({
            url: window.location.href,
            method: 'POST',
            data: formData,
            success: function() {
                location.reload();
            }
        });
    });
    
    // Remove item
    $('.cart-remove-btn').click(function() {
        if (confirm('Are you sure you want to remove this item from your cart?')) {
            let cartId = $(this).data('cart-id');
            
            $.ajax({
                url: window.location.href,
                method: 'POST',
                data: {
                    action: 'remove',
                    cart_id: cartId
                },
                success: function() {
                    location.reload();
                }
            });
        }
    });
});
</script>

<style>
.cart-page {
    padding: 60px 0;
    background: #f8f9fc;
    min-height: 100vh;
}

.cart-title {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 30px;
    color: #333;
}

.empty-cart {
    text-align: center;
    padding: 80px 20px;
    background: white;
    border-radius: 16px;
}

.empty-cart-icon {
    font-size: 80px;
    color: #ccc;
    margin-bottom: 20px;
}

.empty-cart h3 {
    font-size: 24px;
    margin-bottom: 10px;
}

.empty-cart p {
    color: #666;
    margin-bottom: 30px;
}

.btn-continue-shopping {
    display: inline-block;
    background: #f77f00;
    color: white;
    padding: 12px 30px;
    border-radius: 40px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-continue-shopping:hover {
    background: #e66a00;
    color: white;
}

.cart-items {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 20px;
}

.cart-header {
    background: #f8f9fc;
    padding: 15px 20px;
    font-weight: 600;
    border-bottom: 1px solid #eee;
}

.cart-item {
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-product {
    display: flex;
    gap: 15px;
}

.cart-product-image {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
}

.cart-product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-product-info h4 {
    font-size: 16px;
    margin: 0 0 5px 0;
}

.cart-product-info h4 a {
    color: #333;
    text-decoration: none;
}

.cart-product-info h4 a:hover {
    color: #f77f00;
}

.cart-product-variation {
    font-size: 13px;
    color: #666;
    margin-bottom: 8px;
}

.cart-remove-btn {
    background: none;
    border: none;
    color: #dc3545;
    font-size: 13px;
    cursor: pointer;
    padding: 0;
}

.cart-remove-btn:hover {
    text-decoration: underline;
}

.cart-price, .cart-item-total {
    font-weight: 500;
}

.cart-item-total {
    font-weight: 600;
    color: #f77f00;
}

.quantity-selector {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.qty-btn {
    width: 30px;
    height: 30px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
}

.qty-input {
    width: 50px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 5px;
}

.continue-shopping {
    margin-top: 20px;
}

.continue-shopping a {
    color: #666;
    text-decoration: none;
}

.continue-shopping a:hover {
    color: #f77f00;
}

.cart-summary {
    background: white;
    border-radius: 16px;
    padding: 25px;
    position: sticky;
    top: 100px;
}

.cart-summary h3 {
    font-size: 20px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    color: #666;
}

.summary-row.total {
    border-top: 2px solid #eee;
    margin-top: 10px;
    padding-top: 15px;
    font-size: 18px;
    font-weight: 700;
    color: #333;
}

.summary-row.discount {
    color: #28a745;
}

.coupon-section {
    margin: 20px 0;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.coupon-section h4 {
    font-size: 14px;
    margin-bottom: 10px;
}

.coupon-form .input-group {
    margin-bottom: 10px;
}

.btn-apply-coupon {
    background: #f77f00;
    color: white;
    border: none;
    padding: 0 20px;
    border-radius: 8px;
    cursor: pointer;
}

.btn-remove-coupon {
    background: none;
    border: none;
    color: #dc3545;
    font-size: 13px;
    cursor: pointer;
}

.btn-checkout {
    display: block;
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-align: center;
    padding: 14px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    margin-top: 20px;
    transition: transform 0.3s;
}

.btn-checkout:hover {
    transform: translateY(-2px);
    color: white;
}

.payment-methods-info {
    margin-top: 20px;
    text-align: center;
}

.payment-methods-info p {
    font-size: 12px;
    color: #999;
    margin-bottom: 10px;
}

.payment-icons {
    display: flex;
    justify-content: center;
    gap: 10px;
    font-size: 24px;
    color: #999;
}

@media (max-width: 768px) {
    .cart-header {
        display: none;
    }
    
    .cart-product {
        margin-bottom: 15px;
    }
    
    .cart-item .row {
        flex-direction: column;
    }
    
    .cart-item .col-5, .cart-item .col-2, .cart-item .col-3, .cart-item .col-2 {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .cart-item .text-center, .cart-item .text-end {
        text-align: left !important;
    }
    
    .quantity-selector {
        justify-content: flex-start;
    }
    
    .cart-summary {
        position: static;
        margin-top: 20px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>