<?php
require_once 'config/db_connection.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

$pageTitle = 'Forgot Password - ' . SITE_NAME;
$error = '';
$success = '';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = db_get_row(
            "SELECT id, name, email, status FROM users WHERE email = ?",
            [$email]
        );

        if ($user && $user['status'] === 'active') {
            $resetToken = bin2hex(random_bytes(32));
            $resetExpires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            db_update('users', [
                'reset_token' => $resetToken,
                'reset_expires' => $resetExpires,
                'updated_at' => date('Y-m-d H:i:s')
            ], "id = ?", [$user['id']]);

            $resetLink = SITE_URL . 'reset-password.php?token=' . urlencode($resetToken);
            $subject = 'Reset Your Password - ' . SITE_NAME;
            $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                    .content { padding: 30px; background: #f9f9f9; }
                    .button { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                    .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Password Reset</h2>
                    </div>
                    <div class='content'>
                        <h3>Hello " . htmlspecialchars($user['name']) . ",</h3>
                        <p>We received a request to reset your password for your " . SITE_NAME . " account.</p>
                        <p>Click the button below to choose a new password. This link expires in 1 hour.</p>
                        <div style='text-align: center;'>
                            <a href='" . htmlspecialchars($resetLink) . "' class='button'>Reset Password</a>
                        </div>
                        <p>Or copy and paste this link into your browser:</p>
                        <p>" . htmlspecialchars($resetLink) . "</p>
                        <p>If you did not request a password reset, you can safely ignore this email.</p>
                    </div>
                    <div class='footer'>
                        <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            $altBody = "Reset your password by visiting this link (expires in 1 hour):\n" . $resetLink;
            $emailResult = sendEmail($email, $subject, $body, $altBody);

            if (empty($emailResult['success'])) {
                error_log('Password reset email failed for ' . $email . ': ' . ($emailResult['error'] ?? 'Unknown error'));
            }
        }

        // Always show success to avoid revealing whether the email is registered.
        $submitted = true;
        $success = 'If an account exists with that email address, you will receive a password reset link shortly. Please check your inbox and spam folder.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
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
            font-family: 'Inter', Arial, sans-serif;
        }
        .auth-card {
            max-width: 480px;
            width: 100%;
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        .auth-card h2 { font-weight: 700; margin-bottom: 8px; }
        .auth-card p.lead { color: #666; font-size: 15px; }
        .btn-primary-custom {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: #fff;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
        }
        .btn-primary-custom:hover { color: #fff; opacity: 0.95; }
        .back-link { color: #667eea; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .icon-top { font-size: 48px; color: #667eea; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="auth-card">
        <?php if ($submitted && $success): ?>
            <div class="text-center">
                <i class="fas fa-envelope-open-text icon-top"></i>
                <h2>Check Your Email</h2>
                <p class="lead"><?php echo htmlspecialchars($success); ?></p>
                <a href="<?php echo SITE_URL; ?>login.php" class="btn btn-primary-custom mt-3">Back to Login</a>
            </div>
        <?php else: ?>
            <div class="text-center mb-3">
                <i class="fas fa-key icon-top"></i>
                <h2>Forgot Password?</h2>
                <p class="lead">Enter your email and we will send you a link to reset your password.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               placeholder="you@example.com" required autofocus>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-paper-plane"></i> Send Reset Link
                </button>
            </form>

            <p class="text-center mt-4 mb-0">
                <a href="<?php echo SITE_URL; ?>login.php" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
