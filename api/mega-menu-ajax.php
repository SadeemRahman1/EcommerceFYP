<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

$categoryId = (int)($_POST['category_id'] ?? 0);
if ($categoryId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid category'
    ]);
    exit();
}

// Main category
$mainCategory = db_get_row(
    "SELECT id, name, slug FROM categories WHERE id = ? AND status = 1 LIMIT 1",
    [$categoryId]
);

if (!$mainCategory) {
    echo json_encode([
        'success' => false,
        'message' => 'Category not found'
    ]);
    exit();
}

// Parent + children structure expected by header renderer
$subcategories = db_get_rows(
    "SELECT id, name, slug
     FROM categories
     WHERE parent_id = ? AND status = 1
     ORDER BY sort_order, id",
    [$categoryId]
);

$categories = [[
    'id' => (int)$mainCategory['id'],
    'name' => $mainCategory['name'],
    'slug' => $mainCategory['slug'],
    'subcategories' => array_map(function ($sub) {
        return [
            'id' => (int)$sub['id'],
            'name' => $sub['name'],
            'slug' => $sub['slug']
        ];
    }, $subcategories)
]];

// Picks / suggestions from selected category subtree
$categoryIds = [$categoryId];
foreach ($subcategories as $sub) {
    $categoryIds[] = (int)$sub['id'];
}
$placeholders = implode(',', array_fill(0, count($categoryIds), '?'));

$products = db_get_rows(
    "SELECT p.id, p.name, p.price,
            COALESCE(
                (SELECT image_url FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1 ORDER BY pi.id ASC LIMIT 1),
                (SELECT image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.id ASC LIMIT 1),
                ''
            ) AS image
     FROM products p
     WHERE p.status = 1 AND p.category_id IN ($placeholders)
     ORDER BY p.featured DESC, p.best_seller DESC, p.new_arrival DESC, p.id DESC
     LIMIT 16",
    $categoryIds
);

$fallbackImage = rtrim(SITE_URL, '/') . '/assets/images/placeholder.jpg';
$normalizedProducts = array_map(function ($product) use ($fallbackImage) {
    $image = trim((string)($product['image'] ?? ''));
    if ($image === '') {
        $image = $fallbackImage;
    } elseif (!preg_match('/^https?:\/\//i', $image)) {
        if (strpos($image, '/') === 0) {
            $image = rtrim(SITE_URL, '/') . $image;
        } else {
            $image = rtrim(SITE_URL, '/') . '/' . ltrim($image, '/');
        }
    }

    return [
        'id' => (int)$product['id'],
        'name' => $product['name'],
        'image' => $image,
        'price' => number_format((float)$product['price'], 2, '.', '')
    ];
}, $products);

$picksForYou = array_slice($normalizedProducts, 0, 8);
$mayAlsoLike = array_slice($normalizedProducts, 8, 8);
if (empty($mayAlsoLike)) {
    $mayAlsoLike = $picksForYou;
}

echo json_encode([
    'success' => true,
    'category_id' => $categoryId,
    'categories' => $categories,
    'picks_for_you' => $picksForYou,
    'may_also_like' => $mayAlsoLike
]);
