<?php
// Get footer settings
$siteName = SITE_NAME;
$siteEmail = SITE_EMAIL;
$sitePhone = SITE_PHONE;
$currentYear = date('Y');
?>

<!-- ====================================================== -->
<!-- FOOTER SECTION -->
<!-- ====================================================== -->
<footer class="main-footer">
    <div class="container-fluid">
        <!-- Footer Main Content -->
        <div class="footer-content footer-content--clean">
            <div class="row">
                <!-- Company Info -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-logo">
                        <i class="fas fa-bolt"></i>
                        <span><?php echo $siteName; ?></span>
                    </div>
                    <p class="footer-description">
                        Quality products, clear policies, and reliable support—built for a smooth shopping experience.
                    </p>
                    <div class="footer-social">
                        <a href="#" class="social-icon" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-icon" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <h4 class="footer-title">Shop</h4>
                    <ul class="footer-links">
                        <li><a href="product-list.php">All Products</a></li>
                        <li><a href="product-list.php?featured=1">Featured</a></li>
                        <li><a href="product-list.php?new=1">New Arrivals</a></li>
                        <li><a href="product-list.php?bestseller=1">Best Sellers</a></li>
                        <li><a href="sale.php">Sale</a></li>
                    </ul>
                </div>

                <!-- Support -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <h4 class="footer-title">Support</h4>
                    <ul class="footer-links">
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="shipping.php">Shipping</a></li>
                        <li><a href="returns.php">Returns</a></li>
                        <li><a href="size-guide.php">Size Guide</a></li>
                    </ul>
                </div>

                <!-- Account -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <h4 class="footer-title">Account</h4>
                    <ul class="footer-links">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="customer/dashboard.php">Dashboard</a></li>
                            <li><a href="customer/orders.php">My Orders</a></li>
                            <li><a href="customer/wishlist.php">Wishlist</a></li>
                            <li><a href="customer/profile.php">Profile Settings</a></li>
                        <?php else: ?>
                            <li><a href="login.php">Login</a></li>
                            <li><a href="register.php">Register</a></li>
                            <li><a href="forgot-password.php">Forgot Password</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Contact -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <h4 class="footer-title">Contact</h4>
                    <ul class="footer-contact">
                        <li>
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars((string)$sitePhone); ?></span>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars((string)$siteEmail); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Copyright -->
        <div class="copyright">
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; <?php echo $currentYear; ?> <?php echo $siteName; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6">
                    <ul class="footer-legal">
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Cookie Policy</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- ====================================================== -->
<!-- BACK TO TOP BUTTON -->
<!-- ====================================================== -->
<button id="backToTop" class="back-to-top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- ====================================================== -->
<!-- LOADING SPINNER -->
<!-- ====================================================== -->
<div id="loadingSpinner" class="loading-spinner" style="display: none;">
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
</div>

<!-- ====================================================== -->
<!-- COOKIE CONSENT BANNER -->
<!-- ====================================================== -->
<!-- Removed to keep UI minimal and professional -->

<!-- ====================================================== -->
<!-- CUSTOM JAVASCRIPT -->
<!-- ====================================================== -->
<script src="assets/js/main.js"></script>

<script>
// ======================================================
// FOOTER JAVASCRIPT FUNCTIONALITY
// ======================================================
$(document).ready(function() {
    // Back to top button
    $('#backToTop').click(function() {
        $('html, body').animate({ scrollTop: 0 }, 500);
    });
    
    // Show/hide back to top button based on scroll position
    $(window).scroll(function() {
        if ($(this).scrollTop() > 300) {
            $('#backToTop').addClass('show');
        } else {
            $('#backToTop').removeClass('show');
        }
    });
    
    // Full-page spinner only for global AJAX (wishlist/cart use global: false)
    let globalAjaxCount = 0;
    $(document).on('ajaxSend', function(event, jqXHR, settings) {
        if (settings.global === false) {
            return;
        }
        globalAjaxCount++;
        if (globalAjaxCount === 1) {
            $('#loadingSpinner').stop(true, true).show();
        }
    });
    $(document).on('ajaxComplete', function(event, jqXHR, settings) {
        if (settings.global === false) {
            return;
        }
        globalAjaxCount = Math.max(0, globalAjaxCount - 1);
        if (globalAjaxCount === 0) {
            $('#loadingSpinner').stop(true, true).hide();
        }
    });
});

// ======================================================
// GLOBAL FUNCTIONS FOR FOOTER
// ======================================================

// Format currency
window.formatCurrency = function(amount) {
    return '<?php echo CURRENCY_SYMBOL; ?>' + parseFloat(amount).toFixed(2);
};

// Get URL parameters
window.getUrlParameter = function(name) {
    name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
    var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    var results = regex.exec(location.search);
    return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
};

// Debounce function for performance optimization
window.debounce = function(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
};

// Throttle function for scroll events
window.throttle = function(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
};

// Validate email format
window.validateEmail = function(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
};

// Validate phone number
window.validatePhone = function(phone) {
    const re = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
    return re.test(phone);
};

// Get cart count from server
window.getCartCount = function() {
    $.ajax({
        url: SITE_URL + 'api/get-cart-count.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#cartCount').text(response.count);
            }
        }
    });
};

// Update cart count after add/remove
window.updateCartCountGlobal = function() {
    getCartCount();
};

// Show loading state on buttons
window.showButtonLoading = function(button, loadingText = 'Processing...') {
    const originalText = button.html();
    button.data('original-text', originalText);
    button.html(`<i class="fas fa-spinner fa-spin"></i> ${loadingText}`);
    button.prop('disabled', true);
};

window.hideButtonLoading = function(button) {
    const originalText = button.data('original-text');
    if (originalText) {
        button.html(originalText);
    }
    button.prop('disabled', false);
};

// Handle AJAX errors globally
$(document).ajaxError(function(event, jqXHR, ajaxSettings, thrownError) {
    if (jqXHR.status === 403) {
        showToast('You are not authorized to perform this action', 'error');
    } else if (jqXHR.status === 404) {
        showToast('Resource not found', 'error');
    } else if (jqXHR.status === 500) {
        showToast('Server error. Please try again later.', 'error');
    } else if (jqXHR.status !== 0) {
        showToast('An error occurred. Please try again.', 'error');
    }
});

// Track page view for analytics
window.trackPageView = function(pageName) {
    if (typeof gtag !== 'undefined') {
        gtag('config', 'GA_MEASUREMENT_ID', {
            'page_title': pageName,
            'page_location': window.location.href
        });
    }
};

// Initialize on page load
$(document).ready(function() {
    // Track page view
    trackPageView(document.title);
    
    // Lazy load images
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    const src = img.getAttribute('data-src');
                    if (src) {
                        img.src = src;
                        img.removeAttribute('data-src');
                    }
                    imageObserver.unobserve(img);
                }
            });
        });
        
        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
});
</script>

</body>
</html>