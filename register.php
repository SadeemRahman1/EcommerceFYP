<?php
require_once 'config/db_connection.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'index.php');
    exit();
}

$pageTitle = 'Register - Create Account';
$hideHeaderFooter = true;
$error = '';
$success = '';

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']) ? true : false;
    
    // Validation
    if (empty($name)) {
        $error = 'Please enter your full name';
    } elseif (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (empty($phone)) {
        $error = 'Please enter your phone number';
    } elseif (empty($password)) {
        $error = 'Please enter a password';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (!$terms) {
        $error = 'You must agree to the Terms & Conditions';
    } else {
        // Check if email already exists
        $existingUser = db_get_row("SELECT id FROM users WHERE email = ?", [$email]);
        
        if ($existingUser) {
            $error = 'Email address already registered. Please login or use a different email.';
        } else {
            // Generate verification token
            $verificationToken = bin2hex(random_bytes(32));
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $userId = db_insert('users', [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $hashedPassword,
                'verification_token' => $verificationToken,
                'role' => 'customer',
                'status' => 'active',
                'email_verified' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($userId) {
                // Send verification email
                $verificationLink = SITE_URL . "verify-email.php?token=" . $verificationToken;
                $emailSubject = "Verify Your Email Address - " . SITE_NAME;
                $emailBody = "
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
                            <h2>Welcome to " . SITE_NAME . "!</h2>
                        </div>
                        <div class='content'>
                            <h3>Hello " . htmlspecialchars($name) . ",</h3>
                            <p>Thank you for registering with " . SITE_NAME . ". Please verify your email address to complete your registration.</p>
                            <p>Click the button below to verify your email:</p>
                            <div style='text-align: center;'>
                                <a href='{$verificationLink}' class='button'>Verify Email Address</a>
                            </div>
                            <p>Or copy and paste this link into your browser:</p>
                            <p>{$verificationLink}</p>
                            <p>This link will expire in 24 hours.</p>
                        </div>
                        <div class='footer'>
                            <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                $emailAltBody = "Welcome to " . SITE_NAME . "!\n\n";
                $emailAltBody .= "Please verify your email address by clicking this link: " . $verificationLink . "\n\n";
                $emailAltBody .= "This link will expire in 24 hours.";
                
                $emailResult = sendEmail($email, $emailSubject, $emailBody, $emailAltBody);

                // Store pending verification details so the resend flow can use them.
                $_SESSION['temp_user_id'] = $userId;
                $_SESSION['temp_user_email'] = $email;

                if (!empty($emailResult['success'])) {
                    $_SESSION['message'] = "Registration successful! Please check your email to verify your account.";
                } else {
                    $_SESSION['error'] = "Account created, but we could not send the verification email automatically. Use the resend button below to send it again.";
                    error_log('Registration email failed for ' . $email . ': ' . ($emailResult['error'] ?? 'Unknown error'));
                }

                header('Location: ' . SITE_URL . 'verify-email-sent.php');
                exit();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<?php require_once 'includes/header.php'; ?>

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
<!-- REGISTRATION PAGE -->
<!-- ====================================================== -->
<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="auth-wrapper">
                    <div class="row g-0">
                        <!-- Left Side - Registration Form -->
                        <div class="col-md-7">
                            <div class="auth-form-container">
                                <div class="auth-header">
                                    <h2>Create Account</h2>
                                    <p>Join us and start shopping today!</p>
                                </div>
                                
                                <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" id="registerForm">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="name">Full Name <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                    <input type="text" 
                                                           class="form-control" 
                                                           id="name" 
                                                           name="name" 
                                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                                           placeholder="Enter your full name"
                                                           required>
                                                </div>
                                                <div class="invalid-feedback" id="nameError"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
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
                                                <small class="form-text text-muted">We'll never share your email with anyone else.</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="form-group">
                                                <label for="phone">Phone Number <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                                    <input type="tel" 
                                                           class="form-control" 
                                                           id="phone" 
                                                           name="phone" 
                                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                                           placeholder="Enter your phone number"
                                                           required>
                                                </div>
                                                <div class="invalid-feedback" id="phoneError"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="password">Password <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                    <input type="password" 
                                                           class="form-control" 
                                                           id="password" 
                                                           name="password" 
                                                           placeholder="Create password"
                                                           required>
                                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback" id="passwordError"></div>
                                                <small class="form-text text-muted">Password must be at least 6 characters long.</small>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                    <input type="password" 
                                                           class="form-control" 
                                                           id="confirm_password" 
                                                           name="confirm_password" 
                                                           placeholder="Confirm password"
                                                           required>
                                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback" id="confirmError"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="form-group form-check">
                                                <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                                <label class="form-check-label" for="terms">
                                                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms & Conditions</a> and 
                                                    <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                                                </label>
                                                <div class="invalid-feedback" id="termsError"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-register" id="registerBtn">
                                                <i class="fas fa-user-plus"></i> Create Account
                                            </button>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="auth-divider">
                                                <span>OR</span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="social-login">
                                                <a href="#" class="btn-social btn-google" id="googleLogin">
                                                    <i class="fab fa-google"></i> Continue with Google
                                                </a>
                                                <a href="#" class="btn-social btn-facebook">
                                                    <i class="fab fa-facebook-f"></i> Continue with Facebook
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <div class="col-12">
                                            <div class="auth-footer">
                                                Already have an account? <a href="login.php">Sign In</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Right Side - Benefits -->
                        <div class="col-md-5">
                            <div class="auth-benefits">
                                <div class="benefits-content">
                                    <i class="fas fa-gift benefits-icon"></i>
                                    <h3>Why Join Us?</h3>
                                    <ul class="benefits-list">
                                        <li>
                                            <i class="fas fa-check-circle"></i>
                                            <div>
                                                <strong>Exclusive Offers</strong>
                                                <p>Get special discounts and early access to sales</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-truck"></i>
                                            <div>
                                                <strong>Free Shipping</strong>
                                                <p>On orders over $100</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-undo-alt"></i>
                                            <div>
                                                <strong>Easy Returns</strong>
                                                <p>30-day money-back guarantee</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-star"></i>
                                            <div>
                                                <strong>Reward Points</strong>
                                                <p>Earn points on every purchase</p>
                                            </div>
                                        </li>
                                        <li>
                                            <i class="fas fa-headset"></i>
                                            <div>
                                                <strong>24/7 Support</strong>
                                                <p>Dedicated customer service team</p>
                                            </div>
                                        </li>
                                    </ul>
                                    
                                    <div class="benefits-bonus">
                                        <i class="fas fa-tags"></i>
                                        <div>
                                            <h4>Welcome Bonus!</h4>
                                            <p>Get 20% off your first order with code <strong>WELCOME20</strong></p>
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

<!-- ====================================================== -->
<!-- MODALS -->
<!-- ====================================================== -->

<!-- Terms & Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terms & Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>1. Acceptance of Terms</h6>
                <p>By accessing and using our website, you accept and agree to be bound by these Terms & Conditions.</p>
                
                <h6>2. Account Registration</h6>
                <p>You must be at least 18 years old to create an account. You are responsible for maintaining the confidentiality of your account credentials.</p>
                
                <h6>3. Pricing and Payment</h6>
                <p>All prices are listed in USD. We reserve the right to change prices at any time. Payment must be made at the time of order.</p>
                
                <h6>4. Shipping and Delivery</h6>
                <p>We ship to addresses within the United States. Delivery times are estimates and not guaranteed.</p>
                
                <h6>5. Returns and Refunds</h6>
                <p>Items can be returned within 30 days of delivery for a full refund, provided they are unused and in original packaging.</p>
                
                <h6>6. Privacy Policy</h6>
                <p>Your privacy is important to us. Please review our Privacy Policy for information on how we collect and use your data.</p>
                
                <h6>7. Limitation of Liability</h6>
                <p>We are not liable for any indirect, incidental, or consequential damages arising from your use of our website or products.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
            </div>
        </div>
    </div>
</div>

<!-- Privacy Policy Modal -->
<div class="modal fade" id="privacyModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Information We Collect</h6>
                <p>We collect information you provide directly to us, such as name, email, phone number, and address when you register or make a purchase.</p>
                
                <h6>How We Use Your Information</h6>
                <p>We use your information to process orders, communicate with you, improve our services, and send promotional offers (with your consent).</p>
                
                <h6>Data Security</h6>
                <p>We implement security measures to protect your personal information. However, no method of transmission over the internet is 100% secure.</p>
                
                <h6>Cookies</h6>
                <p>We use cookies to enhance your browsing experience and analyze website traffic.</p>
                
                <h6>Third-Party Services</h6>
                <p>We may share your information with payment processors, shipping carriers, and other service providers necessary to fulfill orders.</p>
                
                <h6>Your Rights</h6>
                <p>You have the right to access, correct, or delete your personal information. Contact us for assistance.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Form validation
    $('#registerForm').on('submit', function(e) {
        let isValid = true;
        
        // Validate name
        const name = $('#name').val().trim();
        if (name.length < 2) {
            $('#name').addClass('is-invalid');
            $('#nameError').text('Please enter your full name (minimum 2 characters)');
            isValid = false;
        } else {
            $('#name').removeClass('is-invalid');
        }
        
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
        
        // Validate phone
        const phone = $('#phone').val().trim();
        const phoneRegex = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
        if (!phoneRegex.test(phone)) {
            $('#phone').addClass('is-invalid');
            $('#phoneError').text('Please enter a valid phone number');
            isValid = false;
        } else {
            $('#phone').removeClass('is-invalid');
        }
        
        // Validate password
        const password = $('#password').val();
        if (password.length < 6) {
            $('#password').addClass('is-invalid');
            $('#passwordError').text('Password must be at least 6 characters long');
            isValid = false;
        } else {
            $('#password').removeClass('is-invalid');
        }
        
        // Validate confirm password
        const confirmPassword = $('#confirm_password').val();
        if (password !== confirmPassword) {
            $('#confirm_password').addClass('is-invalid');
            $('#confirmError').text('Passwords do not match');
            isValid = false;
        } else {
            $('#confirm_password').removeClass('is-invalid');
        }
        
        // Validate terms
        if (!$('#terms').is(':checked')) {
            $('#terms').addClass('is-invalid');
            $('#termsError').text('You must agree to the Terms & Conditions');
            isValid = false;
        } else {
            $('#terms').removeClass('is-invalid');
        }
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            const $btn = $('#registerBtn');
            $btn.html('<i class="fas fa-spinner fa-spin"></i> Creating Account...');
            $btn.prop('disabled', true);
        }
    });
    
    // Real-time validation
    $('#name, #email, #phone, #password, #confirm_password').on('input', function() {
        $(this).removeClass('is-invalid');
    });
    
    $('#terms').on('change', function() {
        $(this).removeClass('is-invalid');
    });
    
    // Toggle password visibility
    $('.toggle-password').click(function() {
        const target = $(this).data('target');
        const input = $('#' + target);
        const type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
    
    // Google login (demo)
    $('#googleLogin').click(function(e) {
        e.preventDefault();
        showToast('Google login will be available soon!', 'info');
    });
    
    // Check password strength
    $('#password').on('input', function() {
        const password = $(this).val();
        let strength = 0;
        
        if (password.length >= 6) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        // You can add strength meter display here
    });
});
</script>

<style>
/* Additional styles for auth page */
.auth-page {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 60px 0;
}

.auth-wrapper {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}

.auth-form-container {
    padding: 50px 40px;
}

.auth-header {
    text-align: center;
    margin-bottom: 30px;
}

.auth-header h2 {
    font-size: 28px;
    font-weight: 700;
    color: #333;
    margin-bottom: 10px;
}

.auth-header p {
    color: #666;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    font-weight: 500;
    margin-bottom: 8px;
    color: #333;
}

.input-group-text {
    background: #f8f9fa;
    border-right: none;
}

.form-control {
    border-left: none;
}

.form-control:focus {
    box-shadow: none;
    border-color: #f77f00;
}

.btn-register {
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px;
    font-weight: 600;
    border: none;
    border-radius: 10px;
    transition: transform 0.3s;
}

.btn-register:hover {
    transform: translateY(-2px);
    color: white;
}

.auth-divider {
    text-align: center;
    position: relative;
    margin: 25px 0;
}

.auth-divider::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    width: 100%;
    height: 1px;
    background: #e0e0e0;
}

.auth-divider span {
    background: white;
    padding: 0 15px;
    position: relative;
    color: #999;
    font-size: 14px;
}

.social-login {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
}

.btn-social {
    flex: 1;
    padding: 10px;
    border-radius: 10px;
    text-align: center;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
}

.btn-google {
    background: #db4437;
    color: white;
}

.btn-google:hover {
    background: #c53929;
    color: white;
}

.btn-facebook {
    background: #4267B2;
    color: white;
}

.btn-facebook:hover {
    background: #365899;
    color: white;
}

.auth-footer {
    text-align: center;
    margin-top: 20px;
    color: #666;
}

.auth-footer a {
    color: #667eea;
    text-decoration: none;
    font-weight: 600;
}

.auth-footer a:hover {
    text-decoration: underline;
}

.auth-benefits {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    height: 100%;
    padding: 50px 40px;
}

.benefits-content {
    text-align: center;
}

.benefits-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.benefits-content h3 {
    font-size: 28px;
    margin-bottom: 30px;
}

.benefits-list {
    list-style: none;
    padding: 0;
    text-align: left;
    margin-bottom: 30px;
}

.benefits-list li {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.benefits-list li i {
    font-size: 24px;
    min-width: 30px;
}

.benefits-list li div p {
    margin: 0;
    font-size: 14px;
    opacity: 0.9;
}

.benefits-bonus {
    background: rgba(255,255,255,0.2);
    border-radius: 15px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    text-align: left;
}

.benefits-bonus i {
    font-size: 40px;
}

.benefits-bonus h4 {
    margin: 0 0 5px 0;
    font-size: 18px;
}

.benefits-bonus p {
    margin: 0;
    font-size: 14px;
}

@media (max-width: 768px) {
    .auth-page {
        padding: 30px 15px;
    }
    
    .auth-form-container {
        padding: 30px 20px;
    }
    
    .auth-benefits {
        padding: 30px 20px;
    }
    
    .social-login {
        flex-direction: column;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>