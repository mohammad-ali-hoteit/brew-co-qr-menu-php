<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    
    if (currentAdmin() !== null) {
        redirect('/admin/index.php');
    }

    redirect('/admin/login.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid security token. Please try again.');
    redirect(currentAdmin() !== null ? '/admin/index.php' : '/admin/login.php');
}

logoutAdmin();
redirect('/admin/login.php?logged_out=1');
