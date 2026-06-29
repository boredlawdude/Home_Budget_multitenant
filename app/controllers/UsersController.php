<?php
declare(strict_types=1);

final class UsersController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    // ── List ──────────────────────────────────────────────────────────
    public function index(): void
    {
        require_admin();
        $users     = $this->pdo->query("SELECT * FROM users ORDER BY full_name")->fetchAll();
        $pageTitle = 'Users';
        require APP_ROOT . '/app/views/admin/users.php';
    }

    // ── Create / Store ────────────────────────────────────────────────
    public function create(): void
    {
        require_admin();
        $user      = ['role' => 'member', 'color' => '#2e6da4'];
        $errors    = [];
        $pageTitle = 'Add User';
        require APP_ROOT . '/app/views/admin/user_form.php';
    }

    public function store(): void
    {
        require_admin();
        require_csrf();

        $f = $this->extractFields();
        $errors = $this->validate($f, isNew: true);

        if ($errors) {
            $user      = $f;
            $pageTitle = 'Add User';
            require APP_ROOT . '/app/views/admin/user_form.php';
            return;
        }

        $this->pdo->prepare("
            INSERT INTO users (email, password_hash, full_name, role, color, is_active)
            VALUES (?,?,?,?,?,1)
        ")->execute([
            $f['email'],
            password_hash($f['password'], PASSWORD_DEFAULT),
            $f['full_name'],
            $f['role'],
            $f['color'],
        ]);
        register_tenant_user_email(
            (int)(current_tenant()['tenant_id'] ?? 0),
            (int)$this->pdo->lastInsertId(),
            $f['email'],
            $f['full_name'],
            $f['role'],
            true
        );
        redirect('/index.php?page=admin_users&saved=1');
    }

    // ── Edit / Update ─────────────────────────────────────────────────
    public function edit(): void
    {
        require_admin();
        $id = (int)($_GET['id'] ?? 0);
        $user = $this->findById($id);
        if (!$user) { $this->notFound(); return; }
        $errors    = [];
        $pageTitle = 'Edit User';
        require APP_ROOT . '/app/views/admin/user_form.php';
    }

    public function update(): void
    {
        require_admin();
        require_csrf();

        $id = (int)($_POST['user_id'] ?? 0);
        $user = $this->findById($id);
        if (!$user) { $this->notFound(); return; }

        $f = $this->extractFields();
        $errors = $this->validate($f, isNew: false);

        if ($errors) {
            $user      = array_merge($user, $f);
            $pageTitle = 'Edit User';
            require APP_ROOT . '/app/views/admin/user_form.php';
            return;
        }

        if ($f['password'] !== '') {
            $this->pdo->prepare("
                UPDATE users SET email = ?, password_hash = ?, full_name = ?, role = ?, color = ?, is_active = ?
                WHERE user_id = ?
            ")->execute([$f['email'], password_hash($f['password'], PASSWORD_DEFAULT),
                         $f['full_name'], $f['role'], $f['color'], isset($_POST['is_active']) ? 1 : 0, $id]);
        } else {
            $this->pdo->prepare("
                UPDATE users SET email = ?, full_name = ?, role = ?, color = ?, is_active = ?
                WHERE user_id = ?
            ")->execute([$f['email'], $f['full_name'], $f['role'], $f['color'],
                         isset($_POST['is_active']) ? 1 : 0, $id]);
        }
        register_tenant_user_email(
            (int)(current_tenant()['tenant_id'] ?? 0),
            $id,
            $f['email'],
            $f['full_name'],
            $f['role'],
            isset($_POST['is_active']),
            (string)($user['email'] ?? '')
        );
        redirect('/index.php?page=admin_users&saved=1');
    }

    // ── Delete ────────────────────────────────────────────────────────
    public function delete(): void
    {
        require_admin();
        require_csrf();

        $id = (int)($_POST['user_id'] ?? 0);
        // Prevent self-delete
        if ($id > 0 && $id !== current_user_id()) {
            $this->pdo->prepare("UPDATE users SET is_active = 0 WHERE user_id = ?")->execute([$id]);
            set_tenant_user_email_active((int)(current_tenant()['tenant_id'] ?? 0), $id, false);
        }
        redirect('/index.php?page=admin_users');
    }

    // ── Settings ──────────────────────────────────────────────────────
    public function settings(): void
    {
        require_admin();
        $settings = [
            'household_name'    => get_system_setting('household_name',    'Our Household'),
            'currency_show_cents' => get_system_setting('currency_show_cents', '1'),
        ];
        $pageTitle = 'App Settings';
        require APP_ROOT . '/app/views/admin/settings.php';
    }

    public function saveSettings(): void
    {
        require_admin();
        require_csrf();

        $name  = trim((string)($_POST['household_name'] ?? ''));
        $cents = isset($_POST['currency_show_cents']) ? '1' : '0';

        if ($name !== '') set_system_setting('household_name', $name);
        set_system_setting('currency_show_cents', $cents);

        redirect('/index.php?page=admin_settings&saved=1');
    }

    // ── Import Rules Admin ──────────────────────────────────────────────
    public function importRules(): void
    {
        require_admin();

        $catJson = (string)(get_system_setting('import_learning_category_map', '{}') ?? '{}');
        $merJson = (string)(get_system_setting('import_learning_merchant_map', '{}') ?? '{}');

        $catRaw = json_decode($catJson, true);
        $merRaw = json_decode($merJson, true);

        $categories = $this->pdo->query(
            "SELECT category_id, category_name, category_type FROM categories WHERE is_active = 1 ORDER BY category_name"
        )->fetchAll();
        $catById = [];
        foreach ($categories as $c) {
            $catById[(int)$c['category_id']] = $c;
        }

        $catRules = [];
        if (is_array($catRaw)) {
            foreach ($catRaw as $key => $catId) {
                [$type, $importLabel] = explode('|', $key, 2) + ['', ''];
                $catRules[] = [
                    'key'          => (string)$key,
                    'import_label' => (string)$importLabel,
                    'type'         => (string)$type,
                    'category_id'  => (int)$catId,
                    'category_name' => (string)($catById[(int)$catId]['category_name'] ?? '(deleted)'),
                ];
            }
        }

        $merRules = [];
        if (is_array($merRaw)) {
            foreach ($merRaw as $key => $catId) {
                [$type, $merchant] = explode('|', $key, 2) + ['', ''];
                $merRules[] = [
                    'key'          => (string)$key,
                    'merchant'     => (string)$merchant,
                    'type'         => (string)$type,
                    'category_id'  => (int)$catId,
                    'category_name' => (string)($catById[(int)$catId]['category_name'] ?? '(deleted)'),
                ];
            }
        }

        usort($catRules, fn($a, $b) => strcasecmp($a['import_label'], $b['import_label']));
        usort($merRules, fn($a, $b) => strcasecmp($a['merchant'], $b['merchant']));

        $pageTitle = 'Import Category Rules';
        require APP_ROOT . '/app/views/admin/import_rules.php';
    }

    public function importRulesDelete(): void
    {
        require_admin();
        require_csrf();

        $ruleType = trim((string)($_POST['rule_type'] ?? ''));
        $key      = (string)($_POST['rule_key'] ?? '');

        if (!in_array($ruleType, ['merchant', 'import_category'], true) || $key === '') {
            redirect('/index.php?page=admin_import_rules&error=Invalid+rule');
        }

        $settingKey = $ruleType === 'merchant' ? 'import_learning_merchant_map' : 'import_learning_category_map';
        $json = (string)(get_system_setting($settingKey, '{}') ?? '{}');
        $map  = json_decode($json, true);
        if (is_array($map)) {
            unset($map[$key]);
            set_system_setting($settingKey, json_encode($map, JSON_UNESCAPED_SLASHES) ?: '{}');
        }

        redirect('/index.php?page=admin_import_rules&saved=1');
    }

    public function importRulesClear(): void
    {
        require_admin();
        require_csrf();

        $which = trim((string)($_POST['which'] ?? 'all'));
        if ($which === 'merchant' || $which === 'all') {
            set_system_setting('import_learning_merchant_map', '{}');
        }
        if ($which === 'import_category' || $which === 'all') {
            set_system_setting('import_learning_category_map', '{}');
        }

        redirect('/index.php?page=admin_import_rules&saved=1');
    }

    // ── Helpers ───────────────────────────────────────────────────────
    private function extractFields(): array
    {
        return [
            'email'     => trim(strtolower((string)($_POST['email']     ?? ''))),
            'full_name' => trim((string)($_POST['full_name'] ?? '')),
            'role'      => trim((string)($_POST['role']      ?? 'member')),
            'color'     => trim((string)($_POST['color']     ?? '#2e6da4')),
            'password'  => (string)($_POST['password']  ?? ''),
        ];
    }

    private function validate(array $f, bool $isNew): array
    {
        $errors = [];
        if ($f['full_name'] === '') $errors[] = 'Full name is required.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
        if ($isNew && strlen($f['password']) < 8) $errors[] = 'Password must be at least 8 characters.';
        if (!$isNew && $f['password'] !== '' && strlen($f['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters (leave blank to keep current).';
        }
        if (!in_array($f['role'], ['admin', 'member'], true)) $errors[] = 'Invalid role.';
        return $errors;
    }

    private function findById(int $id): array|false
    {
        if (!$id) return false;
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    private function notFound(): void
    {
        http_response_code(404);
        require APP_ROOT . '/app/views/layouts/header.php';
        echo '<div class="alert alert-danger">User not found.</div>';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }
}
