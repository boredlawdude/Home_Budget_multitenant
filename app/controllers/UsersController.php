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
