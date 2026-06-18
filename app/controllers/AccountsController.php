<?php
declare(strict_types=1);

final class AccountsController
{
    private PDO $pdo;

    public function __construct() { $this->pdo = db(); }

    public function index(): void
    {
        require_login();

        $stmt = $this->pdo->query("
            SELECT a.*,
                   u.full_name AS owner_name,
                   u.color     AS owner_color,
                   COALESCE(SUM(CASE WHEN t.type = 'income'  THEN t.amount ELSE 0 END), 0) AS income_sum,
                   COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) AS expense_sum,
                   COALESCE(SUM(CASE WHEN t.type = 'transfer' AND t.account_id    = a.account_id THEN t.amount ELSE 0 END), 0) AS transfer_out,
                   COALESCE(SUM(CASE WHEN t.type = 'transfer' AND t.to_account_id = a.account_id THEN t.amount ELSE 0 END), 0) AS transfer_in,
                   COUNT(DISTINCT CASE WHEN t.type != 'transfer' THEN t.transaction_id END) AS tx_count
              FROM accounts a
         LEFT JOIN users u ON u.user_id = a.owner_user_id
         LEFT JOIN transactions t ON t.account_id = a.account_id OR t.to_account_id = a.account_id
             GROUP BY a.account_id
             ORDER BY a.sort_order, a.account_name
        ");
        $accounts = $stmt->fetchAll();
        foreach ($accounts as &$acc) {
            $acc['balance'] = (float)$acc['starting_balance']
                + (float)$acc['income_sum']
                - (float)$acc['expense_sum']
                - (float)$acc['transfer_out']
                + (float)$acc['transfer_in'];
        }
        unset($acc);

        $allUsers  = $this->allActiveUsers();
        $pageTitle = 'Accounts';
        require APP_ROOT . '/app/views/accounts/index.php';
    }

    public function create(): void
    {
        require_login();
        $account   = ['owner_type' => 'shared', 'account_type' => 'checking', 'starting_balance' => '0'];
        $errors    = [];
        $allUsers  = $this->allActiveUsers();
        $pageTitle = 'Add Account';
        require APP_ROOT . '/app/views/accounts/create.php';
    }

    public function store(): void
    {
        require_login();
        require_csrf();

        $f = $this->extractFields();
        $errors = $this->validate($f);

        if ($errors) {
            $account   = $f;
            $allUsers  = $this->allActiveUsers();
            $pageTitle = 'Add Account';
            require APP_ROOT . '/app/views/accounts/create.php';
            return;
        }

        $this->pdo->prepare("
            INSERT INTO accounts (account_name, account_type, owner_type, owner_user_id, institution, starting_balance, sort_order)
            VALUES (?,?,?,?,?,?,?)
        ")->execute([
            $f['account_name'],
            $f['account_type'],
            $f['owner_type'],
            $f['owner_user_id'] ?: null,
            $f['institution'] !== '' ? $f['institution'] : null,
            (float)$f['starting_balance'],
            (int)($f['sort_order'] ?? 0),
        ]);
        redirect('/index.php?page=accounts&saved=1');
    }

    public function edit(): void
    {
        require_login();
        $id = (int)($_GET['id'] ?? 0);
        $account = $this->findById($id);
        if (!$account) { $this->notFound(); return; }

        $errors   = [];
        $allUsers = $this->allActiveUsers();
        $pageTitle = 'Edit Account';
        require APP_ROOT . '/app/views/accounts/edit.php';
    }

    public function update(): void
    {
        require_login();
        require_csrf();

        $id = (int)($_POST['account_id'] ?? 0);
        $account = $this->findById($id);
        if (!$account) { $this->notFound(); return; }

        $f = $this->extractFields();
        $errors = $this->validate($f);

        if ($errors) {
            $account   = array_merge($account, $f);
            $allUsers  = $this->allActiveUsers();
            $pageTitle = 'Edit Account';
            require APP_ROOT . '/app/views/accounts/edit.php';
            return;
        }

        $this->pdo->prepare("
            UPDATE accounts SET
                account_name     = ?,
                account_type     = ?,
                owner_type       = ?,
                owner_user_id    = ?,
                institution      = ?,
                starting_balance = ?,
                sort_order       = ?,
                is_active        = ?
            WHERE account_id = ?
        ")->execute([
            $f['account_name'],
            $f['account_type'],
            $f['owner_type'],
            $f['owner_user_id'] ?: null,
            $f['institution'] !== '' ? $f['institution'] : null,
            (float)$f['starting_balance'],
            (int)$f['sort_order'],
            isset($_POST['is_active']) ? 1 : 0,
            $id,
        ]);
        redirect('/index.php?page=accounts&saved=1');
    }

    public function delete(): void
    {
        require_login();
        require_admin();
        require_csrf();

        $id = (int)($_POST['account_id'] ?? 0);
        if ($id > 0) {
            $this->pdo->prepare("UPDATE accounts SET is_active = 0 WHERE account_id = ?")->execute([$id]);
        }
        redirect('/index.php?page=accounts');
    }

    private function extractFields(): array
    {
        return [
            'account_name'    => trim((string)($_POST['account_name']    ?? '')),
            'account_type'    => trim((string)($_POST['account_type']    ?? 'checking')),
            'owner_type'      => trim((string)($_POST['owner_type']      ?? 'shared')),
            'owner_user_id'   => (int)($_POST['owner_user_id']  ?? 0),
            'institution'     => trim((string)($_POST['institution']     ?? '')),
            'starting_balance'=> trim((string)($_POST['starting_balance']?? '0')),
            'sort_order'      => trim((string)($_POST['sort_order']      ?? '0')),
        ];
    }

    private function validate(array $f): array
    {
        $errors = [];
        if ($f['account_name'] === '') $errors[] = 'Account name is required.';
        if (!in_array($f['account_type'], ['checking','savings','credit','cash','investment','other'], true)) {
            $errors[] = 'Invalid account type.';
        }
        return $errors;
    }

    private function findById(int $id): array|false
    {
        if (!$id) return false;
        $stmt = $this->pdo->prepare("SELECT * FROM accounts WHERE account_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    private function allActiveUsers(): array
    {
        return $this->pdo->query(
            "SELECT user_id, full_name, color FROM users WHERE is_active = 1 ORDER BY full_name"
        )->fetchAll();
    }

    private function notFound(): void
    {
        http_response_code(404);
        require APP_ROOT . '/app/views/layouts/header.php';
        echo '<div class="alert alert-danger">Account not found.</div>';
        require APP_ROOT . '/app/views/layouts/footer.php';
    }
}
