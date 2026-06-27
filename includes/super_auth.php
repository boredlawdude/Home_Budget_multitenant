<?php
declare(strict_types=1);

function current_super_admin(): array
{
    if (empty($_SESSION['super_admin']['super_admin_id'])) return [];

    static $cached = null;
    if ($cached !== null) return $cached;

    $stmt = landlord_db()->prepare("
        SELECT super_admin_id, email, full_name, is_active
          FROM super_admin_users
         WHERE super_admin_id = ?
         LIMIT 1
    ");
    $stmt->execute([$_SESSION['super_admin']['super_admin_id']]);
    $admin = $stmt->fetch() ?: [];

    if ($admin) {
        $_SESSION['super_admin'] = array_merge($_SESSION['super_admin'] ?? [], $admin);
    }

    $cached = $admin;
    return $cached;
}

function require_super_admin(): void
{
    if (!current_super_admin()) {
        $next = $_SERVER['REQUEST_URI'] ?? '/super/index.php';
        redirect('/super/login.php?next=' . urlencode($next));
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function login_super_admin(string $email, string $password): bool
{
    $email = trim(strtolower($email));
    if ($email === '' || $password === '') return false;

    $stmt = landlord_db()->prepare("
        SELECT super_admin_id, email, password_hash, full_name, is_active
          FROM super_admin_users
         WHERE email = ?
         LIMIT 1
    ");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if (!$admin) return false;
    if ((int)$admin['is_active'] !== 1) return false;
    if (!password_verify($password, (string)$admin['password_hash'])) return false;

    if (password_needs_rehash((string)$admin['password_hash'], PASSWORD_DEFAULT)) {
        landlord_db()->prepare("UPDATE super_admin_users SET password_hash = ? WHERE super_admin_id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$admin['super_admin_id']]);
    }

    landlord_db()->prepare("UPDATE super_admin_users SET last_login_at = CURRENT_TIMESTAMP WHERE super_admin_id = ?")
        ->execute([(int)$admin['super_admin_id']]);

    session_regenerate_id(true);

    $_SESSION['super_admin'] = [
        'super_admin_id' => (int)$admin['super_admin_id'],
        'email'          => (string)$admin['email'],
        'full_name'      => (string)$admin['full_name'],
    ];

    return true;
}

function logout_super_admin(): void
{
    unset($_SESSION['super_admin']);
}
