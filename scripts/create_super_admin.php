<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (!multitenant_enabled()) {
    exit("Set MULTITENANT_ENABLED=1 before creating a super admin.\n");
}

$name = trim((string)($argv[1] ?? ''));
$email = trim(strtolower((string)($argv[2] ?? '')));
$password = (string)($argv[3] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    exit("Usage: php scripts/create_super_admin.php \"Full Name\" email@example.com password123\n");
}

$stmt = landlord_db()->prepare("
    INSERT INTO super_admin_users (email, password_hash, full_name, is_active)
    VALUES (?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE
        password_hash = VALUES(password_hash),
        full_name = VALUES(full_name),
        is_active = 1
");
$stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name]);

echo "Super admin ready: {$email}\n";
