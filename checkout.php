<?php
require_once 'config/db_connection.php';

$pageTitle = 'Checkout';

// Checkout is only for authenticated customers.
if (!isLoggedIn()) {
    header('Location: ' . SITE_URL . 'login.php?redirect=' . urlencode(SITE_URL . 'checkout.php'));
    exit();
}

// Redirect if cart is empty
$cartItems = [];
$subtotal = 0;
$totalItems = 0;

$cartItems = db_get_rows("
    SELECT c.*, p.name, p.slug, p.price, p.stock,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
           pv.variation_value as variation_detail, pv.price_adjustment
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN product_variations pv ON c.variation_id = pv.id
    WHERE c.user_id = ?
", [getCurrentUserId()]);

if (empty($cartItems)) {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $totalItems += $item['quantity'];
}

// Calculate totals
$discountAmount = isset($_SESSION['coupon_discount']) ? (float)$_SESSION['coupon_discount'] : 0;
$discountAmount = min($discountAmount, $subtotal);
$payableSubtotal = max(0, $subtotal - $discountAmount);
$shippingCharge = $payableSubtotal > 100 ? 0 : 10;
$taxAmount = $payableSubtotal * 0.1;
$grandTotal = $payableSubtotal + $shippingCharge + $taxAmount;

// Get user addresses if logged in
$savedAddresses = [];
if (isLoggedIn()) {
    $savedAddresses = db_get_rows("SELECT * FROM addresses WHERE user_id = ?", [getCurrentUserId()]);
}

// Process checkout
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = sanitize($_POST['payment_method'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $emailAddress = sanitize($_POST['email'] ?? '');
    $phoneNumber = sanitize($_POST['phone'] ?? '');
    $shippingAddress = sanitize($_POST['shipping_address'] ?? '');
    $billingAddress = sanitize($_POST['billing_address'] ?? '');
    $shippingCity = sanitize($_POST['shipping_city'] ?? '');
    $shippingState = sanitize($_POST['shipping_state'] ?? '');
    $shippingZip = sanitize($_POST['shipping_zip'] ?? '');
    $shippingCountry = sanitize($_POST['shipping_country'] ?? 'USA');
    $sameAsShipping = isset($_POST['same_as_shipping']) ? true : false;
    
    if ($sameAsShipping) {
        $billingAddress = $shippingAddress;
    }
    
    if (empty($fullName)) $errors[] = 'Please enter full name';
    if (empty($emailAddress)) $errors[] = 'Please enter email address';
    if (empty($phoneNumber)) $errors[] = 'Please enter phone number';
    if (empty($shippingAddress)) $errors[] = 'Please enter shipping address';
    if (empty($shippingCity)) $errors[] = 'Please enter city';
    if (empty($shippingState)) $errors[] = 'Please enter state';
    if (empty($shippingZip)) $errors[] = 'Please enter zip code';
    if (empty($paymentMethod)) $errors[] = 'Please select payment method';
    
    if (empty($errors)) {
        // Validate stock right before order creation to prevent overselling.
        foreach ($cartItems as $item) {
            $product = db_get_row("SELECT stock FROM products WHERE id = ?", [$item['product_id']]);
            if (!$product || (int)$product['stock'] < (int)$item['quantity']) {
                $errors[] = 'Some items in your cart are out of stock. Please review your cart.';
                break;
            }
        }
    }

    if (empty($errors)) {
        // Create order
        $orderNumber = generateOrderNumber();
        $fullShippingAddress = "$shippingAddress, $shippingCity, $shippingState $shippingZip, $shippingCountry";
        $fullBillingAddress = $sameAsShipping ? $fullShippingAddress : "$billingAddress, $shippingCity, $shippingState $shippingZip, $shippingCountry";
        
        $orderData = [
            'user_id' => getCurrentUserId(),
            'order_number' => $orderNumber,
            'guest_email' => null,
            'guest_name' => null,
            'total_amount' => $subtotal,
            'discount_amount' => $discountAmount,
            'shipping_charge' => $shippingCharge,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentMethod === 'cod' ? 'pending' : 'pending',
            'order_status' => 'pending',
            'shipping_address' => $fullShippingAddress . ", Phone: $phoneNumber",
            'billing_address' => $fullBillingAddress,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $orderId = db_insert('orders', $orderData);
        
        if ($orderId) {
            // Save order items
            foreach ($cartItems as $item) {
                db_insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'variation_details' => $item['variation_detail'] ?? null,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['price'] * $item['quantity']
                ]);
            }
            
            // Save coupon usage
            if (isset($_SESSION['coupon_id'])) {
                db_insert('coupon_usage', [
                    'coupon_id' => $_SESSION['coupon_id'],
                    'user_id' => isLoggedIn() ? getCurrentUserId() : null,
                    'order_id' => $orderId,
                    'used_at' => date('Y-m-d H:i:s')
                ]);
            }
            
            // Redirect based on payment method
            if ($paymentMethod === 'stripe') {
                $_SESSION['stripe_order_id'] = $orderId;
                header('Location: ' . SITE_URL . 'payment/stripe-init.php');
                exit();
            } elseif ($paymentMethod === 'paypal') {
                $_SESSION['paypal_order_id'] = $orderId;
                header('Location: ' . SITE_URL . 'payment/paypal-init.php');
                exit();
            } else {
                // COD / bank-transfer: stock is already adjusted by DB trigger on order item insert.
                db_delete('cart', "user_id = ?", [getCurrentUserId()]);
                unset($_SESSION['coupon']);
                unset($_SESSION['coupon_discount']);
                unset($_SESSION['coupon_id']);

                if ($emailAddress) {
                    sendOrderConfirmationEmail($emailAddress, $orderNumber, $grandTotal);
                }

                $_SESSION['last_order_id'] = $orderId;
                header('Location: ' . SITE_URL . 'order-success.php?id=' . $orderId);
                exit();
            }
        }
    }
}

function sendOrderConfirmationEmail($email, $orderNumber, $total) {
    $subject = "Order Confirmation - #$orderNumber";
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .order-details { background: white; padding: 15px; border-radius: 8px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Order Confirmed!</h2>
            </div>
            <div class='content'>
                <h3>Thank you for your order!</h3>
                <p>Your order #$orderNumber has been received and is being processed.</p>
                <div class='order-details'>
                    <p><strong>Order Total:</strong> " . formatPrice($total) . "</p>
                    <p><strong>Status:</strong> Pending</p>
                </div>
                <p>You can track your order status in your account dashboard.</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    sendEmail($email, $subject, $body);
}

require_once 'includes/header.php';
?>

<!-- ====================================================== -->
<!-- CHECKOUT PAGE -->
<!-- ====================================================== -->
<div class="checkout-page">
    <div class="container">
        <h1 class="checkout-title">Checkout</h1>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-lg-8">
                <form method="POST" id="checkoutForm">
                    <!-- Shipping Information -->
                    <div class="checkout-section">
                        <h3><i class="fas fa-truck"></i> Shipping Information</h3>
                        
                        <?php if (isLoggedIn() && !empty($savedAddresses)): ?>
                        <div class="saved-addresses">
                            <label>Select Saved Address</label>
                            <select class="form-control" id="savedAddressSelect">
                                <option value="">-- Select a saved address --</option>
                                <?php foreach ($savedAddresses as $address): ?>
                                <option value="<?php echo $address['id']; ?>"
                                        data-address="<?php echo htmlspecialchars($address['address_line1']); ?>"
                                        data-city="<?php echo htmlspecialchars($address['city']); ?>"
                                        data-state="<?php echo htmlspecialchars($address['state']); ?>"
                                        data-zip="<?php echo htmlspecialchars($address['zip_code']); ?>"
                                        data-country="<?php echo htmlspecialchars($address['country']); ?>">
                                    <?php echo htmlspecialchars($address['address_line1'] . ', ' . $address['city'] . ', ' . $address['state'] . ' ' . $address['zip_code']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo isLoggedIn() ? htmlspecialchars(getCurrentUser()['name']) : ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo isLoggedIn() ? htmlspecialchars(getCurrentUser()['email']) : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone"
                                   value="<?php echo isLoggedIn() ? htmlspecialchars((string)(getCurrentUser()['phone'] ?? '')) : ''; ?>"
                                   placeholder="Enter your phone number" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Street Address <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="shipping_address" id="shippingAddress" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>City <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="shipping_city" id="shippingCity" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>State <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="shipping_state" id="shippingState" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Zip Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="shipping_zip" id="shippingZip" required>
                                    <small class="text-muted d-block mt-1" id="zipLookupStatus"></small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Country</label>
                            <select class="form-control" name="shipping_country" id="shippingCountry">
                                <option value="USA">United States</option>
                                <option value="Canada">Canada</option>
                                <option value="UK">United Kingdom</option>
                                <option value="Australia">Australia</option>
                            </select>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="sameAsShipping" name="same_as_shipping" checked>
                            <label class="form-check-label" for="sameAsShipping">
                                Billing address same as shipping address
                            </label>
                        </div>
                    </div>
                    
                    <!-- Billing Information (Hidden by default) -->
                    <div class="checkout-section" id="billingSection" style="display: none;">
                        <h3><i class="fas fa-file-invoice"></i> Billing Information</h3>
                        <div class="form-group">
                            <label>Billing Address</label>
                            <input type="text" class="form-control" name="billing_address">
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <label>
                                    <input type="radio" name="payment_method" value="cod" data-method="cod">
                                    <div class="payment-method-content">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <div>
                                            <strong>Cash on Delivery</strong>
                                            <small>Pay when you receive the order</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="payment-method">
                                <label>
                                    <input type="radio" name="payment_method" value="stripe" data-method="stripe">
                                    <div class="payment-method-content">
                                        <i class="fab fa-stripe"></i>
                                        <div>
                                            <strong>Credit/Debit Card (Stripe)</strong>
                                            <small>Secure payment via Stripe</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="payment-method">
                                <label>
                                    <input type="radio" name="payment_method" value="paypal" data-method="paypal">
                                    <div class="payment-method-content">
                                        <i class="fab fa-paypal"></i>
                                        <div>
                                            <strong>PayPal</strong>
                                            <small>Pay with your PayPal account</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="payment-method">
                                <label>
                                    <input type="radio" name="payment_method" value="bank_transfer" data-method="bank">
                                    <div class="payment-method-content">
                                        <i class="fas fa-university"></i>
                                        <div>
                                            <strong>Bank Transfer</strong>
                                            <small>Direct bank transfer</small>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Bank Transfer Details -->
                        <div id="bankDetails" class="bank-details" style="display: none;">
                            <div class="alert alert-info">
                                <h5>Bank Transfer Details:</h5>
                                <p><strong>Bank:</strong> Chase Bank</p>
                                <p><strong>Account Name:</strong> <?php echo SITE_NAME; ?></p>
                                <p><strong>Account Number:</strong> 1234567890</p>
                                <p><strong>Routing Number:</strong> 021000021</p>
                                <p><strong>SWIFT Code:</strong> CHASUS33</p>
                                <p class="mt-2">Please use your order number as reference when making the transfer.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Notes -->
                    <div class="checkout-section">
                        <h3><i class="fas fa-pen"></i> Order Notes (Optional)</h3>
                        <textarea class="form-control" name="order_notes" rows="3" 
                                  placeholder="Special instructions for delivery..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-place-order" id="placeOrderBtn">
                        Place Order <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
            </div>
            
            <div class="col-lg-4">
                <!-- Order Summary -->
                <div class="order-summary">
                    <h3>Your Order</h3>
                    
                    <div class="order-items">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="order-item">
                            <div class="order-item-image">
                                <img src="<?php echo resolveImageUrl($item['image'] ?? '', SITE_URL . 'assets/images/placeholder.jpg'); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="order-item-details">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <?php if ($item['variation_detail']): ?>
                                <small><?php echo htmlspecialchars($item['variation_detail']); ?></small>
                                <?php endif; ?>
                                <div class="order-item-meta">
                                    <span class="quantity">Qty: <?php echo $item['quantity']; ?></span>
                                    <span class="price"><?php echo formatPrice($item['price']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal (<?php echo $totalItems; ?> items)</span>
                            <span><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        
                        <?php if ($discountAmount > 0): ?>
                        <div class="summary-row discount">
                            <span>Discount</span>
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
                            <span>Total</span>
                            <span><?php echo formatPrice($grandTotal); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Toggle billing section
    $('#sameAsShipping').change(function() {
        if ($(this).is(':checked')) {
            $('#billingSection').slideUp();
        } else {
            $('#billingSection').slideDown();
        }
    });
    
    // Payment method selection
    $('input[name="payment_method"]').change(function() {
        let method = $(this).data('method');
        if (method === 'bank') {
            $('#bankDetails').slideDown();
        } else {
            $('#bankDetails').slideUp();
        }
    });
    
    // Load saved address
    $('#savedAddressSelect').change(function() {
        let selected = $(this).find('option:selected');
        if (selected.val()) {
            $('#shippingAddress').val(selected.data('address'));
            $('#shippingCity').val(selected.data('city'));
            $('#shippingState').val(selected.data('state'));
            $('#shippingZip').val(selected.data('zip'));
        }
    });

    async function lookupPostalAddress(postalCode, country) {
        const cleaned = (postalCode || '').trim().replace(/\s+/g, '');
        if (!cleaned) return null;

        const countryMap = {
            'USA': { code: 'us', minLen: 5, maxLen: 10 },
            'Canada': { code: 'ca', minLen: 6, maxLen: 7 },
            'UK': { code: 'gb', minLen: 5, maxLen: 8 },
            'Australia': { code: 'au', minLen: 4, maxLen: 4 }
        };

        const selectedCountry = countryMap[country] || countryMap['USA'];
        if (cleaned.length < selectedCountry.minLen || cleaned.length > selectedCountry.maxLen) {
            return null;
        }

        const endpoint = `https://api.zippopotam.us/${selectedCountry.code}/${encodeURIComponent(cleaned)}`;
        const response = await fetch(endpoint);
        if (!response.ok) {
            return null;
        }

        const data = await response.json();
        if (!data.places || !data.places.length) {
            return null;
        }

        return {
            city: data.places[0]['place name'] || '',
            state: data.places[0]['state abbreviation'] || data.places[0]['state'] || ''
        };
    }

    async function autofillCityStateFromZip() {
        const $status = $('#zipLookupStatus');
        const zip = $('#shippingZip').val();
        const country = $('#shippingCountry').val();

        if (!zip || zip.trim().length < 4) {
            $status.text('');
            return;
        }

        $status.text('Checking postal code...');
        try {
            const result = await lookupPostalAddress(zip, country);
            if (result) {
                $('#shippingCity').val(result.city);
                $('#shippingState').val(result.state);
                $status.text('City and state updated automatically.');
            } else {
                $status.text('Postal code not found. Please enter city/state manually.');
            }
        } catch (error) {
            $status.text('Could not auto-detect location right now.');
        }
    }

    let zipLookupTimer;
    $('#shippingZip').on('input', function() {
        clearTimeout(zipLookupTimer);
        zipLookupTimer = setTimeout(autofillCityStateFromZip, 500);
    });

    $('#shippingCountry').on('change', function() {
        if ($('#shippingZip').val().trim().length >= 4) {
            autofillCityStateFromZip();
        }
    });
    
    // Form validation and submission
    $('#checkoutForm').submit(function(e) {
        let isValid = true;
        let selectedPayment = $('input[name="payment_method"]:checked').val();
        let phone = $('input[name="phone"]').val().trim();
        
        if (!selectedPayment) {
            showToast('Please select a payment method', 'error');
            isValid = false;
        }

        if (!window.validatePhone(phone)) {
            showToast('Please enter a valid phone number', 'error');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        } else {
            $('#placeOrderBtn').html('<i class="fas fa-spinner fa-spin"></i> Processing...');
            $('#placeOrderBtn').prop('disabled', true);
        }
    });
});
</script>

<style>
.checkout-page {
    padding: 60px 0;
    background: #f8f9fc;
    min-height: 100vh;
}

.checkout-title {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 30px;
}

.checkout-section {
    background: white;
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 25px;
}

.checkout-section h3 {
    font-size: 18px;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.checkout-section h3 i {
    color: #f77f00;
    margin-right: 10px;
}

.saved-addresses {
    margin-bottom: 20px;
}

.payment-methods {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.payment-method label {
    display: block;
    cursor: pointer;
    border: 1px solid #eee;
    border-radius: 12px;
    padding: 15px;
    transition: all 0.3s;
    margin: 0;
}

.payment-method label:hover {
    border-color: #f77f00;
}

.payment-method input[type="radio"] {
    display: none;
}

.payment-method input[type="radio"]:checked + .payment-method-content {
    color: #f77f00;
}

.payment-method input[type="radio"]:checked ~ label {
    border-color: #f77f00;
    background: #fff3e0;
}

.payment-method-content {
    display: flex;
    align-items: center;
    gap: 15px;
}

.payment-method-content i {
    font-size: 32px;
}

.payment-method-content strong {
    display: block;
}

.bank-details {
    margin-top: 20px;
}

.btn-place-order {
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 16px;
    transition: transform 0.3s;
}

.btn-place-order:hover {
    transform: translateY(-2px);
    color: white;
}

.order-summary {
    background: white;
    border-radius: 16px;
    padding: 25px;
    position: sticky;
    top: 100px;
}

.order-summary h3 {
    font-size: 20px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.order-items {
    max-height: 400px;
    overflow-y: auto;
    margin-bottom: 20px;
}

.order-item {
    display: flex;
    gap: 15px;
    padding: 10px 0;
    border-bottom: 1px solid #f0f0f0;
}

.order-item-image {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
}

.order-item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.order-item-details {
    flex: 1;
}

.order-item-details h4 {
    font-size: 14px;
    margin: 0 0 5px 0;
}

.order-item-meta {
    display: flex;
    justify-content: space-between;
    margin-top: 8px;
    font-size: 13px;
}

.quantity {
    color: #666;
}

.price {
    font-weight: 600;
    color: #f77f00;
}

.summary-totals {
    border-top: 1px solid #eee;
    padding-top: 15px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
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

@media (max-width: 768px) {
    .checkout-page {
        padding: 30px 15px;
    }
    
    .order-summary {
        position: static;
        margin-top: 25px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>