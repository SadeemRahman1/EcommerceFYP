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
if ($imageId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid image ID']);
    exit();
}

$image = db_get_row("SELECT * FROM product_images WHERE id = ? LIMIT 1", [$imageId]);
if (!$image) {
    echo json_encode(['success' => false, 'error' => 'Image not found']);
    exit();
}

db_delete('product_images', "id = ?", [$imageId]);

$path = '../' . ltrim((string)$image['image_url'], '/');
if (is_file($path)) {
    @unlink($path);
}

// Ensure product still has one primary image.
$nextImage = db_get_row(
    "SELECT id FROM product_images WHERE product_id = ? ORDER BY id ASC LIMIT 1",
    [(int)$image['product_id']]
);
if ($nextImage) {
    db_update('product_images', ['is_primary' => 0], "product_id = ?", [(int)$image['product_id']]);
    db_update('product_images', ['is_primary' => 1], "id = ?", [(int)$nextImage['id']]);
}

echo json_encode(['success' => true]);
?>
