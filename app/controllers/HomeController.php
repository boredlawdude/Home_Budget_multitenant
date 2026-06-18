<?php
declare(strict_types=1);

final class HomeController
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

        // ── Income this month ──────────────────────────────────────────
        $incomeStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(t.amount), 0) AS total
              FROM transactions t
             WHERE t.type = 'income'
               AND t.transaction_date BETWEEN ? AND ?
        ");
        $incomeStmt->execute([$start, $end]);
        $totalIncome = (float)$incomeStmt->fetchColumn();

        // ── Expenses this month ────────────────────────────────────────
        $expStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(t.amount), 0) AS total
              FROM transactions t
             WHERE t.type = 'expense'
               AND t.transaction_date BETWEEN ? AND ?
        ");
        $expStmt->execute([$start, $end]);
        $totalExpenses = (float)$expStmt->fetchColumn();

        // ── Spending by category with budget targets ───────────────────
        $catStmt = $this->pdo->prepare("
            SELECT c.category_id,
                   c.category_name,
                   c.color,
                   COALESCE(SUM(t.amount), 0) AS spent,
                   COALESCE(b.budgeted_amount, 0) AS budgeted
              FROM categories c
         LEFT JOIN transactions t
                ON t.category_id = c.category_id
               AND t.type = 'expense'
               AND t.transaction_date BETWEEN ? AND ?
         LEFT JOIN monthly_budgets b
                ON b.category_id = c.category_id
               AND b.year = ? AND b.month = ?
             WHERE c.category_type = 'expense'
               AND c.is_active = 1
               AND (COALESCE(SUM(t.amount), 0) > 0 OR COALESCE(b.budgeted_amount, 0) > 0)
             GROUP BY c.category_id, c.category_name, c.color, b.budgeted_amount
             ORDER BY spent DESC
        ");
        $catStmt->execute([$start, $end, $year, $month]);
        $categorySpending = $catStmt->fetchAll();

        // ── Spending by person ─────────────────────────────────────────
        $personStmt = $this->pdo->prepare("
            SELECT u.user_id,
                   u.full_name,
                   u.color,
                   COALESCE(SUM(t.amount), 0) AS total
              FROM users u
         LEFT JOIN transactions t
                ON t.paid_by_user_id = u.user_id
               AND t.type = 'expense'
               AND t.transaction_date BETWEEN ? AND ?
             WHERE u.is_active = 1
             GROUP BY u.user_id, u.full_name, u.color
             ORDER BY total DESC
        ");
        $personStmt->execute([$start, $end]);
        $personSpending = $personStmt->fetchAll();

        // ── Account balances ───────────────────────────────────────────
        $acctStmt = $this->pdo->prepare("
            SELECT a.account_id,
                   a.account_name,
                   a.account_type,
                   a.owner_type,
                   a.starting_balance,
                   u.full_name AS owner_name,
                   u.color     AS owner_color,
                   COALESCE(SUM(CASE WHEN t.type = 'income'   THEN t.amount ELSE 0 END), 0) AS income_sum,
                   COALESCE(SUM(CASE WHEN t.type = 'expense'  THEN t.amount ELSE 0 END), 0) AS expense_sum,
                   COALESCE(SUM(CASE WHEN t.type = 'transfer' AND t.account_id    = a.account_id THEN t.amount ELSE 0 END), 0) AS transfer_out,
                   COALESCE(SUM(CASE WHEN t.type = 'transfer' AND t.to_account_id = a.account_id THEN t.amount ELSE 0 END), 0) AS transfer_in
              FROM accounts a
         LEFT JOIN users u   ON u.user_id   = a.owner_user_id
         LEFT JOIN transactions t ON t.account_id = a.account_id OR t.to_account_id = a.account_id
             WHERE a.is_active = 1
             GROUP BY a.account_id, a.account_name, a.account_type, a.owner_type, a.starting_balance, u.full_name, u.color
             ORDER BY a.sort_order ASC, a.account_name ASC
        ");
        $acctStmt->execute();
        $accountBalances = $acctStmt->fetchAll();
        foreach ($accountBalances as &$acc) {
            $acc['balance'] = (float)$acc['starting_balance']
                + (float)$acc['income_sum']
                - (float)$acc['expense_sum']
                - (float)$acc['transfer_out']
                + (float)$acc['transfer_in'];
        }
        unset($acc);

        // ── Recent transactions ────────────────────────────────────────
        $recentStmt = $this->pdo->prepare("
            SELECT t.*,
                   a.account_name,
                   c.category_name,
                   c.color AS category_color,
                   u.full_name AS paid_by_name,
                   u.color     AS paid_by_color
              FROM transactions t
              JOIN accounts a ON a.account_id = t.account_id
         LEFT JOIN categories c ON c.category_id = t.category_id
         LEFT JOIN users u ON u.user_id = t.paid_by_user_id
             ORDER BY t.transaction_date DESC, t.transaction_id DESC
             LIMIT 10
        ");
        $recentStmt->execute();
        $recentTransactions = $recentStmt->fetchAll();

        $net = $totalIncome - $totalExpenses;
        $pageTitle = 'Dashboard';
        require APP_ROOT . '/app/views/home/index.php';
    }
}
