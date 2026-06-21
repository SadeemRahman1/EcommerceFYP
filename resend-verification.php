<?php
require_once 'config/db_connection.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
    $email = isset($_SESSION['temp_user_email']) ? $_SESSION['temp_user_email'] : '';
    
    if (empty($email)) {
        header('Location: ' . SITE_URL . 'register.php');
        exit();
    }
    
    // Get user
    $user = db_get_row("SELECT id, name, email, verification_token FROM users WHERE email = ? AND email_verified = 0", [$email]);
    
    if ($user) {
        // Generate new token if needed
        if (empty($user['verification_token'])) {
            $newToken = bin2hex(random_bytes(32));
            db_update('users', ['verification_token' => $newToken], "id = ?", [$user['id']]);
            $user['verification_token'] = $newToken;
        }
        
        // Send verification email
        $verificationLink = SITE_URL . "verify-email.php?token=" . $user['verification_token'];
        $subject = "Verify Your Email Address - " . SITE_NAME;
        
        $body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                .content { padding: 30px; background: #f9f9f9; }
                .button { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Email Verification</h2>
                </div>
                <div class='content'>
                    <h3>Hello " . htmlspecialchars($user['name']) . ",</h3>
                    <p>Click the button below to verify your email address:</p>
                    <div style='text-align: center;'>
                        <a href='{$verificationLink}' class='button'>Verify Email Address</a>
                    </div>
                    <p>Or copy this link: <br>{$verificationLink}</p>
                    <p>This link will expire in 24 hours.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $emailResult = sendEmail($email, $subject, $body);

        if (!empty($emailResult['success'])) {
            $_SESSION['message'] = 'Verification email resent successfully!';
            unset($_SESSION['error']);
        } else {
            $_SESSION['error'] = 'We could not resend the verification email right now. Please try again in a moment.';
            error_log('Verification resend failed for ' . $email . ': ' . ($emailResult['error'] ?? 'Unknown error'));
        }
    } else {
        $_SESSION['error'] = 'User not found or already verified.';
    }
}

header('Location: ' . SITE_URL . 'verify-email-sent.php');
exit();
?>