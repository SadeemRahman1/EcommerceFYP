/**
 * ======================================================
 * MAIN JAVASCRIPT FILE - SHEIN-STYLE E-COMMERCE PLATFORM
 * Includes: Mega Menu, Cart Functions, Product Filters,
 * Form Validation, User Interactions, AJAX Handlers
 * ======================================================
 */

// ======================================================
// GLOBAL VARIABLES
// ======================================================
let cartUpdateTimer = null;
let searchTimeout = null;
let currentPage = 1;
let isLoading = false;
const wishlistTogglePending = {};

// ======================================================
// DOCUMENT READY - INITIALIZE ALL COMPONENTS
// ======================================================
$(document).ready(function() {
    // Initialize components
    initMegaMenu();
    initMobileMenu();
    initCartHandlers();
    initProductFilters();
    initFormValidation();
    initWishlistHandlers();
    initQuantitySelectors();
    initImageZoom();
    initBackToTop();
    initNewsletterSubscribe();
    initPasswordToggle();
    initStarRating();
    
    // Load cart count on page load
    updateCartCount();
    
    // Load wishlist status for products if logged in
    if (typeof isLoggedIn !== 'undefined' && isLoggedIn) {
        loadWishlistStatus();
    }
});

// ======================================================
// MEGA MENU FUNCTIONALITY
// ======================================================
function initMegaMenu() {
    // Header has a dedicated mega-menu controller with caching/timers.
    // Avoid double-binding handlers from main.js.
    if (window.__megaMenuManagedByHeader) {
        return;
    }

    let hoverTimeout;
    const megaMenuPanel = $('#megaMenuPanel');
    const megaMenuWrapper = $('#megaMenuWrapper');
    const megaNavLinks = $('#megaMenuWrapper .main-nav-links .nav-link');
    const megaSidebarItems = $('#megaMenuSidebar .sidebar-category-item');
    
    if (!megaMenuPanel.length || !megaMenuWrapper.length) return;
    
    // Show mega menu on hover over top nav category links
    megaNavLinks.hover(
        function(e) {
            clearTimeout(hoverTimeout);
            let categoryId = $(this).data('category-id');
            
            if (categoryId) {
                loadMegaMenuContent(categoryId);
                megaMenuPanel.addClass('active');
                highlightSidebarCategory(categoryId);
            }
        },
        function() {
            clearTimeout(hoverTimeout);
            hoverTimeout = setTimeout(() => {
                if (!megaMenuPanel.is(':hover')) {
                    megaMenuPanel.removeClass('active');
                }
            }, 350);
        }
    );
    
    // Keep mega menu open when hovering over wrapper or panel
    megaMenuWrapper.add(megaMenuPanel).hover(
        function() { clearTimeout(hoverTimeout); },
        function() {
            hoverTimeout = setTimeout(() => {
                megaMenuPanel.removeClass('active');
            }, 350);
        }
    );
    
    // Sidebar category hover (left column)
    megaSidebarItems.hover(
        function() {
            let categoryId = $(this).data('category-id');
            loadMegaMenuContent(categoryId);
            highlightNavLink(categoryId);
        },
        function() {}
    );
}

function loadMegaMenuContent(categoryId) {
    $.ajax({
        url: SITE_URL + 'api/mega-menu-ajax.php',
        method: 'POST',
        data: { category_id: categoryId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Update categories
                let categoriesHtml = '';
                response.categories.forEach(function(cat) {
                    categoriesHtml += `
                        <div class="category-group">
                            <h4><a href="${SITE_URL}product-list.php?category=${cat.slug}">${escapeHtml(cat.name)}</a></h4>
                            <ul>
                                ${cat.subcategories.map(sub => `<li><a href="${SITE_URL}product-list.php?category=${sub.slug}">${escapeHtml(sub.name)}</a></li>`).join('')}
                            </ul>
                        </div>
                    `;
                });
                $('#megaMenuCategories').html(categoriesHtml);
                
                // Update picks for you
                let picksHtml = '';
                response.picks_for_you.forEach(function(product) {
                    picksHtml += `
                        <div class="pick-item">
                            <a href="${SITE_URL}product-detail.php?id=${product.id}">
                                <img src="${product.image}" alt="${escapeHtml(product.name)}">
                                <div class="pick-price">${CURRENCY_SYMBOL}${product.price}</div>
                            </a>
                        </div>
                    `;
                });
                $('#picksForYou').html(picksHtml);
                
                // Update may also like
                let alsoLikeHtml = '';
                response.may_also_like.forEach(function(product) {
                    alsoLikeHtml += `
                        <div class="also-like-item">
                            <a href="${SITE_URL}product-detail.php?id=${product.id}">
                                <img src="${product.image}" alt="${escapeHtml(product.name)}">
                                <div class="also-like-price">${CURRENCY_SYMBOL}${product.price}</div>
                            </a>
                        </div>
                    `;
                });
                $('#mayAlsoLike').html(alsoLikeHtml);
            }
        },
        error: function() {
            console.error('Failed to load mega menu content');
        }
    });
}

function highlightSidebarCategory(categoryId) {
    $('.sidebar-category-item').removeClass('active');
    $(`.sidebar-category-item[data-category-id="${categoryId}"]`).addClass('active');
}

function highlightNavLink(categoryId) {
    $('.nav-link').removeClass('active');
    $(`.nav-link[data-category-id="${categoryId}"]`).addClass('active');
}

// ======================================================
// MOBILE MENU
// ======================================================
function initMobileMenu() {
    $('#mobileMenuToggle').click(function() {
        $('#mobileMenuSidebar').addClass('active');
        $('#mobileMenuOverlay').addClass('active');
        $('body').css('overflow', 'hidden');
    });
    
    $('#mobileMenuClose, #mobileMenuOverlay').click(function() {
        $('#mobileMenuSidebar').removeClass('active');
        $('#mobileMenuOverlay').removeClass('active');
        $('body').css('overflow', '');
    });
    
    $('.mobile-submenu-toggle').click(function(e) {
        e.preventDefault();
        $(this).toggleClass('active');
        $(this).parent().find('.mobile-submenu').slideToggle();
    });
}

// ======================================================
// CART FUNCTIONS
// ======================================================
function initCartHandlers() {
    // Add to cart buttons
    $(document).on('click', '.btn-add-to-cart, .btn-add-to-cart-main', function(e) {
        e.preventDefault();
        let productId = $(this).data('product-id');
        let variationId = getSelectedVariations();
        let quantity = $('#productQuantity').length ? parseInt($('#productQuantity').val()) : 1;
        
        addToCart(productId, variationId, quantity);
    });
    
    // Cart quantity update
    $(document).on('click', '.cart-qty-minus, .cart-qty-plus', function() {
        let input = $(this).siblings('.cart-qty-input');
        let currentVal = parseInt(input.val());
        let newVal = currentVal;
        
        if ($(this).hasClass('cart-qty-minus') && currentVal > 1) {
            newVal = currentVal - 1;
        } else if ($(this).hasClass('cart-qty-plus') && currentVal < 99) {
            newVal = currentVal + 1;
        }
        
        if (newVal !== currentVal) {
            input.val(newVal);
            let cartId = input.data('cart-id');
            updateCartQuantity(cartId, newVal);
        }
    });
    
    // Remove from cart
    $(document).on('click', '.cart-remove-btn', function() {
        let cartId = $(this).data('cart-id');
        if (confirm('Are you sure you want to remove this item?')) {
            removeFromCart(cartId);
        }
    });
}

function addToCart(productId, variationId, quantity) {
    $.ajax({
        url: SITE_URL + 'api/cart-ajax.php',
        method: 'POST',
        data: {
            action: 'add',
            product_id: productId,
            variation_id: variationId,
            quantity: quantity
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                updateCartCount();
                
                // Animate cart icon
                $('.cart-icon i').addClass('fa-beat-fade');
                setTimeout(() => {
                    $('.cart-icon i').removeClass('fa-beat-fade');
                }, 500);
                
                // Update mini cart if exists
                if ($('#miniCart').length) {
                    loadMiniCart();
                }
            } else {
                showToast(response.message, 'error');
            }
        },
        error: function() {
            showToast('An error occurred. Please try again.', 'error');
        }
    });
}

function updateCartQuantity(cartId, quantity) {
    $.ajax({
        url: SITE_URL + 'api/cart-ajax.php',
        method: 'POST',
        data: {
            action: 'update',
            cart_id: cartId,
            quantity: quantity
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                updateCartCount();
                location.reload();
            } else {
                showToast(response.message, 'error');
            }
        }
    });
}

function removeFromCart(cartId) {
    $.ajax({
        url: SITE_URL + 'api/cart-ajax.php',
        method: 'POST',
        data: {
            action: 'remove',
            cart_id: cartId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                updateCartCount();
                location.reload();
            }
        }
    });
}

function updateCartCount() {
    $.ajax({
        url: SITE_URL + 'api/cart-ajax.php',
        method: 'POST',
        global: false,
        data: { action: 'get_count' },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('.cart-count').text(response.count);
                if (response.count === 0) {
                    $('.cart-count').hide();
                } else {
                    $('.cart-count').show();
                }
            }
        }
    });
}

function getSelectedVariations() {
    let variations = [];
    $('.variation-btn.selected').each(function() {
        variations.push($(this).data('variation-id'));
    });
    return variations.length ? variations.join(',') : null;
}

// ======================================================
// PRODUCT FILTERS & SEARCH
// ======================================================
function initProductFilters() {
    // Live search
    $('#searchInput').on('input', function() {
        let query = $(this).val();
        
        clearTimeout(searchTimeout);
        
        if (query.length >= 2) {
            searchTimeout = setTimeout(() => {
                searchProducts(query);
            }, 300);
        } else {
            $('#searchSuggestions').hide();
        }
    });
    
    // Filter apply
    $('#applyFilters').click(function() {
        applyFilters();
    });
    
    // Sort change
    $('#sortBy').change(function() {
        applyFilters();
    });
    
    // Price range slider (if using slider)
    if ($('#priceSlider').length) {
        initPriceSlider();
    }
    
    // Clear filters
    $('#clearFilters').click(function() {
        clearAllFilters();
    });
    
    // Rating filter
    $('.rating-filter input').change(function() {
        applyFilters();
    });
    
    // Category filter
    $('.category-filter input').change(function() {
        applyFilters();
    });
}

function searchProducts(query) {
    $.ajax({
        url: SITE_URL + 'api/search-autocomplete.php',
        method: 'POST',
        data: { query: query },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.results.length > 0) {
                let suggestions = '<div class="suggestions-list">';
                response.results.forEach(function(item) {
                    suggestions += `
                        <a href="${SITE_URL}product-detail.php?id=${item.id}" class="suggestion-item">
                            <img src="${item.image}" alt="${escapeHtml(item.name)}">
                            <div>
                                <div class="suggestion-name">${escapeHtml(item.name)}</div>
                                <div class="suggestion-price">${CURRENCY_SYMBOL}${item.price}</div>
                            </div>
                        </a>
                    `;
                });
                suggestions += '</div>';
                $('#searchSuggestions').html(suggestions).show();
            } else {
                $('#searchSuggestions').hide();
            }
        }
    });
}

function applyFilters() {
    let params = new URLSearchParams(window.location.search);
    
    // Category
    let category = $('input[name="category"]:checked').val();
    if (category) params.set('category', category);
    else params.delete('category');
    
    // Price range
    let minPrice = $('#minPrice').val();
    if (minPrice) params.set('min_price', minPrice);
    else params.delete('min_price');
    
    let maxPrice = $('#maxPrice').val();
    if (maxPrice) params.set('max_price', maxPrice);
    else params.delete('max_price');
    
    // Rating
    let rating = $('input[name="rating"]:checked').val();
    if (rating) params.set('rating', rating);
    else params.delete('rating');
    
    // Stock
    let inStock = $('#inStock').is(':checked');
    if (inStock) params.set('in_stock', 1);
    else params.delete('in_stock');
    
    // Sort
    let sort = $('#sortBy').val();
    if (sort) params.set('sort', sort);
    
    // Search
    let search = $('#searchInput').val();
    if (search) params.set('search', search);
    
    window.location.href = SITE_URL + 'product-list.php?' + params.toString();
}

function clearAllFilters() {
    $('input[name="category"]').prop('checked', false);
    $('#minPrice').val('');
    $('#maxPrice').val('');
    $('#inStock').prop('checked', false);
    $('input[name="rating"]').prop('checked', false);
    $('#sortBy').val('newest');
    applyFilters();
}

function initPriceSlider() {
    let minPrice = parseInt($('#priceRangeMin').data('min'));
    let maxPrice = parseInt($('#priceRangeMax').data('max'));
    
    $('#priceSlider').slider({
        range: true,
        min: minPrice,
        max: maxPrice,
        values: [minPrice, maxPrice],
        slide: function(event, ui) {
            $('#minPrice').val(ui.values[0]);
            $('#maxPrice').val(ui.values[1]);
        }
    });
}

// ======================================================
// WISHLIST FUNCTIONS
// ======================================================
function initWishlistHandlers() {
    $(document).on('click', '.wishlist-btn, .btn-wishlist.wishlist-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        let productId = parseInt($(this).data('product-id'), 10);
        let $btn = $(this);

        if (!productId || wishlistTogglePending[productId]) {
            return;
        }
        
        if (typeof isLoggedIn !== 'undefined' && isLoggedIn) {
            toggleWishlist(productId, $btn);
        } else {
            showToast('Please login to add items to wishlist', 'error');
            setTimeout(() => {
                window.location.href = SITE_URL + 'login.php?redirect=' + encodeURIComponent(window.location.pathname);
            }, 2000);
        }
    });
}

function toggleWishlist(productId, $btn) {
    wishlistTogglePending[productId] = true;
    $btn.prop('disabled', true);

    $.ajax({
        url: SITE_URL + 'api/wishlist-ajax.php',
        method: 'POST',
        global: false,
        data: {
            action: 'toggle',
            product_id: productId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const inWishlist = response.added || response.in_wishlist;
                setWishlistButtonState(productId, inWishlist);
                if (response.added) {
                    showToast('Added to wishlist!', 'success');
                } else {
                    showToast('Removed from wishlist', 'info');
                }
                if (typeof response.count !== 'undefined') {
                    updateWishlistCount(response.count);
                }
            } else {
                showToast(response.message || 'Operation failed', 'error');
            }
        },
        error: function(xhr) {
            let message = 'Operation failed. Please try again.';
            if (xhr.responseText) {
                try {
                    const parsed = JSON.parse(xhr.responseText);
                    if (parsed.message) {
                        message = parsed.message;
                    }
                } catch (e) {
                    // ignore non-JSON response
                }
            }
            showToast(message, 'error');
        },
        complete: function() {
            wishlistTogglePending[productId] = false;
            $btn.prop('disabled', false);
        }
    });
}

function setWishlistButtonState(productId, inWishlist) {
    const $targets = $(`.wishlist-btn[data-product-id="${productId}"]`);
    $targets.each(function() {
        const $btn = $(this);
        const $icon = $btn.find('i.fa-heart').first();
        if ($icon.length) {
            $icon.removeClass('far fas').addClass(inWishlist ? 'fas' : 'far');
        }
        $btn.toggleClass('active', inWishlist);
        if ($btn.is('#wishlistBtn')) {
            $btn.html(
                '<i class="' + (inWishlist ? 'fas' : 'far') + ' fa-heart"></i> ' +
                (inWishlist ? 'In Wishlist' : 'Add to Wishlist')
            );
        }
    });
}

function updateWishlistCount(count) {
    const $badge = $('#wishlistCount');
    if (!$badge.length) {
        return;
    }
    const total = parseInt(count, 10) || 0;
    $badge.text(total);
    if (total > 0) {
        $badge.show();
    } else {
        $badge.hide();
    }
}

function loadWishlistStatus() {
    $.ajax({
        url: SITE_URL + 'api/wishlist-ajax.php',
        method: 'POST',
        global: false,
        data: { action: 'list' },
        dataType: 'json',
        success: function(response) {
            if (!response.success || !response.product_ids) {
                return;
            }
            $('.wishlist-btn').each(function() {
                const productId = $(this).data('product-id');
                setWishlistButtonState(productId, response.product_ids.indexOf(parseInt(productId, 10)) !== -1);
            });
            if (typeof response.count !== 'undefined') {
                updateWishlistCount(response.count);
            }
        }
    });
}

// ======================================================
// FORM VALIDATION
// ======================================================
function initFormValidation() {
    // Registration form validation
    $('#registerForm').on('submit', function(e) {
        let isValid = true;
        
        // Name validation
        let name = $('#name').val().trim();
        if (name.length < 2) {
            showFieldError('#name', 'Please enter your full name');
            isValid = false;
        }
        
        // Email validation
        let email = $('#email').val().trim();
        let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showFieldError('#email', 'Please enter a valid email address');
            isValid = false;
        }
        
        // Password validation
        let password = $('#password').val();
        if (password.length < 6) {
            showFieldError('#password', 'Password must be at least 6 characters');
            isValid = false;
        }
        
        // Confirm password
        let confirmPassword = $('#confirm_password').val();
        if (password !== confirmPassword) {
            showFieldError('#confirm_password', 'Passwords do not match');
            isValid = false;
        }
        
        // Terms validation
        if (!$('#terms').is(':checked')) {
            showFieldError('#terms', 'You must agree to the Terms & Conditions');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
    
    // Real-time validation
    $('input').on('input', function() {
        $(this).removeClass('is-invalid');
        $(this).siblings('.invalid-feedback').remove();
    });
    
    // Checkout form validation
    $('#checkoutForm').on('submit', function(e) {
        let isValid = true;
        
        // Shipping address validation
        if ($('#shippingAddress').length) {
            if (!$('#shippingAddress').val().trim()) {
                showFieldError('#shippingAddress', 'Please enter shipping address');
                isValid = false;
            }
        }
        
        // Payment method validation
        if (!$('input[name="payment_method"]:checked').val()) {
            showToast('Please select a payment method', 'error');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
}

function showFieldError(selector, message) {
    $(selector).addClass('is-invalid');
    if ($(selector).siblings('.invalid-feedback').length === 0) {
        $(selector).after(`<div class="invalid-feedback">${message}</div>`);
    } else {
        $(selector).siblings('.invalid-feedback').text(message);
    }
}

// ======================================================
// QUANTITY SELECTORS
// ======================================================
function initQuantitySelectors() {
    $(document).on('click', '.qty-btn.minus', function() {
        let input = $(this).siblings('.qty-input');
        let currentVal = parseInt(input.val());
        if (currentVal > 1) {
            input.val(currentVal - 1).trigger('change');
        }
    });
    
    $(document).on('click', '.qty-btn.plus', function() {
        let input = $(this).siblings('.qty-input');
        let currentVal = parseInt(input.val());
        let max = input.attr('max') || 99;
        if (currentVal < max) {
            input.val(currentVal + 1).trigger('change');
        }
    });
    
    $('.qty-input').on('change', function() {
        let val = parseInt($(this).val());
        let max = $(this).attr('max') || 99;
        if (isNaN(val) || val < 1) val = 1;
        if (val > max) val = max;
        $(this).val(val);
    });
}

// ======================================================
// IMAGE ZOOM FUNCTIONALITY
// ======================================================
function initImageZoom() {
    $(document).on('click', '#imageZoom, .main-image img', function() {
        let imgSrc = $('#mainProductImage').attr('src');
        showImageModal(imgSrc);
    });
    
    // Thumbnail click
    $('.thumbnail-item').click(function() {
        let imgSrc = $(this).data('image');
        $('#mainProductImage').attr('src', imgSrc);
        $('.thumbnail-item').removeClass('active');
        $(this).addClass('active');
    });
}

function showImageModal(imgSrc) {
    let modal = `
        <div class="modal fade zoom-modal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content" style="background: transparent; border: none;">
                    <div class="modal-body" style="text-align: center; padding: 0;">
                        <img src="${imgSrc}" class="img-fluid" style="border-radius: 16px;">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" style="position: absolute; top: 20px; right: 20px;"></button>
                    </div>
                </div>
            </div>
        </div>
    `;
    $('body').append(modal);
    $('.zoom-modal').modal('show');
    $('.zoom-modal').on('hidden.bs.modal', function() {
        $(this).remove();
    });
}

// ======================================================
// BACK TO TOP BUTTON
// ======================================================
function initBackToTop() {
    $(window).scroll(function() {
        if ($(this).scrollTop() > 300) {
            $('#backToTop').addClass('show');
        } else {
            $('#backToTop').removeClass('show');
        }
    });
    
    $('#backToTop').click(function() {
        $('html, body').animate({ scrollTop: 0 }, 500);
    });
}

// ======================================================
// NEWSLETTER SUBSCRIPTION
// ======================================================
function initNewsletterSubscribe() {
    $('#newsletterForm').on('submit', function(e) {
        e.preventDefault();
        
        let email = $('#newsletterEmail').val();
        
        if (!validateEmail(email)) {
            showToast('Please enter a valid email address', 'error');
            return;
        }
        
        $.ajax({
            url: SITE_URL + 'api/subscribe-newsletter.php',
            method: 'POST',
            data: { email: email },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast('Successfully subscribed to newsletter!', 'success');
                    $('#newsletterEmail').val('');
                } else {
                    showToast(response.message || 'Subscription failed', 'error');
                }
            },
            error: function() {
                showToast('An error occurred. Please try again.', 'error');
            }
        });
    });
}

// ======================================================
// PASSWORD TOGGLE VISIBILITY
// ======================================================
function initPasswordToggle() {
    $(document).on('click', '.toggle-password', function() {
        let input = $(this).siblings('input');
        let type = input.attr('type') === 'password' ? 'text' : 'password';
        input.attr('type', type);
        $(this).find('i').toggleClass('fa-eye fa-eye-slash');
    });
}

// ======================================================
// STAR RATING INPUT
// ======================================================
function initStarRating() {
    $('.rating-star').hover(function() {
        let rating = $(this).data('rating');
        highlightStars(rating);
    });
    
    $('.rating-star').click(function() {
        let rating = $(this).data('rating');
        $('#reviewRating').val(rating);
        highlightStars(rating);
        $('.rating-star').addClass('selected');
    });
}

function highlightStars(rating) {
    $('.rating-star').each(function() {
        let starRating = $(this).data('rating');
        if (starRating <= rating) {
            $(this).removeClass('far').addClass('fas');
        } else {
            $(this).removeClass('fas').addClass('far');
        }
    });
}

// ======================================================
// TOAST NOTIFICATIONS
// ======================================================
function showToast(message, type = 'info') {
    let toastEl = $('#liveToast');
    if (!toastEl.length) {
        console.log('[Toast]', type, message);
        return;
    }
    let toastHeader = toastEl.find('.toast-header');
    
    if (type === 'success') {
        toastHeader.find('i').attr('class', 'fas fa-check-circle me-2');
        toastHeader.find('strong').text('Success');
        toastHeader.css('background-color', '#d4edda');
    } else if (type === 'error') {
        toastHeader.find('i').attr('class', 'fas fa-exclamation-circle me-2');
        toastHeader.find('strong').text('Error');
        toastHeader.css('background-color', '#f8d7da');
    } else {
        toastHeader.find('i').attr('class', 'fas fa-bell me-2');
        toastHeader.find('strong').text('Notification');
        toastHeader.css('background-color', '');
    }
    
    $('#toastMessage').text(message);
    let toast = new bootstrap.Toast(toastEl);
    toast.show();
}

// ======================================================
// UTILITY FUNCTIONS
// ======================================================
function validateEmail(email) {
    let re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePhone(phone) {
    let re = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
    return re.test(phone);
}

function escapeHtml(str) {
    if (!str) return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatPrice(amount) {
    return CURRENCY_SYMBOL + parseFloat(amount).toFixed(2);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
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
}

// Full-page AJAX spinner is managed in includes/footer.php (ajaxSend/ajaxComplete).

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

// ======================================================
// PRODUCT PAGE SPECIFIC FUNCTIONS
// ======================================================
function initProductVariations() {
    let basePrice = parseFloat($('#basePrice').data('price'));
    
    $('.variation-btn').click(function() {
        let type = $(this).closest('.variation-options').data('type');
        let priceAdjustment = parseFloat($(this).data('price-adjustment'));
        
        $(this).closest('.variation-options').find('.variation-btn').removeClass('selected');
        $(this).addClass('selected');
        
        updateProductPrice(basePrice);
    });
    
    function updateProductPrice(basePrice) {
        let totalAdjustment = 0;
        $('.variation-btn.selected').each(function() {
            totalAdjustment += parseFloat($(this).data('price-adjustment'));
        });
        let newPrice = basePrice + totalAdjustment;
        $('.current-price').text(formatPrice(newPrice));
    }
}

// ======================================================
// LAZY LOAD IMAGES
// ======================================================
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

// ======================================================
// COOKIE CONSENT
// ======================================================
if (!localStorage.getItem('cookieConsent')) {
    setTimeout(() => {
        $('#cookieConsent').fadeIn();
    }, 1000);
}

$('.btn-cookie-accept').click(function() {
    localStorage.setItem('cookieConsent', 'accepted');
    $('#cookieConsent').fadeOut();
});

$('.btn-cookie-settings').click(function() {
    showToast('Cookie settings coming soon', 'info');
});

// ======================================================
// EXPORT GLOBAL FUNCTIONS
// ======================================================
window.addToCart = addToCart;
window.updateCartCount = updateCartCount;
window.showToast = showToast;
window.formatPrice = formatPrice;
window.validateEmail = validateEmail;
window.validatePhone = validatePhone;
window.debounce = debounce;
window.throttle = throttle;
window.escapeHtml = escapeHtml;