<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Load .env
$_envFile = APP_ROOT . '/.env';
if (file_exists($_envFile)) {
    $_env = parse_ini_file($_envFile);
    if (is_array($_env)) {
        foreach ($_env as $_k => $_v) {
            $_ENV[$_k] = $_v;
        }
    }
}

if (!defined('APP_NAME')) {
    define('APP_NAME', $_ENV['APP_NAME'] ?? 'HomeBalance');
}

if (!defined('BASE_PATH')) {
    $_appUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
    $_parsed = parse_url($_appUrl);
    define('BASE_PATH', rtrim($_parsed['path'] ?? '', '/'));
}

if (!function_exists('db_config')) {
    function db_config(?string $dbName = null): array
    {
        return [
            'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
            'name' => $dbName ?? ($_ENV['DB_NAME'] ?? ''),
            'user' => $_ENV['DB_USER'] ?? '',
            'pass' => $_ENV['DB_PASS'] ?? '',
        ];
    }
}

if (!function_exists('pdo_for_database')) {
    function pdo_for_database(?string $dbName = null): PDO
    {
        $cfg = db_config($dbName);
        $dsn = 'mysql:host=' . $cfg['host'] . ';charset=utf8mb4';
        if ((string)$cfg['name'] !== '') {
            $dsn .= ';dbname=' . $cfg['name'];
        }

        return new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}

if (!function_exists('admin_db_config')) {
    function admin_db_config(?string $dbName = null): array
    {
        return [
            'host' => $_ENV['DB_ADMIN_HOST'] ?? ($_ENV['DB_HOST'] ?? '127.0.0.1'),
            'name' => $dbName ?? '',
            'user' => $_ENV['DB_ADMIN_USER'] ?? ($_ENV['DB_USER'] ?? ''),
            'pass' => $_ENV['DB_ADMIN_PASS'] ?? ($_ENV['DB_PASS'] ?? ''),
        ];
    }
}

if (!function_exists('admin_pdo_for_database')) {
    function admin_pdo_for_database(?string $dbName = null): PDO
    {
        $cfg = admin_db_config($dbName);
        $dsn = 'mysql:host=' . $cfg['host'] . ';charset=utf8mb4';
        if ((string)$cfg['name'] !== '') {
            $dsn .= ';dbname=' . $cfg['name'];
        }

        return new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}

if (!function_exists('multitenant_enabled')) {
    function multitenant_enabled(): bool
    {
        return (string)($_ENV['MULTITENANT_ENABLED'] ?? '0') === '1';
    }
}

if (!function_exists('landlord_db_name')) {
    function landlord_db_name(): string
    {
        return (string)($_ENV['LANDLORD_DB_NAME'] ?? 'homebalance_admin');
    }
}

if (!function_exists('landlord_db')) {
    function landlord_db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $pdo = pdo_for_database(landlord_db_name());
        }
        return $pdo;
    }
}

if (!function_exists('tenant_from_session')) {
    function tenant_from_session(): array
    {
        return is_array($_SESSION['tenant'] ?? null) ? $_SESSION['tenant'] : [];
    }
}

if (!function_exists('set_current_tenant')) {
    function set_current_tenant(array $tenant): void
    {
        $_SESSION['tenant'] = [
            'tenant_id' => (int)$tenant['tenant_id'],
            'name'      => (string)$tenant['name'],
            'slug'      => (string)$tenant['slug'],
            'db_name'   => (string)$tenant['db_name'],
        ];
    }
}

if (!function_exists('clear_current_tenant')) {
    function clear_current_tenant(): void
    {
        unset($_SESSION['tenant']);
    }
}

if (!function_exists('find_tenant_by_slug')) {
    function find_tenant_by_slug(string $slug, bool $activeOnly = true): array
    {
        if (!multitenant_enabled()) return [];
        $slug = strtolower(trim($slug));
        if ($slug === '') return [];

        $sql = "SELECT * FROM tenants WHERE slug = ?";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " LIMIT 1";

        $stmt = landlord_db()->prepare($sql);
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: [];
    }
}

if (!function_exists('resolve_tenant_from_request')) {
    function resolve_tenant_from_request(): array
    {
        $tenant = tenant_from_session();
        if ($tenant) return $tenant;

        $slug = trim((string)($_GET['tenant'] ?? ''));
        if ($slug === '' && function_exists('tenant_resolution_mode') && tenant_resolution_mode() === 'host') {
            $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
            $host = preg_replace('/:\d+$/', '', $host) ?: '';
            $parts = explode('.', $host);
            $candidate = $parts[0] ?? '';
            if (!in_array($candidate, ['', 'www', 'admin', 'localhost', '127'], true)) {
                $slug = $candidate;
            }
        }

        $tenant = find_tenant_by_slug($slug);
        if ($tenant) {
            set_current_tenant($tenant);
            return tenant_from_session();
        }

        return [];
    }
}

if (!function_exists('current_tenant')) {
    function current_tenant(): array
    {
        if (!multitenant_enabled()) {
            return [
                'tenant_id' => 0,
                'name'      => APP_NAME,
                'slug'      => '',
                'db_name'   => (string)($_ENV['DB_NAME'] ?? ''),
            ];
        }

        return resolve_tenant_from_request();
    }
}

if (!function_exists('require_tenant_context')) {
    function require_tenant_context(): void
    {
        if (!multitenant_enabled() || current_tenant()) {
            return;
        }

        $next = $_SERVER['REQUEST_URI'] ?? '/index.php';
        header('Location: ' . (defined('BASE_PATH') ? BASE_PATH : '') . '/login.php?next=' . urlencode($next));
        exit;
    }
}

if (!function_exists('db')) {
    function db(): PDO
    {
        static $connections = [];

        $tenant = current_tenant();
        $dbName = (string)($tenant['db_name'] ?? ($_ENV['DB_NAME'] ?? ''));
        if ($dbName === '') {
            throw new RuntimeException('No tenant database selected.');
        }

        if (!isset($connections[$dbName])) {
            $connections[$dbName] = pdo_for_database($dbName);
        }

        return $connections[$dbName];
    }
}
