<?php
require_once '../config/db_connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$reviewId = (int)($_POST['review_id'] ?? 0);

if ($reviewId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid review']);
    exit();
}

$review = db_get_row("SELECT id, helpful_count FROM reviews WHERE id = ? AND status = 'approved'", [$reviewId]);
if (!$review) {
    echo json_encode(['success' => false, 'message' => 'Review not found']);
    exit();
}

if (!isset($_SESSION['helpful_reviews'])) {
    $_SESSION['helpful_reviews'] = [];
}

if (in_array($reviewId, $_SESSION['helpful_reviews'], true)) {
    echo json_encode(['success' => false, 'message' => 'You already marked this review as helpful']);
    exit();
}

$newCount = (int)$review['helpful_count'] + 1;
db_update('reviews', ['helpful_count' => $newCount], 'id = ?', [$reviewId]);
$_SESSION['helpful_reviews'][] = $reviewId;

echo json_encode([
    'success' => true,
    'message' => 'Thank you for your feedback!',
    'count' => $newCount
]);
