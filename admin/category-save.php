<?php
require_once '../config/db_connection.php';
require_once 'includes/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(SITE_URL . 'admin/categories.php');
}

$categoryId = (int)($_POST['category_id'] ?? 0);
$name = sanitize($_POST['name'] ?? '');
$slug = sanitize($_POST['slug'] ?? '');
$parentId = (int)($_POST['parent_id'] ?? 0);
$description = sanitize($_POST['description'] ?? '');
$sortOrder = (int)($_POST['sort_order'] ?? 0);
$status = isset($_POST['status']) ? 1 : 0;

if ($name === '') {
    setSession('admin_error', 'Category name is required.');
    redirect(SITE_URL . 'admin/categories.php');
}

if ($slug === '') {
    $slug = createSlug($name);
}

if ($parentId <= 0) {
    $parentId = null;
}

// Keep slug unique for create and update.
$existing = db_get_row(
    "SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1",
    [$slug, $categoryId]
);

if ($existing) {
    setSession('admin_error', 'Category slug already exists. Use a different name or slug.');
    redirect(SITE_URL . 'admin/categories.php');
}

$imagePath = null;
if (isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        setSession('admin_error', 'Only JPG, PNG, WEBP, and GIF images are allowed.');
        redirect(SITE_URL . 'admin/categories.php');
    }

    $uploadDir = '../assets/images/categories/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = 'cat_' . time() . '_' . randomString(6) . '.' . $extension;
    $fullPath = $uploadDir . $fileName;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $fullPath)) {
        setSession('admin_error', 'Failed to upload category image.');
        redirect(SITE_URL . 'admin/categories.php');
    }
    $imagePath = 'assets/images/categories/' . $fileName;
}

$data = [
    'name' => $name,
    'slug' => $slug,
    'parent_id' => $parentId,
    'description' => $description,
    'sort_order' => $sortOrder,
    'status' => $status,
];

if ($imagePath !== null) {
    $data['image'] = $imagePath;
}

if ($categoryId > 0) {
    db_update('categories', $data, "id = ?", [$categoryId]);
    setSession('admin_success', 'Category updated successfully.');
} else {
    db_insert('categories', $data);
    setSession('admin_success', 'Category created successfully.');
}

redirect(SITE_URL . 'admin/categories.php');
?>
