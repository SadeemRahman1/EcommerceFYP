<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Products Management - Admin Panel';
$message = '';
$error = '';

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $productId = (int)$_GET['delete'];
    
    // Get product images to delete files
    $images = db_get_rows("SELECT image_url FROM product_images WHERE product_id = ?", [$productId]);
    foreach ($images as $image) {
        $filePath = '../' . $image['image_url'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    
    // Delete product (cascade will delete images and variations)
    $result = db_delete('products', "id = ?", [$productId]);
    
    if ($result) {
        $message = 'Product deleted successfully!';
    } else {
        $error = 'Failed to delete product.';
    }
}

// Handle status toggle
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $productId = (int)$_GET['toggle_status'];
    $product = db_get_row("SELECT status FROM products WHERE id = ?", [$productId]);
    $newStatus = $product['status'] == 1 ? 0 : 1;
    db_update('products', ['status' => $newStatus], "id = ?", [$productId]);
    $message = 'Product status updated successfully!';
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$stock = isset($_GET['stock']) ? sanitize($_GET['stock']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = [];
$params = [];

if ($search) {
    $whereConditions[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($category > 0) {
    $whereConditions[] = "p.category_id = ?";
    $params[] = $category;
}

if ($status !== '') {
    $whereConditions[] = "p.status = ?";
    $params[] = $status;
}

if ($stock === 'low') {
    $whereConditions[] = "p.stock < 10 AND p.stock > 0";
} elseif ($stock === 'out') {
    $whereConditions[] = "p.stock = 0";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total products count
$countSql = "SELECT COUNT(*) as total FROM products p $whereClause";
$totalResult = db_get_row($countSql, $params);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $perPage);

// Get products
$sql = "SELECT p.*, c.name as category_name,
        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        $whereClause
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $perPage;
$params[] = $offset;
$products = db_get_rows($sql, $params);

// Get categories for filter
$categories = db_get_rows("SELECT id, name FROM categories ORDER BY name");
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
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>Products Management</h1>
                            <p>Manage your product catalog</p>
                        </div>
                        <a href="product-form.php" class="btn-primary">
                            <i class="fas fa-plus"></i> Add New Product
                        </a>
                    </div>
                    
                    <!-- Messages -->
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
                    
                    <!-- Filters -->
                    <div class="filter-bar">
                        <form method="GET" class="filter-form">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <select name="category" class="form-select">
                                        <option value="0">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                                        <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="stock" class="form-select">
                                        <option value="">All Stock</option>
                                        <option value="low" <?php echo $stock === 'low' ? 'selected' : ''; ?>>Low Stock (&lt;10)</option>
                                        <option value="out" <?php echo $stock === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn-filter">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Products Table -->
                    <div class="data-card">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th width="50">ID</th>
                                        <th width="80">Image</th>
                                        <th>Product Name</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($products)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center">No products found</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td><?php echo $product['id']; ?></td>
                                            <td>
                                                <img src="<?php echo resolveImageUrl($product['primary_image'] ?? '', SITE_URL . 'assets/images/placeholder.jpg'); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                <br>
                                                <small class="text-muted">SKU: <?php echo htmlspecialchars($product['sku']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                            <td><?php echo formatPrice($product['price']); ?></td>
                                            <td>
                                                <?php if ($product['stock'] <= 0): ?>
                                                    <span class="stock-badge out">Out of Stock</span>
                                                <?php elseif ($product['stock'] < 10): ?>
                                                    <span class="stock-badge low">Low: <?php echo $product['stock']; ?></span>
                                                <?php else: ?>
                                                    <span class="stock-badge in">In: <?php echo $product['stock']; ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo $product['status'] == 1 ? 'active' : 'inactive'; ?>">
                                                    <?php echo $product['status'] == 1 ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($product['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="product-form.php?id=<?php echo $product['id']; ?>" 
                                                       class="btn-icon edit" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?toggle_status=<?php echo $product['id']; ?>" 
                                                       class="btn-icon toggle" title="Toggle Status">
                                                        <i class="fas fa-power-off"></i>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn-icon delete" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#deleteModal"
                                                            data-product-id="<?php echo $product['id']; ?>"
                                                            data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                                                            title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                        <div class="pagination-wrapper">
                            <nav>
                                <ul class="pagination">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>&stock=<?php echo $stock; ?>">
                                            Previous
                                        </a>
                                    </li>
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>&stock=<?php echo $stock; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>&status=<?php echo $status; ?>&stock=<?php echo $stock; ?>">
                                            Next
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the product <strong id="deleteProductName"></strong>?</p>
                    <p class="text-danger">This action cannot be undone. All product images and variations will also be deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete Product</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Set up delete modal
            $('#deleteModal').on('show.bs.modal', function(event) {
                const button = $(event.relatedTarget);
                const productId = button.data('product-id');
                const productName = button.data('product-name');
                
                $('#deleteProductName').text(productName);
                $('#confirmDeleteBtn').attr('href', '?delete=' + productId);
            });
        });
    </script>
</body>
</html>