<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdminAuth();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$activeCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories WHERE is_active = 1')->fetchColumn();
$totalItems = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$activeItems = (int) $pdo->query(
    'SELECT COUNT(*) 
     FROM items 
     INNER JOIN categories 
     ON categories.id = items.category_id
     WHERE categories.is_active = 1
     AND items.is_active = 1
    ')->fetchColumn();

require_once __DIR__ . '/../includes/admin-header.php';
?>

<section class="kpi-grid" aria-label="Menu statistics">
    <article class="kpi-card">
        <span class="kpi-label">Total Categories</span>
        <strong class="kpi-value"><?= $totalCategories ?></strong>
        <span class="kpi-sub">All menu categories</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Active Categories</span>
        <strong class="kpi-value"><?= $activeCategories ?></strong>
        <span class="kpi-sub">Active categories</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Total Items</span>
        <strong class="kpi-value"><?= $totalItems ?></strong>
        <span class="kpi-sub">All menu items</span>
    </article>

    <article class="kpi-card">
        <span class="kpi-label">Active Items</span>
        <strong class="kpi-value"><?= $activeItems ?></strong>
        <span class="kpi-sub">Active items</span>
    </article>
</section>

<section class="panel">
    <h2>Quick Actions</h2>
    <div class="action-group">
        <a href="/admin/category-form.php" class="btn btn-primary">+ Add Category</a>
        <a href="/admin/item-form.php" class="btn btn-primary">+ Add Menu Item</a>
        <a href="/index.php" 
           class="btn btn-secondary" 
           target="_blank" 
           rel="noopener noreferrer">
            View Live Menu
        </a>
    </div>
</section>

<?php

require_once __DIR__ . '/../includes/admin-footer.php';