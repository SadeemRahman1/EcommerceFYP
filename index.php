<?php
require_once 'includes/header.php';

$pageTitle = 'Home - Shop Latest Fashion Trends';

// Get featured products
$featuredProducts = db_get_rows("
    SELECT p.*, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(DISTINCT r.id) as review_count,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.featured = 1 AND p.status = 1
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 8
");

// Get new arrivals
$newArrivals = db_get_rows("
    SELECT p.*, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(DISTINCT r.id) as review_count,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    WHERE p.new_arrival = 1 AND p.status = 1
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT 8
");

// Get best sellers
$bestSellers = db_get_rows("
    SELECT p.*, 
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(DISTINCT r.id) as review_count,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
           COALESCE(SUM(oi.quantity), 0) as total_sold
    FROM products p
    LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
    LEFT JOIN order_items oi ON p.id = oi.product_id
    WHERE p.best_seller = 1 AND p.status = 1
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 8
");

// Get categories for slider
$categories = db_get_rows("
    SELECT * FROM categories 
    WHERE parent_id IS NULL AND status = 1 
    ORDER BY sort_order 
    LIMIT 6
");

// Banner settings (hardcoded as in your original - no database query)
$heroBanners = [
    [
        'image' => 'data:image/jpeg;base64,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',
        'title' => 'Summer Collection 2024',
        'subtitle' => 'Up to 50% Off',
        'button_text' => 'Shop Now',
        'button_link' => SITE_URL . 'product-list.php?category=women',
        'bg_color' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'
    ],
    [
        'image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=1200&auto=format',
        'title' => "Men's Fashion",
        'subtitle' => 'Style Redefined',
        'button_text' => 'Discover Now',
        'button_link' => SITE_URL . 'product-list.php?category=men',
        'bg_color' => 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)'
    ],
    [
        'image' => 'https://images.unsplash.com/photo-1532453288672-3a27e9be9efd?w=1200&auto=format',
        'title' => 'Accessories',
        'subtitle' => 'Complete Your Look',
        'button_text' => 'Shop Accessories',
        'button_link' => SITE_URL . 'product-list.php?category=accessories',
        'bg_color' => 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <!-- <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->
    <style>
        :root {
            --primary-dark: #000000;
            --primary-light: #ffffff;
            --gray-bg: #f8f9fa;
            --border-color: #e5e5e5;
            --text-muted: #6c757d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: var(--primary-light);
            color: #1a1a1a;
        }
        
        /* Modern Hero Slider - eBay/Shein Inspired */
        .hero-slider {
            position: relative;
            overflow: hidden;
            margin-bottom: 3rem;
        }
        
        .hero-slide {
            position: relative;
            min-height: 550px;
            display: flex;
            align-items: center;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .hero-slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.2) 100%);
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            color: white;
            max-width: 550px;
            padding: 2rem;
        }
        
        .hero-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .btn-hero {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            color: black;
            padding: 1rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-hero:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            color: black;
        }
        
        .hero-image {
            position: relative;
            z-index: 2;
        }
        
        .hero-image img {
            max-height: 450px;
            object-fit: contain;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            .hero-slide {
                min-height: 400px;
            }
        }
        
        /* Category Cards */
        .category-card {
            text-align: center;
            padding: 1.5rem;
            background: white;
            border-radius: 15px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            border: 1px solid var(--border-color);
            margin-bottom: 1rem;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .category-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #000;
        }
        
        .category-name {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1a1a1a;
        }
        
        .category-shop {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        /* Product Cards - Shein Style */
        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .product-image {
            position: relative;
            overflow: hidden;
            background: #f5f5f5;
        }
        
        .product-image img {
            width: 100%;
            aspect-ratio: 1 / 1.2;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 2;
            display: flex;
            gap: 0.5rem;
        }
        
        .badge-discount, .badge-featured, .badge-new, .badge-bestseller {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
        }
        
        .badge-discount {
            background: #e63946;
            color: white;
        }
        
        .badge-featured {
            background: #000;
            color: white;
        }
        
        .badge-new {
            background: #2a9d8f;
            color: white;
        }
        
        .badge-bestseller {
            background: #f4a261;
            color: white;
        }
        
        .product-actions {
            position: absolute;
            bottom: 10px;
            right: 10px;
            display: flex;
            gap: 0.5rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .product-card:hover .product-actions {
            opacity: 1;
        }
        
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .action-btn:hover {
            background: #000;
            color: white;
        }
        
        .product-info {
            padding: 1rem;
        }
        
        .product-title {
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .product-title a {
            text-decoration: none;
            color: #1a1a1a;
        }
        
        .product-rating {
            margin-bottom: 0.5rem;
            font-size: 0.8rem;
        }
        
        .product-rating i {
            color: #ffc107;
        }
        
        .product-price {
            margin-bottom: 0.5rem;
        }
        
        .current-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #000;
        }
        
        .old-price {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-decoration: line-through;
            margin-left: 0.5rem;
        }
        
        .btn-add-to-cart {
            width: 100%;
            padding: 0.6rem;
            background: #000;
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-add-to-cart:hover {
            background: #333;
        }
        
        /* Section Styles */
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .section-subtitle {
            color: var(--text-muted);
        }
        
        /* Tabs */
        .section-tabs {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 1.5rem;
        }
        
        .tab-btn {
            background: none;
            border: none;
            padding: 0.5rem 0;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            position: relative;
        }
        
        .tab-btn.active {
            color: #000;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: #000;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Promo Grid */
        .promo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin: 3rem 0;
        }
        
        .promo-card {
            padding: 2rem;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            color: white;
        }
        
        .promo-tag {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 1rem;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-bottom: 1rem;
        }
        
        .promo-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .btn-promo {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.5rem 1.5rem;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        
        .btn-promo:hover {
            background: white;
            color: black;
        }
        
        .promo-icon {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            font-size: 3rem;
            opacity: 0.3;
        }
        
        /* Features */
        .feature-card {
            text-align: center;
            padding: 1.5rem;
        }
        
        .feature-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        /* Testimonials */
        .testimonial-card {
            background: var(--gray-bg);
            padding: 1.5rem;
            border-radius: 15px;
            height: 100%;
        }
        
        .testimonial-rating {
            color: #ffc107;
            margin-bottom: 1rem;
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 1rem;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .testimonial-author img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        /* Instagram Grid */
        .instagram-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .instagram-item {
            position: relative;
            aspect-ratio: 1;
            overflow: hidden;
            border-radius: 10px;
        }
        
        .instagram-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .instagram-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .instagram-item:hover .instagram-overlay {
            opacity: 1;
        }
        
        .instagram-overlay i {
            font-size: 2rem;
            color: white;
        }
        
        .btn-view-all {
            display: inline-block;
            padding: 0.8rem 2rem;
            border: 2px solid #000;
            color: #000;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-view-all:hover {
            background: #000;
            color: white;
        }
        
        @media (max-width: 768px) {
            .instagram-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .section-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<!-- Hero Banner Carousel -->
<section class="hero-slider">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach ($heroBanners as $index => $banner): ?>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?php echo $index; ?>" 
                    class="<?php echo $index === 0 ? 'active' : ''; ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($heroBanners as $index => $banner): ?>
            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                <div class="hero-slide" style="background-image: url('<?php echo $banner['image']; ?>');">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <div class="hero-content">
                                    <span class="hero-badge">Limited Time Offer</span>
                                    <h1 class="hero-title"><?php echo $banner['title']; ?></h1>
                                    <p class="hero-subtitle"><?php echo $banner['subtitle']; ?></p>
                                    <a href="<?php echo $banner['button_link']; ?>" class="btn-hero">
                                        <?php echo $banner['button_text']; ?> <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
</section>

<!-- Categories Section -->
<section class="container my-5">
    <div class="section-header">
        <h2 class="section-title">Shop by Category</h2>
        <p class="section-subtitle">Explore our wide range of fashion categories</p>
    </div>
    <div class="row">
        <?php foreach ($categories as $category): ?>
        <div class="col-lg-2 col-md-3 col-6">
            <a href="product-list.php?category=<?php echo $category['slug']; ?>" class="category-card">
                <div class="category-icon">
                    <i class="fas <?php echo getCategoryIcon($category['name']); ?>"></i>
                </div>
                <h3 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h3>
                <span class="category-shop">Shop Now <i class="fas fa-arrow-right"></i></span>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Products Section with Tabs -->
<section class="container my-5">
    <div class="section-header">
        <h2 class="section-title">Featured Products</h2>
        <p class="section-subtitle">Hand-picked just for you</p>
        <div class="section-tabs">
            <button class="tab-btn active" data-tab="featured">Featured</button>
            <button class="tab-btn" data-tab="new">New Arrivals</button>
            <button class="tab-btn" data-tab="bestseller">Best Sellers</button>
        </div>
    </div>
    
    <!-- Featured Products Tab -->
    <div class="tab-content active" id="featured-tab">
        <div class="row">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="col-lg-3 col-md-4 col-6">
                <div class="product-card">
                    <div class="product-image">
                        <div class="product-badge">
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="badge-discount">
                                -<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%
                            </span>
                            <?php endif; ?>
                            <?php if ($product['featured']): ?>
                            <span class="badge-featured">Featured</span>
                            <?php endif; ?>
                        </div>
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
                                <i class="fas fa-star <?php echo $i <= $avgRating ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                            <span class="text-muted">(<?php echo $product['review_count']; ?>)</span>
                        </div>
                        <div class="product-price">
                            <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-bag"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- New Arrivals Tab -->
    <div class="tab-content" id="new-tab">
        <div class="row">
            <?php foreach ($newArrivals as $product): ?>
            <div class="col-lg-3 col-md-4 col-6">
                <div class="product-card">
                    <div class="product-image">
                        <div class="product-badge">
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="badge-discount">
                                -<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%
                            </span>
                            <?php endif; ?>
                            <span class="badge-new">New</span>
                        </div>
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
                                <i class="fas fa-star <?php echo $i <= $avgRating ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                            <span class="text-muted">(<?php echo $product['review_count']; ?>)</span>
                        </div>
                        <div class="product-price">
                            <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-bag"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Best Sellers Tab -->
    <div class="tab-content" id="bestseller-tab">
        <div class="row">
            <?php foreach ($bestSellers as $product): ?>
            <div class="col-lg-3 col-md-4 col-6">
                <div class="product-card">
                    <div class="product-image">
                        <div class="product-badge">
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="badge-discount">
                                -<?php echo round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100); ?>%
                            </span>
                            <?php endif; ?>
                            <span class="badge-bestseller">#1 Best Seller</span>
                        </div>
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
                                <i class="fas fa-star <?php echo $i <= $avgRating ? 'text-warning' : 'text-muted'; ?>"></i>
                            <?php endfor; ?>
                            <span class="text-muted">(<?php echo $product['review_count']; ?>)</span>
                        </div>
                        <div class="product-price">
                            <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php if ($product['compare_price'] > $product['price']): ?>
                            <span class="old-price"><?php echo formatPrice($product['compare_price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn-add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-bag"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="text-center mt-4">
        <a href="product-list.php" class="btn-view-all">
            View All Products <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</section>

<!-- Promotional Banner Section -->
<section class="container">
    <div class="promo-grid">
        <div class="promo-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="promo-content">
                <span class="promo-tag">Limited Time Offer</span>
                <h3>Free Shipping</h3>
                <p>On orders over $100</p>
                <a href="product-list.php" class="btn-promo">Shop Now</a>
            </div>
            <i class="fas fa-truck promo-icon"></i>
        </div>
        <div class="promo-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="promo-content">
                <span class="promo-tag">Member Exclusive</span>
                <h3>Extra 20% Off</h3>
                <p>Use Code: MEMBER20</p>
                <a href="product-list.php" class="btn-promo">Shop Now</a>
            </div>
            <i class="fas fa-percent promo-icon"></i>
        </div>
        <div class="promo-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <div class="promo-content">
                <span class="promo-tag">New Arrivals</span>
                <h3>Summer Collection</h3>
                <p>Up to 50% Off</p>
                <a href="product-list.php?new=1" class="btn-promo">Shop Now</a>
            </div>
            <i class="fas fa-sun promo-icon"></i>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="container my-5">
    <div class="row">
        <div class="col-lg-3 col-md-6">
            <div class="feature-card">
                <i class="fas fa-shipping-fast"></i>
                <h4>Free Shipping</h4>
                <p class="text-muted">On orders over $100</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="feature-card">
                <i class="fas fa-undo-alt"></i>
                <h4>30 Days Return</h4>
                <p class="text-muted">Money back guarantee</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="feature-card">
                <i class="fas fa-lock"></i>
                <h4>Secure Payment</h4>
                <p class="text-muted">100% secure transactions</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="feature-card">
                <i class="fas fa-headset"></i>
                <h4>24/7 Support</h4>
                <p class="text-muted">Dedicated customer service</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="container my-5">
    <div class="section-header">
        <h2 class="section-title">What Our Customers Say</h2>
        <p class="section-subtitle">Join thousands of satisfied customers</p>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">"Amazing quality and fast shipping! The dress I ordered exceeded my expectations. Will definitely shop here again."</p>
                <div class="testimonial-author">
                    <img src="https://randomuser.me/api/portraits/women/1.jpg" alt="Customer">
                    <div>
                        <h5 class="mb-0">Sarah Johnson</h5>
                        <small class="text-muted">Verified Buyer</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">"Great customer service! Had an issue with sizing and they resolved it immediately. Highly recommended!"</p>
                <div class="testimonial-author">
                    <img src="https://randomuser.me/api/portraits/men/1.jpg" alt="Customer">
                    <div>
                        <h5 class="mb-0">Michael Chen</h5>
                        <small class="text-muted">Verified Buyer</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">"Love the variety of products! The prices are reasonable and the quality is top-notch. My new favorite store!"</p>
                <div class="testimonial-author">
                    <img src="https://randomuser.me/api/portraits/women/2.jpg" alt="Customer">
                    <div>
                        <h5 class="mb-0">Emily Rodriguez</h5>
                        <small class="text-muted">Verified Buyer</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Instagram Feed Section -->
<section class="container-fluid px-0 my-5">
    <div class="section-header">
        <h2 class="section-title">Follow Us on Instagram</h2>
        <p class="section-subtitle">@fashionstore</p>
    </div>
    <div class="instagram-grid">
        <div class="instagram-item">
            <img src="https://picsum.photos/id/20/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
        <div class="instagram-item">
            <img src="https://picsum.photos/id/26/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
        <div class="instagram-item">
            <img src="https://picsum.photos/id/36/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
        <div class="instagram-item">
            <img src="https://picsum.photos/id/52/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
        <div class="instagram-item">
            <img src="https://picsum.photos/id/66/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
        <div class="instagram-item">
            <img src="https://picsum.photos/id/76/400/400" alt="Instagram">
            <div class="instagram-overlay">
                <i class="fab fa-instagram"></i>
            </div>
        </div>
    </div>
</section>

<?php
// Helper function to get category icon
function getCategoryIcon($categoryName) {
    $icons = [
        'Women' => 'fa-female',
        'Men' => 'fa-male',
        'Kids' => 'fa-child',
        'Beauty' => 'fa-spa',
        'Home & Living' => 'fa-home',
        'Accessories' => 'fa-gem'
    ];
    
    return isset($icons[$categoryName]) ? $icons[$categoryName] : 'fa-tag';
}
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Tab switching functionality
    $('.tab-btn').click(function() {
        let tabId = $(this).data('tab');
        
        // Update active tab button
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        
        // Show corresponding tab content
        $('.tab-content').removeClass('active');
        $('#' + tabId + '-tab').addClass('active');
    });
    
    // Quick view functionality
    $('.quick-view').click(function() {
        const productId = $(this).data('product-id');
        window.location.href = '<?php echo SITE_URL; ?>product-detail.php?id=' + productId;
    });
    
    // Add to cart functionality
    $('.btn-add-to-cart').click(function() {
        const productId = $(this).data('product-id');
        // You can implement AJAX add to cart here
        alert('Product added to cart!');
    });
    
    // Wishlist functionality
    $('.wishlist-btn').click(function() {
        const productId = $(this).data('product-id');
        alert('Added to wishlist!');
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>