<?php
require_once 'config/db_connection.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

$pageTitle = 'Reset Password - ' . SITE_NAME;
$error = '';
$success = '';
$token = sanitize($_GET['token'] ?? $_POST['token'] ?? '');
$validToken = false;
$user = null;

if ($token !== '') {
    $user = db_get_row(
        "SELECT id, name, email, reset_token, reset_expires FROM users WHERE reset_token = ? AND status = 'active'",
        [$token]
    );

    if ($user && !empty($user['reset_expires']) && strtotime($user['reset_expires']) >= time()) {
        $validToken = true;
    } elseif ($user) {
        $error = 'This reset link has expired. Please request a new one.';
    } else {
        $error = 'Invalid or expired reset link. Please request a new password reset.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . 'forgot-password.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken && $user) {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $postToken = sanitize($_POST['token'] ?? '');

    if ($postToken !== $token) {
        $error = 'Invalid reset session. Please use the link from your email again.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updated = db_update('users', [
            'password' => $hashedPassword,
            'reset_token' => null,
            'reset_expires' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ], "id = ?", [$user['id']]);

        if ($updated >= 0) {
            $success = 'Your password has been reset successfully. You can now sign in.';
            $validToken = false;
        } else {
            $error = 'Could not update your password. Please try again.';
        }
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        <?php if ($success): ?>
            <div class="text-center">
                <i class="fas fa-check-circle icon-top text-success"></i>
                <h2>Password Updated</h2>
                <p class="lead"><?php echo htmlspecialchars($success); ?></p>
                <a href="<?php echo SITE_URL; ?>login.php" class="btn btn-primary-custom mt-3">Go to Login</a>
            </div>
        <?php elseif ($validToken): ?>
            <div class="text-center mb-3">
                <i class="fas fa-lock icon-top"></i>
                <h2>Set New Password</h2>
                <p class="lead">Choose a strong password for <?php echo htmlspecialchars($user['email']); ?>.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="reset-password.php?token=<?php echo urlencode($token); ?>" id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               minlength="6" placeholder="At least 6 characters" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               minlength="6" placeholder="Re-enter password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#confirm_password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </form>
        <?php else: ?>
            <div class="text-center">
                <i class="fas fa-exclamation-triangle icon-top text-warning"></i>
                <h2>Reset Link Invalid</h2>
                <p class="lead"><?php echo htmlspecialchars($error ?: 'Unable to reset your password with this link.'); ?></p>
                <a href="<?php echo SITE_URL; ?>forgot-password.php" class="btn btn-primary-custom mt-3">Request New Link</a>
                <p class="mt-3 mb-0">
                    <a href="<?php echo SITE_URL; ?>login.php" class="back-link">Back to Login</a>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <script>
    $('.toggle-password').on('click', function () {
        const input = $($(this).data('target'));
        const type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
    </script>
</body>
</html>
