<?php
declare(strict_types=1);

final class CategoriesController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_admin();
        $this->ensureBudgetCategoryColumns();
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
        $this->ensureBudgetCategoryColumns();

        $name  = trim((string)($_POST['category_name'] ?? ''));
        $type  = trim((string)($_POST['category_type'] ?? 'expense'));
        $color = trim((string)($_POST['color']         ?? '#6c757d'));
        $sort  = (int)($_POST['sort_order'] ?? 0);
        $fixed = isset($_POST['annual_budget_fixed']) ? 1 : 0;
        $exclude = isset($_POST['exclude_from_budget']) ? 1 : 0;
        $excludeIncome = isset($_POST['exclude_from_income']) ? 1 : 0;
        $excludeExpense = isset($_POST['exclude_from_expense']) ? 1 : 0;
        $transferPreset = isset($_POST['transfer_preset']) ? 1 : 0;

        if ($name === '') {
            redirect('/index.php?page=admin_categories&error=Name+required');
        }
        if (!in_array($type, ['income', 'expense'], true)) {
            $type = 'expense';
        }

        if ($transferPreset === 1) {
            $exclude = 1;
            $excludeIncome = 1;
            $excludeExpense = 1;
        }

        $this->pdo->prepare(
            "INSERT INTO categories (category_name, category_type, color, sort_order, annual_budget_fixed, exclude_from_budget, exclude_from_income, exclude_from_expense) VALUES (?,?,?,?,?,?,?,?)"
        )->execute([$name, $type, $color, $sort, $type === 'expense' ? $fixed : 0, $type === 'expense' ? $exclude : 0, $type === 'income' ? $excludeIncome : 0, $type === 'expense' ? $excludeExpense : 0]);

        redirect('/index.php?page=admin_categories&saved=1');
    }

    public function update(): void
    {
        require_admin();
        require_csrf();
        $this->ensureBudgetCategoryColumns();

        $id    = (int)($_POST['category_id']   ?? 0);
        $name  = trim((string)($_POST['category_name'] ?? ''));
        $type  = trim((string)($_POST['category_type'] ?? 'expense'));
        $color = trim((string)($_POST['color']         ?? '#6c757d'));
        $sort  = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $fixed = isset($_POST['annual_budget_fixed']) ? 1 : 0;
        $exclude = isset($_POST['exclude_from_budget']) ? 1 : 0;
        $excludeIncome = isset($_POST['exclude_from_income']) ? 1 : 0;
        $excludeExpense = isset($_POST['exclude_from_expense']) ? 1 : 0;
        $transferPreset = isset($_POST['transfer_preset']) ? 1 : 0;

        if ($transferPreset === 1) {
            $exclude = 1;
            $excludeIncome = 1;
            $excludeExpense = 1;
        }

        if ($id <= 0 || $name === '') {
            redirect('/index.php?page=admin_categories&error=Invalid+data');
        }

        $this->pdo->prepare("
            UPDATE categories SET
                category_name = ?,
                category_type = ?,
                color         = ?,
                sort_order    = ?,
                is_active     = ?,
                annual_budget_fixed = ?,
                exclude_from_budget = ?,
                exclude_from_income = ?,
                exclude_from_expense = ?
            WHERE category_id = ?
        ")->execute([$name, $type, $color, $sort, $active, $type === 'expense' ? $fixed : 0, $type === 'expense' ? $exclude : 0, $type === 'income' ? $excludeIncome : 0, $type === 'expense' ? $excludeExpense : 0, $id]);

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

    private function ensureBudgetCategoryColumns(): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'annual_budget_fixed'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE categories ADD COLUMN annual_budget_fixed TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active");
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_budget'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_budget TINYINT(1) NOT NULL DEFAULT 0 AFTER annual_budget_fixed");
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_income'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_income TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_budget");
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_expense'");
        if (!$stmt->fetch()) {
            $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_expense TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_income");
        }
    }
}
