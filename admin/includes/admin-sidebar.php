<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$menuItems = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie'],
    ['file' => 'products.php', 'label' => 'Products', 'icon' => 'fa-box-open'],
    ['file' => 'categories.php', 'label' => 'Categories', 'icon' => 'fa-folder-tree'],
    ['file' => 'orders.php', 'label' => 'Orders', 'icon' => 'fa-cart-shopping'],
    ['file' => 'reviews.php', 'label' => 'Reviews', 'icon' => 'fa-star'],
];
?>
<aside class="admin-sidebar">
    <div class="admin-brand">
        <a href="<?php echo SITE_URL; ?>admin/dashboard.php"><?php echo htmlspecialchars(SITE_NAME); ?></a>
    </div>
    <nav class="admin-nav">
        <?php foreach ($menuItems as $item): ?>
            <a
                href="<?php echo SITE_URL . 'admin/' . $item['file']; ?>"
                class="admin-nav-link <?php echo $currentPage === $item['file'] ? 'active' : ''; ?>"
            >
                <i class="fas <?php echo $item['icon']; ?>"></i>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
