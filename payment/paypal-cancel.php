<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get order ID from session
$orderId = isset($_SESSION['paypal_order_id']) ? $_SESSION['paypal_order_id'] : 0;

// Update order status if exists
if ($orderId) {
    // Get current order
    $order = db_get_row("SELECT id, user_id, order_number, order_status, payment_status, notes FROM orders WHERE id = ?", [$orderId]);
    
    if ($order && $order['payment_status'] != 'paid') {
        // Update order status to cancelled (only if not already paid)
        $cancelNote = 'Payment cancelled by customer via PayPal at ' . date('Y-m-d H:i:s');
        $existingNotes = trim((string)($order['notes'] ?? ''));
        $updatedNotes = $existingNotes !== '' ? ($existingNotes . PHP_EOL . $cancelNote) : $cancelNote;
        db_update('orders', [
            'order_status' => 'cancelled',
            'notes' => $updatedNotes,
            'updated_at' => date('Y-m-d H:i:s')
        ], "id = ?", [$orderId]);
        
        // Restore product stock after cancellation.
        $orderItems = db_get_rows("SELECT product_id, quantity FROM order_items WHERE order_id = ?", [$orderId]);
        foreach ($orderItems as $item) {
            $product = db_get_row("SELECT stock FROM products WHERE id = ?", [$item['product_id']]);
            if ($product) {
                db_update('products',
                    ['stock' => (int)$product['stock'] + (int)$item['quantity']],
                    "id = ?", [$item['product_id']]);
            }
        }
        
        // Create notification for user if logged in
        if ($order['user_id']) {
            db_insert('notifications', [
                'user_id' => $order['user_id'],
                'type' => 'payment',
                'title' => 'Payment Cancelled',
                'message' => 'Your PayPal payment for order #' . $order['order_number'] . ' was cancelled. You can try again or use another payment method.',
                'link' => SITE_URL . 'cart.php',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    // Clear PayPal session variables
    unset($_SESSION['paypal_order_id']);
    unset($_SESSION['paypal_payment_id']);
}

// Set error message for display
$_SESSION['payment_error'] = 'You cancelled the PayPal payment. No charges were made to your account.';

// Redirect to cart page
header('Location: ' . SITE_URL . 'cart.php');
exit();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Inter', sans-serif;
        }
        
        .cancelled-container {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: fadeInUp 0.6s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .cancelled-icon {
            font-size: 80px;
            color: #ffc107;
            margin-bottom: 20px;
        }
        
        h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #333;
        }
        
        p {
            color: #666;
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .info-box {
            background: #f8f9fc;
            border-radius: 12px;
            padding: 15px;
            margin: 25px 0;
            text-align: left;
        }
        
        .info-box p {
            margin: 8px 0;
            font-size: 14px;
        }
        
        .info-box i {
            color: #667eea;
            width: 25px;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
            transition: transform 0.3s;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-secondary-custom {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
            transition: transform 0.3s;
        }
        
        .btn-secondary-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .redirect-message {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .cancelled-container {
                padding: 25px;
            }
            
            .btn-primary-custom, .btn-secondary-custom {
                display: block;
                width: 100%;
            }
        }
    </style>
    <meta http-equiv="refresh" content="5;url=cart.php">
</head>
<body>
    <div class="cancelled-container">
        <div class="cancelled-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        
        <h2>Payment Cancelled</h2>
        <p>You have cancelled the PayPal payment process.</p>
        
        <div class="info-box">
            <p><i class="fas fa-info-circle"></i> No charges have been made to your account.</p>
            <p><i class="fas fa-shopping-cart"></i> Your cart items are still available.</p>
            <p><i class="fas fa-credit-card"></i> You can try again with PayPal or choose another payment method.</p>
        </div>
        
        <div>
            <a href="cart.php" class="btn-primary-custom">
                <i class="fas fa-arrow-left"></i> Return to Cart
            </a>
            <a href="checkout.php" class="btn-secondary-custom">
                <i class="fas fa-credit-card"></i> Try Again
            </a>
        </div>
        
        <div class="redirect-message">
            <i class="fas fa-clock"></i> Redirecting to cart in 5 seconds...
        </div>
    </div>
    
    <script>
        // Countdown timer
        let seconds = 5;
        const redirectMessage = document.querySelector('.redirect-message');
        
        const timer = setInterval(function() {
            seconds--;
            if (seconds >= 0) {
                redirectMessage.innerHTML = '<i class="fas fa-clock"></i> Redirecting to cart in ' + seconds + ' seconds...';
            }
            if (seconds <= 0) {
                clearInterval(timer);
            }
        }, 1000);
    </script>
</body>
</html>