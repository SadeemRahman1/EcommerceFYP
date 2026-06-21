<?php
require_once 'config/db_connection.php';

// Redirect if already logged in (must run before any HTML output)
if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

$pageTitle = 'Login - Sign In to Your Account';
$hideHeaderFooter = true;
$error = '';
$success = '';
$showResendVerification = false;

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
                $_SESSION['temp_user_email'] = $user['email'];
                $showResendVerification = true;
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
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: ' . SITE_URL . 'admin/dashboard.php');
                } else {
                    // Check for redirect URL
                    $redirect = trim((string)($_GET['redirect'] ?? $_POST['redirect'] ?? ''));
                    if ($redirect === '') {
                        $redirect = SITE_URL . 'index.php';
                    }
                    header('Location: ' . $redirect);
                }
                exit();
            }
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<style>
/* Hide storefront chrome on auth pages */
.promo-banner,
.main-header,
.mega-menu-wrapper,
.mobile-menu-overlay,
.mobile-menu-sidebar,
.main-footer,
#backToTop,
#loadingSpinner,
#cookieConsent {
    display: none !important;
}
</style>

<!-- ====================================================== -->
<!-- LOGIN PAGE -->
<!-- ====================================================== -->
<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="auth-wrapper">
                    <div class="row g-0">
                        <!-- Left Side - Login Form -->
                        <div class="col-md-7">
                            <div class="auth-form-container">
                                <div class="auth-header">
                                    <h2>Welcome Back!</h2>
                                    <p>Sign in to continue shopping</p>
                                </div>
                                
                                <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                                    <?php if ($showResendVerification): ?>
                                        <div class="mt-3">
                                            <a href="<?php echo SITE_URL; ?>verify-email-sent.php" class="btn btn-sm btn-outline-danger">
                                                Resend Verification Email
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" id="loginForm">
                                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_GET['redirect'] ?? ''); ?>">
                                    
                                    <div class="form-group">
                                        <label for="email">Email Address <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                            <input type="email" 
                                                   class="form-control" 
                                                   id="email" 
                                                   name="email" 
                                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                                   placeholder="Enter your email"
                                                   required>
                                        </div>
                                        <div class="invalid-feedback" id="emailError"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="password">Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="password" 
                                                   name="password" 
                                                   placeholder="Enter your password"
                                                   required>
                                            <button class="btn btn-outline-secondary toggle-password" type="button">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="invalid-feedback" id="passwordError"></div>
                                    </div>
                                    
                                    <div class="form-group d-flex justify-content-between align-items-center">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                            <label class="form-check-label" for="remember">Remember Me</label>
                                        </div>
                                        <a href="forgot-password.php" class="forgot-password">Forgot Password?</a>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-login" id="loginBtn">
                                        <i class="fas fa-sign-in-alt"></i> Sign In
                                    </button>
                                    
                                    <div class="auth-divider">
                                        <span>OR</span>
                                    </div>
                                    
                                    <div class="social-login">
                                        <a href="#" class="btn-social btn-google" id="googleLogin">
                                            <i class="fab fa-google"></i> Continue with Google
                                        </a>
                                        <a href="#" class="btn-social btn-facebook">
                                            <i class="fab fa-facebook-f"></i> Continue with Facebook
                                        </a>
                                    </div>
                                    
                                    <div class="auth-footer">
                                        Don't have an account? <a href="register.php">Create Account</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Right Side - Benefits -->
                        <div class="col-md-5">
                            <div class="auth-benefits">
                                <div class="benefits-content">
                                    <i class="fas fa-shopping-bag benefits-icon"></i>
                                    <h3>Benefits of Your Account</h3>
                                    <ul class="benefits-list">
                                        <li>
                                            <i class="fas fa-history"></i>
                                            <div>
                                                <strong>Order History</strong>
                                                <p>Track and view all your past orders</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-heart"></i>
                                            <div>
                                                <strong>Wishlist</strong>
                                                <p>Save your favorite items for later</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-tachometer-alt"></i>
                                            <div>
                                                <strong>Fast Checkout</strong>
                                                <p>Save your shipping addresses for quick checkout</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-tags"></i>
                                            <div>
                                                <strong>Exclusive Deals</strong>
                                                <p>Get member-only discounts and early access</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-star"></i>
                                            <div>
                                                <strong>Reward Points</strong>
                                                <p>Earn points and redeem for discounts</p>
                                            </div>
                                        </li>
                                    </ul>
                                    
                                    <div class="benefits-bonus">
                                        <i class="fas fa-gift"></i>
                                        <div>
                                            <h4>Member Exclusive!</h4>
                                            <p>Extra 10% off on your birthday month</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Demo Account Modal -->
<div class="modal fade" id="demoAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Demo Account Credentials</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="demo-credentials">
                    <h6>Customer Account:</h6>
                    <p><strong>Email:</strong>john@example.com</p>
                    <p><strong>Password:</strong> password</p>
                    
                    <hr>
                    
                    <h6>Admin Account:</h6>
                    <p><strong>Email:</strong> admin@ecommerce.com</p>
                    <p><strong>Password:</strong> password</p>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i> These are demo accounts for testing purposes.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Got it</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Show demo account info on first visit
    if (!localStorage.getItem('demoShown')) {
        setTimeout(function() {
            $('#demoAccountModal').modal('show');
            localStorage.setItem('demoShown', 'true');
        }, 1000);
    }
    
    // Form validation
    $('#loginForm').on('submit', function(e) {
        let isValid = true;
        
        // Validate email
        const email = $('#email').val().trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            $('#email').addClass('is-invalid');
            $('#emailError').text('Please enter a valid email address');
            isValid = false;
        } else {
            $('#email').removeClass('is-invalid');
        }
        
        // Validate password
        const password = $('#password').val();
        if (password.length === 0) {
            $('#password').addClass('is-invalid');
            $('#passwordError').text('Please enter your password');
            isValid = false;
        } else {
            $('#password').removeClass('is-invalid');
        }
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            const $btn = $('#loginBtn');
            $btn.html('<i class="fas fa-spinner fa-spin"></i> Signing In...');
            $btn.prop('disabled', true);
        }
    });
    
    // Real-time validation
    $('#email, #password').on('input', function() {
        $(this).removeClass('is-invalid');
    });
    
    // Toggle password visibility
    $('.toggle-password').click(function() {
        const input = $('#password');
        const type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
    
    // Social login placeholders
    $('#googleLogin').click(function(e) {
        e.preventDefault();
        showToast('Google login will be available soon!', 'info');
    });
    
    $('.btn-facebook').click(function(e) {
        e.preventDefault();
        showToast('Facebook login will be available soon!', 'info');
    });
    
    // Auto-fill demo credentials (optional)
    $('#email').on('focus', function() {
        // You can add auto-fill for demo purposes
        if ($(this).val() === '') {
            // Uncomment for demo auto-fill
            // $(this).val('john@example.com');
            // $('#password').val('password');
        }
    });
    
    // Password strength indicator for login
    // Not really needed but can show message for demo password
    $('#password').on('input', function() {
        if ($(this).val() === 'password') {
            $('#password').removeClass('is-invalid');
            // You can show a success message
        }
    });
    
    // Track failed login attempts (optional)
    let failedAttempts = 0;
    $('#loginForm').on('submit', function() {
        // This would be handled server-side in production
    });
});

// Add these styles for the demo modal and additional login features
$(document).ready(function() {
    // Create or update style for demo credentials
    if (!$('#demoCredStyle').length) {
        $('head').append(`
            <style id="demoCredStyle">
                .demo-credentials {
                    text-align: left;
                }
                .demo-credentials h6 {
                    color: #667eea;
                    margin-bottom: 10px;
                }
                .demo-credentials p {
                    margin-bottom: 5px;
                }
                .demo-credentials hr {
                    margin: 15px 0;
                }
                .forgot-password {
                    color: #667eea;
                    text-decoration: none;
                    font-size: 14px;
                }
                .forgot-password:hover {
                    text-decoration: underline;
                }
                .btn-login {
                    width: 100%;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 12px;
                    font-weight: 600;
                    border: none;
                    border-radius: 10px;
                    transition: transform 0.3s;
                }
                .btn-login:hover {
                    transform: translateY(-2px);
                    color: white;
                }
                .form-check-input:checked {
                    background-color: #667eea;
                    border-color: #667eea;
                }
            </style>
        `);
    }
});
</script>

<!-- Add any missing styles to auth-page class -->
<style>
/* These styles ensure consistency with register page */
.auth-page .btn-login {
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px;
    font-weight: 600;
    border: none;
    border-radius: 10px;
    transition: transform 0.3s;
}

.auth-page .btn-login:hover {
    transform: translateY(-2px);
    color: white;
}

.auth-page .forgot-password {
    color: #667eea;
    text-decoration: none;
    font-size: 14px;
}

.auth-page .forgot-password:hover {
    text-decoration: underline;
}

.auth-page .form-check-input:checked {
    background-color: #667eea;
    border-color: #667eea;
}

.auth-page .demo-credentials {
    text-align: left;
}

.auth-page .demo-credentials h6 {
    color: #667eea;
    margin-bottom: 10px;
}

.auth-page .demo-credentials p {
    margin-bottom: 5px;
}

.auth-page .demo-credentials hr {
    margin: 15px 0;
}
</style>

<?php require_once 'includes/footer.php'; ?>