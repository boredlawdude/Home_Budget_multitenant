<?php
declare(strict_types=1);

final class SuperTenantsController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = landlord_db();
    }

    public function index(): void
    {
        require_super_admin();
        $tenants = $this->pdo->query("SELECT * FROM tenants ORDER BY created_at DESC, name ASC")->fetchAll();
        $pageTitle = 'Tenants';
        require APP_ROOT . '/app/views/super/tenants/index.php';
    }

    public function create(): void
    {
        require_super_admin();
        $tenant = ['is_active' => 1];
        $errors = [];
        $pageTitle = 'Add Tenant';
        require APP_ROOT . '/app/views/super/tenants/form.php';
    }

    public function store(): void
    {
        require_super_admin();
        require_csrf();

        try {
            create_tenant_with_admin($_POST);
            redirect('/super/index.php?saved=1');
        } catch (Throwable $e) {
            $tenant = $_POST;
            $errors = [$e->getMessage()];
            $pageTitle = 'Add Tenant';
            require APP_ROOT . '/app/views/super/tenants/form.php';
        }
    }

    public function edit(): void
    {
        require_super_admin();
        $tenant = $this->findById((int)($_GET['id'] ?? 0));
        if (!$tenant) {
            $this->notFound();
            return;
        }

        $errors = [];
        $pageTitle = 'Edit Tenant';
        require APP_ROOT . '/app/views/super/tenants/form.php';
    }

    public function update(): void
    {
        require_super_admin();
        require_csrf();

        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $tenant = $this->findById($tenantId);
        if (!$tenant) {
            $this->notFound();
            return;
        }

        try {
            update_tenant_record($tenantId, [
                'name' => $_POST['name'] ?? '',
                'primary_email' => $_POST['primary_email'] ?? '',
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            redirect('/super/index.php?saved=1');
        } catch (Throwable $e) {
            $tenant = array_merge($tenant, $_POST);
            $errors = [$e->getMessage()];
            $pageTitle = 'Edit Tenant';
            require APP_ROOT . '/app/views/super/tenants/form.php';
        }
    }

    public function activate(): void
    {
        require_super_admin();
        require_csrf();
        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $active = isset($_POST['active']) ? 1 : 0;
        if ($tenantId > 0) {
            $this->pdo->prepare("UPDATE tenants SET is_active = ? WHERE tenant_id = ?")->execute([$active, $tenantId]);
        }
        redirect('/super/index.php?saved=1');
    }

    public function users(): void
    {
        require_super_admin();

        $tenant = $this->findById((int)($_GET['id'] ?? 0));
        if (!$tenant) {
            $this->notFound();
            return;
        }

        $tenantUsers = $this->tenantUsers($tenant);
        $pageTitle = 'Tenant Users';
        require APP_ROOT . '/app/views/super/tenants/users.php';
    }

    public function resetUserPassword(): void
    {
        require_super_admin();
        require_csrf();

        $tenantId = (int)($_POST['tenant_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        $tenant = $this->findById($tenantId);
        if (!$tenant) {
            $this->notFound();
            return;
        }

        if ($userId <= 0) {
            redirect('/super/index.php?page=tenants_users&id=' . $tenantId . '&error=' . urlencode('Invalid user.'));
        }
        if (strlen($password) < 8) {
            redirect('/super/index.php?page=tenants_users&id=' . $tenantId . '&error=' . urlencode('Password must be at least 8 characters.'));
        }
        if ($password !== $passwordConfirm) {
            redirect('/super/index.php?page=tenants_users&id=' . $tenantId . '&error=' . urlencode('Passwords do not match.'));
        }

        $tenantPdo = pdo_for_database((string)$tenant['db_name']);
        $stmt = $tenantPdo->prepare("SELECT user_id, email, full_name, role, is_active FROM users WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            redirect('/super/index.php?page=tenants_users&id=' . $tenantId . '&error=' . urlencode('User not found.'));
        }

        $tenantPdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);

        register_tenant_user_email(
            $tenantId,
            $userId,
            (string)$user['email'],
            (string)$user['full_name'],
            (string)$user['role'],
            (int)$user['is_active'] === 1
        );

        redirect('/super/index.php?page=tenants_users&id=' . $tenantId . '&saved=1');
    }

    private function findById(int $tenantId): array|false
    {
        if ($tenantId <= 0) return false;
        $stmt = $this->pdo->prepare("SELECT * FROM tenants WHERE tenant_id = ?");
        $stmt->execute([$tenantId]);
        return $stmt->fetch() ?: false;
    }

    private function tenantUsers(array $tenant): array
    {
        $tenantPdo = pdo_for_database((string)$tenant['db_name']);
        return $tenantPdo->query("
            SELECT user_id, email, full_name, role, is_active, last_login_at, created_at
              FROM users
             ORDER BY full_name ASC, email ASC
        ")->fetchAll();
    }

    private function notFound(): void
    {
        http_response_code(404);
        require APP_ROOT . '/app/views/super/layouts/header.php';
        echo '<div class="alert alert-danger">Tenant not found.</div>';
        require APP_ROOT . '/app/views/super/layouts/footer.php';
    }
}
