<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$imageId = (int)($_POST['id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);

if ($imageId <= 0 || $productId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit();
}

$exists = db_get_row(
    "SELECT id FROM product_images WHERE id = ? AND product_id = ? LIMIT 1",
    [$imageId, $productId]
);

if (!$exists) {
    echo json_encode(['success' => false, 'error' => 'Image not found']);
    exit();
}

db_update('product_images', ['is_primary' => 0], "product_id = ?", [$productId]);
db_update('product_images', ['is_primary' => 1], "id = ?", [$imageId]);

echo json_encode(['success' => true]);
?>
