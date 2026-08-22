<?php
declare(strict_types=1);

final class HomeController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_login();
        $this->ensureAnnualBudgetsTable();
        $this->ensureAnnualBudgetFixedColumn();
        $this->ensureExcludeFromBudgetColumn();
        $this->ensureExcludeFromIncomeColumn();
            $this->ensureExcludeFromExpenseColumn();

        $year  = (int)($_GET['year']  ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));
        $month = max(1, min(12, $month));

        [$range, $start, $end, $rangeLabel] = $this->resolveDashboardRange($year, $month);
        $isMonthlyView = $range === 'month';
        $yearStart = sprintf('%04d-01-01', $year);

        // ── Income this month ──────────────────────────────────────────
        $incomeStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(t.amount), 0) AS total
              FROM transactions t
                         JOIN categories c ON c.category_id = t.category_id
             WHERE t.type = 'income'
                            AND c.category_type = 'income'
                            AND COALESCE(c.exclude_from_income, 0) = 0
               AND t.transaction_date BETWEEN ? AND ?
        ");
        $incomeStmt->execute([$start, $end]);
        $totalIncome = (float)$incomeStmt->fetchColumn();

        // ── Expenses this month ────────────────────────────────────────
        $expStmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(t.amount), 0) AS total
              FROM transactions t
                         JOIN categories c ON c.category_id = t.category_id
                            WHERE t.type = 'expense'
                             AND c.category_type = 'expense'
                             AND COALESCE(c.exclude_from_expense, 0) = 0
               AND t.transaction_date BETWEEN ? AND ?
        ");
        $expStmt->execute([$start, $end]);
        $totalExpenses = (float)$expStmt->fetchColumn();

        // ── Spending by category with budget targets ───────────────────
        $catStmt = $this->pdo->prepare("
            SELECT c.category_id,
                   c.category_name,
                   c.color,
                   c.category_type,
                                     COALESCE(c.annual_budget_fixed, 0) AS annual_budget_fixed,
                                     COALESCE(SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN t.amount ELSE 0 END), 0) AS spent,
                                     COALESCE(SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN t.amount ELSE 0 END), 0) AS ytd_spent,
                   COALESCE(a.annual_amount, 0) AS annual_budget,
                   COALESCE(b.budgeted_amount, 0) AS budgeted
              FROM categories c
         LEFT JOIN transactions t
                ON t.category_id = c.category_id
               AND t.type = 'expense'
             AND t.transaction_date BETWEEN ? AND ?
         LEFT JOIN annual_budgets a
                ON a.category_id = c.category_id
               AND a.year = ?
         LEFT JOIN monthly_budgets b
                ON b.category_id = c.category_id
               AND b.year = ? AND b.month = ?
                         WHERE c.category_type = 'expense'
                             AND c.is_active = 1
                             AND COALESCE(c.exclude_from_budget, 0) = 0
                             AND COALESCE(c.exclude_from_expense, 0) = 0
               GROUP BY c.category_id, c.category_name, c.color, c.category_type, c.annual_budget_fixed, a.annual_amount, b.budgeted_amount
            HAVING COALESCE(SUM(t.amount), 0) > 0 OR COALESCE(b.budgeted_amount, 0) > 0
             ORDER BY spent DESC
        ");
        $catStmt->execute([$start, $end, $yearStart, $end, $yearStart, $end, $year, $year, $month]);
        $categorySpending = $catStmt->fetchAll();

        foreach ($categorySpending as &$cat) {
            $annual = (float)($cat['annual_budget'] ?? 0);
            $annualBudgetFixed = (int)($cat['annual_budget_fixed'] ?? 0) === 1;
            $spent = (float)($cat['spent'] ?? 0);
            $ytdSpent = (float)($cat['ytd_spent'] ?? 0);
            $monthlyBase = 0.0;
            $carryIn = 0.0;
            $assigned = (float)($cat['budgeted'] ?? 0);
            $carryOut = $assigned - $spent;
            $projectedYearEnd = $month > 0 ? ($ytdSpent / $month) * 12 : 0.0;
            $projectedVariance = 0.0;

            if ($annual > 0) {
                $monthlyBase = $annual / 12;
                $carryIn = (($month - 1) * $monthlyBase) - max(0, $ytdSpent - $spent);
                $assigned = $monthlyBase + $carryIn;
                $carryOut = ($month * $monthlyBase) - $ytdSpent;
                $projectedYearEnd = $annualBudgetFixed ? $annual : max($projectedYearEnd, $annual);
                $projectedVariance = $annual - $projectedYearEnd;
            }

            $cat['monthly_base'] = $monthlyBase;
            $cat['carry_in'] = $carryIn;
            $cat['assigned_budget'] = $assigned;
            $cat['carry_out'] = $carryOut;
            $cat['projected_year_end'] = $projectedYearEnd;
            $cat['projected_variance'] = $projectedVariance;
            $cat['budgeted'] = $assigned;
        }
        unset($cat);

        $categorySpending = array_values(array_filter($categorySpending, function (array $cat) use ($isMonthlyView): bool {
            $name = strtolower(trim((string)($cat['category_name'] ?? '')));
            if ($name !== '' && (str_contains($name, 'transfer') || str_contains($name, 'transfers'))) {
                return false;
            }

            return (float)($cat['spent'] ?? 0) > 0
                || ($isMonthlyView && (float)($cat['budgeted'] ?? 0) > 0);
        }));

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
         INNER JOIN categories c ON c.category_id = t.category_id
               AND c.category_type = 'expense'
               AND COALESCE(c.exclude_from_expense, 0) = 0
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
         LEFT JOIN transactions t
                ON (t.account_id = a.account_id OR t.to_account_id = a.account_id)
               AND t.transaction_date <= ?
             WHERE a.is_active = 1
             GROUP BY a.account_id, a.account_name, a.account_type, a.owner_type, a.starting_balance, u.full_name, u.color
             ORDER BY a.sort_order ASC, a.account_name ASC
        ");
        $acctStmt->execute([$end]);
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
             WHERE t.transaction_date BETWEEN ? AND ?
             ORDER BY t.transaction_date DESC, t.transaction_id DESC
             LIMIT 10
        ");
        $recentStmt->execute([$start, $end]);
        $recentTransactions = $recentStmt->fetchAll();

        $net = $totalIncome - $totalExpenses;
        $pageTitle = 'Dashboard';
        require APP_ROOT . '/app/views/home/index.php';
    }

    private function resolveDashboardRange(int &$year, int &$month): array
    {
        $allowed = ['month', 'quarter', '6months', 'ytd', '1year', '2years', '3years', 'custom'];
        $range = strtolower(trim((string)($_GET['range'] ?? 'month')));
        if (!in_array($range, $allowed, true)) {
            $range = 'month';
        }

        if ($range === 'month') {
            $start = sprintf('%04d-%02d-01', $year, $month);
            $end = date('Y-m-t', strtotime($start));
            return [$range, $start, $end, month_name($month) . ' ' . $year];
        }

        $today = new DateTimeImmutable('today');
        $endDate = $today;

        if ($range === 'custom') {
            $startInput = trim((string)($_GET['start_date'] ?? ''));
            $endInput = trim((string)($_GET['end_date'] ?? ''));
            $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startInput);
            $customEnd = DateTimeImmutable::createFromFormat('!Y-m-d', $endInput);
            $startValid = $startDate && $startDate->format('Y-m-d') === $startInput;
            $endValid = $customEnd && $customEnd->format('Y-m-d') === $endInput;

            if ($startValid && $endValid && $startDate <= $customEnd) {
                $endDate = $customEnd;
            } else {
                $range = 'month';
                $start = sprintf('%04d-%02d-01', $year, $month);
                $end = date('Y-m-t', strtotime($start));
                return [$range, $start, $end, month_name($month) . ' ' . $year];
            }
        } elseif ($range === 'quarter') {
            $quarterStartMonth = ((int)floor(((int)$today->format('n') - 1) / 3) * 3) + 1;
            $startDate = $today->setDate((int)$today->format('Y'), $quarterStartMonth, 1);
        } elseif ($range === 'ytd') {
            $startDate = $today->setDate((int)$today->format('Y'), 1, 1);
        } else {
            $months = ['6months' => 5, '1year' => 11, '2years' => 23, '3years' => 35][$range];
            $startDate = $today->modify('first day of this month')->modify('-' . $months . ' months');
        }

        $start = $startDate->format('Y-m-d');
        $end = $endDate->format('Y-m-d');
        $year = (int)$endDate->format('Y');
        $month = (int)$endDate->format('n');

        $labels = [
            'quarter' => 'Current Quarter',
            '6months' => 'Last 6 Months',
            'ytd' => 'Year to Date',
            '1year' => 'Last 1 Year',
            '2years' => 'Last 2 Years',
            '3years' => 'Last 3 Years',
            'custom' => date('M j, Y', strtotime($start)) . ' – ' . date('M j, Y', strtotime($end)),
        ];

        return [$range, $start, $end, $labels[$range]];
    }

    public function instructions(): void
    {
        require_login();

        $pageTitle = 'Instructions';
        require APP_ROOT . '/app/views/home/instructions.php';
    }

    private function ensureAnnualBudgetsTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS annual_budgets (
                annual_budget_id INT AUTO_INCREMENT PRIMARY KEY,
                year             SMALLINT NOT NULL,
                category_id      INT      NOT NULL,
                annual_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                UNIQUE KEY uk_annual_budget (year, category_id),
                FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
            )
        ");
    }

    private function ensureAnnualBudgetFixedColumn(): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'annual_budget_fixed'");
        if ($stmt->fetch()) {
            return;
        }

        $this->pdo->exec("ALTER TABLE categories ADD COLUMN annual_budget_fixed TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active");
    }

    private function ensureExcludeFromBudgetColumn(): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_budget'");
        if ($stmt->fetch()) {
            return;
        }

        $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_budget TINYINT(1) NOT NULL DEFAULT 0 AFTER annual_budget_fixed");
    }

    private function ensureExcludeFromIncomeColumn(): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_income'");
        if ($stmt->fetch()) {
            return;
        }

        $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_income TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_budget");
    }

    private function ensureExcludeFromExpenseColumn(): void
    {
        $stmt = $this->pdo->query("SHOW COLUMNS FROM categories LIKE 'exclude_from_expense'");
        if ($stmt->fetch()) {
            return;
        }

        $this->pdo->exec("ALTER TABLE categories ADD COLUMN exclude_from_expense TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_income");
    }
}
