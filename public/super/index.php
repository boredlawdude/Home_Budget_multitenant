<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2));
require_once APP_ROOT . '/includes/init.php';
require_once APP_ROOT . '/app/controllers/Super/TenantsController.php';

if (!multitenant_enabled()) {
    http_response_code(404);
    exit('Super admin is available when MULTITENANT_ENABLED=1.');
}

$page = (string)($_GET['page'] ?? 'tenants');
$tenants = new SuperTenantsController();

switch ($page) {
    case 'tenants':
    default:
        $tenants->index();
        break;

    case 'tenants_create':
        $tenants->create();
        break;

    case 'tenants_store':
        $tenants->store();
        break;

    case 'tenants_edit':
        $tenants->edit();
        break;

    case 'tenants_update':
        $tenants->update();
        break;

    case 'tenants_activate':
        $tenants->activate();
        break;

    case 'tenants_users':
        $tenants->users();
        break;

    case 'tenants_users_reset_password':
        $tenants->resetUserPassword();
        break;
}
