<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdminAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect('/admin/categories.php');
    }

    $action = $_POST['action'] ?? '';
    $categoryId = (int) ($_POST['id'] ?? 0);

    if ($categoryId <= 0) {
        setFlash('error', 'Invalid category selected.');
        redirect('/admin/categories.php');
    }

    if ($action === 'toggle') {
        $stmt = $pdo->prepare('UPDATE categories SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$categoryId]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Category status updated.');
        } else {
            setFlash('error', 'Category not found.');
        }
        redirect('/admin/categories.php');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        $itemCount = (int) $stmt->fetchColumn();

        if ($itemCount > 0) {
            setFlash('error', 'Cannot delete this category while menu items are assigned to it.');
            redirect('/admin/categories.php');
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$categoryId]);

                if($stmt->rowCount() > 0) {
                    setFlash('success', 'Category deleted successfully.');
                } else {
                    setFlash('error', 'Category not found');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    setFlash('error', 'Cannot delete this category while menu items are assigned to it.');
                } else {
                    error_log($e->getMessage());
                    setFlash('error', 'Could not delete category.');
                }
            }
        }
        redirect('/admin/categories.php');
    } else {
        setFlash('error', 'Unknown action.');
        redirect('/admin/categories.php');
    }
}

$pageTitle = 'Categories';
$activePage = 'categories';
$csrfToken = generateCsrfToken();

$sql = 
'SELECT categories.id,
        categories.name,
        categories.icon_key,
        categories.is_active,
        COUNT(items.id) AS item_count
 FROM categories
 LEFT JOIN items
 ON items.category_id = categories.id
 GROUP BY categories.id,
          categories.name,
          categories.icon_key,
          categories.is_active
 ORDER BY categories.id ASC';

 $stmt = $pdo->query($sql);
 $categories = $stmt->fetchAll();


require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="page-header">
    <p class="page-subtitle">Manage menu categories and their visibility on the QR menu.</p>
    <a href="/admin/category-form.php" class="btn btn-primary">+ Add Category</a>
</div>
<section class="panel">
    <?php if (empty($categories)): ?>
        <p class="empty-state">No categories yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Category Name</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <?php $isActive = (int) $category['is_active'] === 1; ?>
                        <tr>
                            <td class="icon-cell">
                                <?= renderCategoryIcon($category['icon_key']) ?>
                            </td>
                            <td>
                                <strong><?= e($category['name']) ?></strong>
                            </td>
                            <td>
                                <?= (int) $category['item_count'] ?>
                            </td>
                            <td>
                                <span class="badge <?= $isActive ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $isActive ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="/admin/category-form.php?id=<?= (int) $category['id'] ?>" 
                                       class="btn btn-secondary btn-sm">
                                       Edit
                                    </a>

                                    <form method="post" action="/admin/categories.php">
                                        <input type="hidden" 
                                               name="csrf_token"
                                               value="<?= e($csrfToken) ?>"
                                        >
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">

                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form method="post"
                                          action="/admin/categories.php"
                                          onsubmit="return confirm('Delete this category?');"
                                    >
                                        <input type="hidden" 
                                               name="csrf_token"
                                               value="<?= e($csrfToken) ?>"
                                        >
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">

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
