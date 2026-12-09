<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

$sessionAdmin = requireAdminAuth();
$adminId = (int) $sessionAdmin['id'];

$stmt = $pdo->prepare('SELECT id, name, email, password_hash
                       FROM users
                       WHERE id = ?
                       LIMIT 1');
$stmt->execute([$adminId]);
$user = $stmt->fetch();

if(!$user) {
    logoutAdmin();
    redirect('/admin/login.php');
}

$name = (string) $user['name'];
$email = (string) $user['email'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please try again.');
        redirect('/admin/profile.php');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    if($name === '') {
        $errors[] = 'Full name is required.';
    } elseif ($nameLength > 100) {
        $errors[] = 'Full name must be 100 characters or less.';
    }

    $emailLength = function_exists('mb_strlen') ? mb_strlen($email) : strlen($email);

    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif ($emailLength > 150) {
        $errors[] = 'Email address must be 150 characters or less.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Please enter a valid email address.';
    }

    $wantsPasswordChange = ($currentPassword !== '' ||
                            $newPassword !== '' ||
                            $confirmPassword !== '');

    if ($wantsPasswordChange) {

        if ($currentPassword === '') {
            $errors[] = 'Current password is required to set a new password.';
        } 
        elseif(!password_verify($currentPassword, (string) $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }

        $newPasswordLength = function_exists('mb_strlen') ? mb_strlen($newPassword) : strlen($newPassword);

        if ($newPassword === '') {
            $errors[] = 'New password is required.';
        } elseif ($newPasswordLength < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }

        if ($confirmPassword !== $newPassword) {
            $errors[] = 'New password and confirmation do not match.';
        }
    }


    if (empty($errors)) {
        try {
            $sql = 'SELECT COUNT(*)
                    FROM users
                    WHERE LOWER(email) = LOWER(?)
                    AND id != ?
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $adminId]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'That email address is already in use';
            }

            else {
                if ($wantsPasswordChange) {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo -> prepare('UPDATE users
                                                SET name = ?, email = ?, password_hash = ?
                                                WHERE id = ?
                    ');
                    $stmt->execute([$name, $email, $newHash, $adminId]);
                    session_regenerate_id(true);
                    setFlash('success', 'Profile and password updated successfully.');
                }
                else {
                    $stmt = $pdo->prepare('UPDATE users
                                            SET name = ?, email = ?
                                            WHERE id = ?
                    ');
                    $stmt->execute([$name, $email, $adminId]);
                    setFlash('success', 'Profile updated successfully.');
                }

                $_SESSION['admin']['name'] = $name;
                $_SESSION['admin']['email'] = $email;
                redirect('/admin/profile.php');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'That email address is already in use';
            } else {
                error_log($e->getMessage());
                $errors[] = 'Could not update profile. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Profile';
$activePage = 'profile';
$csrfToken = generateCsrfToken();

require_once __DIR__ . '/../includes/admin-header.php';

?>

<div class="page-header">
    <p class="page-subtitle">
        Update your admin account details or change your password.
    </p>
    <a href="/admin/index.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<section class="panel form-panel">
    <?php if(!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <ul class="error-list">
                <?php foreach($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <form method="post" action="/admin/profile.php" class="admin-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text"
                   id="name"
                   name="name"
                   class="form-control"
                   maxlength="100"
                   required
                   value="<?= e($name) ?>"
            >
        </div>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email"
                   id="email"
                   name="email"
                   class="form-control"
                   maxlength="150"
                   required
                   value="<?= e($email) ?>"
            >
        </div>

        <hr class="form-divider">
        <h2 class="form-section-title">
            Change Password
        </h2>
        <p class="form-hint">Leave all three password fields blank to keep your current password</p>

        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password"
                   id="current_password"
                   name="current_password"
                   class="form-control"
                   autocomplete="current-password"
            >
        </div>
        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password"
                   id="new_password"
                   name="new_password"
                   class="form-control"
                   minlength="8"
                   autocomplete="new-password"
            >
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   class="form-control"
                   minlength="8"
                   autocomplete="new-password"
            >
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="/admin/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/admin-footer.php';