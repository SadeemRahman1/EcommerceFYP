<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get filter parameters
    $category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
    $search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
    $minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
    $maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 10000;
    $rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
    $sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'newest';
    $inStock = isset($_GET['in_stock']) ? (int)$_GET['in_stock'] : 0;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 12;
    $offset = ($page - 1) * $perPage;
    
    // Build where clause
    $whereConditions = ["p.status = 1"];
    $params = [];
    
    // Category filter
    if ($category) {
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
    
    // Search filter
    if ($search) {
        $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Price filter
    if ($minPrice > 0) {
        $whereConditions[] = "p.price >= ?";
        $params[] = $minPrice;
    }
    
    if ($maxPrice < 10000) {
        $whereConditions[] = "p.price <= ?";
        $params[] = $maxPrice;
    }
    
    // Stock filter
    if ($inStock) {
        $whereConditions[] = "p.stock > 0";
    }
    
    $whereClause = implode(" AND ", $whereConditions);
    
    // Get total products count
    $countSql = "SELECT COUNT(DISTINCT p.id) as total 
                 FROM products p 
                 WHERE $whereClause";
    
    // Add rating filter to count
    if ($rating > 0) {
        $countSql = "SELECT COUNT(DISTINCT p.id) as total 
                     FROM products p
                     LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
                     WHERE $whereClause
                     HAVING COALESCE(AVG(r.rating), 0) >= $rating";
    }
    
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
            GROUP BY p.id";
    
    // Add rating HAVING clause if needed
    if ($rating > 0) {
        $sql .= " HAVING COALESCE(AVG(r.rating), 0) >= $rating";
    }
    
    $sql .= " ORDER BY $orderBy LIMIT ? OFFSET ?";
    
    $params[] = $perPage;
    $params[] = $offset;
    $products = db_get_rows($sql, $params);
    
    // Format products for JSON response
    $formattedProducts = [];
    foreach ($products as $product) {
        $formattedProducts[] = [
            'id' => $product['id'],
            'name' => htmlspecialchars($product['name']),
            'slug' => $product['slug'],
            'price' => formatPrice($product['price']),
            'price_raw' => $product['price'],
            'compare_price' => $product['compare_price'] ? formatPrice($product['compare_price']) : null,
            'stock' => $product['stock'],
            'avg_rating' => round($product['avg_rating'], 1),
            'review_count' => $product['review_count'],
            'image' => $product['primary_image'] ?: '../assets/images/placeholder.jpg',
            'discount_percent' => $product['compare_price'] > $product['price'] ? round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100) : 0
        ];
    }
    
    // Get filter options for sidebar
    // Categories with counts
    $categoriesWithCounts = db_get_rows("
        SELECT c.id, c.name, c.slug, COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id AND p.status = 1
        WHERE c.parent_id IS NULL AND c.status = 1
        GROUP BY c.id
        ORDER BY c.sort_order
    ");
    
    // Price range
    $priceRange = db_get_row("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE status = 1");
    
    // Rating counts
    $ratingCounts = [];
    for ($i = 5; $i >= 1; $i--) {
        $count = db_get_row("
            SELECT COUNT(DISTINCT p.id) as count
            FROM products p
            LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
            GROUP BY p.id
            HAVING COALESCE(AVG(r.rating), 0) >= $i
        ");
        $ratingCounts[$i] = $count['count'] ?? 0;
    }
    
    $response = [
        'success' => true,
        'products' => $formattedProducts,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_products' => $totalProducts,
            'per_page' => $perPage,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ],
        'filters' => [
            'categories' => $categoriesWithCounts,
            'price_range' => [
                'min' => floor($priceRange['min_price']),
                'max' => ceil($priceRange['max_price'])
            ],
            'rating_counts' => $ratingCounts
        ],
        'applied_filters' => [
            'category' => $category,
            'search' => $search,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'rating' => $rating,
            'sort' => $sort,
            'in_stock' => $inStock
        ]
    ];
}

echo json_encode($response);

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function formatPrice($price) {
    return CURRENCY_SYMBOL . number_format($price, 2);
}
?>