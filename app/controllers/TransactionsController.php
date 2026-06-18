<?php
declare(strict_types=1);

final class TransactionsController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_login();

        $year     = (int)($_GET['year']     ?? date('Y'));
        $month    = (int)($_GET['month']    ?? date('n'));
        $month    = max(1, min(12, $month));
        $acctId   = (int)($_GET['account']  ?? 0);
        $catId    = (int)($_GET['category'] ?? 0);
        $type     = trim((string)($_GET['type'] ?? ''));
        $userId   = (int)($_GET['person']   ?? 0);

        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));

        $where  = ['t.transaction_date BETWEEN ? AND ?'];
        $params = [$start, $end];

        if ($acctId > 0)  { $where[] = 't.account_id = ?';        $params[] = $acctId; }
        if ($catId  > 0)  { $where[] = 't.category_id = ?';       $params[] = $catId; }
        if ($type   !== '') { $where[] = 't.type = ?';             $params[] = $type; }
        if ($userId > 0)  { $where[] = 't.paid_by_user_id = ?';   $params[] = $userId; }

        $sql = "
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
             WHERE " . implode(' AND ', $where) . "
             ORDER BY t.transaction_date DESC, t.transaction_id DESC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();

        $totalIncome   = array_sum(array_map(fn($t) => $t['type'] === 'income'   ? (float)$t['amount'] : 0, $transactions));
        $totalExpenses = array_sum(array_map(fn($t) => $t['type'] === 'expense'  ? (float)$t['amount'] : 0, $transactions));

        $allAccounts   = $this->allActiveAccounts();
        $allCategories = $this->allActiveCategories();
        $allUsers      = $this->allActiveUsers();

        $pageTitle = 'Transactions';
        require APP_ROOT . '/app/views/transactions/index.php';
    }

    public function create(): void
    {
        require_login();
        $transaction   = ['transaction_date' => date('Y-m-d'), 'type' => 'expense'];
        $errors        = [];
        $allAccounts   = $this->allActiveAccounts();
        $allCategories = $this->allActiveCategories();
        $allUsers      = $this->allActiveUsers();
        $pageTitle     = 'Add Transaction';
        require APP_ROOT . '/app/views/transactions/create.php';
    }

    public function store(): void
    {
        require_login();
        require_csrf();

        $f = $this->extractFields();
        $errors = $this->validate($f);

        if ($errors) {
            $transaction   = $f;
            $allAccounts   = $this->allActiveAccounts();
            $allCategories = $this->allActiveCategories();
            $allUsers      = $this->allActiveUsers();
            $pageTitle     = 'Add Transaction';
            require APP_ROOT . '/app/views/transactions/create.php';
            return;
        }

        $this->pdo->prepare("
            INSERT INTO transactions
              (transaction_date, description, amount, type, account_id, to_account_id,
               category_id, paid_by_user_id, notes, is_recurring, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([
            $f['transaction_date'],
            $f['description'],
            $f['amount'],
            $f['type'],
            $f['account_id'],
            $f['to_account_id'] ?: null,
            $f['category_id']   ?: null,
            $f['paid_by_user_id'] ?: null,
            $f['notes'] !== '' ? $f['notes'] : null,
            $f['is_recurring'],
            current_user_id() ?: null,
        ]);

        redirect('/index.php?page=transactions&saved=1&year=' . date('Y') . '&month=' . date('n'));
    }

    public function edit(): void
    {
        require_login();
        $id = (int)($_GET['id'] ?? 0);
        $transaction = $this->findById($id);
        if (!$transaction) { $this->notFound(); return; }

        $errors        = [];
        $allAccounts   = $this->allActiveAccounts();
        $allCategories = $this->allActiveCategories();
        $allUsers      = $this->allActiveUsers();
        $pageTitle     = 'Edit Transaction';
        require APP_ROOT . '/app/views/transactions/edit.php';
    }

    public function update(): void
    {
        require_login();
        require_csrf();

        $id = (int)($_POST['transaction_id'] ?? 0);
        $transaction = $this->findById($id);
        if (!$transaction) { $this->notFound(); return; }

        $f = $this->extractFields();
        $errors = $this->validate($f);

        if ($errors) {
            $transaction   = array_merge($transaction, $f);
            $allAccounts   = $this->allActiveAccounts();
            $allCategories = $this->allActiveCategories();
            $allUsers      = $this->allActiveUsers();
            $pageTitle     = 'Edit Transaction';
            require APP_ROOT . '/app/views/transactions/edit.php';
            return;
        }

        $this->pdo->prepare("
            UPDATE transactions SET
                transaction_date = ?,
                description      = ?,
                amount           = ?,
                type             = ?,
                account_id       = ?,
                to_account_id    = ?,
                category_id      = ?,
                paid_by_user_id  = ?,
                notes            = ?,
                is_recurring     = ?
            WHERE transaction_id = ?
        ")->execute([
            $f['transaction_date'],
            $f['description'],
            $f['amount'],
            $f['type'],
            $f['account_id'],
            $f['to_account_id'] ?: null,
            $f['category_id']   ?: null,
            $f['paid_by_user_id'] ?: null,
            $f['notes'] !== '' ? $f['notes'] : null,
            $f['is_recurring'],
            $id,
        ]);

        $date = $f['transaction_date'];
        redirect('/index.php?page=transactions&saved=1&year=' . substr($date, 0, 4) . '&month=' . ltrim(substr($date, 5, 2), '0'));
    }

    public function delete(): void
    {
        require_login();
        require_csrf();
        $id = (int)($_POST['transaction_id'] ?? 0);
        if ($id > 0) {
            $this->pdo->prepare("DELETE FROM transactions WHERE transaction_id = ?")->execute([$id]);
        }
        $back = back_url('/index.php?page=transactions');
        redirect($back);
    }

    private function extractFields(): array
    {
        return [
            'transaction_date'  => trim((string)($_POST['transaction_date']  ?? date('Y-m-d'))),
            'description'       => trim((string)($_POST['description']       ?? '')),
            'amount'            => trim((string)($_POST['amount']            ?? '')),
            'type'              => trim((string)($_POST['type']              ?? 'expense')),
            'account_id'        => (int)($_POST['account_id']       ?? 0),
            'to_account_id'     => (int)($_POST['to_account_id']    ?? 0),
            'category_id'       => (int)($_POST['category_id']      ?? 0),
            'paid_by_user_id'   => (int)($_POST['paid_by_user_id']  ?? 0),
            'notes'             => trim((string)($_POST['notes']            ?? '')),
            'is_recurring'      => isset($_POST['is_recurring']) ? 1 : 0,
        ];
    }

    private function validate(array $f): array
    {
        $errors = [];
        if ($f['description'] === '') $errors[] = 'Description is required.';
        if ($f['amount'] === '' || !is_numeric($f['amount']) || (float)$f['amount'] <= 0) {
            $errors[] = 'A positive amount is required.';
        }
        if (!in_array($f['type'], ['income', 'expense', 'transfer'], true)) {
            $errors[] = 'Invalid transaction type.';
        }
        if ($f['account_id'] <= 0) $errors[] = 'Select an account.';
        if ($f['type'] === 'transfer' && $f['to_account_id'] <= 0) {
            $errors[] = 'Select a destination account for the transfer.';
        }
        if ($f['transaction_date'] === '') $errors[] = 'Date is required.';
        return $errors;
    }

    private function findById(int $id): array|false
    {
        if (!$id) return false;
        $stmt = $this->pdo->prepare("SELECT * FROM transactions WHERE transaction_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function allActiveAccounts(): array
    {
        return $this->pdo->query(
            "SELECT a.*, u.full_name AS owner_name FROM accounts a
              LEFT JOIN users u ON u.user_id = a.owner_user_id
              WHERE a.is_active = 1 ORDER BY a.sort_order, a.account_name"
        )->fetchAll();
    }

    public function allActiveCategories(): array
    {
        return $this->pdo->query(
            "SELECT * FROM categories WHERE is_active = 1 ORDER BY category_type, sort_order, category_name"
        )->fetchAll();
    }

    public function allActiveUsers(): array
    {
        return $this->pdo->query(
            "SELECT user_id, full_name, color FROM users WHERE is_active = 1 ORDER BY full_name"
        )->fetchAll();
    }

    private function notFound(): void
    {
        http_response_code(404);
        require APP_ROOT . '/app/views/layouts/header.php';
        echo '<div class="alert alert-danger">Transaction not found.</div>';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }
}
