<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 before running tenant migrations.\n");
}

$files = glob(APP_ROOT . '/migrations/tenant/*.sql') ?: [];
sort($files);

$tenants = landlord_db()->query("SELECT tenant_id, name, db_name FROM tenants ORDER BY tenant_id")->fetchAll();
foreach ($tenants as $tenant) {
    $dbName = (string)$tenant['db_name'];
    $pdo = pdo_for_database($dbName);
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tenant_schema_migrations (
            migration VARCHAR(190) PRIMARY KEY,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    foreach ($files as $file) {
        $name = basename($file);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tenant_schema_migrations WHERE migration = ?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() > 0) {
            continue;
        }

        execute_sql_file($pdo, $file);
        $pdo->prepare("INSERT INTO tenant_schema_migrations (migration) VALUES (?)")->execute([$name]);
        echo "Applied {$name} to {$dbName}\n";
    }
}

echo "Tenant migrations complete.\n";
