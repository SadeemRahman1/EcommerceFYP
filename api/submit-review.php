<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to write a review']);
    exit();
}

$userId = getCurrentUserId();
$productId = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$title = trim($_POST['title'] ?? '');
$comment = trim($_POST['comment'] ?? '');

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit();
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Please select a rating between 1 and 5 stars']);
    exit();
}

if ($title === '' || $comment === '') {
    echo json_encode(['success' => false, 'message' => 'Review title and comment are required']);
    exit();
}

$product = db_get_row("SELECT id, name FROM products WHERE id = ? AND status = 1", [$productId]);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit();
}

if (!userHasDeliveredProduct($userId, $productId)) {
    echo json_encode([
        'success' => false,
        'message' => 'Only customers who received this product can leave a review. Your order must be delivered first.'
    ]);
    exit();
}

if (userHasReviewedProduct($userId, $productId)) {
    echo json_encode(['success' => false, 'message' => 'You have already reviewed this product']);
    exit();
}

$reviewId = db_insert('reviews', [
    'product_id' => $productId,
    'user_id' => $userId,
    'rating' => $rating,
    'title' => strip_tags($title),
    'comment' => strip_tags($comment),
    'status' => 'pending',
    'created_at' => date('Y-m-d H:i:s')
]);

if (!$reviewId) {
    echo json_encode(['success' => false, 'message' => 'Failed to submit review. Please try again.']);
    exit();
}

echo json_encode([
    'success' => true,
    'message' => 'Review submitted successfully! It will appear after admin approval.',
    'review_id' => $reviewId
]);
