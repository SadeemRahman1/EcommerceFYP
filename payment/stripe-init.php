<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if order exists
if (!isset($_SESSION['stripe_order_id'])) {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

$orderId = $_SESSION['stripe_order_id'];
$order = db_get_row("SELECT * FROM orders WHERE id = ?", [$orderId]);

if (!$order || $order['payment_status'] == 'paid') {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

// Stripe configuration
$stripeSecretKey = getSetting('stripe_secret_key', 'sk_test_xxxxxxxxxxxxx');
$stripePublicKey = getSetting('stripe_public_key', 'pk_test_xxxxxxxxxxxxx');

// Set your secret key. Remember to switch to your live secret key in production!
\Stripe\Stripe::setApiKey($stripeSecretKey);

// Get order items for description
$orderItems = db_get_rows("SELECT product_name, quantity FROM order_items WHERE order_id = ?", [$orderId]);
$itemDescriptions = [];
foreach ($orderItems as $item) {
    $itemDescriptions[] = $item['product_name'] . ' x ' . $item['quantity'];
}
$description = implode(', ', $itemDescriptions);

// Create Payment Intent
$intent = \Stripe\PaymentIntent::create([
    'amount' => round($order['grand_total'] * 100), // Amount in cents
    'currency' => 'usd',
    'metadata' => [
        'order_number' => $order['order_number'],
        'order_id' => $orderId
    ],
    'description' => $description,
    'receipt_email' => $order['guest_email'] ?: (isLoggedIn() ? getCurrentUser()['email'] : null)
]);

// Store payment intent ID
$_SESSION['stripe_payment_intent_id'] = $intent->id;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stripe Payment - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://js.stripe.com/v3/"></script>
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
        
        .payment-container {
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }
        
        .payment-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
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
        
        .payment-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .payment-header i {
            font-size: 60px;
            color: #6772e5;
            margin-bottom: 15px;
        }
        
        .payment-header h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .payment-header p {
            color: #666;
            font-size: 14px;
        }
        
        .order-summary {
            background: #f8f9fc;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
        }
        
        .order-summary h4 {
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .order-summary p {
            margin: 5px 0;
            font-size: 14px;
        }
        
        .order-total {
            font-size: 18px;
            font-weight: 700;
            color: #6772e5;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #e0e0e0;
        }
        
        #payment-element {
            margin-bottom: 20px;
        }
        
        #payment-form {
            width: 100%;
        }
        
        .btn-pay {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .btn-pay:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }
        
        .btn-pay:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .payment-message {
            margin-top: 20px;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            display: none;
        }
        
        .payment-message.error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            display: block;
        }
        
        .payment-message.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            display: block;
        }
        
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: white;
            text-decoration: none;
            font-size: 14px;
        }
        
        .back-link:hover {
            color: white;
            opacity: 0.8;
        }
        
        .secure-badge {
            text-align: center;
            margin-top: 20px;
            color: white;
            font-size: 12px;
        }
        
        .secure-badge i {
            margin-right: 5px;
        }
        
        @media (max-width: 768px) {
            .payment-card {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <i class="fab fa-stripe"></i>
                <h2>Secure Payment</h2>
                <p>Pay securely using your credit/debit card</p>
            </div>
            
            <div class="order-summary">
                <h4>Order Summary</h4>
                <p><strong>Order #:</strong> <?php echo $order['order_number']; ?></p>
                <p><strong>Items:</strong> <?php echo count($orderItems); ?> product(s)</p>
                <div class="order-total">
                    <strong>Total Amount:</strong> <?php echo formatPrice($order['grand_total']); ?>
                </div>
            </div>
            
            <form id="payment-form">
                <div id="payment-element"></div>
                <button id="submit" class="btn-pay">
                    <div class="spinner" style="display: none;"></div>
                    <span id="button-text">Pay <?php echo formatPrice($order['grand_total']); ?></span>
                </button>
                <div id="payment-message" class="payment-message"></div>
            </form>
        </div>
        
        <a href="checkout.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Checkout
        </a>
        
        <div class="secure-badge">
            <i class="fas fa-lock"></i> Secure payment powered by Stripe
        </div>
    </div>
    
    <script>
        // Initialize Stripe
        const stripe = Stripe('<?php echo $stripePublicKey; ?>');
        const clientSecret = '<?php echo $intent->client_secret; ?>';
        
        let elements;
        
        initialize();
        
        async function initialize() {
            elements = stripe.elements({ clientSecret: clientSecret });
            
            const paymentElement = elements.create('payment');
            paymentElement.mount('#payment-element');
        }
        
        // Handle form submission
        const form = document.getElementById('payment-form');
        const submitButton = document.getElementById('submit');
        const spinner = document.querySelector('.spinner');
        const buttonText = document.getElementById('button-text');
        const paymentMessage = document.getElementById('payment-message');
        
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            
            // Disable button and show spinner
            submitButton.disabled = true;
            spinner.style.display = 'inline-block';
            buttonText.textContent = 'Processing...';
            paymentMessage.classList.remove('error', 'success');
            paymentMessage.style.display = 'none';
            
            const { error } = await stripe.confirmPayment({
                elements,
                confirmParams: {
                    return_url: '<?php echo SITE_URL; ?>payment/stripe-success.php',
                },
                redirect: 'if_required',
            });
            
            if (error) {
                // Show error to customer
                paymentMessage.textContent = error.message;
                paymentMessage.classList.add('error');
                paymentMessage.style.display = 'block';
                
                // Re-enable button
                submitButton.disabled = false;
                spinner.style.display = 'none';
                buttonText.textContent = 'Pay <?php echo formatPrice($order['grand_total']); ?>';
            } else {
                // The payment was successful, redirect to success page
                window.location.href = '<?php echo SITE_URL; ?>payment/stripe-success.php?payment_intent=' + clientSecret.split('_secret')[0];
            }
        });
        
        // Log Stripe initialization for debugging
        console.log('Stripe initialized with public key: <?php echo substr($stripePublicKey, 0, 10); ?>...');
    </script>
</body>
</html>
