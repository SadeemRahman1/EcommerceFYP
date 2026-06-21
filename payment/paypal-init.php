<?php
require_once '../config/db_connection.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if order exists
if (!isset($_SESSION['paypal_order_id'])) {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

$orderId = $_SESSION['paypal_order_id'];
$order = db_get_row("SELECT * FROM orders WHERE id = ?", [$orderId]);

if (!$order || $order['payment_status'] == 'paid') {
    header('Location: ' . SITE_URL . 'cart.php');
    exit();
}

// PayPal configuration
$paypalClientId = getSetting('paypal_client_id', 'xxxxxxxxxxxxx');
$paypalSecret = getSetting('paypal_secret', 'xxxxxxxxxxxxx');
$paypalMode = getSetting('paypal_mode', 'sandbox');

// Set PayPal API URLs
if ($paypalMode === 'live') {
    $paypalApiUrl = 'https://api-m.paypal.com';
    $paypalReturnUrl = SITE_URL . 'payment/paypal-success.php';
    $paypalCancelUrl = SITE_URL . 'payment/paypal-cancel.php';
} else {
    $paypalApiUrl = 'https://api-m.sandbox.paypal.com';
    $paypalReturnUrl = SITE_URL . 'payment/paypal-success.php';
    $paypalCancelUrl = SITE_URL . 'payment/paypal-cancel.php';
}

// Get order items for PayPal
$orderItems = db_get_rows("SELECT product_name, quantity, price, total FROM order_items WHERE order_id = ?", [$orderId]);

// Get customer info
$customerName = 'Guest';
$customerEmail = $order['guest_email'];
if ($order['user_id']) {
    $user = db_get_row("SELECT name, email FROM users WHERE id = ?", [$order['user_id']]);
    if ($user) {
        $customerName = $user['name'];
        $customerEmail = $user['email'];
    }
}

// Create PayPal order using cURL
function createPayPalOrder($orderId, $orderNumber, $amount, $currency, $returnUrl, $cancelUrl, $apiUrl, $clientId, $secret) {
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
    
    // Create order
    $orderData = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'reference_id' => $orderNumber,
                'description' => 'Order #' . $orderNumber,
                'amount' => [
                    'currency_code' => $currency,
                    'value' => number_format($amount, 2, '.', ''),
                    'breakdown' => [
                        'item_total' => [
                            'currency_code' => $currency,
                            'value' => number_format($amount, 2, '.', '')
                        ]
                    ]
                ],
                'items' => []
            ]
        ],
        'application_context' => [
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'brand_name' => SITE_NAME,
            'shipping_preference' => 'SET_PROVIDED_ADDRESS',
            'user_action' => 'PAY_NOW'
        ]
    ];
    
    // Add items to order
    $orderItemsResult = db_get_rows("SELECT product_name, quantity, price FROM order_items WHERE order_id = ?", [$orderId]);
    foreach ($orderItemsResult as $item) {
        $orderData['purchase_units'][0]['items'][] = [
            'name' => substr($item['product_name'], 0, 127),
            'unit_amount' => [
                'currency_code' => $currency,
                'value' => number_format($item['price'], 2, '.', '')
            ],
            'quantity' => $item['quantity']
        ];
    }
    
    $ch = curl_init($apiUrl . '/v2/checkout/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    
    $response = curl_exec($ch);
    $orderResult = json_decode($response, true);
    curl_close($ch);
    
    if (isset($orderResult['id'])) {
        return $orderResult;
    }
    
    error_log("PayPal order creation error: " . print_r($orderResult, true));
    return null;
}

// Get approval link from PayPal order
function getApprovalLink($paypalOrder) {
    if (isset($paypalOrder['links'])) {
        foreach ($paypalOrder['links'] as $link) {
            if ($link['rel'] === 'approve') {
                return $link['href'];
            }
        }
    }
    return null;
}

// Create PayPal order
$paypalOrder = createPayPalOrder(
    $orderId,
    $order['order_number'],
    $order['grand_total'],
    'USD',
    $paypalReturnUrl,
    $paypalCancelUrl,
    $paypalApiUrl,
    $paypalClientId,
    $paypalSecret
);

if ($paypalOrder && isset($paypalOrder['id'])) {
    // Store PayPal order ID in session
    $_SESSION['paypal_payment_id'] = $paypalOrder['id'];
    
    // Redirect to PayPal approval URL
    $approvalUrl = getApprovalLink($paypalOrder);
    if ($approvalUrl) {
        header('Location: ' . $approvalUrl);
        exit();
    }
}

// If something went wrong, redirect to cart with error
$_SESSION['payment_error'] = 'Unable to process PayPal payment. Please try again.';
header('Location: ' . SITE_URL . 'cart.php');
exit();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to PayPal - <?php echo SITE_NAME; ?></title>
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
        
        .redirect-container {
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
        
        .paypal-logo {
            font-size: 48px;
            margin-bottom: 20px;
        }
    </style>
    <meta http-equiv="refresh" content="3;url=<?php echo $approvalUrl ?? 'javascript:void(0)'; ?>">
</head>
<body>
    <div class="redirect-container">
        <div class="paypal-logo">
            <i class="fab fa-paypal"></i>
        </div>
        <div class="spinner"></div>
        <h2>Redirecting to PayPal</h2>
        <p>Please wait while we redirect you to PayPal's secure payment page...</p>
        <p><small>If you are not redirected automatically, <a href="<?php echo $approvalUrl ?? '#'; ?>" style="color: white;">click here</a></small></p>
    </div>
    
    <script>
        // Fallback redirect if meta refresh fails
        setTimeout(function() {
            const redirectUrl = '<?php echo $approvalUrl ?? ''; ?>';
            if (redirectUrl && redirectUrl !== '') {
                window.location.href = redirectUrl;
            }
        }, 3000);
    </script>
</body>
</html>