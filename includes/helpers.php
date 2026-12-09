<?php

declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderCategoryIcon(string $iconKey): string {
    $icons = [
        'coffee' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coffee"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>',
        'cup-soda' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cup-soda"><path d="m6 8 1.75 12.28a2 2 0 0 0 2 1.72h4.54a2 2 0 0 0 2-1.72L18 8"/><path d="M5 8h14"/><path d="M7 15a6.47 6.47 0 0 1 5 0 6.47 6.47 0 0 0 5 0"/><path d="m12 8 1-6h2"/></svg>',
        'cookie' => '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-cookie"><path d="M11 17h.01"/><path d="M11.496 2c.324-.016.558.292.529.615a4 4 0 004.235 4.368.713.713 0 01.758.757 4 4 0 004.366 4.237c.323-.03.63.204.614.527a10 10 0 01-2.915 6.566A1 1 0 114.93 4.918 10 10 0 0111.496 2"/><path d="M12 12h.01"/><path d="M16 16h.01"/><path d="M16 3h.01"/><path d="M21 4h.01"/><path d="M21 8h.01"/><path d="M7 14h.01"/><path d="M9 8h.01"/></svg>',
    ];

    return $icons[$iconKey] ?? $icons['coffee'];
}

function ensureSessionStarted(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function generateCsrfToken(): string {
    ensureSessionStarted();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
} 

function verifyCsrfToken(?string $token): bool {
    ensureSessionStarted();
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($token === null || $token === '' || 
        !is_string($sessionToken) || 
        $sessionToken === '') {

            return false;
    }

    return hash_equals($sessionToken, $token);
}

function setFlash(string $type, string $message): void {
    ensureSessionStarted();

    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array {
    ensureSessionStarted();

    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}


function uploadItemImage(array $file): array {

    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return [false, 'Please select an image to upload.'];
    }

    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return [false, 'Image is too large. Maximum size is 2 MB.'];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return [false, 'Image upload failed. Please try again.'];
    }


    $tmpName = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);
    
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return [false, 'Invalid uploaded file.'];
    }

    if ($fileSize <= 0 || $fileSize > 2 * 1024 * 1024) {
        return [false, 'Image must be 2 MB or smaller.'];
    }


    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo !== false ? (string) finfo_file($finfo, $tmpName) : '';

    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mimeType])) {
        return [false, 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads';

    if (!is_dir($uploadDir)) { 
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'item_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mimeType];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return [false, 'Could not save uploaded image.'];
    }

    return [true, 'assets/uploads/' . $filename];
}

function deleteUploadedImage(string $imagePath): void {
    $normalized = str_replace('\\', '/', trim($imagePath));

    if (!str_starts_with($normalized, 'assets/uploads/')) {
        return;
    }

    $filename = basename($normalized);

    if (
        $filename === '' ||
        $filename === '.gitkeep' ||
        $normalized !== 'assets/uploads/' . $filename) {
            return;
    }

    $fullPath = __DIR__ . '/../assets/uploads/' . $filename;

    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function currentAdmin(): ?array {
    ensureSessionStarted();
    $admin = $_SESSION['admin'] ?? null;
    if (is_array($admin) && 
        isset($admin['id'], $admin['name'], $admin['email']) &&
        (int) $admin['id'] > 0) 
    {
        return $admin;
    } else {
        return null;
    }
}

function loginAdmin(array $user): void {
    ensureSessionStarted();
    session_regenerate_id(true);

    $_SESSION['admin'] = [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email']
    ];
}

function logoutAdmin(): void {
    ensureSessionStarted();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function requireAdminAuth(): array {
    $admin = currentAdmin();
    if ($admin === null) {
        setFlash('error', 'Please log in to access the admin panel.');
        redirect('/admin/login.php');
    }
    else {
        return $admin;
    }
}