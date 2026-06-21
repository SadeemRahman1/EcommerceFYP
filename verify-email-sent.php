<?php
require_once 'config/db_connection.php';

$pageTitle = 'Check Your Email - ' . SITE_NAME;
$email = isset($_SESSION['temp_user_email']) ? $_SESSION['temp_user_email'] : 'your email';
$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['message'], $_SESSION['error']);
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
        
        .email-icon {
            font-size: 80px;
            color: #667eea;
            margin-bottom: 20px;
        }
        
        h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .email-box {
            background: #f8f9fc;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            word-break: break-all;
        }
        
        .steps {
            text-align: left;
            margin: 25px 0;
            padding: 0 20px;
        }
        
        .steps li {
            margin-bottom: 12px;
            color: #666;
        }
        
        .steps i {
            color: #28a745;
            margin-right: 10px;
        }
        
        .btn-custom {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            margin: 5px;
            transition: transform 0.3s;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-resend {
            background: #6c757d;
        }
        
        .resend-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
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
        <div class="email-icon">
            <i class="fas fa-envelope-open-text"></i>
        </div>
        
        <h2>Check Your Email</h2>
        <?php if ($message): ?>
            <div class="alert alert-success" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-warning" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <p>We've sent a verification link to:</p>
        <div class="email-box">
            <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>
        
        <p>Click the link in the email to verify your account and start shopping!</p>
        
        <div class="steps">
            <ul style="list-style: none; padding-left: 0;">
                <li><i class="fas fa-check-circle"></i> Open your email inbox</li>
                <li><i class="fas fa-check-circle"></i> Click the verification link</li>
                <li><i class="fas fa-check-circle"></i> Login to your account</li>
            </ul>
        </div>
        
        <div>
            <a href="<?php echo SITE_URL; ?>login.php" class="btn-custom">
                <i class="fas fa-sign-in-alt"></i> Go to Login
            </a>
        </div>
        
        <div class="resend-form">
            <p style="font-size: 14px;">Didn't receive the email?</p>
            <form method="POST" action="resend-verification.php">
                <button type="submit" name="resend" class="btn-custom btn-resend">
                    <i class="fas fa-redo-alt"></i> Resend Verification Email
                </button>
            </form>
            <p style="font-size: 12px; margin-top: 10px;">
                Check your spam folder if you don't see the email in your inbox.
            </p>
        </div>
        
        <div class="countdown">
            <i class="fas fa-clock"></i> Redirecting to login in <span id="countdown">10</span> seconds...
        </div>
    </div>
    
    <script>
        let seconds = 10;
        const countdownEl = document.getElementById('countdown');
        
        const timer = setInterval(function() {
            seconds--;
            if (countdownEl) {
                countdownEl.textContent = seconds;
            }
            if (seconds <= 0) {
                clearInterval(timer);
                window.location.href = '<?php echo SITE_URL; ?>login.php';
            }
        }, 1000);
    </script>
</body>
</html>