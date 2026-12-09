<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (currentAdmin() !== null) {
    redirect('/admin/index.php');
}

$email = '';
$error = '';
$flash = getFlash();
$loggedOutMessage = isset($_GET['logged_out']) ? 'You have been logged out.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect('/admin/login.php');
    }

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash
                 FROM users
                 WHERE LOWER(email) = LOWER(?)
                 LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, (string) $user['password_hash'])) {
                loginAdmin($user);
                setFlash('success', 'Welcome back, ' . (string) $user['name'] . '!');
                redirect('/admin/index.php');
            }

            $error = 'Invalid email or password.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Unable to sign in right now. Please try again.';
        }
    }
}

$csrfToken = generateCsrfToken();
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
    <title>Admin Login - BREW CO.</title>
</head>
<body>
    <main class="auth-page">
        <section class="panel auth-card" aria-labelledby="login-heading">
            <div class="auth-brand">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>
                <h1 id="login-heading">BREW CO.</h1>
                <p>Admin Panel Sign In</p>
            </div>

            <?php if ($flash !== null):
                $flashClass = $flash['type'] === 'error' ?
                    'flash-error' :
                    'flash-success'; 
            ?>
                <div class="flash <?= $flashClass ?>" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php elseif($loggedOutMessage !== ''): ?>
                <div class="flash flash-success" role="status">
                    <?= e($loggedOutMessage) ?>
                </div>
            <?php endif ?>

            <?php if($error !== ''): ?>
                <div class="flash flash-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif ?>

            <form method="post" action="/admin/login.php" class="admin-form">
                
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input  type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            required
                            autocomplete="email"
                            autofocus
                            value="<?= e($email) ?>"
                            placeholder="admin@brewco.com"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input  type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                    >
                </div>

                <button type="submit" class="btn btn-primary auth-submit">Sign In</button>
            </form>

            <div class="auth-footer">
                <a href="/index.php">&larr; Back to Customer Menu</a>
            </div>
        </section>
    </main>
</body>
</html>
