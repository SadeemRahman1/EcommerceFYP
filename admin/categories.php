<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Categories Management - Admin Panel';
$message = getSession('admin_success', '');
$error = getSession('admin_error', '');
removeSession('admin_success');
removeSession('admin_error');

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $categoryId = (int)$_GET['delete'];
    
    // Check if category has products
    $productCount = db_get_row("SELECT COUNT(*) as count FROM products WHERE category_id = ?", [$categoryId])['count'];
    
    if ($productCount > 0) {
        $error = "Cannot delete category. It has $productCount products assigned to it.";
    } else {
        $result = db_delete('categories', "id = ?", [$categoryId]);
        if ($result) {
            $message = 'Category deleted successfully!';
        } else {
            $error = 'Failed to delete category.';
        }
    }
}

// Handle status toggle
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $categoryId = (int)$_GET['toggle_status'];
    $category = db_get_row("SELECT status FROM categories WHERE id = ?", [$categoryId]);
    $newStatus = $category['status'] == 1 ? 0 : 1;
    db_update('categories', ['status' => $newStatus], "id = ?", [$categoryId]);
    $message = 'Category status updated successfully!';
}

// Handle order update (drag and drop)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $orders = json_decode($_POST['category_order'], true);
    foreach ($orders as $order) {
        db_update('categories', ['sort_order' => $order['order']], "id = ?", [$order['id']]);
    }
    $message = 'Category order updated successfully!';
    header('Location: categories.php');
    exit();
}

// Get all categories
$categories = db_get_rows("
    SELECT c1.*, 
           COUNT(DISTINCT p.id) as product_count,
           (SELECT COUNT(*) FROM categories c2 WHERE c2.parent_id = c1.id) as subcategory_count
    FROM categories c1
    LEFT JOIN products p ON c1.id = p.category_id
    GROUP BY c1.id
    ORDER BY c1.sort_order, c1.name
");

// Organize categories hierarchically
function buildCategoryTree($categories, $parentId = 0, $level = 0) {
    $tree = [];
    foreach ($categories as $category) {
        if ($category['parent_id'] == $parentId) {
            $category['level'] = $level;
            $category['children'] = buildCategoryTree($categories, $category['id'], $level + 1);
            $tree[] = $category;
        }
    }
    return $tree;
}

$categoryTree = buildCategoryTree($categories);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui/1.12.1/themes/base/jquery-ui.min.css">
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
                            <h1>Categories Management</h1>
                            <p>Organize your product categories</p>
                        </div>
                        <button type="button" class="btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal">
                            <i class="fas fa-plus"></i> Add New Category
                        </button>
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
                    
                    <!-- Categories Table -->
                    <div class="data-card">
                        <div class="card-header">
                            <h3><i class="fas fa-folder-tree"></i> Category List</h3>
                            <small>Drag and drop to reorder categories</small>
                        </div>
                        <div class="table-responsive">
                            <form method="POST" id="orderForm">
                                <input type="hidden" name="update_order" value="1">
                                <input type="hidden" name="category_order" id="categoryOrder">
                                <table class="data-table" id="categoriesTable">
                                    <thead>
                                        <tr>
                                            <th width="50">Order</th>
                                            <th width="80">Image</th>
                                            <th>Category Name</th>
                                            <th>Slug</th>
                                            <th>Products</th>
                                            <th>Subcategories</th>
                                            <th>Status</th>
                                            <th width="150">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sortableList">
                                        <?php echo renderCategoryRows($categoryTree); ?>
                                    </tbody>
                                </table>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Category Modal (Add/Edit) -->
    <div class="modal fade" id="categoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalTitle">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="category-save.php" enctype="multipart/form-data">
                    <input type="hidden" name="category_id" id="categoryId" value="0">
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="categoryName" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" name="slug" id="categorySlug" class="form-control">
                            <small class="text-muted">Leave empty to auto-generate</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Parent Category</label>
                            <select name="parent_id" id="parentId" class="form-select">
                                <option value="0">-- Top Level Category --</option>
                                <?php echo renderCategoryOptions($categories, 0, 0); ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Category Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <div id="currentImagePreview" style="display: none; margin-top: 10px;">
                                <img id="currentImage" src="" style="max-width: 100px; border-radius: 8px;">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" id="categoryDescription" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" id="sortOrder" class="form-control" value="0">
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" name="status" id="categoryStatus" class="form-check-input" checked>
                            <label class="form-check-label" for="categoryStatus">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Category</button>
                    </div>
                </form>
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
                    <p>Are you sure you want to delete the category <strong id="deleteCategoryName"></strong>?</p>
                    <p class="text-danger">Warning: This will also delete all subcategories!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete Category</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Sortable functionality for drag-and-drop reordering
            $("#sortableList").sortable({
                update: function(event, ui) {
                    updateOrder();
                }
            });
            
            function updateOrder() {
                let order = [];
                $("#sortableList tr").each(function(index) {
                    order.push({
                        id: $(this).data('id'),
                        order: index
                    });
                });
                $("#categoryOrder").val(JSON.stringify(order));
                $("#orderForm").submit();
            }
            
            // Edit category
            $('.edit-category').click(function() {
                let id = $(this).data('id');
                let name = $(this).data('name');
                let slug = $(this).data('slug');
                let parentId = $(this).data('parent');
                let description = $(this).data('description');
                let sortOrder = $(this).data('sort');
                let status = $(this).data('status');
                let image = $(this).data('image');
                
                $('#categoryModalTitle').text('Edit Category');
                $('#categoryId').val(id);
                $('#categoryName').val(name);
                $('#categorySlug').val(slug);
                $('#parentId').val(parentId);
                $('#categoryDescription').val(description);
                $('#sortOrder').val(sortOrder);
                $('#categoryStatus').prop('checked', status == 1);
                
                if (image) {
                    $('#currentImage').attr('src', '../' + image);
                    $('#currentImagePreview').show();
                } else {
                    $('#currentImagePreview').hide();
                }
                
                $('#categoryModal').modal('show');
            });
            
            // Reset modal on close
            $('#categoryModal').on('hidden.bs.modal', function() {
                $('#categoryModalTitle').text('Add New Category');
                $('#categoryId').val(0);
                $('#categoryName').val('');
                $('#categorySlug').val('');
                $('#parentId').val(0);
                $('#categoryDescription').val('');
                $('#sortOrder').val(0);
                $('#categoryStatus').prop('checked', true);
                $('#currentImagePreview').hide();
                $('#currentImage').attr('src', '');
            });
            
            // Auto-generate slug
            $('#categoryName').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#categorySlug').val(slug);
            });
            
            // Delete confirmation
            $('.delete-category').click(function() {
                let id = $(this).data('id');
                let name = $(this).data('name');
                
                $('#deleteCategoryName').text(name);
                $('#confirmDeleteBtn').attr('href', '?delete=' + id);
                $('#deleteModal').modal('show');
            });
        });
    </script>
</body>
</html>

<?php
function renderCategoryRows($categories, $indent = '') {
    $html = '';
    foreach ($categories as $category) {
        $indentSpaces = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $category['level']);
        $html .= '<tr data-id="' . $category['id'] . '">';
        $html .= '<td><i class="fas fa-grip-vertical sort-handle" style="cursor: move;"></i></td>';
        $html .= '<td>';
        if ($category['image']) {
            $html .= '<img src="../' . $category['image'] . '" alt="' . htmlspecialchars($category['name']) . '" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px;">';
        } else {
            $html .= '<div style="width: 40px; height: 40px; background: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-folder"></i></div>';
        }
        $html .= '</td>';
        $html .= '<td>' . $indentSpaces . '<strong>' . htmlspecialchars($category['name']) . '</strong></td>';
        $html .= '<td><code>' . htmlspecialchars($category['slug']) . '</code></td>';
        $html .= '<td>' . $category['product_count'] . '</td>';
        $html .= '<td>' . $category['subcategory_count'] . '</td>';
        $html .= '<td>';
        $html .= '<span class="status-badge ' . ($category['status'] == 1 ? 'active' : 'inactive') . '">';
        $html .= $category['status'] == 1 ? 'Active' : 'Inactive';
        $html .= '</span>';
        $html .= '</td>';
        $html .= '<td>';
        $html .= '<div class="action-buttons">';
        $html .= '<button type="button" class="btn-icon edit edit-category" ';
        $html .= 'data-id="' . $category['id'] . '" ';
        $html .= 'data-name="' . htmlspecialchars($category['name']) . '" ';
        $html .= 'data-slug="' . htmlspecialchars($category['slug']) . '" ';
        $html .= 'data-parent="' . $category['parent_id'] . '" ';
        $html .= 'data-description="' . htmlspecialchars((string)($category['description'] ?? '')) . '" ';
        $html .= 'data-sort="' . $category['sort_order'] . '" ';
        $html .= 'data-status="' . $category['status'] . '" ';
        $html .= 'data-image="' . $category['image'] . '">';
        $html .= '<i class="fas fa-edit"></i>';
        $html .= '</button>';
        $html .= '<a href="?toggle_status=' . $category['id'] . '" class="btn-icon toggle" title="Toggle Status">';
        $html .= '<i class="fas fa-power-off"></i>';
        $html .= '</a>';
        $html .= '<button type="button" class="btn-icon delete delete-category" ';
        $html .= 'data-id="' . $category['id'] . '" ';
        $html .= 'data-name="' . htmlspecialchars($category['name']) . '">';
        $html .= '<i class="fas fa-trash"></i>';
        $html .= '</button>';
        $html .= '</div>';
        $html .= '</td>';
        $html .= '</tr>';
        
        if (!empty($category['children'])) {
            $html .= renderCategoryRows($category['children'], $indentSpaces);
        }
    }
    return $html;
}

function renderCategoryOptions($categories, $selectedId = 0, $parentId = 0, $level = 0) {
    $html = '';
    foreach ($categories as $category) {
        if ($category['parent_id'] == $parentId) {
            $indent = str_repeat('--', $level) . ($level > 0 ? ' ' : '');
            $selected = ($category['id'] == $selectedId) ? 'selected' : '';
            $html .= '<option value="' . $category['id'] . '" ' . $selected . '>' . $indent . htmlspecialchars($category['name']) . '</option>';
            $html .= renderCategoryOptions($categories, $selectedId, $category['id'], $level + 1);
        }
    }
    return $html;
}
?>