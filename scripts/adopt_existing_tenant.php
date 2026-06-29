<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 before adopting an existing tenant database.\n");
}

$name = trim((string)($argv[1] ?? ''));
$slugInput = trim((string)($argv[2] ?? ''));
$dbName = trim((string)($argv[3] ?? ($_ENV['DB_NAME'] ?? '')));
$primaryEmail = trim(strtolower((string)($argv[4] ?? '')));

if ($name === '' || $slugInput === '' || $dbName === '') {
    exit(
        "Usage: php scripts/adopt_existing_tenant.php \"Tenant Name\" tenant-slug existing_db_name [primary@email.com]\n"
        . "Example: php scripts/adopt_existing_tenant.php \"Schifano Household\" schifano household_budget john@example.com\n"
    );
}

$slug = tenant_slug_from_name($slugInput);

$existing = landlord_db()->prepare("SELECT tenant_id FROM tenants WHERE slug = ? OR db_name = ? LIMIT 1");
$existing->execute([$slug, $dbName]);
if ($existing->fetch()) {
    exit("A tenant with slug '{$slug}' or database '{$dbName}' already exists in the landlord database.\n");
}

try {
    $tenantPdo = pdo_for_database($dbName);
    $tenantPdo->query("SELECT 1 FROM users LIMIT 1")->fetchColumn();
    $tenantPdo->query("SELECT 1 FROM system_settings LIMIT 1")->fetchColumn();
} catch (Throwable $e) {
    exit("Could not verify existing tenant database '{$dbName}': " . $e->getMessage() . "\n");
}

$landlord = landlord_db();
$landlord->beginTransaction();
try {
    $stmt = $landlord->prepare("
        INSERT INTO tenants (name, slug, db_name, primary_email, is_active, provisioned_at)
        VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([
        $name,
        $slug,
        $dbName,
        $primaryEmail !== '' ? $primaryEmail : null,
    ]);
    $tenantId = (int)$landlord->lastInsertId();
    $landlord->commit();
} catch (Throwable $e) {
    $landlord->rollBack();
    exit("Could not register tenant: " . $e->getMessage() . "\n");
}

$users = $tenantPdo->query("SELECT user_id, email, full_name, role, is_active FROM users ORDER BY user_id")->fetchAll();
foreach ($users as $user) {
    register_tenant_user_email(
        $tenantId,
        (int)$user['user_id'],
        (string)$user['email'],
        (string)$user['full_name'],
        (string)$user['role'],
        (int)$user['is_active'] === 1
    );
}

$tenantPdo->prepare("
    INSERT INTO system_settings (setting_key, setting_value)
    VALUES ('household_name', ?)
    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
")->execute([$name]);

echo "Adopted existing database '{$dbName}' as tenant '{$slug}'.\n";
echo "Registered " . count($users) . " tenant users for email login.\n";
