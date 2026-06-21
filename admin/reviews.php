<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Reviews Management - Admin Panel';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_review'])) {
    $reviewId = (int)$_POST['review_id'];
    $newStatus = sanitize($_POST['status'] ?? '');

    if (!in_array($newStatus, ['approved', 'rejected', 'pending'], true)) {
        $error = 'Invalid review status.';
    } else {
        $review = db_get_row("SELECT id, user_id, product_id, title FROM reviews WHERE id = ?", [$reviewId]);
        if ($review) {
            db_update('reviews', [
                'status' => $newStatus,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$reviewId]);

            if ($newStatus === 'approved' && $review['user_id']) {
                db_insert('notifications', [
                    'user_id' => $review['user_id'],
                    'type' => 'review',
                    'title' => 'Review Approved',
                    'message' => 'Your review "' . $review['title'] . '" has been approved and is now visible.',
                    'link' => SITE_URL . 'product-detail.php?id=' . $review['product_id'] . '#reviews',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }

            $message = 'Review status updated successfully!';
        } else {
            $error = 'Review not found.';
        }
    }
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $reviewId = (int)$_GET['delete'];
    if (db_delete('reviews', 'id = ?', [$reviewId])) {
        $message = 'Review deleted successfully!';
    } else {
        $error = 'Failed to delete review.';
    }
}

$statusFilter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$whereConditions = [];
$params = [];

if ($statusFilter !== '') {
    $whereConditions[] = 'r.status = ?';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $whereConditions[] = '(p.name LIKE ? OR u.name LIKE ? OR r.title LIKE ?)';
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$totalReviews = db_get_row("
    SELECT COUNT(*) as total
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    JOIN users u ON r.user_id = u.id
    $whereClause
", $params)['total'];

$reviews = db_get_rows("
    SELECT r.*, p.name as product_name, u.name as user_name, u.email as user_email
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    JOIN users u ON r.user_id = u.id
    $whereClause
    ORDER BY r.created_at DESC
    LIMIT $perPage OFFSET $offset
", $params);

$pendingCount = db_get_row("SELECT COUNT(*) as total FROM reviews WHERE status = 'pending'")['total'];
$totalPages = max(1, (int)ceil($totalReviews / $perPage));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-style.css">
</head>
<body>
    <div class="admin-wrapper">
        <?php include 'includes/admin-sidebar.php'; ?>

        <div class="admin-main">
            <?php include 'includes/admin-header.php'; ?>

            <div class="admin-content">
                <div class="container-fluid">
                    <div class="page-header">
                        <div>
                            <h1>Reviews Management</h1>
                            <p>Approve or reject customer reviews from verified buyers</p>
                        </div>
                        <?php if ($pendingCount > 0): ?>
                        <span class="badge bg-warning text-dark fs-6"><?php echo (int)$pendingCount; ?> pending</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <div class="filter-bar">
                        <form method="GET" class="filter-form">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <input type="text" name="search" class="form-control"
                                           placeholder="Search product, customer, or title..."
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-4">
                                    <select name="status" class="form-select">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Customer</th>
                                    <th>Rating</th>
                                    <th>Review</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($reviews)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No reviews found.</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($reviews as $review): ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>product-detail.php?id=<?php echo (int)$review['product_id']; ?>#reviews" target="_blank">
                                                <?php echo htmlspecialchars($review['product_name']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($review['user_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($review['user_email']); ?></small>
                                        </td>
                                        <td>
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </td>
                                        <td style="max-width: 280px;">
                                            <strong><?php echo htmlspecialchars($review['title']); ?></strong>
                                            <div class="text-muted small"><?php echo htmlspecialchars(mb_strimwidth($review['comment'], 0, 100, '...')); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php
                                                echo $review['status'] === 'approved' ? 'success' : ($review['status'] === 'pending' ? 'warning text-dark' : 'danger');
                                            ?> text-capitalize">
                                                <?php echo htmlspecialchars($review['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($review['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="review_id" value="<?php echo (int)$review['id']; ?>">
                                                <input type="hidden" name="update_review" value="1">
                                                <?php if ($review['status'] !== 'approved'): ?>
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <?php endif; ?>
                                            </form>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="review_id" value="<?php echo (int)$review['id']; ?>">
                                                <input type="hidden" name="update_review" value="1">
                                                <?php if ($review['status'] !== 'rejected'): ?>
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="submit" class="btn btn-sm btn-warning" title="Reject">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <?php endif; ?>
                                            </form>
                                            <a href="?delete=<?php echo (int)$review['id']; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this review permanently?');"
                                               title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
