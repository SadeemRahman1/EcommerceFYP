<?php
require_once 'includes/header.php';

$pageTitle = 'Shop - All Products';

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 1000;
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build where clause
$whereConditions = ["p.status = 1"];
$params = [];

if ($category) {
    // Get category ID from slug
    $catInfo = db_get_row("SELECT id FROM categories WHERE slug = ?", [$category]);
    if ($catInfo) {
        $categoryId = $catInfo['id'];
        // Get all subcategories
        $subCategories = db_get_rows("SELECT id FROM categories WHERE parent_id = ?", [$categoryId]);
        $catIds = [$categoryId];
        foreach ($subCategories as $subCat) {
            $catIds[] = $subCat['id'];
        }
        $placeholders = implode(',', array_fill(0, count($catIds), '?'));
        $whereConditions[] = "p.category_id IN ($placeholders)";
        $params = array_merge($params, $catIds);
    }
}

if ($search) {
    $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($minPrice > 0) {
    $whereConditions[] = "p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice < 1000) {
    $whereConditions[] = "p.price <= ?";
    $params[] = $maxPrice;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total products count
$countSql = "SELECT COUNT(DISTINCT p.id) as total 
             FROM products p 
             WHERE $whereClause";
$totalResult = db_get_row($countSql, $params);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $perPage);

// Build order by clause
switch ($sort) {
    case 'price_low':
        $orderBy = "p.price ASC";
        break;
    case 'price_high':
        $orderBy = "p.price DESC";
        break;
    case 'rating':
        $orderBy = "avg_rating DESC";
        break;
    case 'popularity':
        $orderBy = "total_sold DESC";
        break;
    case 'newest':
    default:
        $orderBy = "p.created_at DESC";
        break;
}

// Get products
$sql = "SELECT p.*, 
               COALESCE(AVG(r.rating), 0) as avg_rating,
               COUNT(DISTINCT r.id) as review_count,
               COALESCE(SUM(oi.quantity), 0) as total_sold,
               (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p
        LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
        LEFT JOIN order_items oi ON p.id = oi.product_id
        WHERE $whereClause
        GROUP BY p.id
        ORDER BY $orderBy
        LIMIT ? OFFSET ?";

$params[] = $perPage;
$params[] = $offset;
$products = db_get_rows($sql, $params);

// Get all categories for filter
$categories = db_get_rows("SELECT * FROM categories WHERE parent_id IS NULL AND status = 1 ORDER BY sort_order");

// Get price range for filter
$priceRange = db_get_row("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE status = 1");
$minPossiblePrice = floor($priceRange['min_price']);
$maxPossiblePrice = ceil($priceRange['max_price']);
?>

<!-- ====================================================== -->
<!-- PRODUCT LISTING PAGE -->
<!-- ====================================================== -->
<div class="product-list-page">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Filters -->
            <div class="col-lg-3">
                <div class="filter-sidebar">
                    <div class="filter-header">
                        <h4><i class="fas fa-filter"></i> Filters</h4>
                        <button class="btn-clear-filters" id="clearFilters">Clear All</button>
                    </div>
                    
                    <!-- Category Filter -->
                    <div class="filter-group">
                        <h5><i class="fas fa-tags"></i> Categories</h5>
                        <div class="filter-options">
                            <div class="filter-option">
                                <label>
                                    <input type="radio" name="category" value="" <?php echo !$category ? 'checked' : ''; ?>>
                                    <span>All Categories</span>
                                </label>
                            </div>
                            <?php foreach ($categories as $cat): ?>
                            <div class="filter-option">
                                <label>
                                    <input type="radio" name="category" value="<?php echo $cat['slug']; ?>" 
                                           <?php echo $category == $cat['slug'] ? 'checked' : ''; ?>>
                                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                    <span class="count">(<?php echo getProductCountByCategory($cat['id']); ?>)</span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Price Range Filter -->
                    <div class="filter-group">
                        <h5><i class="fas fa-dollar-sign"></i> Price Range</h5>
                        <div class="price-range">
                            <div class="price-inputs">
                                <div class="price-input">
                                    <label>Min</label>
                                    <input type="number" id="minPrice" class="form-control" 
                                           placeholder="$0" value="<?php echo $minPrice; ?>">
                                </div>
                                <div class="price-input">
                                    <label>Max</label>
                                    <input type="number" id="maxPrice" class="form-control" 
                                           placeholder="$1000" value="<?php echo $maxPrice; ?>">
                                </div>
                            </div>
                            <div class="price-slider">
                                <div id="priceSlider"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Rating Filter -->
                    <div class="filter-group">
                        <h5><i class="fas fa-star"></i> Customer Rating</h5>
                        <div class="filter-options">
                            <div class="filter-option">
                                <label>
                                    <input type="radio" name="rating" value="">
                                    <span>Any Rating</span>
                                </label>
                            </div>
                            <?php for ($i = 4; $i >= 1; $i--): ?>
                            <div class="filter-option">
                                <label>
                                    <input type="radio" name="rating" value="<?php echo $i; ?>">
                                    <span class="rating-stars">
                                        <?php for ($j = 1; $j <= 5; $j++): ?>
                                            <i class="fas fa-star <?php echo $j <= $i ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                        & Up
                                    </span>
                                </label>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <!-- Availability Filter -->
                    <div class="filter-group">
                        <h5><i class="fas fa-box"></i> Availability</h5>
                        <div class="filter-options">
                            <div class="filter-option">
                                <label>
                                    <input type="checkbox" id="inStock">
                                    <span>In Stock Only</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Apply Filters Button -->
                    <button class="btn-apply-filters" id="applyFilters">
                        Apply Filters <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
            
            <!-- Product Grid -->
            <div class="col-lg-9">
                <div class="product-list-header">
                    <div class="results-info">
                        <h3>Shop</h3>
                        <p>Showing <?php echo count($products); ?> of <?php echo $totalProducts; ?> products</p>
                    </div>
                    <div class="sort-options">
                        <label>Sort by:</label>
                        <select id="sortBy" class="form-select">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                            <option value="popularity" <?php echo $sort == 'popularity' ? 'selected' : ''; ?>>Most Popular</option>
                        </select>
                    </div>
                    <div class="view-options">
                        <button class="view-btn active" data-view="grid"><i class="fas fa-th"></i></button>
                        <button class="view-btn" data-view="list"><i class="fas fa-list"></i></button>
                    </div>
                </div>
                
                <!-- Product Grid View -->
                <div class="product-grid-view" id="productGrid">
                    <div class="row">
                        <?php if (empty($products)): ?>
                        <div class="col-12">
                            <div class="no-products">
                                <i class="fas fa-search"></i>
                                <h3>No products found</h3>
                                <p>Try adjusting your filters or search terms</p>
                                <button class="btn-reset-filters">Reset Filters</button>
                            </div>
                        </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="product-card">
                                    <div class="product-badge">
                                        <?php if ($product['compare_price'] > $product['price']): ?>
                                        <span class="badge-discount">
                                            -<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%
                                        </span>
                                        <?php endif; ?>
                                        <?php if ($product['stock'] <= 5 && $product['stock'] > 0): ?>
                                        <span class="badge-low-stock">Low Stock</span>
                                        <?php elseif ($product['stock'] == 0): ?>
                                        <span class="badge-soldout">Sold Out</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="product-image">
                                        <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                            <img src="<?php echo resolveImageUrl($product['primary_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 class="img-fluid">
                                        </a>
                                        <div class="product-actions">
                                            <button class="action-btn wishlist-btn" data-product-id="<?php echo $product['id']; ?>">
                                                <i class="far fa-heart"></i>
                                            </button>
                                            <button class="action-btn quick-view" data-product-id="<?php echo $product['id']; ?>">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-title">
                                            <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </a>
                                        </h3>
                                        <div class="product-rating">
                                            <?php 
                                            $avgRating = round($product['avg_rating']);
                                            for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $avgRating ? 'active' : ''; ?>"></i>
                                            <?php endfor; ?>
                                            <span>(<?php echo $product['review_count']; ?>)</span>
                                        </div>
                                        <div class="product-price">
                                            <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                                            <?php if ($product['compare_price'] > $product['price']): ?>
                                            <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($product['stock'] > 0): ?>
                                        <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-shopping-bag"></i> Add to Cart
                                        </button>
                                        <?php else: ?>
                                        <button class="btn-out-of-stock" disabled>
                                            <i class="fas fa-times-circle"></i> Out of Stock
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Product List View (Hidden by default) -->
                <div class="product-list-view" id="productList" style="display: none;">
                    <?php foreach ($products as $product): ?>
                    <div class="product-list-item">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <div class="list-image">
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                        <img src="<?php echo resolveImageUrl($product['primary_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="img-fluid">
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="list-info">
                                    <h3>
                                        <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </h3>
                                    <div class="product-rating">
                                        <?php 
                                        $avgRating = round($product['avg_rating']);
                                        for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $avgRating ? 'active' : ''; ?>"></i>
                                        <?php endfor; ?>
                                        <span>(<?php echo $product['review_count']; ?> reviews)</span>
                                    </div>
                                    <p class="product-description">
                                        <?php echo htmlspecialchars(substr($product['short_description'] ?? $product['description'], 0, 150)); ?>...
                                    </p>
                                    <div class="list-price">
                                        <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                                        <?php if ($product['compare_price'] > $product['price']): ?>
                                        <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($product['stock'] > 0): ?>
                                    <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-shopping-bag"></i> Add to Cart
                                    </button>
                                    <?php else: ?>
                                    <button class="btn-out-of-stock" disabled>
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <nav aria-label="Page navigation">
                        <ul class="pagination">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&category=<?php echo $category; ?>&search=<?php echo $search; ?>&sort=<?php echo $sort; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i >= $page - 2 && $i <= $page + 2): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo $category; ?>&search=<?php echo $search; ?>&sort=<?php echo $sort; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&category=<?php echo $category; ?>&search=<?php echo $search; ?>&sort=<?php echo $sort; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Apply filters with AJAX
    $('#applyFilters, #sortBy, input[name="category"], input[name="rating"]').change(function() {
        applyFilters();
    });
    
    $('#clearFilters').click(function() {
        $('input[name="category"]').prop('checked', false);
        $('input[name="category"][value=""]').prop('checked', true);
        $('#minPrice').val('');
        $('#maxPrice').val('');
        $('#inStock').prop('checked', false);
        $('input[name="rating"]').prop('checked', false);
        $('input[name="rating"][value=""]').prop('checked', true);
        applyFilters();
    });
    
    $('.btn-reset-filters').click(function() {
        $('#clearFilters').click();
    });
    
    function applyFilters() {
        let params = new URLSearchParams();
        
        let category = $('input[name="category"]:checked').val();
        if (category) params.set('category', category);
        
        let minPrice = $('#minPrice').val();
        if (minPrice) params.set('min_price', minPrice);
        
        let maxPrice = $('#maxPrice').val();
        if (maxPrice) params.set('max_price', maxPrice);
        
        let rating = $('input[name="rating"]:checked').val();
        if (rating) params.set('rating', rating);
        
        let inStock = $('#inStock').is(':checked');
        if (inStock) params.set('in_stock', 1);
        
        let sort = $('#sortBy').val();
        if (sort) params.set('sort', sort);
        
        let search = '<?php echo $search; ?>';
        if (search) params.set('search', search);
        
        window.location.href = SITE_URL + 'product-list.php?' + params.toString();
    }
    
    // Grid/List view toggle
    $('.view-btn').click(function() {
        let view = $(this).data('view');
        $('.view-btn').removeClass('active');
        $(this).addClass('active');
        
        if (view === 'grid') {
            $('#productGrid').show();
            $('#productList').hide();
            localStorage.setItem('productView', 'grid');
        } else {
            $('#productGrid').hide();
            $('#productList').show();
            localStorage.setItem('productView', 'list');
        }
    });
    
    // Load saved view preference
    let savedView = localStorage.getItem('productView');
    if (savedView === 'list') {
        $('.view-btn[data-view="list"]').click();
    }
    
    // Quick view functionality (redirect to product detail page)
    $('.quick-view').click(function() {
        let productId = $(this).data('product-id');
        window.location.href = SITE_URL + 'product-detail.php?id=' + productId;
    });
});
</script>

<style>
.product-list-page {
    padding: 40px 0;
    background: #f8f9fc;
}

.filter-sidebar {
    background: white;
    border-radius: 16px;
    padding: 25px;
    position: sticky;
    top: 20px;
}

.filter-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.filter-header h4 {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
}

.btn-clear-filters {
    background: none;
    border: none;
    color: #f77f00;
    font-size: 14px;
    cursor: pointer;
}

.filter-group {
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.filter-group h5 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
}

.filter-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.filter-option label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 14px;
}

.filter-option .count {
    color: #999;
    font-size: 12px;
}

.price-inputs {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
}

.price-input {
    flex: 1;
}

.price-input label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    display: block;
}

.btn-apply-filters {
    width: 100%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 12px;
    border-radius: 10px;
    font-weight: 600;
    margin-top: 10px;
}

.product-list-header {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.results-info h3 {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
}

.results-info p {
    margin: 5px 0 0;
    color: #666;
}

.sort-options {
    display: flex;
    align-items: center;
    gap: 10px;
}

.sort-options label {
    margin: 0;
    font-weight: 500;
}

.sort-options select {
    width: 180px;
}

.view-options {
    display: flex;
    gap: 10px;
}

.view-btn {
    width: 40px;
    height: 40px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.view-btn.active {
    background: #f77f00;
    color: white;
    border-color: #f77f00;
}

.product-list-item {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
}

.list-image img {
    width: 100%;
    border-radius: 12px;
}

.list-info h3 {
    font-size: 18px;
    margin-bottom: 10px;
}

.list-info h3 a {
    color: #333;
    text-decoration: none;
}

.product-description {
    color: #666;
    margin: 10px 0;
    line-height: 1.6;
}

.list-price {
    margin: 15px 0;
}

.pagination-wrapper {
    margin-top: 40px;
    text-align: center;
}

.pagination {
    justify-content: center;
}

.no-products {
    text-align: center;
    padding: 60px 20px;
}

.no-products i {
    font-size: 64px;
    color: #ccc;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .filter-sidebar {
        position: static;
        margin-bottom: 20px;
    }
    
    .product-list-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .sort-options {
        justify-content: space-between;
    }
}

/* Quick View Modal Styles */
.quick-view-modal .modal-dialog {
    max-width: 900px;
}
</style>

<?php
function getProductCountByCategory($categoryId) {
    $result = db_get_row("SELECT COUNT(*) as total FROM products WHERE category_id = ? AND status = 1", [$categoryId]);
    return $result['total'];
}
?>

<?php require_once 'includes/footer.php'; ?>