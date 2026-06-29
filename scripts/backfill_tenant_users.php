<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 before backfilling tenant users.\n");
}

$tenants = landlord_db()->query("SELECT tenant_id, name, db_name FROM tenants ORDER BY tenant_id")->fetchAll();
$count = 0;

foreach ($tenants as $tenant) {
    $tenantId = (int)$tenant['tenant_id'];
    $pdo = pdo_for_database((string)$tenant['db_name']);
    $users = $pdo->query("SELECT user_id, email, full_name, role, is_active FROM users ORDER BY user_id")->fetchAll();

    foreach ($users as $user) {
        register_tenant_user_email(
            $tenantId,
            (int)$user['user_id'],
            (string)$user['email'],
            (string)$user['full_name'],
            (string)$user['role'],
            (int)$user['is_active'] === 1
        );
        $count++;
    }

    echo "Backfilled " . count($users) . " users for " . (string)$tenant['name'] . "\n";
}

echo "Backfilled {$count} tenant users.\n";
