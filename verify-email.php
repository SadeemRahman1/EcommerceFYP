<?php
require_once 'config/db_connection.php';

$pageTitle = 'Verify Email - ' . SITE_NAME;
$message = '';
$error = '';

// Get verification token from URL
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';

if (empty($token)) {
    header('Location: ' . SITE_URL . 'login.php');
    exit();
}

// Find user with this token
$user = db_get_row("SELECT id, email, name, email_verified, verification_token FROM users WHERE verification_token = ?", [$token]);

if (!$user) {
    $error = 'Invalid verification link. Please register again.';
} elseif ($user['email_verified'] == 1) {
    $message = 'Your email is already verified. You can now login.';
} else {
    // Update user as verified
    $result = db_update('users', [
        'email_verified' => 1,
        'verification_token' => NULL,
        'updated_at' => date('Y-m-d H:i:s')
    ], "id = ?", [$user['id']]);
    
    if ($result) {
        $message = 'Email verified successfully! You can now login to your account.';
        
        // Auto login the user
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = 'customer';
        
        // Redirect to dashboard after 3 seconds
        header("refresh:3;url=" . SITE_URL . "customer/dashboard.php");
    } else {
        $error = 'Verification failed. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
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
        
        .verify-container {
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
        
        .verify-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .verify-icon.success {
            color: #28a745;
        }
        
        .verify-icon.error {
            color: #dc3545;
        }
        
        .verify-icon.info {
            color: #17a2b8;
        }
        
        h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        p {
            color: #666;
            margin-bottom: 20px;
        }
        
        .btn-custom {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 10px;
            transition: transform 0.3s;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .countdown {
            margin-top: 20px;
            font-size: 14px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <?php if ($message): ?>
            <div class="verify-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Email Verified!</h2>
            <p><?php echo $message; ?></p>
            <a href="<?php echo SITE_URL; ?>login.php" class="btn-custom">
                <i class="fas fa-sign-in-alt"></i> Login Now
            </a>
        <?php elseif ($error): ?>
            <div class="verify-icon error">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h2>Verification Failed</h2>
            <p><?php echo $error; ?></p>
            <a href="<?php echo SITE_URL; ?>register.php" class="btn-custom">
                <i class="fas fa-user-plus"></i> Register Again
            </a>
        <?php else: ?>
            <div class="verify-icon info">
                <i class="fas fa-spinner fa-pulse"></i>
            </div>
            <h2>Processing...</h2>
            <p>Please wait while we verify your email.</p>
        <?php endif; ?>
        
        <div class="countdown">
            <i class="fas fa-clock"></i> Redirecting in <span id="countdown">5</span> seconds...
        </div>
    </div>
    
    <script>
        let seconds = 5;
        const countdownEl = document.getElementById('countdown');
        
        const timer = setInterval(function() {
            seconds--;
            if (countdownEl) {
                countdownEl.textContent = seconds;
            }
            if (seconds <= 0) {
                clearInterval(timer);
                <?php if ($message && strpos($message, 'verified') !== false): ?>
                window.location.href = '<?php echo SITE_URL; ?>login.php';
                <?php elseif ($error): ?>
                window.location.href = '<?php echo SITE_URL; ?>register.php';
                <?php endif; ?>
            }
        }, 1000);
    </script>
</body>
</html>