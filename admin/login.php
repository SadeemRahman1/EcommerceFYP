<?php
// Start output buffering at the very beginning to prevent header issues
ob_start();
require_once '../config/db_connection.php';

// Redirect if already logged in
if (isLoggedIn() && isAdmin()) {
    header('Location: ' . SITE_URL . 'admin/dashboard.php');
    exit();
}

$pageTitle = 'Login - Sign In to Your Account';
$error = '';
$success = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (empty($password)) {
        $error = 'Please enter your password';
    } else {
        // Get user from database
        $user = db_get_row("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($user && password_verify($password, $user['password'])) {
            // Check if email is verified
            if ($user['email_verified'] == 0) {
                $error = 'Please verify your email address before logging in. Check your inbox for the verification link.';
            } 
            // Check if user is active
            elseif ($user['status'] !== 'active') {
                $error = 'Your account has been ' . $user['status'] . '. Please contact support.';
            }
            else {
                // Set session variables
                setSession('user_id', $user['id']);
                setSession('user_name', $user['name']);
                setSession('user_email', $user['email']);
                setSession('user_role', $user['role']);
                
                // Handle remember me
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                    
                    db_update('users', [
                        'remember_token' => $token
                    ], "id = ?", [$user['id']]);
                    
                    setcookie('remember_token', $token, time() + (86400 * 30), "/");
                }
                
                // Clear output buffer before redirect
                ob_end_clean();
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: ' . SITE_URL . 'admin/dashboard.php');
                    exit();
                } else {
                    // Check for redirect URL
                    $redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? SITE_URL . 'index.php';
                    header('Location: ' . $redirect);
                    exit();
                }
            }
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>

<!-- Rest of your HTML code remains the same -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4>Login</h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <button type="submit" class="btn btn-primary">Login</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<?php 
// Flush output buffer if not already flushed
if (ob_get_length()) {
    ob_end_flush();
}
?>