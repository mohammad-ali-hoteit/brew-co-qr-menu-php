<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Admin';
$activePage = $activePage ?? '';

$flash = getFlash();

$loggedInAdmin = currentAdmin();
$logoutCsrfToken = generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin.css">
    <title><?= e($pageTitle) ?> - BREW CO. Admin</title>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-brand">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>
                <span>BREW CO.</span>
                <small>Admin Panel</small>
            </div>
        
            <nav class="admin-nav" aria-label="Admin navigation">
                <a href="/admin/index.php" 
                class="nav-link <?= $activePage === 'dashboard' ? 'is-active' : '' ?>">
                        Dashboard
                </a>
                <a href="/admin/categories.php" 
                class="nav-link <?= $activePage === 'categories' ? 'is-active' : '' ?>">
                        Categories
                </a>
                <a href="/admin/items.php" 
                class="nav-link <?= $activePage === 'items' ? 'is-active' : '' ?>">
                        Items
                </a>

                <a href="/admin/profile.php"
                class="nav-link <?= $activePage === 'profile' ? 'is-active' : '' ?>">
                    Edit Profile
                </a>

                <a href="/index.php"
                class="nav-link nav-link-external" 
                target="_blank" 
                rel="noopener noreferrer">
                    View Live Menu
                </a>
            </nav>
        </aside>
        <div class="admin-main">
            <header class="admin-topbar">
                <h1><?= e($pageTitle) ?></h1>
                <?php if($loggedInAdmin !== null): ?>
                    <div class="topbar-user">
                        <a href="/admin/profile.php" class="topbar-user-name">
                            <?= e((string) $loggedInAdmin['name']) ?>
                        </a>
                        <form method="post" action="/admin/logout.php">
                            <input type="hidden" name="csrf_token" value="<?= e($logoutCsrfToken) ?>">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                Logout
                            </button>
                        </form>
                    </div>
                <?php endif ?>
            </header>
            <main class="admin-content">
            <?php if ($flash !== null):
                $flashClass = $flash['type'] === 'error' ? 'flash-error' : 'flash-success'; ?>

                <div class="flash <?= $flashClass ?>" role="alert">
                    <?= e($flash['message']) ?>
                </div>

            <?php endif ?>

    
