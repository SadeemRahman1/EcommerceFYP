<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get error message from session
$errorMessage = isset($_SESSION['payment_error']) ? $_SESSION['payment_error'] : 'Your payment could not be processed. Please try again or use another payment method.';
$orderId = isset($_SESSION['failed_order_id']) ? $_SESSION['failed_order_id'] : 0;

// Clear specific session variables
unset($_SESSION['payment_error']);
unset($_SESSION['stripe_order_id']);
unset($_SESSION['stripe_payment_intent_id']);
unset($_SESSION['paypal_order_id']);
unset($_SESSION['paypal_payment_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - <?php echo SITE_NAME; ?></title>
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
        
        .failed-container {
            max-width: 550px;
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
        
        .failed-icon {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 20px;
        }
        
        h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #333;
        }
        
        .error-message {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            color: #721c24;
            font-size: 14px;
        }
        
        .error-message i {
            margin-right: 8px;
        }
        
        .info-box {
            background: #f8f9fc;
            border-radius: 12px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
        }
        
        .info-box h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
        }
        
        .info-box p {
            margin: 8px 0;
            font-size: 14px;
            color: #666;
        }
        
        .info-box i {
            color: #667eea;
            width: 25px;
        }
        
        .alternative-payments {
            margin: 20px 0;
        }
        
        .payment-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .payment-option:hover {
            border-color: #667eea;
            background: #f8f9fc;
        }
        
        .payment-option i {
            font-size: 24px;
        }
        
        .fa-cc-visa { color: #1a1f71; }
        .fa-cc-mastercard { color: #eb001b; }
        .fa-cc-amex { color: #006fcf; }
        .fa-paypal { color: #0070ba; }
        .fa-money-bill-wave { color: #28a745; }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
            transition: transform 0.3s;
            width: 100%;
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
            width: 100%;
        }
        
        .btn-secondary-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .support-link {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
        }
        
        .support-link a {
            color: #667eea;
            text-decoration: none;
        }
        
        .support-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .failed-container {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="failed-container">
        <div class="failed-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        
        <h2>Payment Failed</h2>
        <p>We were unable to process your payment at this time.</p>
        
        <div class="error-message">
            <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
        </div>
        
        <div class="info-box">
            <h4><i class="fas fa-lightbulb"></i> What can I do?</h4>
            <p><i class="fas fa-redo-alt"></i> <strong>Try again</strong> - There might have been a temporary issue</p>
            <p><i class="fas fa-credit-card"></i> <strong>Use a different payment method</strong> - We accept multiple options</p>
            <p><i class="fas fa-headset"></i> <strong>Contact support</strong> - If the problem persists</p>
            <p><i class="fas fa-check-circle"></i> <strong>Verify your card details</strong> - Check for sufficient funds</p>
        </div>
        
        <div class="alternative-payments">
            <h4 style="font-size: 14px; margin-bottom: 10px; color: #666;">Alternative Payment Methods:</h4>
            <div class="payment-option">
                <span><i class="fab fa-paypal"></i> PayPal</span>
                <span>Pay with your PayPal account</span>
            </div>
            <div class="payment-option">
                <span><i class="fas fa-money-bill-wave"></i> Cash on Delivery</span>
                <span>Pay when you receive</span>
            </div>
            <div class="payment-option">
                <span><i class="fas fa-university"></i> Bank Transfer</span>
                <span>Direct bank transfer</span>
            </div>
        </div>
        
        <div>
            <a href="checkout.php" class="btn-primary-custom">
                <i class="fas fa-credit-card"></i> Try Again
            </a>
            <a href="cart.php" class="btn-secondary-custom">
                <i class="fas fa-shopping-cart"></i> Return to Cart
            </a>
        </div>
        
        <div class="support-link">
            <i class="fas fa-headset"></i> Need help? <a href="contact.php">Contact Customer Support</a>
        </div>
    </div>
</body>
</html>