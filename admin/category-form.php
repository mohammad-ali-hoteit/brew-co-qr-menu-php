<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdminAuth();

$allowedIcons = [
    'coffee' => 'Coffee Cup',
    'cup-soda' => 'Cold Drink / Cup',
    'cookie' => 'Pastry / Cookie'
];

$categoryId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $categoryId > 0;

$name = '';
$iconKey = 'coffee';
$isActive = 1;
$errors = [];

if ($isEdit) {
    $sql = 
    ' SELECT id, name, icon_key, is_active
      FROM categories
      WHERE id = ?
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$categoryId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        setFlash('error', 'Category not found');
        redirect('/admin/categories.php');
    } else {
        $name = (string) $existing['name'];
        $iconKey = (string) $existing['icon_key'];
        $isActive = (int) $existing['is_active'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $formUrl = $isEdit ?
        '/admin/category-form.php?id=' . $categoryId :
        '/admin/category-form.php';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect($formUrl);
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $iconKey = (string) ($_POST['icon_key'] ?? 'coffee');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);

    if ($name === '') {
        $errors[] = 'Category name is required.';
    } elseif ($nameLength > 100) {
        $errors[] = 'Category name must be 100 characters or less.';
    }

    if (!array_key_exists($iconKey, $allowedIcons)) {
        $errors[] = 'Please choose a valid icon.';
    }

    try {
        if (empty($errors)) {
            $sql = 
            'SELECT COUNT(*)
            FROM categories
            WHERE LOWER(name) = LOWER(?) AND id != ? 
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $categoryId]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'A category with this name already exists.';
            } else {

                if ($isEdit) {
                    $stmt = $pdo->prepare('UPDATE categories SET name = ?, icon_key = ?, is_active = ? WHERE id = ?');
                    $stmt->execute([$name, $iconKey, $isActive, $categoryId]);
                    setFlash('success', 'Category updated successfully.');
                }
                else {
                    $stmt = $pdo->prepare('INSERT INTO categories (name, icon_key, is_active) VALUES (?, ?, ?)');
                    $stmt->execute([$name, $iconKey, $isActive]);
                    setFlash('success', 'Category created successfully.');
                }
                redirect('/admin/categories.php');
            }
        }

    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $errors[] = 'A category with this name already exists.';
        } else {
            error_log($e->getMessage());
            $errors[] = 'Could not save category. Please try again.';
        }
    }

}

$pageTitle = $isEdit ? 'Edit Category' : 'Add Category';
$activePage = 'categories';
$csrfToken = generateCsrfToken();

require_once __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-header">
    <p class="page-subtitle">
        <?= $isEdit ? 
            "Update this category's details and visibility." : 
            'Create a new menu category for BREW CO.' 
        ?>
    </p>

    <a href="/admin/categories.php" class="btn btn-secondary">Back to Categories</a>
</div>

<section class="panel form-panel">
    <?php if (!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <form method="post" 
          action="/admin/category-form.php<?= $isEdit ? '?id=' . $categoryId : '' ?>"
          class="admin-form"
    >
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="name">Category Name</label>
            <input 
                type="text"
                id="name"
                name="name"
                class="form-control"
                maxlength="100"
                required 
                value="<?= e($name) ?>" placeholder="e.g. COFFEE"
            >
        </div>

        <div class="form-group">
            <label for="icon_key">Category Icon</label>
            <select id="icon_key" name="icon_key" class="form-control">
                <?php foreach($allowedIcons as $key => $label): ?>
                    <option 
                        value="<?= e($key) ?>"
                        <?= $iconKey === $key ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input 
                    type="checkbox"
                    name="is_active"
                    value="1" <?= $isActive === 1 ? 'checked' : '' ?>
                >
                <span>Active (visible on customer menu)</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Save Changes' : 'Create Category' ?>
            </button>
            <a href="/admin/categories.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php';