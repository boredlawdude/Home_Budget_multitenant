<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 before running landlord migrations.\n");
}

$pdo = landlord_db();
$pdo->exec("
    CREATE TABLE IF NOT EXISTS landlord_schema_migrations (
        migration VARCHAR(190) PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$files = glob(APP_ROOT . '/migrations/landlord/*.sql') ?: [];
sort($files);

foreach ($files as $file) {
    $name = basename($file);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM landlord_schema_migrations WHERE migration = ?");
    $stmt->execute([$name]);
    if ((int)$stmt->fetchColumn() > 0) {
        continue;
    }

    execute_sql_file($pdo, $file);
    $pdo->prepare("INSERT INTO landlord_schema_migrations (migration) VALUES (?)")->execute([$name]);
    echo "Applied landlord migration: {$name}\n";
}

echo "Landlord migrations complete.\n";
