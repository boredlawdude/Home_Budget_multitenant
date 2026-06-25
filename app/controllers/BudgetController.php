<?php
declare(strict_types=1);

final class BudgetController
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

        $budgetRows = $this->budgetRowsForMonth($year, $month);
        $expenseRows = array_values(array_filter($budgetRows, fn($r) => $r['category_type'] === 'expense' && (int)($r['exclude_from_expense'] ?? 0) === 0));
        $incomeRows  = array_values(array_filter($budgetRows, fn($r) => $r['category_type'] === 'income' && (int)($r['exclude_from_income'] ?? 0) === 0));

        $totalExpenseBudgeted = array_sum(array_map(fn($r) => (float)($r['assigned_budget'] ?? 0), $expenseRows));
        $totalExpenseSpent    = array_sum(array_column($expenseRows, 'spent'));
        $totalIncomeBudgeted  = array_sum(array_column($incomeRows, 'budgeted'));
        $totalIncomeActual    = array_sum(array_column($incomeRows, 'spent'));
        $projectedIncomeYearEnd = $totalIncomeBudgeted * 12;
        $projectedExpenseYearEnd = array_sum(array_map(fn($r) => (float)($r['projected_year_end'] ?? 0), $expenseRows));
        $projectedNetYearEnd = $projectedIncomeYearEnd - $projectedExpenseYearEnd;
        $netBudgeted         = $totalIncomeBudgeted - $totalExpenseBudgeted;
        $netActual           = $totalIncomeActual - $totalExpenseSpent;

        $pageTitle = 'Budget – ' . month_name($month) . ' ' . $year;
        require APP_ROOT . '/app/views/budget/index.php';
    }

    public function annual(): void
    {
        require_login();
        $this->ensureAnnualBudgetsTable();
        $this->ensureAnnualBudgetFixedColumn();
        $this->ensureExcludeFromBudgetColumn();
        $this->ensureExcludeFromIncomeColumn();
        $this->ensureExcludeFromExpenseColumn();

        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)($_SESSION['budget_annual_year'] ?? date('Y'));
        $year = $year > 0 ? $year : (int)date('Y');
        $_SESSION['budget_annual_year'] = $year;

        $annualRows = $this->annualBudgetRows($year);
        $totalAnnualBudget = array_sum(array_map(fn($r) => (float)($r['annual_budget'] ?? 0), $annualRows));

        $pageTitle = 'Annual Budget – ' . $year;
        require APP_ROOT . '/app/views/budget/annual.php';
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

        $this->pdo->beginTransaction();
        try {
            foreach ($amounts as $catId => $amt) {
                $catId = (int)$catId;
                $amt   = $amt !== '' ? (float)$amt : 0.0;
                if ($catId > 0) {
                    $stmt->execute([$year, $month, $catId, $amt]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        redirect('/index.php?page=budget&year=' . $year . '&month=' . $month . '&saved=1');
    }

    public function annualSave(): void
    {
        require_login();
        require_csrf();
        $this->ensureAnnualBudgetsTable();

        $year = (int)($_POST['year'] ?? date('Y'));
        $_SESSION['budget_annual_year'] = $year;
        $annuals = (array)($_POST['annual_budget'] ?? []);

        $annualStmt = $this->pdo->prepare("
            INSERT INTO annual_budgets (year, category_id, annual_amount)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE annual_amount = VALUES(annual_amount)
        ");

        $this->pdo->beginTransaction();
        try {
            foreach ($annuals as $catId => $amt) {
                $catId = (int)$catId;
                if ($catId <= 0) {
                    continue;
                }
                $amt = $amt !== '' ? max(0, (float)$amt) : 0.0;
                $annualStmt->execute([$year, $catId, $amt]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        redirect('/index.php?page=budget_annual&year=' . $year . '&saved=1');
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

                // Copy income rows from previous month (skip if already set this month)
        $this->pdo->prepare("
                        INSERT IGNORE INTO monthly_budgets (year, month, category_id, budgeted_amount)
                        SELECT ?, ?, mb.category_id, mb.budgeted_amount
                            FROM monthly_budgets mb
                            JOIN categories c ON c.category_id = mb.category_id
                         WHERE mb.year = ? AND mb.month = ?
                             AND c.category_type = 'income'
        ")->execute([$year, $month, $prevYear, $prevMonth]);

        redirect('/index.php?page=budget&year=' . $year . '&month=' . $month . '&copied=1');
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

    private function annualBudgetRows(int $year): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.category_id,
                   c.category_name,
                   c.category_type,
                   c.color,
                   COALESCE(c.annual_budget_fixed, 0) AS annual_budget_fixed,
                    COALESCE(c.exclude_from_expense, 0) AS exclude_from_expense,
                   a.annual_amount AS annual_budget
              FROM categories c
         LEFT JOIN annual_budgets a
                ON a.category_id = c.category_id
               AND a.year = ?
                         WHERE c.is_active = 1
                             AND COALESCE(c.exclude_from_budget, 0) = 0
                            AND COALESCE(c.exclude_from_expense, 0) = 0
          ORDER BY c.category_type DESC, c.sort_order, c.category_name
        ");
        $stmt->execute([$year]);
        return $stmt->fetchAll();
    }

    private function budgetRowsForMonth(int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));
        $yearStart = sprintf('%04d-01-01', $year);

        $stmt = $this->pdo->prepare("
            SELECT c.category_id,
                   c.category_name,
                   c.category_type,
                   c.color,
                   COALESCE(c.annual_budget_fixed, 0) AS annual_budget_fixed,
                   COALESCE(c.exclude_from_income, 0) AS exclude_from_income,
                   COALESCE(c.exclude_from_expense, 0) AS exclude_from_expense,
                   COALESCE(a.annual_amount, 0)   AS annual_budget,
                   COALESCE(b.budgeted_amount, 0) AS budgeted,
                   COALESCE(SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN t.amount ELSE 0 END), 0) AS spent,
                   COALESCE(SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN t.amount ELSE 0 END), 0) AS ytd_spent
              FROM categories c
         LEFT JOIN annual_budgets a
                ON a.category_id = c.category_id
               AND a.year = ?
         LEFT JOIN monthly_budgets b
                ON b.category_id = c.category_id
               AND b.year = ? AND b.month = ?
         LEFT JOIN transactions t
                ON t.category_id = c.category_id
               AND t.type = c.category_type
               AND t.transaction_date BETWEEN ? AND ?
                         WHERE c.is_active = 1
                             AND COALESCE(c.exclude_from_budget, 0) = 0
                                                         AND COALESCE(c.exclude_from_expense, 0) = 0
                             GROUP BY c.category_id, c.category_name, c.category_type, c.color, c.annual_budget_fixed, c.exclude_from_income, c.exclude_from_expense, a.annual_amount, b.budgeted_amount
             ORDER BY c.category_type DESC, c.sort_order, c.category_name
        ");
        $stmt->execute([$start, $end, $yearStart, $end, $year, $year, $month, $yearStart, $end]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $categoryType = (string)$row['category_type'];
            $annualBudget = (float)$row['annual_budget'];
            $annualBudgetFixed = (int)($row['annual_budget_fixed'] ?? 0) === 1;
            $row['exclude_from_income'] = (int)($row['exclude_from_income'] ?? 0);
            $row['exclude_from_expense'] = (int)($row['exclude_from_expense'] ?? 0);
            $monthlyBudget = (float)$row['budgeted'];
            $spent = (float)$row['spent'];
            $ytdSpent = (float)$row['ytd_spent'];

            $monthlyBase = $monthlyBudget;
            $carryIn = 0.0;
            $assigned = $monthlyBudget;
            $carryOut = $assigned - $spent;
            $projectedYearEnd = 0.0;
            $projectedVariance = 0.0;

            if ($categoryType === 'income') {
                $projectedYearEnd = $monthlyBudget * 12;
            } elseif ($categoryType === 'expense' && $annualBudget > 0) {
                $monthlyBase = $annualBudget / 12;
                $carryIn = (($month - 1) * $monthlyBase) - max(0, $ytdSpent - $spent);
                $assigned = $monthlyBase + $carryIn;
                $carryOut = ($month * $monthlyBase) - $ytdSpent;
                $runRateProjection = $month > 0 ? ($ytdSpent / $month) * 12 : 0.0;
                $projectedYearEnd = $annualBudgetFixed ? $annualBudget : max($runRateProjection, $annualBudget);
                $projectedVariance = $annualBudget - $projectedYearEnd;
            } elseif ($categoryType === 'expense') {
                $projectedYearEnd = $month > 0 ? ($ytdSpent / $month) * 12 : 0.0;
            }

            $row['monthly_base'] = $monthlyBase;
            $row['carry_in'] = $carryIn;
            $row['assigned_budget'] = $assigned;
            $row['carry_out'] = $carryOut;
            $row['projected_year_end'] = $projectedYearEnd;
            $row['projected_variance'] = $projectedVariance;
        }
        unset($row);

        return $rows;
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
