<?php
declare(strict_types=1);

function tenant_slug_from_name(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: '';
    $slug = trim($slug, '-');
    return substr($slug !== '' ? $slug : 'tenant', 0, 70);
}

function tenant_db_name_from_slug(string $slug): string
{
    $prefix = trim((string)($_ENV['TENANT_DB_PREFIX'] ?? 'hb_tenant_'));
    $safe = preg_replace('/[^a-z0-9_]/', '_', strtolower($slug)) ?: 'tenant';
    $name = $prefix . $safe;
    return substr($name, 0, 120);
}

function mysql_identifier(string $identifier): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $identifier)) {
        throw new InvalidArgumentException('Invalid MySQL identifier.');
    }

    return '`' . str_replace('`', '``', $identifier) . '`';
}

function unique_tenant_slug(string $baseSlug, ?int $ignoreTenantId = null): string
{
    $baseSlug = tenant_slug_from_name($baseSlug);
    $slug = $baseSlug;
    $i = 2;

    while (true) {
        $sql = "SELECT tenant_id FROM tenants WHERE slug = ?";
        $params = [$slug];
        if ($ignoreTenantId !== null) {
            $sql .= " AND tenant_id <> ?";
            $params[] = $ignoreTenantId;
        }
        $sql .= " LIMIT 1";

        $stmt = landlord_db()->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }

        $suffix = '-' . $i++;
        $slug = substr($baseSlug, 0, 70 - strlen($suffix)) . $suffix;
    }
}

function execute_sql_file(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Unable to read SQL file: ' . $path);
    }

    $statements = [];
    $buffer = '';
    $inString = null;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $next = $sql[$i + 1] ?? '';

        if ($inString !== null) {
            $buffer .= $char;
            if ($char === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
                continue;
            }
            if ($char === $inString) {
                $inString = null;
            }
            continue;
        }

        if ($char === "'" || $char === '"') {
            $inString = $char;
            $buffer .= $char;
            continue;
        }

        if ($char === '-' && $next === '-' && ($sql[$i + 2] ?? '') === ' ') {
            while ($i < $len && $sql[$i] !== "\n") $i++;
            continue;
        }

        if ($char === '#') {
            while ($i < $len && $sql[$i] !== "\n") $i++;
            continue;
        }

        if ($char === '/' && $next === '*') {
            $i += 2;
            while ($i < $len && !($sql[$i] === '*' && ($sql[$i + 1] ?? '') === '/')) $i++;
            $i++;
            continue;
        }

        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $last = trim($buffer);
    if ($last !== '') {
        $statements[] = $last;
    }

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

function provision_tenant_database(string $dbName): void
{
    $server = admin_pdo_for_database(null);
    try {
        $server->exec(
            'CREATE DATABASE IF NOT EXISTS ' . mysql_identifier($dbName)
            . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
    } catch (PDOException $e) {
        throw new RuntimeException(
            'Could not create tenant database. Configure DB_ADMIN_USER/DB_ADMIN_PASS with CREATE DATABASE permission, '
            . 'or pre-create the database and grant access. Original error: ' . $e->getMessage(),
            0,
            $e
        );
    }

    $tenantPdo = admin_pdo_for_database($dbName);
    execute_sql_file($tenantPdo, APP_ROOT . '/schema/tenant.sql');
}

function create_tenant_with_admin(array $fields): int
{
    $name = trim((string)($fields['name'] ?? ''));
    $email = trim(strtolower((string)($fields['admin_email'] ?? '')));
    $adminName = trim((string)($fields['admin_name'] ?? ''));
    $password = (string)($fields['admin_password'] ?? '');
    $slug = unique_tenant_slug((string)($fields['slug'] ?? $name));
    $dbName = tenant_db_name_from_slug($slug);

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $adminName === '' || strlen($password) < 8) {
        throw new InvalidArgumentException('Tenant name, admin name, valid email, and 8+ character password are required.');
    }

    provision_tenant_database($dbName);

    $landlord = landlord_db();
    $landlord->beginTransaction();
    try {
        $stmt = $landlord->prepare("
            INSERT INTO tenants (name, slug, db_name, primary_email, is_active, provisioned_at)
            VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$name, $slug, $dbName, $email]);
        $tenantId = (int)$landlord->lastInsertId();
        $landlord->commit();
    } catch (Throwable $e) {
        $landlord->rollBack();
        throw $e;
    }

    $tenantPdo = pdo_for_database($dbName);
    $tenantPdo->prepare("
        INSERT INTO users (email, password_hash, full_name, role, color, is_active)
        VALUES (?, ?, ?, 'admin', '#16a34a', 1)
    ")->execute([$email, password_hash($password, PASSWORD_DEFAULT), $adminName]);
    $tenantPdo->prepare("
        INSERT INTO system_settings (setting_key, setting_value)
        VALUES ('household_name', ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ")->execute([$name]);

    return $tenantId;
}

function update_tenant_record(int $tenantId, array $fields): void
{
    $name = trim((string)($fields['name'] ?? ''));
    $primaryEmail = trim(strtolower((string)($fields['primary_email'] ?? '')));
    $isActive = !empty($fields['is_active']) ? 1 : 0;

    if ($tenantId <= 0 || $name === '') {
        throw new InvalidArgumentException('Tenant name is required.');
    }
    if ($primaryEmail !== '' && !filter_var($primaryEmail, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Primary email must be valid.');
    }

    landlord_db()->prepare("
        UPDATE tenants
           SET name = ?, primary_email = ?, is_active = ?
         WHERE tenant_id = ?
    ")->execute([$name, $primaryEmail !== '' ? $primaryEmail : null, $isActive, $tenantId]);
}
