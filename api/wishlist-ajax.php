<?php
require_once '../config/db_connection.php';

if (ob_get_level()) {
    ob_clean();
}
header('Content-Type: application/json; charset=utf-8');
$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode($response);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$action = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);
$userId = (int)getCurrentUserId();

switch ($action) {
    case 'toggle':
        if ($productId <= 0) {
            $response = ['success' => false, 'message' => 'Invalid product'];
            break;
        }

        $product = db_get_row("SELECT id FROM products WHERE id = ? AND status = 1", [$productId]);
        if (!$product) {
            $response = ['success' => false, 'message' => 'Product not found'];
            break;
        }

        $existing = db_get_row("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", [$userId, $productId]);
        if ($existing) {
            db_delete('wishlists', "user_id = ? AND product_id = ?", [$userId, $productId]);
            $response = [
                'success' => true,
                'added' => false,
                'in_wishlist' => false,
                'message' => 'Removed from wishlist',
                'count' => getWishlistCount()
            ];
        } else {
            db_insert('wishlists', [
                'user_id' => $userId,
                'product_id' => $productId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $response = [
                'success' => true,
                'added' => true,
                'in_wishlist' => true,
                'message' => 'Added to wishlist',
                'count' => getWishlistCount()
            ];
        }
        break;

    case 'check':
        if ($productId <= 0) {
            $response = ['success' => false, 'message' => 'Invalid product'];
            break;
        }
        $existing = db_get_row("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", [$userId, $productId]);
        $response = [
            'success' => true,
            'in_wishlist' => (bool)$existing,
            'count' => getWishlistCount()
        ];
        break;

    case 'list':
        $rows = db_get_rows("SELECT product_id FROM wishlists WHERE user_id = ?", [$userId]);
        $productIds = array_map(static function ($row) {
            return (int)$row['product_id'];
        }, $rows);
        $response = [
            'success' => true,
            'product_ids' => $productIds,
            'count' => count($productIds)
        ];
        break;

    case 'count':
        $response = [
            'success' => true,
            'count' => getWishlistCount()
        ];
        break;

    case 'remove':
        if ($productId <= 0) {
            $response = ['success' => false, 'message' => 'Invalid product'];
            break;
        }
        db_delete('wishlists', "user_id = ? AND product_id = ?", [$userId, $productId]);
        $response = [
            'success' => true,
            'message' => 'Removed from wishlist',
            'count' => getWishlistCount()
        ];
        break;

    default:
        $response = ['success' => false, 'message' => 'Unknown action'];
        break;
}

echo json_encode($response);
exit();
