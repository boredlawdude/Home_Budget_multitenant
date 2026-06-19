<?php
declare(strict_types=1);

final class CategoriesController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_admin();
        $categories = $this->pdo->query(
            "SELECT * FROM categories ORDER BY category_type DESC, sort_order, category_name"
        )->fetchAll();
        $pageTitle = 'Budget Categories';
        require APP_ROOT . '/app/views/admin/categories.php';
    }

    public function store(): void
    {
        require_admin();
        require_csrf();

        $name  = trim((string)($_POST['category_name'] ?? ''));
        $type  = trim((string)($_POST['category_type'] ?? 'expense'));
        $color = trim((string)($_POST['color']         ?? '#6c757d'));
        $sort  = (int)($_POST['sort_order'] ?? 0);

        if ($name === '') {
            redirect('/index.php?page=admin_categories&error=Name+required');
        }
        if (!in_array($type, ['income', 'expense'], true)) {
            $type = 'expense';
        }

        $this->pdo->prepare(
            "INSERT INTO categories (category_name, category_type, color, sort_order) VALUES (?,?,?,?)"
        )->execute([$name, $type, $color, $sort]);

        redirect('/index.php?page=admin_categories&saved=1');
    }

    public function update(): void
    {
        require_admin();
        require_csrf();

        $id    = (int)($_POST['category_id']   ?? 0);
        $name  = trim((string)($_POST['category_name'] ?? ''));
        $type  = trim((string)($_POST['category_type'] ?? 'expense'));
        $color = trim((string)($_POST['color']         ?? '#6c757d'));
        $sort  = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || $name === '') {
            redirect('/index.php?page=admin_categories&error=Invalid+data');
        }

        $this->pdo->prepare("
            UPDATE categories SET
                category_name = ?,
                category_type = ?,
                color         = ?,
                sort_order    = ?,
                is_active     = ?
            WHERE category_id = ?
        ")->execute([$name, $type, $color, $sort, $active, $id]);

        redirect('/index.php?page=admin_categories&saved=1');
    }

    public function delete(): void
    {
        require_admin();
        require_csrf();

        $id = (int)($_POST['category_id'] ?? 0);
        if ($id > 0) {
            // Hard delete; related monthly budgets cascade and transaction category_id becomes NULL.
            $this->pdo->prepare("DELETE FROM categories WHERE category_id = ?")->execute([$id]);
        }
        redirect('/index.php?page=admin_categories');
    }
}
