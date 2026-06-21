<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$orderId = (int)($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Order ID is required']);
    exit();
}

$items = db_get_rows(
    "SELECT product_name, variation_details, quantity, price, total
     FROM order_items
     WHERE order_id = ?
     ORDER BY id ASC",
    [$orderId]
);

foreach ($items as &$item) {
    $item['price'] = formatPrice($item['price']);
    $item['total'] = formatPrice($item['total']);
}
unset($item);

echo json_encode([
    'success' => true,
    'items' => $items
]);
?>
