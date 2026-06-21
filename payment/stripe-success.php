<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the payment intent ID from URL
$paymentIntentId = isset($_GET['payment_intent']) ? sanitize($_GET['payment_intent']) : '';
$paymentIntentClientSecret = isset($_GET['payment_intent_client_secret']) ? sanitize($_GET['payment_intent_client_secret']) : '';

if (empty($paymentIntentId)) {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

// Verify payment with Stripe
$stripeSecretKey = getSetting('stripe_secret_key', 'sk_test_xxxxxxxxxxxxx');
\Stripe\Stripe::setApiKey($stripeSecretKey);

try {
    // Retrieve the payment intent
    $paymentIntent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
    
    // Get order ID from metadata
    $orderNumber = $paymentIntent->metadata->order_number ?? '';
    $orderId = $paymentIntent->metadata->order_id ?? 0;
    
    if ($paymentIntent->status === 'succeeded') {
        // Update order payment status
        db_update('orders', [
            'payment_status' => 'paid',
            'payment_id' => $paymentIntentId,
            'updated_at' => date('Y-m-d H:i:s')
        ], "id = ?", [$orderId]);
        
        // Get order details
        $order = db_get_row("SELECT * FROM orders WHERE id = ?", [$orderId]);
        
        if ($order) {
            // Send order confirmation email
            $userEmail = $order['guest_email'];
            if ($order['user_id']) {
                $user = db_get_row("SELECT email, name FROM users WHERE id = ?", [$order['user_id']]);
                if ($user) {
                    $userEmail = $user['email'];
                }
            }
            
            // Send confirmation email
            sendPaymentConfirmationEmail($userEmail, $orderNumber, $order['grand_total']);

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
                    'message' => 'Your payment for order #' . $orderNumber . ' has been received.',
                    'link' => SITE_URL . 'customer/order-detail.php?id=' . $order['id'],
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            
            // Clear session data
            unset($_SESSION['stripe_order_id']);
            unset($_SESSION['stripe_payment_intent_id']);
            unset($_SESSION['cart']);
            unset($_SESSION['coupon']);
            unset($_SESSION['coupon_discount']);
            unset($_SESSION['coupon_id']);
            $_SESSION['last_order_id'] = $order['id'];
            
            // Redirect to order success page
            header('Location: ' . SITE_URL . 'order-success.php?id=' . $order['id']);
            exit();
        }
    } else {
        // Payment failed
        error_log("Stripe payment failed for intent: $paymentIntentId. Status: " . $paymentIntent->status);
        header('Location: ' . SITE_URL . 'payment/payment-failed.php');
        exit();
    }
    
} catch (Exception $e) {
    error_log("Stripe verification error: " . $e->getMessage());
    header('Location: ' . SITE_URL . 'payment/payment-failed.php');
    exit();
}

function sendPaymentConfirmationEmail($email, $orderNumber, $amount) {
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
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Payment Successful!</h2>
            </div>
            <div class='content'>
                <h3>Thank you for your payment!</h3>
                <p>Your payment for order #$orderNumber has been successfully processed.</p>
                <p><strong>Amount Paid:</strong> <span class='amount'>" . formatPrice($amount) . "</span></p>
                <p>We will notify you when your order is shipped.</p>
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
    <title>Processing Payment - <?php echo SITE_NAME; ?></title>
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
        
        h2 {
            margin-bottom: 10px;
        }
        
        p {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="processing-container">
        <div class="spinner"></div>
        <h2>Processing Your Payment</h2>
        <p>Please wait while we confirm your payment...</p>
        <p><small>Redirecting to order confirmation...</small></p>
    </div>
    
    <script>
        // Check if we're already redirecting
        if (!window.location.hash) {
            setTimeout(function() {
                // If not redirected after 5 seconds, show error
                document.querySelector('.processing-container').innerHTML = `
                    <i class="fas fa-exclamation-circle" style="font-size: 60px; margin-bottom: 20px;"></i>
                    <h2>Taking Longer Than Expected</h2>
                    <p>Please <a href="contact.php" style="color: white;">contact support</a> if you're not redirected shortly.</p>
                `;
            }, 5000);
        }
    </script>
</body>
</html>