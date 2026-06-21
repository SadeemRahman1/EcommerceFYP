<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

$pageTitle = 'Product Form - Admin Panel';
$message = '';
$error = '';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $productId > 0;

// Get product data if editing
$product = null;
$productImages = [];
$productVariations = [];

if ($isEdit) {
    $product = db_get_row("SELECT * FROM products WHERE id = ?", [$productId]);
    if (!$product) {
        header('Location: products.php');
        exit();
    }
    $productImages = db_get_rows("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order", [$productId]);
    $productVariations = db_get_rows("SELECT * FROM product_variations WHERE product_id = ? ORDER BY variation_name", [$productId]);
}

// Get categories for dropdown
$categories = db_get_rows("SELECT id, name, parent_id FROM categories ORDER BY parent_id, name");

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $slug = !empty($_POST['slug']) ? sanitize($_POST['slug']) : createSlug($name);
    $categoryId = (int)$_POST['category_id'];
    $description = sanitize($_POST['description']);
    $shortDescription = sanitize($_POST['short_description']);
    $price = (float)$_POST['price'];
    $comparePrice = (float)$_POST['compare_price'];
    $costPrice = (float)$_POST['cost_price'];
    $stock = (int)$_POST['stock'];
    $sku = sanitize($_POST['sku']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    $newArrival = isset($_POST['new_arrival']) ? 1 : 0;
    $bestSeller = isset($_POST['best_seller']) ? 1 : 0;
    $status = isset($_POST['status']) ? 1 : 0;
    $weight = (float)$_POST['weight'];
    $metaTitle = sanitize($_POST['meta_title']);
    $metaDescription = sanitize($_POST['meta_description']);
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = 'Product name is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';
    if (empty($sku)) $errors[] = 'SKU is required';
    
    // Check if SKU already exists (for new product or if changed)
    $existingSku = db_get_row("SELECT id FROM products WHERE sku = ? AND id != ?", [$sku, $productId]);
    if ($existingSku) {
        $errors[] = 'SKU already exists. Please use a unique SKU.';
    }
    
    if (empty($errors)) {
        $productData = [
            'name' => $name,
            'slug' => $slug,
            'category_id' => $categoryId ?: null,
            'description' => $description,
            'short_description' => $shortDescription,
            'price' => $price,
            'compare_price' => $comparePrice ?: null,
            'cost_price' => $costPrice ?: null,
            'stock' => $stock,
            'sku' => $sku,
            'featured' => $featured,
            'new_arrival' => $newArrival,
            'best_seller' => $bestSeller,
            'status' => $status,
            'weight' => $weight ?: null,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($isEdit) {
            db_update('products', $productData, "id = ?", [$productId]);
            $message = 'Product updated successfully!';
        } else {
            $productData['created_at'] = date('Y-m-d H:i:s');
            $productId = db_insert('products', $productData);
            $message = 'Product created successfully!';
            $isEdit = true;
        }
        
        // Handle primary image from URL or upload
        $primaryImageUrl = sanitize($_POST['primary_image_url'] ?? '');
        if ($primaryImageUrl && filter_var($primaryImageUrl, FILTER_VALIDATE_URL)) {
            // Check if primary image already exists
            $existingPrimary = db_get_row("SELECT id FROM product_images WHERE product_id = ? AND is_primary = 1", [$productId]);
            if ($existingPrimary) {
                db_update('product_images', ['image_url' => $primaryImageUrl], "id = ?", [$existingPrimary['id']]);
            } else {
                db_insert('product_images', [
                    'product_id' => $productId,
                    'image_url' => $primaryImageUrl,
                    'is_primary' => 1,
                    'sort_order' => 0
                ]);
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Handle image upload via AJAX (separate endpoint)
if (isset($_FILES['product_image']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $uploadDir = '../assets/images/products/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $result = uploadFile($_FILES['product_image'], $uploadDir, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    
    if ($result['success']) {
        // Save to database if product exists
        if ($productId) {
            $imageUrl = 'assets/images/products/' . $result['filename'];
            $isPrimary = db_get_row("SELECT COUNT(*) as count FROM product_images WHERE product_id = ?", [$productId])['count'] == 0;
            db_insert('product_images', [
                'product_id' => $productId,
                'image_url' => $imageUrl,
                'is_primary' => $isPrimary ? 1 : 0,
                'sort_order' => 0
            ]);
        }
        echo json_encode(['success' => true, 'url' => $result['filename']]);
    } else {
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
    exit();
}

// Handle variation management via AJAX
if (isset($_POST['action']) && $_POST['action'] === 'save_variations' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    if (!$productId) {
        echo json_encode(['success' => false, 'error' => 'Product ID required']);
        exit();
    }
    
    // Delete existing variations
    db_delete('product_variations', "product_id = ?", [$productId]);
    
    // Insert new variations
    $variationNames = $_POST['variation_name'] ?? [];
    $variationValues = $_POST['variation_value'] ?? [];
    $variationStocks = $_POST['variation_stock'] ?? [];
    $variationPrices = $_POST['variation_price'] ?? [];
    
    for ($i = 0; $i < count($variationNames); $i++) {
        if (!empty($variationNames[$i]) && !empty($variationValues[$i])) {
            db_insert('product_variations', [
                'product_id' => $productId,
                'variation_name' => sanitize($variationNames[$i]),
                'variation_value' => sanitize($variationValues[$i]),
                'stock' => (int)$variationStocks[$i],
                'price_adjustment' => (float)$variationPrices[$i],
                'sku' => $sku . '-' . strtoupper(substr($variationValues[$i], 0, 3))
            ]);
        }
    }
    
    echo json_encode(['success' => true]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css">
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
                            <h1><?php echo $isEdit ? 'Edit Product' : 'Add New Product'; ?></h1>
                            <p><?php echo $isEdit ? 'Modify product details' : 'Create a new product'; ?></p>
                        </div>
                        <a href="products.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Products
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
                    
                    <!-- Product Form -->
                    <form method="POST" id="productForm">
                        <div class="row">
                            <div class="col-lg-8">
                                <!-- Basic Information -->
                                <div class="form-card">
                                    <h3>Basic Information</h3>
                                    
                                    <div class="form-group">
                                        <label>Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" 
                                               value="<?php echo $product ? htmlspecialchars($product['name']) : ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Slug</label>
                                        <input type="text" name="slug" class="form-control" 
                                               value="<?php echo $product ? htmlspecialchars($product['slug']) : ''; ?>">
                                        <small class="text-muted">Leave empty to auto-generate from name</small>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Category</label>
                                                <select name="category_id" class="form-select">
                                                    <option value="0">-- Select Category --</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo $cat['id']; ?>" 
                                                            <?php echo ($product && $product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                                        <?php echo str_repeat('--', $cat['parent_id'] ? 1 : 0) . ' ' . htmlspecialchars($cat['name']); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>SKU <span class="text-danger">*</span></label>
                                                <input type="text" name="sku" class="form-control" 
                                                       value="<?php echo $product ? htmlspecialchars($product['sku']) : ''; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Short Description</label>
                                        <textarea name="short_description" class="form-control" rows="3"><?php echo $product ? htmlspecialchars($product['short_description']) : ''; ?></textarea>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Full Description</label>
                                        <textarea name="description" id="description" class="form-control summernote" rows="10"><?php echo $product ? htmlspecialchars($product['description']) : ''; ?></textarea>
                                    </div>
                                </div>
                                
                                <!-- Pricing -->
                                <div class="form-card">
                                    <h3>Pricing</h3>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Price <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                                    <input type="number" name="price" step="0.01" class="form-control" 
                                                           value="<?php echo $product ? $product['price'] : ''; ?>" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Compare Price</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                                    <input type="number" name="compare_price" step="0.01" class="form-control" 
                                                           value="<?php echo $product ? $product['compare_price'] : ''; ?>">
                                                </div>
                                                <small>Display as original price for discount</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Cost Price</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                                    <input type="number" name="cost_price" step="0.01" class="form-control" 
                                                           value="<?php echo $product ? $product['cost_price'] : ''; ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Inventory -->
                                <div class="form-card">
                                    <h3>Inventory</h3>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Stock Quantity</label>
                                                <input type="number" name="stock" class="form-control" 
                                                       value="<?php echo $product ? $product['stock'] : '0'; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Weight (kg)</label>
                                                <input type="number" name="weight" step="0.01" class="form-control" 
                                                       value="<?php echo $product ? $product['weight'] : ''; ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Product Variations -->
                                <div class="form-card">
                                    <h3>Product Variations (Optional)</h3>
                                    <p class="text-muted">Add variations like size, color, etc.</p>
                                    
                                    <div id="variationsContainer">
                                        <?php if ($productVariations): ?>
                                            <?php foreach ($productVariations as $variation): ?>
                                            <div class="variation-row">
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <input type="text" name="variation_name[]" class="form-control" 
                                                               placeholder="Size, Color, etc." value="<?php echo htmlspecialchars($variation['variation_name']); ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <input type="text" name="variation_value[]" class="form-control" 
                                                               placeholder="Value" value="<?php echo htmlspecialchars($variation['variation_value']); ?>">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <input type="number" name="variation_stock[]" class="form-control" 
                                                               placeholder="Stock" value="<?php echo $variation['stock']; ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="input-group">
                                                            <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                                            <input type="number" name="variation_price[]" step="0.01" class="form-control" 
                                                                   placeholder="Price adjustment" value="<?php echo $variation['price_adjustment']; ?>">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <button type="button" class="btn-remove-variation btn btn-danger btn-sm">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="variation-row">
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <input type="text" name="variation_name[]" class="form-control" placeholder="Size, Color, etc.">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <input type="text" name="variation_value[]" class="form-control" placeholder="Value">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <input type="number" name="variation_stock[]" class="form-control" placeholder="Stock">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="input-group">
                                                            <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                                            <input type="number" name="variation_price[]" step="0.01" class="form-control" placeholder="Price adjustment">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <button type="button" class="btn-remove-variation btn btn-danger btn-sm">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <button type="button" id="addVariationBtn" class="btn-secondary btn-sm mt-2">
                                        <i class="fas fa-plus"></i> Add Variation
                                    </button>
                                </div>
                                
                                <!-- SEO -->
                                <div class="form-card">
                                    <h3>SEO Settings</h3>
                                    
                                    <div class="form-group">
                                        <label>Meta Title</label>
                                        <input type="text" name="meta_title" class="form-control" 
                                               value="<?php echo $product ? htmlspecialchars($product['meta_title']) : ''; ?>">
                                        <small>Recommended length: 50-60 characters</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Meta Description</label>
                                        <textarea name="meta_description" class="form-control" rows="3"><?php echo $product ? htmlspecialchars($product['meta_description']) : ''; ?></textarea>
                                        <small>Recommended length: 150-160 characters</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4">
                                <!-- Product Images -->
                                <div class="form-card">
                                    <h3>Product Images</h3>
                                    
                                    <div id="imageUploadArea" class="image-upload-area">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <p>Drag & drop or click to upload</p>
                                        <input type="file" id="productImageInput" accept="image/*" multiple style="display: none;">
                                        <button type="button" id="uploadImageBtn" class="btn-secondary btn-sm">Upload Images</button>
                                    </div>
                                    
                                    <div id="imageGallery" class="image-gallery">
                                        <?php foreach ($productImages as $image): ?>
                                        <div class="gallery-item" data-id="<?php echo $image['id']; ?>">
                                            <img src="<?php echo resolveImageUrl($image['image_url'] ?? '', SITE_URL . 'assets/images/placeholder.jpg'); ?>" alt="Product image">
                                            <div class="gallery-item-actions">
                                                <button type="button" class="set-primary" data-id="<?php echo $image['id']; ?>" title="Set as primary">
                                                    <i class="fas fa-star"></i>
                                                </button>
                                                <button type="button" class="remove-image" data-id="<?php echo $image['id']; ?>" title="Remove">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                            <?php if ($image['is_primary']): ?>
                                            <div class="primary-badge">Primary</div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="form-group mt-2">
                                        <label>Or enter image URL</label>
                                        <input type="url" name="primary_image_url" class="form-control" placeholder="https://example.com/image.jpg">
                                    </div>
                                </div>
                                
                                <!-- Status & Visibility -->
                                <div class="form-card">
                                    <h3>Status & Visibility</h3>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" name="status" class="form-check-input" id="status" 
                                               <?php echo (!$product || $product['status'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="status">Active</label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" name="featured" class="form-check-input" id="featured" 
                                               <?php echo ($product && $product['featured'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="featured">Featured Product</label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" name="new_arrival" class="form-check-input" id="new_arrival" 
                                               <?php echo ($product && $product['new_arrival'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="new_arrival">New Arrival</label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" name="best_seller" class="form-check-input" id="best_seller" 
                                               <?php echo ($product && $product['best_seller'] == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="best_seller">Best Seller</label>
                                    </div>
                                </div>
                                
                                <!-- Submit Buttons -->
                                <div class="form-card">
                                    <button type="submit" class="btn-primary btn-block">
                                        <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Product' : 'Create Product'; ?>
                                    </button>
                                    
                                    <?php if ($isEdit): ?>
                                    <button type="button" id="saveVariationsBtn" class="btn-secondary btn-block mt-2">
                                        <i class="fas fa-save"></i> Save Variations
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    <style>
        .image-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        .gallery-item {
            position: relative;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
            height: 120px;
        }
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .gallery-item-actions {
            position: absolute;
            right: 6px;
            top: 6px;
            display: flex;
            gap: 6px;
        }
        .gallery-item-actions button {
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.65);
            color: #fff;
            cursor: pointer;
        }
        .primary-badge {
            position: absolute;
            left: 6px;
            bottom: 6px;
            background: #f59e0b;
            color: #fff;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 999px;
            font-weight: 600;
        }
    </style>
    <script>
        $(document).ready(function() {
            // Initialize Summernote
            $('.summernote').summernote({
                height: 300,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
            
            // Auto-generate slug from name
            $('input[name="name"]').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('input[name="slug"]').val(slug);
            });
            
            // Image upload
            $('#uploadImageBtn').click(function() {
                $('#productImageInput').click();
            });
            
            $('#productImageInput').change(function() {
                let formData = new FormData();
                formData.append('product_image', this.files[0]);
                formData.append('ajax', '1');
                
                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Upload failed: ' + response.error);
                        }
                    }
                });
            });
            
            // Variations management
            $('#addVariationBtn').click(function() {
                let html = `
                    <div class="variation-row">
                        <div class="row mt-2">
                            <div class="col-md-3">
                                <input type="text" name="variation_name[]" class="form-control" placeholder="Size, Color, etc.">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="variation_value[]" class="form-control" placeholder="Value">
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="variation_stock[]" class="form-control" placeholder="Stock">
                            </div>
                            <div class="col-md-3">
                                <div class="input-group">
                                    <span class="input-group-text"><?php echo CURRENCY_SYMBOL; ?></span>
                                    <input type="number" name="variation_price[]" step="0.01" class="form-control" placeholder="Price adjustment">
                                </div>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn-remove-variation btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                $('#variationsContainer').append(html);
            });
            
            $(document).on('click', '.btn-remove-variation', function() {
                $(this).closest('.variation-row').remove();
            });
            
            // Save variations via AJAX
            $('#saveVariationsBtn').click(function() {
                let formData = $('#productForm').serialize();
                formData += '&action=save_variations&ajax=1';
                
                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Variations saved successfully!');
                        } else {
                            alert('Error: ' + (response.error || 'Unknown error'));
                        }
                    }
                });
            });
            
            // Remove image
            $(document).on('click', '.remove-image', function() {
                if (confirm('Are you sure you want to remove this image?')) {
                    let imageId = $(this).data('id');
                    $.ajax({
                        url: '../api/remove-product-image.php',
                        method: 'POST',
                        data: { id: imageId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            }
                        }
                    });
                }
            });
            
            // Set primary image
            $(document).on('click', '.set-primary', function() {
                let imageId = $(this).data('id');
                $.ajax({
                    url: '../api/set-primary-image.php',
                    method: 'POST',
                    data: { id: imageId, product_id: <?php echo $productId; ?> },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>