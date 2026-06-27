<?php
declare(strict_types=1);

function current_user(): array
{
    if (empty($_SESSION['user']['user_id'])) return [];
    if (multitenant_enabled()) {
        $tenantSlug = (string)(current_tenant()['slug'] ?? '');
        $sessionTenantSlug = (string)($_SESSION['user']['tenant_slug'] ?? '');
        if ($tenantSlug === '' || $sessionTenantSlug === '' || $tenantSlug !== $sessionTenantSlug) {
            return [];
        }
    }

    static $cached = null;
    if ($cached !== null) return $cached;

    $stmt = db()->prepare("SELECT user_id, email, full_name, role, color, is_active FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user']['user_id']]);
    $user = $stmt->fetch() ?: [];

    if (!empty($user)) {
        $_SESSION['user'] = array_merge($_SESSION['user'] ?? [], $user);
    }
    $cached = $user;
    return $cached;
}

function current_user_id(): int
{
    return (int)(current_user()['user_id'] ?? 0);
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login.php?next=' . urlencode($next));
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function login_user(string $email, string $password): bool
{
    $email = trim(strtolower($email));
    if ($email === '' || $password === '') return false;

    $stmt = db()->prepare("SELECT user_id, email, password_hash, is_active, full_name, role, color FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u) return false;
    if ((int)$u['is_active'] !== 1) return false;
    if (empty($u['password_hash'])) return false;
    if (!password_verify($password, (string)$u['password_hash'])) return false;

    if (password_needs_rehash((string)$u['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$u['user_id']]);
    }

    db()->prepare("UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE user_id = ?")
        ->execute([(int)$u['user_id']]);

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'user_id'   => (int)$u['user_id'],
        'email'     => (string)$u['email'],
        'full_name' => (string)$u['full_name'],
        'role'      => (string)$u['role'],
        'color'     => (string)$u['color'],
        'tenant_slug' => (string)(current_tenant()['slug'] ?? ''),
    ];

    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'] ?? '/', $p['domain'] ?? '',
            (bool)($p['secure'] ?? false), (bool)($p['httponly'] ?? true));
    }
    session_destroy();
}
