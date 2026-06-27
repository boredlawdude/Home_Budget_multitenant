<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 in .env before installing the landlord schema.\n");
}

$server = admin_pdo_for_database(null);
$dbName = landlord_db_name();

try {
    $server->exec(
        'CREATE DATABASE IF NOT EXISTS ' . mysql_identifier($dbName)
        . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
} catch (PDOException $e) {
    exit(
        "Could not create landlord database '{$dbName}'.\n"
        . "Use a MySQL user with CREATE DATABASE permission via DB_ADMIN_USER/DB_ADMIN_PASS,\n"
        . "or create the database manually and grant DB_USER access.\n\n"
        . "Original error: " . $e->getMessage() . "\n"
    );
}

$pdo = admin_pdo_for_database($dbName);
execute_sql_file($pdo, APP_ROOT . '/schema/landlord.sql');

echo "Landlord schema ready: {$dbName}\n";
