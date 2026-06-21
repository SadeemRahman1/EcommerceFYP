<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $productId = (int)($_POST['product_id'] ?? 0);
            $variationId = !empty($_POST['variation_id']) ? (int)$_POST['variation_id'] : null;
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            if ($productId <= 0) {
                $response = ['success' => false, 'message' => 'Invalid product'];
                break;
            }
            
            // Check product stock
            $product = db_get_row("SELECT stock, name FROM products WHERE id = ? AND status = 1", [$productId]);
            if (!$product) {
                $response = ['success' => false, 'message' => 'Product not found'];
                break;
            }
            
            // Check variation stock if variation selected
            $variationStock = null;
            if ($variationId) {
                $variation = db_get_row("SELECT stock, price_adjustment FROM product_variations WHERE id = ? AND product_id = ?", [$variationId, $productId]);
                if ($variation) {
                    $variationStock = $variation['stock'];
                }
            }
            
            $availableStock = $variationStock !== null ? $variationStock : $product['stock'];
            
            if ($quantity > $availableStock) {
                $response = ['success' => false, 'message' => "Only $availableStock items available in stock"];
                break;
            }
            
            // Add to cart
            if (isLoggedIn()) {
                // Check if item already in cart
                $existingCart = db_get_row("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND (variation_id = ? OR (variation_id IS NULL AND ? IS NULL))", 
                    [getCurrentUserId(), $productId, $variationId, $variationId]);
                
                if ($existingCart) {
                    $newQuantity = $existingCart['quantity'] + $quantity;
                    if ($newQuantity > $availableStock) {
                        $response = ['success' => false, 'message' => "Only $availableStock items available in stock"];
                        break;
                    }
                    db_update('cart', ['quantity' => $newQuantity, 'updated_at' => date('Y-m-d H:i:s')], "id = ?", [$existingCart['id']]);
                } else {
                    db_insert('cart', [
                        'user_id' => getCurrentUserId(),
                        'product_id' => $productId,
                        'variation_id' => $variationId,
                        'quantity' => $quantity,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            } else {
                // Guest cart - store in session
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                $cartKey = $productId . '_' . ($variationId ?: '0');
                if (isset($_SESSION['cart'][$cartKey])) {
                    $newQuantity = $_SESSION['cart'][$cartKey]['quantity'] + $quantity;
                    if ($newQuantity > $availableStock) {
                        $response = ['success' => false, 'message' => "Only $availableStock items available in stock"];
                        break;
                    }
                    $_SESSION['cart'][$cartKey]['quantity'] = $newQuantity;
                } else {
                    $_SESSION['cart'][$cartKey] = [
                        'product_id' => $productId,
                        'variation_id' => $variationId,
                        'quantity' => $quantity
                    ];
                }
            }
            
            $response = ['success' => true, 'message' => 'Product added to cart successfully!'];
            break;
            
        case 'update':
            $cartIdRaw = $_POST['cart_id'] ?? '';
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            if (isLoggedIn()) {
                $cartId = (int)$cartIdRaw;
                if ($cartId <= 0) {
                    $response = ['success' => false, 'message' => 'Invalid cart item'];
                    break;
                }
                $cartItem = db_get_row("SELECT product_id, variation_id FROM cart WHERE id = ? AND user_id = ?", [$cartId, getCurrentUserId()]);
                if ($cartItem) {
                    // Check stock
                    $product = db_get_row("SELECT stock FROM products WHERE id = ?", [$cartItem['product_id']]);
                    $maxStock = $product['stock'];
                    
                    if ($cartItem['variation_id']) {
                        $variation = db_get_row("SELECT stock FROM product_variations WHERE id = ?", [$cartItem['variation_id']]);
                        if ($variation) {
                            $maxStock = $variation['stock'];
                        }
                    }
                    
                    if ($quantity > $maxStock) {
                        $response = ['success' => false, 'message' => "Only $maxStock items available"];
                        break;
                    }
                    
                    db_update('cart', ['quantity' => $quantity, 'updated_at' => date('Y-m-d H:i:s')], "id = ?", [$cartId]);
                    $response = ['success' => true, 'message' => 'Cart updated successfully'];
                } else {
                    $response = ['success' => false, 'message' => 'Cart item not found'];
                }
            } else {
                // Update guest cart
                if (isset($_SESSION['cart'][$cartIdRaw])) {
                    $_SESSION['cart'][$cartIdRaw]['quantity'] = $quantity;
                    $response = ['success' => true, 'message' => 'Cart updated successfully'];
                } else {
                    $response = ['success' => false, 'message' => 'Cart item not found'];
                }
            }
            break;
            
        case 'remove':
            $cartIdRaw = $_POST['cart_id'] ?? '';
            
            if (isLoggedIn()) {
                $cartId = (int)$cartIdRaw;
                if ($cartId <= 0) {
                    $response = ['success' => false, 'message' => 'Invalid cart item'];
                    break;
                }
                db_delete('cart', "id = ? AND user_id = ?", [$cartId, getCurrentUserId()]);
                $response = ['success' => true, 'message' => 'Item removed from cart'];
            } else {
                if (isset($_SESSION['cart'][$cartIdRaw])) {
                    unset($_SESSION['cart'][$cartIdRaw]);
                    $response = ['success' => true, 'message' => 'Item removed from cart'];
                } else {
                    $response = ['success' => false, 'message' => 'Cart item not found'];
                }
            }
            break;
            
        case 'get_count':
            $count = 0;
            if (isLoggedIn()) {
                $result = db_get_row("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?", [getCurrentUserId()]);
                $count = $result['total'] ?? 0;
            } else {
                if (isset($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $item) {
                        $count += $item['quantity'];
                    }
                }
            }
            $response = ['success' => true, 'count' => $count];
            break;
            
        case 'get_cart':
            $cartItems = [];
            $subtotal = 0;
            
            if (isLoggedIn()) {
                $items = db_get_rows("
                    SELECT c.*, p.name, p.slug, p.price,
                           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image,
                           pv.variation_value, pv.price_adjustment
                    FROM cart c
                    JOIN products p ON c.product_id = p.id
                    LEFT JOIN product_variations pv ON c.variation_id = pv.id
                    WHERE c.user_id = ?
                ", [getCurrentUserId()]);
                
                foreach ($items as $item) {
                    $itemPrice = $item['price'] + ($item['price_adjustment'] ?? 0);
                    $cartItems[] = [
                        'id' => $item['id'],
                        'product_id' => $item['product_id'],
                        'name' => $item['name'],
                        'slug' => $item['slug'],
                        'image' => $item['image'] ?: '../assets/images/placeholder.jpg',
                        'price' => formatPrice($itemPrice),
                        'price_raw' => $itemPrice,
                        'quantity' => $item['quantity'],
                        'variation' => $item['variation_value'],
                        'total' => formatPrice($itemPrice * $item['quantity'])
                    ];
                    $subtotal += $itemPrice * $item['quantity'];
                }
            } else {
                if (isset($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $key => $item) {
                        $product = db_get_row("SELECT name, slug, price FROM products WHERE id = ?", [$item['product_id']]);
                        if ($product) {
                            $itemPrice = $product['price'];
                            $variationValue = '';
                            if ($item['variation_id']) {
                                $variation = db_get_row("SELECT variation_value, price_adjustment FROM product_variations WHERE id = ?", [$item['variation_id']]);
                                if ($variation) {
                                    $itemPrice += $variation['price_adjustment'];
                                    $variationValue = $variation['variation_value'];
                                }
                            }
                            $cartItems[] = [
                                'id' => $key,
                                'product_id' => $item['product_id'],
                                'name' => $product['name'],
                                'slug' => $product['slug'],
                                'image' => '../assets/images/placeholder.jpg',
                                'price' => formatPrice($itemPrice),
                                'price_raw' => $itemPrice,
                                'quantity' => $item['quantity'],
                                'variation' => $variationValue,
                                'total' => formatPrice($itemPrice * $item['quantity'])
                            ];
                            $subtotal += $itemPrice * $item['quantity'];
                        }
                    }
                }
            }
            
            $response = [
                'success' => true,
                'items' => $cartItems,
                'subtotal' => formatPrice($subtotal),
                'subtotal_raw' => $subtotal,
                'item_count' => count($cartItems)
            ];
            break;
            
        default:
            $response = ['success' => false, 'message' => 'Unknown action'];
            break;
    }
}

echo json_encode($response);
?>