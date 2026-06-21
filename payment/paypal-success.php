<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get PayPal parameters
$paymentId = isset($_GET['paymentId']) ? sanitize($_GET['paymentId']) : '';
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';
$payerId = isset($_GET['PayerID']) ? sanitize($_GET['PayerID']) : '';

// Check if we have the PayPal order ID from session
if (!isset($_SESSION['paypal_payment_id']) || !isset($_SESSION['paypal_order_id'])) {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

$paypalOrderId = $_SESSION['paypal_payment_id'];
$orderId = $_SESSION['paypal_order_id'];

// Get order details
$order = db_get_row("SELECT * FROM orders WHERE id = ?", [$orderId]);

if (!$order || $order['payment_status'] == 'paid') {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

// PayPal configuration
$paypalClientId = getSetting('paypal_client_id', 'xxxxxxxxxxxxx');
$paypalSecret = getSetting('paypal_secret', 'xxxxxxxxxxxxx');
$paypalMode = getSetting('paypal_mode', 'sandbox');

// Set PayPal API URL
if ($paypalMode === 'live') {
    $paypalApiUrl = 'https://api-m.paypal.com';
} else {
    $paypalApiUrl = 'https://api-m.sandbox.paypal.com';
}

// Function to capture PayPal payment
function capturePayPalPayment($orderId, $apiUrl, $clientId, $secret) {
    // Get access token
    $auth = base64_encode($clientId . ':' . $secret);
    $ch = curl_init($apiUrl . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . $auth,
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    
    $response = curl_exec($ch);
    $tokenData = json_decode($response, true);
    curl_close($ch);
    
    if (!isset($tokenData['access_token'])) {
        error_log("PayPal token error: " . print_r($tokenData, true));
        return null;
    }
    
    $accessToken = $tokenData['access_token'];
    
    // Capture the payment
    $ch = curl_init($apiUrl . '/v2/checkout/orders/' . $orderId . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    
    $response = curl_exec($ch);
    $captureResult = json_decode($response, true);
    curl_close($ch);
    
    return $captureResult;
}

// Capture the payment
$captureResult = capturePayPalPayment($paypalOrderId, $paypalApiUrl, $paypalClientId, $paypalSecret);

if ($captureResult && isset($captureResult['status']) && $captureResult['status'] === 'COMPLETED') {
    // Payment successful - update order
    db_update('orders', [
        'payment_status' => 'paid',
        'payment_id' => $paymentId,
        'updated_at' => date('Y-m-d H:i:s')
    ], "id = ?", [$orderId]);
    
    // Get updated order
    $order = db_get_row("SELECT * FROM orders WHERE id = ?", [$orderId]);
    
    // Send order confirmation email
    $userEmail = $order['guest_email'];
    $userName = 'Customer';
    if ($order['user_id']) {
        $user = db_get_row("SELECT email, name FROM users WHERE id = ?", [$order['user_id']]);
        if ($user) {
            $userEmail = $user['email'];
            $userName = $user['name'];
        }
    }
    
    // Send confirmation email
    sendPaymentConfirmationEmail($userEmail, $userName, $order['order_number'], $order['grand_total']);

    // Stock is already adjusted by DB trigger on order item insert.
    if ($order['user_id']) {
        db_delete('cart', "user_id = ?", [$order['user_id']]);
    }
    
    // Create notification for user
    if ($order['user_id']) {
        db_insert('notifications', [
            'user_id' => $order['user_id'],
            'type' => 'payment',
            'title' => 'Payment Successful',
            'message' => 'Your PayPal payment for order #' . $order['order_number'] . ' has been received.',
            'link' => SITE_URL . 'customer/order-detail.php?id=' . $order['id'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    // Clear session data
    unset($_SESSION['paypal_order_id']);
    unset($_SESSION['paypal_payment_id']);
    unset($_SESSION['cart']);
    unset($_SESSION['coupon']);
    unset($_SESSION['coupon_discount']);
    unset($_SESSION['coupon_id']);
    $_SESSION['last_order_id'] = $order['id'];
    
    // Redirect to order success page
    header('Location: ' . SITE_URL . 'order-success.php?id=' . $order['id']);
    exit();
    
} else {
    // Payment failed
    error_log("PayPal capture failed: " . print_r($captureResult, true));
    
    // Update order status to failed
    db_update('orders', [
        'payment_status' => 'failed',
        'order_status' => 'cancelled',
        'updated_at' => date('Y-m-d H:i:s')
    ], "id = ?", [$orderId]);
    
    // Set error message
    $_SESSION['payment_error'] = 'PayPal payment failed. Please try again or use another payment method.';
    
    // Redirect to payment failed page
    header('Location: ' . SITE_URL . 'payment/payment-failed.php');
    exit();
}

function sendPaymentConfirmationEmail($email, $name, $orderNumber, $amount) {
    $subject = "Payment Confirmation - Order #$orderNumber";
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .amount { font-size: 24px; color: #28a745; font-weight: bold; }
            .paypal-icon { color: #0070ba; font-size: 48px; margin-bottom: 15px; display: inline-block; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <i class='fab fa-paypal paypal-icon' style='color: white; font-size: 48px;'></i>
                <h2>Payment Successful!</h2>
            </div>
            <div class='content'>
                <h3>Hello " . htmlspecialchars($name) . ",</h3>
                <p>Thank you for your payment via PayPal!</p>
                <p>Your payment for order #$orderNumber has been successfully processed.</p>
                <p><strong>Amount Paid:</strong> <span class='amount'>" . formatPrice($amount) . "</span></p>
                <p>You can track your order status in your account dashboard.</p>
                <p>Thank you for shopping with us!</p>
            </div>
        </div>
    </body>
    </html>
    ";
    sendEmail($email, $subject, $body);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing PayPal Payment - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        
        .processing-container {
            text-align: center;
            color: white;
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .paypal-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        h2 {
            margin-bottom: 10px;
        }
        
        p {
            opacity: 0.9;
        }
        
        .success-check {
            font-size: 60px;
            color: #28a745;
            margin-bottom: 20px;
            display: none;
        }
        
        .error-icon {
            font-size: 60px;
            color: #dc3545;
            margin-bottom: 20px;
            display: none;
        }
    </style>
</head>
<body>
    <div class="processing-container" id="processingContainer">
        <div class="paypal-icon">
            <i class="fab fa-paypal"></i>
        </div>
        <div class="spinner"></div>
        <h2>Processing Your Payment</h2>
        <p>Please wait while we confirm your PayPal payment...</p>
        <p><small>Redirecting to order confirmation...</small></p>
    </div>
    
    <div class="processing-container" id="successContainer" style="display: none;">
        <div class="success-check">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2>Payment Successful!</h2>
        <p>Redirecting to your order confirmation...</p>
    </div>
    
    <div class="processing-container" id="errorContainer" style="display: none;">
        <div class="error-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <h2>Payment Failed</h2>
        <p>Something went wrong with your payment.</p>
        <p><a href="cart.php" style="color: white;">Return to Cart</a></p>
    </div>
    
    <script>
        // Check if we're already redirecting
        setTimeout(function() {
            // If still on this page after 5 seconds, show appropriate message
            const processingContainer = document.getElementById('processingContainer');
            const successContainer = document.getElementById('successContainer');
            const errorContainer = document.getElementById('errorContainer');
            
            if (processingContainer && processingContainer.style.display !== 'none') {
                processingContainer.style.display = 'none';
                errorContainer.style.display = 'block';
            }
        }, 5000);
    </script>
</body>
</html>