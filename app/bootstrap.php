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

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $pdo = new PDO(
                'mysql:host=' . ($_ENV['DB_HOST'] ?? '127.0.0.1')
                . ';dbname=' . ($_ENV['DB_NAME'] ?? '')
                . ';charset=utf8mb4',
                $_ENV['DB_USER'] ?? '',
                $_ENV['DB_PASS'] ?? '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return $pdo;
    }
}
