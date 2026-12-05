<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$sql = ' SELECT
categories.id AS category_id,
categories.name AS category_name,
categories.icon_key,
items.id AS item_id,
items.name AS item_name,
items.description,
items.price,
items.image_path
    FROM items
    INNER JOIN categories ON categories.id = items.category_id
    WHERE categories.is_active = 1 AND items.is_active = 1
    ORDER BY categories.id ASC, items.id ASC
';

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll();

$menuCategories = [];

foreach ($rows as $row) {

    $categoryId = (int) $row['category_id'];

    if (!isset($menuCategories[$categoryId])) {
        $menuCategories[$categoryId] = [
            'name' => $row['category_name'],
            'icon_key' => $row['icon_key'],
            'items' => []
        ];
    }

    $menuCategories[$categoryId]['items'][] = [
        'name' => $row['item_name'],
        'description' => $row['description'],
        'price' => $row['price'],
        'image_path' => $row['image_path']
    ];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/menu.css">
    <title>BREW CO. — Digital Menu</title>
</head>
<body>
    <div class="container">
        <header>
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg>
            <div class="logo">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>
                <h1>BREW CO.</h1>
                <p>Coffee &amp; More</p>
            </div>
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart"><path d="m2.05 2.05 1.099-.028a1 1 0 0 1 1.008.815l2.69 14.347A1 1 0 0 0 7.83 18H18"/><path d="M4.563 5h16.435a1 1 0 0 1 .981 1.204l-1.026 6.226A2 2 0 0 1 18.962 14H6.25"/><circle cx="18" cy="20" r="2"/><circle cx="8" cy="20" r="2"/></svg>
        </header>
        <main>
            <section class="hero">
                <img src="assets/images/header-banner.jpeg" alt="Good Coffee, Good Day. Made with love, just for you.">
            </section>
            <h2 class="menu-title">MENU</h2>
            <?php if (empty($menuCategories)): ?>
                <p class="empty-state">No menu items are currently available.</p>
            <?php endif ?>

            <?php foreach ($menuCategories as $category): ?>
                <section class="category">
                    <div class="category-header">
                        <div class="category-title">

                            <?= renderCategoryIcon($category['icon_key']) ?>
                            <h3><?= e($category['name']) ?></h3>

                        </div>

                        <span class="view-all">
                            View all 
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right"><path d="m9 18 6-6-6-6"/></svg>
                        </span>
                    </div>
                    <ul class="menu-list">
                        <?php foreach ($category['items'] as $item): ?>
                            <li class="menu-item">
                                
                                <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['name']) ?>">
                                <div class="item-info">
                                    <h4><?= e($item['name']) ?></h4>
                                    <?php if($item['description'] !== null && $item['description'] !== ''): ?>

                                        <p><?= e($item['description']) ?></p>
                                    
                                    <?php endif ?>
                                </div>
                                <span class="item-price">
                                    $<?= number_format((float) $item['price'], 2) ?>
                                </span>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </section>
            <?php endforeach ?>

        </main>
        <footer>
            <svg class="delivery-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 48 48"><path d="M0 0h48v48H0z" fill="none" /><path fill="currentColor" fill-rule="evenodd" d="M30.903 17.407a4 4 0 0 1-1.89-3.732L25 12.97l.346-1.97l4.338.762A4 4 0 0 1 33 10h3.385c.34 0 .615.275.615.615v6.77c0 .34-.276.615-.615.615H36v8.25q.325-.093.661-.153a6.5 6.5 0 0 1 7.22 4.134c.313.84-.02 1.607-.594 2.064a5.501 5.501 0 0 1-10.733 1.892c-.541-.182-1.011-.59-1.189-1.187H19.979a5.5 5.5 0 0 1-10.956 0H4.47a.457.457 0 0 1-.47-.444c0-3.536 2.027-6.623 5.04-8.276A1 1 0 0 1 9 24v-3a3 3 0 0 1 3-3h9a3 3 0 0 1 3 3v3a1 1 0 0 1-1 1v1h6.24zM31 14a2 2 0 0 1 2-2h2v4h-2a2 2 0 0 1-2-2m-2.148 14H23v3h5.272zm1.457 3h1.156A6.5 6.5 0 0 1 34 27.218V18h-1.175zm4.35 3.066a3.501 3.501 0 0 0 6.609-1.165zM11 21a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v2H11zM6.174 31c.76-3.365 3.939-6 7.912-6H21v5.968a.2.2 0 0 1-.111.032zm11.445 2.023q.189.006.34.013a3.5 3.5 0 0 1-6.918 0q.151-.008.34-.013C12.117 33 13.11 33 14.5 33s2.383 0 3.12.023m22.752-4.21a4.5 4.5 0 0 0-7.076 3.463l8.642-1.524a4.5 4.5 0 0 0-1.566-1.94" clip-rule="evenodd" /></svg>
            <div class="delivery-info">
                <h2>We deliver to you!</h2>
                <p>Fast &amp; fresh to your door.</p>
            </div>
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right"><path d="m9 18 6-6-6-6"/></svg>
        </footer>
    </div>
</body>
</html>