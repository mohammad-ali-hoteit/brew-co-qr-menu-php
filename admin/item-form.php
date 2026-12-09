<?php 

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

requireAdminAuth();

$categories = $pdo->query(
    'SELECT id, name, is_active
     FROM categories 
     ORDER BY id ASC'
    )->fetchAll();

if (empty($categories)) {
    setFlash('error', 'Please create at least one category before adding menu items.');
    redirect('/admin/category-form.php');
}

$validCategoryIds = [];

foreach ($categories as $cat) {
    $validCategoryIds[] = (int) $cat['id'];
}

$itemId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $itemId > 0;

$categoryId = $validCategoryIds[0];
$name = '';
$description = '';
$priceInput = '';
$imagePath = '';
$isActive = 1;
$errors = [];

if($isEdit) {
    $sql = 'SELECT id,
                   category_id,
                   name,
                   description,
                   price,
                   image_path,
                   is_active
            FROM items
            WHERE id = ?
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$itemId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        setFlash('error', 'Menu item not found.');
        redirect('/admin/items.php');
    }
    else {
        $categoryId = (int) $existing['category_id'];
        $name = (string) $existing['name'];
        $description = (string) ($existing['description'] ?? '');
        $priceInput = number_format((float) $existing['price'], 2, '.', '');
        $imagePath = (string) $existing['image_path'];
        $isActive = (int) $existing['is_active'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formUrl = $isEdit ? '/admin/item-form.php?id=' . $itemId : '/admin/item-form.php';

    if (empty($_POST) &&
        empty($_FILES) &&
        (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) 
    {
        setFlash('error', 'Uploaded file exceeds the server limit. Please choose an image under 2 MB.');
        redirect($formUrl);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect($formUrl);
    }

    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $priceInput = trim((string) ($_POST['price'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;


    if (!in_array($categoryId, $validCategoryIds, true)) {
        $errors[] = 'Please select a valid category.';
    }

    $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    if($name === '') {
        $errors[] = 'Item name is required.';
    } elseif ($nameLength > 120) {
        $errors[] = 'Item name must be 120 characters or less.';
    }

    $descLength = function_exists('mb_strlen') ? mb_strlen($description) : strlen($description);
    if ($descLength > 500) {
        $errors[] = 'Description must be 500 characters or less.';
    }

    if($priceInput === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $priceInput)) {
        $errors[] = 'Please enter a valid price (e.g. 3.50).';
    } elseif((float) $priceInput > 99999999.99) {
        $errors[] = 'Price is too large.';
    }


    $hasUpload = isset($_FILES['image']) &&
        (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    $newUploadedPath = null;
    $finalImagePath = $imagePath;

    if (empty($errors)) {

        if ($hasUpload) {
            [$uploadOk, $uploadResult] = uploadItemImage($_FILES['image']);

            if (!$uploadOk) {
                $errors[] = $uploadResult;
            } else {
                $newUploadedPath = $uploadResult;
                $finalImagePath = $uploadResult;
            }
        } 
        elseif (!$isEdit) {
            $errors[] = 'Please upload an item image (JPG, PNG, or WEBP).';
        }
    }
    if (empty($errors)) {
        try {

            $priceValue = number_format((float) $priceInput, 2, '.', '');
            $descriptionOrNull = $description === '' ? null : $description;

            if($isEdit) {
                $sql = 'UPDATE items
                        SET category_id = ?,
                            name = ?,
                            description = ?,
                            price = ?,
                            image_path = ?,
                            is_active = ?
                        WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $categoryId,
                    $name,
                    $descriptionOrNull,
                    $priceValue,
                    $finalImagePath,
                    $isActive,
                    $itemId,
                ]);
                if ($newUploadedPath !== null && 
                    $imagePath !== '' && 
                    $imagePath !== $newUploadedPath) 
                {
                    deleteUploadedImage($imagePath);
                }

                setFlash('success', 'Menu item updated successfully.');

            } else {
                $stmt = $pdo->prepare('INSERT INTO items (
                                category_id, name, description, price, image_path, is_active)
                                VALUES (?, ?, ?, ?, ?, ?)'
                            );
                $stmt->execute([
                    $categoryId,
                    $name,
                    $descriptionOrNull,
                    $priceValue,
                    $finalImagePath,
                    $isActive,
                ]);
                setFlash('success', 'Menu item created successfully.');
            }
            redirect('/admin/items.php');

        } catch (PDOException $e) {

            if ($newUploadedPath !== null) {
                deleteUploadedImage($newUploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'Could not save menu item. Please try again.';
        }
    }
}

$pageTitle = $isEdit ? 'Edit Menu Item' : 'Add Menu Item';
$activePage = 'items';
$csrfToken = generateCsrfToken();

require_once __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-header">
    <p class="page-subtitle">
        <?= $isEdit ? 
            "Update this menu item's details, category, or photo." : 
            "Add a new item to the BREW CO. menu."
        ?>
    </p>
    <a href="/admin/items.php" class="btn btn-secondary">Back to Items</a>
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
          action="/admin/item-form.php<?= $isEdit ? '?id=' . $itemId : '' ?>"
          enctype="multipart/form-data"
          class="admin-form"
    >
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control" required>
                <?php foreach($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"
                            <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['name']) ?>
                        <?= (int) $category['is_active'] === 0 ? ' (Inactive)' : '' ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="form-group">
            <label for="name">Item Name</label>
            <input type="text"
                   id="name"
                   name="name"
                   class="form-control"
                   maxlength="120"
                   required
                   value="<?= e($name) ?>"
                   placeholder="e.g. Macha Latte"
            >
        </div>

        <div class="form-group">
            <label for="description">Description (Optional)</label>
            <textarea id="description"
                      name="description"
                      class="form-control"
                      maxlength="500"
            ><?= e($description) ?></textarea>
        </div>

        <div class="form-group">
            <label for="price">Price ($)</label>
            <input type="number"
                   id="price"
                   name="price"
                   class="form-control"
                   step="0.01"
                   min="0"
                   max="99999999.99"
                   required
                   value="<?= e($priceInput) ?>"
                   placeholder="e.g. 3.50"
            >
        </div>

        <div class="form-group">
            <label for="image">Item Image</label>
            <?php if($isEdit && $imagePath !== ''): ?>
                <div class="current-image-preview">
                    <img src="<?= e('/' . ltrim($imagePath, '/')) ?>" alt="<?= e($name) ?>">
                    <span class="form-hint">
                        Current image — leave the file input empty to keep it
                    </span>
                </div>
            <?php endif ?>
            <input type="file"
                   id="image"
                   name="image"
                   class="form-control"
                   accept="image/jpeg,image/png,image/webp" 
                   <?= $isEdit ? '' : 'required' ?>
            >
            <span class="form-hint">
                Allowed formats: JPG, PNG, WEBP. Maximum size: 2 MB.
            </span>
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input 
                    type="checkbox"
                    name="is_active"
                    value="1" <?= $isActive === 1 ? 'checked' : '' ?>
                >
                <span>Active (visible on customer menu when its category is active)</span>
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Save Changes' : 'Create Menu Item' ?>
            </button>
            <a href="/admin/items.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php';