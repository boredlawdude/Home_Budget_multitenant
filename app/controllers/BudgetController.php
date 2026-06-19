<?php
declare(strict_types=1);

final class BudgetController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_login();

        $year  = (int)($_GET['year']  ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));
        $month = max(1, min(12, $month));

        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));

        $stmt = $this->pdo->prepare("
            SELECT c.category_id,
                   c.category_name,
                   c.category_type,
                   c.color,
                   COALESCE(b.budgeted_amount, 0) AS budgeted,
                   COALESCE(SUM(t.amount), 0)     AS spent
              FROM categories c
         LEFT JOIN monthly_budgets b
                ON b.category_id = c.category_id
               AND b.year = ? AND b.month = ?
         LEFT JOIN transactions t
                ON t.category_id = c.category_id
               AND t.type = c.category_type
               AND t.transaction_date BETWEEN ? AND ?
             WHERE c.is_active = 1
             GROUP BY c.category_id, c.category_name, c.category_type, c.color, b.budgeted_amount
             ORDER BY c.category_type DESC, c.sort_order, c.category_name
        ");
        $stmt->execute([$year, $month, $start, $end]);
        $budgetRows = $stmt->fetchAll();

        $expenseRows = array_values(array_filter($budgetRows, fn($r) => $r['category_type'] === 'expense'));
        $incomeRows  = array_values(array_filter($budgetRows, fn($r) => $r['category_type'] === 'income'));

        $totalExpenseBudgeted = array_sum(array_column($expenseRows, 'budgeted'));
        $totalExpenseSpent    = array_sum(array_column($expenseRows, 'spent'));
        $totalIncomeBudgeted  = array_sum(array_column($incomeRows, 'budgeted'));
        $totalIncomeActual    = array_sum(array_column($incomeRows, 'spent'));
        $netBudgeted         = $totalIncomeBudgeted - $totalExpenseBudgeted;
        $netActual           = $totalIncomeActual - $totalExpenseSpent;

        $pageTitle = 'Budget – ' . month_name($month) . ' ' . $year;
        require APP_ROOT . '/app/views/budget/index.php';
    }

    public function save(): void
    {
        require_login();
        require_csrf();

        $year  = (int)($_POST['year']  ?? date('Y'));
        $month = (int)($_POST['month'] ?? date('n'));

        $amounts = (array)($_POST['budgeted'] ?? []);
        $stmt = $this->pdo->prepare("
            INSERT INTO monthly_budgets (year, month, category_id, budgeted_amount)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE budgeted_amount = VALUES(budgeted_amount)
        ");
        foreach ($amounts as $catId => $amt) {
            $catId = (int)$catId;
            $amt   = $amt !== '' ? (float)$amt : 0.0;
            if ($catId > 0) {
                $stmt->execute([$year, $month, $catId, $amt]);
            }
        }
        redirect('/index.php?page=budget&year=' . $year . '&month=' . $month . '&saved=1');
    }

    public function copyPrevious(): void
    {
        require_login();
        require_csrf();

        $year  = (int)($_POST['year']  ?? date('Y'));
        $month = (int)($_POST['month'] ?? date('n'));

        // Calculate previous month
        $prevYear  = $month === 1 ? $year - 1 : $year;
        $prevMonth = $month === 1 ? 12 : $month - 1;

        // Copy rows from previous month (skip if already set this month)
        $this->pdo->prepare("
            INSERT IGNORE INTO monthly_budgets (year, month, category_id, budgeted_amount)
            SELECT ?, ?, category_id, budgeted_amount
              FROM monthly_budgets
             WHERE year = ? AND month = ?
        ")->execute([$year, $month, $prevYear, $prevMonth]);

        redirect('/index.php?page=budget&year=' . $year . '&month=' . $month . '&copied=1');
    }
}
