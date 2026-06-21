<?php
require_once __DIR__ . '/../config/db_connection.php';

// Get cart count
$cartCount = getCartCount();
$wishlistCount = getWishlistCount();
$notificationCount = getNotificationCount();
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
if ($isLoggedIn && !$currentUser) {
    // Session exists but user record is missing; fall back to guest UI.
    $isLoggedIn = false;
}

// Get categories for mega menu
$mainCategories = db_get_rows("SELECT * FROM categories WHERE parent_id IS NULL AND status = 1 ORDER BY sort_order");

// Get all categories for mega menu sidebar
$allCategories = db_get_rows("SELECT * FROM categories WHERE status = 1 ORDER BY parent_id, sort_order");

// Organize categories by parent
$categoriesByParent = [];
foreach ($allCategories as $cat) {
    $parentId = $cat['parent_id'] ? $cat['parent_id'] : 0;
    if (!isset($categoriesByParent[$parentId])) {
        $categoriesByParent[$parentId] = [];
    }
    $categoriesByParent[$parentId][] = $cat;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="description" content="Fashion Store - Shop the latest trends in women's, men's, and kids' fashion. Free shipping on orders over $100.">
    <meta name="keywords" content="fashion, clothing, dresses, shirts, accessories">
    <meta name="author" content="Fashion Store">
    
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 (Free Icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- jQuery (for AJAX) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<!-- ====================================================== -->
<!-- TOP PROMOTIONAL BANNER (Gradient Orange to Red) -->
<!-- ====================================================== -->
<div class="promo-banner">
    <div class="container-fluid">
        <div class="promo-text">
            <i class="fas fa-gift"></i>
            <span>FREE SHIPPING ON ORDERS $100+ | USE CODE: FREESHIP</span>
            <i class="fas fa-truck"></i>
        </div>
    </div>
</div>

<!-- ====================================================== -->
<!-- MAIN HEADER -->
<!-- ====================================================== -->
<header class="main-header">
    <div class="container-fluid">
        <div class="header-wrapper">
            <!-- Mobile Menu Toggle Button -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Logo -->
            <div class="logo">
                <a href="<?php echo SITE_URL; ?>">
                    <i class="fas fa-bolt"></i>
                    <span>SHA Mart</span>
                </a>
            </div>
            
            <!-- Search Bar -->
            <div class="search-bar">
                <form action="<?php echo SITE_URL; ?>product-list.php" method="GET" id="searchForm">
                    <div class="search-wrapper">
                        <input type="text" 
                               name="search" 
                               id="searchInput" 
                               placeholder="Search for products..." 
                               autocomplete="off">
                        <button type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        <div class="search-suggestions" id="searchSuggestions"></div>
                    </div>
                </form>
            </div>
            
            <!-- Header Icons -->
            <div class="header-icons">
                <a href="<?php echo $isLoggedIn ? SITE_URL . 'customer/wishlist.php' : SITE_URL . 'login.php?redirect=' . urlencode(SITE_URL . 'customer/wishlist.php'); ?>" class="icon-link wishlist-icon">
                    <i class="far fa-heart"></i>
                    <?php if ($isLoggedIn && $wishlistCount > 0): ?>
                    <span class="wishlist-count" id="wishlistCount"><?php echo $wishlistCount; ?></span>
                    <?php else: ?>
                    <span class="wishlist-count" id="wishlistCount" style="display:none;">0</span>
                    <?php endif; ?>
                    <span class="icon-label">Wishlist</span>
                </a>
                
                <a href="<?php echo SITE_URL; ?>cart.php" class="icon-link cart-icon">
                    <i class="fas fa-bag-shopping"></i>
                    <span class="cart-count" id="cartCount"><?php echo $cartCount; ?></span>
                    <span class="icon-label">Cart</span>
                </a>
                
                <?php if ($isLoggedIn): ?>
                <div class="dropdown user-dropdown">
                    <button class="dropdown-toggle icon-link js-account-dropdown-toggle" type="button" aria-expanded="false" aria-haspopup="true">
                        <i class="far fa-user"></i>
                        <span class="icon-label"><?php echo htmlspecialchars((string)($currentUser['name'] ?? 'Account')); ?></span>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/profile.php">
                            <i class="fas fa-user-circle"></i> My Profile
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/orders.php">
                            <i class="fas fa-box"></i> My Orders
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>customer/wishlist.php">
                            <i class="fas fa-heart"></i> Wishlist
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a></li>
                    </ul>
                </div>
                <?php else: ?>
                <a href="<?php echo SITE_URL; ?>login.php" class="icon-link">
                    <i class="far fa-user"></i>
                    <span class="icon-label">Account</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<!-- ====================================================== -->
<!-- MEGA MENU NAVIGATION -->
<!-- ====================================================== -->
<nav class="mega-menu-wrapper" id="megaMenuWrapper">
    <div class="container-fluid">
        <div class="main-nav-links">
            <?php foreach ($mainCategories as $category): ?>
            <a href="<?php echo SITE_URL; ?>product-list.php?category=<?php echo $category['slug']; ?>" 
               class="nav-link" 
               data-category-id="<?php echo $category['id']; ?>">
                <?php echo htmlspecialchars($category['name']); ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Mega Menu Panel (Hidden by default) -->
    <div class="mega-menu-panel" id="megaMenuPanel">
        <div class="container-fluid">
            <div class="mega-menu-content">
                <!-- Left Sidebar - Categories -->
                <div class="mega-menu-sidebar" id="megaMenuSidebar">
                    <?php foreach ($mainCategories as $mainCat): ?>
                    <div class="sidebar-category-item" data-category-id="<?php echo $mainCat['id']; ?>">
                        <a href="<?php echo SITE_URL; ?>product-list.php?category=<?php echo $mainCat['slug']; ?>">
                            <?php echo htmlspecialchars($mainCat['name']); ?>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Right Content Area -->
                <div class="mega-menu-main">
                    <!-- Subcategories Section -->
                    <div class="mega-menu-categories" id="megaMenuCategories">
                        <!-- Dynamic content loaded via JavaScript -->
                    </div>
                    
                    <!-- Picks For You Section -->
                    <div class="mega-menu-picks">
                        <h4>✨ Picks For You</h4>
                        <div class="picks-grid" id="picksForYou">
                            <!-- Dynamic content loaded via JavaScript -->
                        </div>
                    </div>
                    
                    <!-- May Also Like Section -->
                    <div class="mega-menu-also-like">
                        <h4>🔥 May Also Like</h4>
                        <div class="also-like-grid" id="mayAlsoLike">
                            <!-- Dynamic content loaded via JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- ====================================================== -->
<!-- MOBILE MENU (Sidebar) -->
<!-- ====================================================== -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>
<div class="mobile-menu-sidebar" id="mobileMenuSidebar">
    <div class="mobile-menu-header">
        <div class="mobile-menu-logo">
            <i class="fas fa-bolt"></i>
            <span>SHEIN</span>
        </div>
        <button class="mobile-menu-close" id="mobileMenuClose">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="mobile-menu-search">
        <form action="<?php echo SITE_URL; ?>product-list.php" method="GET">
            <input type="text" name="search" placeholder="Search products...">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
    
    <div class="mobile-menu-links">
        <?php foreach ($mainCategories as $category): ?>
        <div class="mobile-menu-item">
            <a href="<?php echo SITE_URL; ?>product-list.php?category=<?php echo $category['slug']; ?>">
                <?php echo htmlspecialchars($category['name']); ?>
            </a>
            <?php 
            $subcategories = isset($categoriesByParent[$category['id']]) ? $categoriesByParent[$category['id']] : [];
            if (!empty($subcategories)): 
            ?>
            <button class="mobile-submenu-toggle">
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="mobile-submenu">
                <?php foreach ($subcategories as $subcat): ?>
                <a href="<?php echo SITE_URL; ?>product-list.php?category=<?php echo $subcat['slug']; ?>">
                    <?php echo htmlspecialchars($subcat['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (!$isLoggedIn): ?>
    <div class="mobile-menu-buttons">
        <a href="<?php echo SITE_URL; ?>login.php" class="btn-mobile-login">Login</a>
        <a href="<?php echo SITE_URL; ?>register.php" class="btn-mobile-register">Register</a>
    </div>
    <?php else: ?>
    <div class="mobile-menu-user">
        <a href="<?php echo SITE_URL; ?>customer/dashboard.php">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="<?php echo SITE_URL; ?>logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- ====================================================== -->
<!-- TOAST NOTIFICATION CONTAINER -->
<!-- ====================================================== -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="fas fa-bell me-2"></i>
            <strong class="me-auto">Notification</strong>
            <button type="button" class="btn-close js-toast-close" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="toastMessage">
            <!-- Dynamic message -->
        </div>
    </div>
</div>

<script>
const SITE_URL = '<?php echo rtrim(SITE_URL, '/') . '/'; ?>';
const CURRENCY_SYMBOL = '<?php echo CURRENCY_SYMBOL; ?>';
const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
// Prevent duplicate mega menu controllers (main.js also has one).
window.__megaMenuManagedByHeader = true;

$(document).ready(function() {
    const megaMenuWrapper = $('#megaMenuWrapper');
    const megaMenuPanel = $('#megaMenuPanel');
    const navLinks = $('#megaMenuWrapper .main-nav-links .nav-link');
    const sidebarItems = $('#megaMenuSidebar .sidebar-category-item');

    const SHOW_DELAY = 80;
    const HIDE_DELAY = 260;
    const CACHE_TTL_MS = 5 * 60 * 1000;

    let showTimer = null;
    let hideTimer = null;
    let currentCategoryId = null;
    let renderedCategoryId = null;
    let isOverNav = false;
    let isOverPanel = false;

    const megaMenuCache = {};
    const megaMenuInflight = {};

    function clearShowTimer() {
        if (showTimer) {
            clearTimeout(showTimer);
            showTimer = null;
        }
    }

    function clearHideTimer() {
        if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
        }
    }

    function isMegaHovered() {
        return isOverNav || isOverPanel;
    }

    function setLoadingState() {
        $('#megaMenuCategories').html('<div class="p-3 text-muted">Loading...</div>');
        $('#picksForYou').html('<div class="p-3 text-muted">Loading...</div>');
        $('#mayAlsoLike').html('<div class="p-3 text-muted">Loading...</div>');
    }

    function closeMegaMenuNow() {
        megaMenuPanel.removeClass('active');
        navLinks.removeClass('active');
        sidebarItems.removeClass('active');
        currentCategoryId = null;
    }

    function scheduleHide() {
        clearHideTimer();
        hideTimer = setTimeout(function() {
            if (!isMegaHovered()) {
                closeMegaMenuNow();
            }
        }, HIDE_DELAY);
    }

    function scheduleShow(categoryId) {
        if (!categoryId) return;
        clearShowTimer();
        clearHideTimer();
        showTimer = setTimeout(function() {
            openMegaMenu(categoryId);
        }, SHOW_DELAY);
    }

    function highlightNavLink(categoryId) {
        navLinks.removeClass('active');
        navLinks.filter('[data-category-id="' + categoryId + '"]').addClass('active');
    }

    function highlightSidebarCategory(categoryId) {
        sidebarItems.removeClass('active');
        sidebarItems.filter('[data-category-id="' + categoryId + '"]').addClass('active');
    }

    function normalizeResponse(response) {
        return {
            success: !!response.success,
            categories: response.categories || response.menu_categories || response.category_tree || [],
            picks_for_you: response.picks_for_you || response.picksForYou || response.picks || [],
            may_also_like: response.may_also_like || response.mayAlsoLike || response.also_like || []
        };
    }

    function openMegaMenu(categoryId) {
        if (!categoryId) return;
        const normalizedCategoryId = String(categoryId);
        const isSameCategory = currentCategoryId === normalizedCategoryId && megaMenuPanel.hasClass('active');
        currentCategoryId = normalizedCategoryId;
        highlightNavLink(currentCategoryId);
        highlightSidebarCategory(currentCategoryId);
        megaMenuPanel.addClass('active');
        if (!isSameCategory) {
            loadMegaMenuContent(currentCategoryId);
        }
    }

    function loadMegaMenuContent(categoryId) {
        const key = String(categoryId);
        const cached = megaMenuCache[key];

        if (cached && (Date.now() - cached.cachedAt) < CACHE_TTL_MS) {
            renderMegaMenu(cached.payload, key);
            return;
        }

        const hasRenderableContent = $('#megaMenuCategories').children().length > 0
            || $('#picksForYou').children().length > 0
            || $('#mayAlsoLike').children().length > 0;

        // Prevent "Loading..." flicker when quickly hovering between categories.
        if (!hasRenderableContent || renderedCategoryId === null) {
            setLoadingState();
        }

        if (megaMenuInflight[key]) {
            return;
        }

        megaMenuInflight[key] = $.ajax({
            url: SITE_URL + 'api/mega-menu-ajax.php',
            method: 'POST',
            data: { category_id: key },
            dataType: 'json',
            cache: true,
            // Do not trigger global ajaxStart/ajaxStop (avoids full-screen loading spinner flicker)
            global: false,
            success: function(rawResponse) {
                console.log('[MegaMenu] Raw API response:', rawResponse);
                const response = normalizeResponse(rawResponse || {});
                console.log('[MegaMenu] Normalized response:', response);

                if (!response.success) {
                    console.warn('[MegaMenu] success=false payload:', rawResponse);
                    return;
                }

                megaMenuCache[key] = {
                    payload: response,
                    cachedAt: Date.now()
                };

                if (String(currentCategoryId) === key && megaMenuPanel.hasClass('active')) {
                    renderMegaMenu(response, key);
                }
            },
            error: function(xhr, status, error) {
                console.error('[MegaMenu] AJAX failed:', status, error, xhr.responseText);
                if (String(currentCategoryId) === key) {
                    $('#megaMenuCategories').html('<div class="p-3 text-danger">Failed to load menu.</div>');
                    $('#picksForYou').empty();
                    $('#mayAlsoLike').empty();
                }
            },
            complete: function() {
                delete megaMenuInflight[key];
            }
        });
    }

    function renderMegaMenu(response, categoryId) {
        if (String(currentCategoryId) !== String(categoryId)) return;
        renderedCategoryId = String(categoryId);

        let categoriesHtml = '';
        (response.categories || []).forEach(function(cat) {
            const subcategories = cat.subcategories || cat.children || [];
            categoriesHtml += `
                <div class="category-group">
                    <h4><a href="${SITE_URL}product-list.php?category=${cat.slug}">${cat.name}</a></h4>
                    <ul>
                        ${subcategories.map(function(sub) {
                            return `<li><a href="${SITE_URL}product-list.php?category=${sub.slug}">${sub.name}</a></li>`;
                        }).join('')}
                    </ul>
                </div>
            `;
        });
        $('#megaMenuCategories').html(categoriesHtml || '<div class="p-3 text-muted">No categories found.</div>');

        let picksHtml = '';
        (response.picks_for_you || []).forEach(function(product) {
            picksHtml += `
                <div class="pick-item">
                    <a href="${SITE_URL}product-detail.php?id=${product.id}">
                        <img src="${product.image}" alt="${product.name}">
                        <div class="pick-price">${CURRENCY_SYMBOL}${product.price}</div>
                    </a>
                </div>
            `;
        });
        $('#picksForYou').html(picksHtml || '<div class="p-3 text-muted">No picks available.</div>');

        let alsoLikeHtml = '';
        (response.may_also_like || []).forEach(function(product) {
            alsoLikeHtml += `
                <div class="also-like-item">
                    <a href="${SITE_URL}product-detail.php?id=${product.id}">
                        <img src="${product.image}" alt="${product.name}">
                        <div class="also-like-price">${CURRENCY_SYMBOL}${product.price}</div>
                    </a>
                </div>
            `;
        });
        $('#mayAlsoLike').html(alsoLikeHtml || '<div class="p-3 text-muted">No items available.</div>');
    }

    navLinks.off('.megaMenuHover')
        .on('mouseenter.megaMenuHover focusin.megaMenuHover', function() {
            isOverNav = true;
            scheduleShow($(this).data('category-id'));
        })
        .on('mouseleave.megaMenuHover focusout.megaMenuHover', function(e) {
            const toElement = e.relatedTarget;
            const stillInsideMega = toElement && $(toElement).closest('#megaMenuWrapper, #megaMenuPanel').length > 0;
            if (!stillInsideMega) {
                isOverNav = false;
            }
            clearShowTimer();
            scheduleHide();
        });

    megaMenuWrapper.off('.megaMenuHover')
        .on('mouseenter.megaMenuHover', function() {
            isOverNav = true;
            clearHideTimer();
        })
        .on('mouseleave.megaMenuHover', function(e) {
            const toElement = e.relatedTarget;
            const stillInsideMega = toElement && $(toElement).closest('#megaMenuWrapper, #megaMenuPanel').length > 0;
            if (!stillInsideMega) {
                isOverNav = false;
                scheduleHide();
            }
        });

    megaMenuPanel.off('.megaMenuHover')
        .on('mouseenter.megaMenuHover', function() {
            isOverPanel = true;
            clearHideTimer();
        })
        .on('mouseleave.megaMenuHover', function(e) {
            const toElement = e.relatedTarget;
            const stillInsideMega = toElement && $(toElement).closest('#megaMenuWrapper, #megaMenuPanel').length > 0;
            if (!stillInsideMega) {
                isOverPanel = false;
                scheduleHide();
            }
        });

    sidebarItems.off('.megaMenuHover')
        .on('mouseenter.megaMenuHover focusin.megaMenuHover', function() {
            isOverPanel = true;
            scheduleShow($(this).data('category-id'));
        })
        .on('mouseleave.megaMenuHover focusout.megaMenuHover', function(e) {
            const toElement = e.relatedTarget;
            const stillInsideMega = toElement && $(toElement).closest('#megaMenuWrapper, #megaMenuPanel').length > 0;
            if (!stillInsideMega) {
                scheduleHide();
            }
        });

    // Account dropdown (custom — Bootstrap JS removed from header)
    $(document).on('click', '.js-account-dropdown-toggle', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $menu = $(this).closest('.user-dropdown').find('.dropdown-menu');
        var willOpen = !$menu.hasClass('show');
        $('.user-dropdown .dropdown-menu').removeClass('show');
        $('.js-account-dropdown-toggle').attr('aria-expanded', 'false');
        if (willOpen) {
            $menu.addClass('show');
            $(this).attr('aria-expanded', 'true');
        }
    });
    $(document).on('click', function() {
        $('.user-dropdown .dropdown-menu').removeClass('show');
        $('.js-account-dropdown-toggle').attr('aria-expanded', 'false');
    });
    $(document).on('click', '.user-dropdown .dropdown-menu', function(e) {
        e.stopPropagation();
    });
});
</script>