<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdminAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $filterCategoryId = (int) ($_POST['filter_category_id'] ?? 0);

    $redirectUrl = $filterCategoryId > 0
    ? '/admin/items.php?category_id=' . $filterCategoryId
    : '/admin/items.php';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect($redirectUrl);
    }

    $action = (string) ($_POST['action'] ?? '');
    $itemId = (int) ($_POST['id'] ?? 0);

    if($itemId <= 0) {
        setFlash('error', 'Invalid menu item selected.');
        redirect($redirectUrl);
    }

    if ($action === 'toggle') {
        $sql = 
        'UPDATE items
         SET is_active = 1 - is_active
         WHERE id = ?
        ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$itemId]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Menu item status updated.');
        } else {
            setFlash('error', 'Menu item not found');
        }
        redirect($redirectUrl);
    }
    elseif ($action === 'delete') {

        $stmt = $pdo->prepare('SELECT image_path FROM items WHERE id = ?');
        $stmt->execute([$itemId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            setFlash('error', 'Menu item not found.');
            redirect($redirectUrl);
        }

        $stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
        $stmt->execute([$itemId]);

        if ($stmt->rowCount() > 0) {
            deleteUploadedImage((string) $existing['image_path']);
            setFlash('success', 'Menu item deleted successfully.');
        } else {
            setFlash('error', 'Menu item not found.');
        }
        redirect($redirectUrl);
    }
    else {
        setFlash('error', 'Unknown action.');
        redirect($redirectUrl);
    }
}


$pageTitle = 'Menu Items';
$activePage = 'items';
$csrfToken = generateCsrfToken();


$categories = $pdo->query(
    'SELECT id, name
     FROM categories 
     ORDER BY id ASC'
)->fetchAll();


$selectedCategoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;


$baseSql = 
'SELECT items.id,
        items.name,
        items.description,
        items.price,
        items.image_path,
        items.is_active,
        categories.name AS category_name,
        categories.is_active AS category_is_active
 FROM items
 INNER JOIN categories
 ON categories.id = items.category_id
';

if ($selectedCategoryId > 0) {
    $stmt = $pdo->prepare($baseSql . 'WHERE items.category_id = ? ORDER BY items.id ASC');
    $stmt->execute([$selectedCategoryId]);
    $items = $stmt->fetchAll();
}
else {
    $items = $pdo->query($baseSql . 'ORDER BY categories.id ASC, items.id ASC')->fetchAll();
}

require_once __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-header">
    <p class="page-subtitle">Manage menu items, prices, photos, and availability.</p>
    <a href="/admin/item-form.php" class="btn btn-primary">+ Add Menu Item</a>
</div>

<form method="get"
      action="/admin/items.php"
      class="filter-bar"
>
    <label for="category_id" class="page-subtitle">Filter by category:</label>
    <select id="category_id"
            name="category_id"
            class="form-control"
            onchange="this.form.submit()"
    >
        <option value="0">All Categories</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"
                    <?= $selectedCategoryId === (int) $category['id'] ?
                    'selected' : '' ?>
            >
                <?= e($category['name']) ?>

            </option>
        <?php endforeach ?>
    </select>

        <button type="submit" class="btn btn-secondary btn-sm">
            Apply
        </button>
        <?php if($selectedCategoryId > 0): ?>
            <a href="/admin/items.php" class="btn btn-secondary btn-sm">Reset</a>
        <?php endif ?>
</form>

<section class="panel">
    <?php if(empty($items)): ?>
        <p class="empty-state"><?= $selectedCategoryId > 0 ? 
                                    'No menu items found in this category': 
                                    'No menu items yet'
                                ?>
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): 
                        $isActive = (int) $item['is_active'] === 1;
                        $categoryActive = (int) $item['category_is_active'] === 1;
                        $imageUrl = '/' . ltrim((string) $item['image_path'], '/');
                    ?>
                        <tr>
                            <td>
                                <img src="<?= e($imageUrl) ?>"
                                     alt="<?= e($item['name']) ?>"
                                     class="item-thumb"
                                >
                            </td>
                            <td>
                                <strong>
                                    <?= e($item['name']) ?>
                                </strong>
                                <?php if ($item['description'] !== null && 
                                    $item['description'] !== ''): 
                                ?>
                                    <p class="item-desc"><?= e($item['description']) ?></p>
                                <?php endif ?>
                                
                            </td>
                            <td>
                                <?= e($item['category_name']) ?>
                                <?php if(!$categoryActive): ?>
                                    <span class="muted-note">Category inactive</span>
                                <?php endif ?>
                            </td>
                            <td>
                                $<?= number_format((float) $item['price'], 2) ?>
                            </td>
                            <td>
                                <span class="badge
                                      <?= $isActive ? 'badge-active' : 
                                                      'badge-inactive' ?>"
                                >
                                    <?= $isActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="/admin/item-form.php?id=<?= (int) $item['id'] ?>"
                                       class="btn btn-secondary btn-sm"
                                    >
                                        Edit
                                    </a>

                                    <form method="post" action="/admin/items.php">
                                        <input type="hidden" 
                                               name="csrf_token"
                                               value="<?= e($csrfToken) ?>"
                                        >
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="filter_category_id" value="<?= $selectedCategoryId ?>">

                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form method="post"
                                          action="/admin/items.php"
                                          onsubmit="return confirm('Delete this menu item?');"
                                    >
                                        <input type="hidden" 
                                               name="csrf_token"
                                               value="<?= e($csrfToken) ?>"
                                        >
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="filter_category_id" value="<?= $selectedCategoryId ?>">

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    
                        
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php';