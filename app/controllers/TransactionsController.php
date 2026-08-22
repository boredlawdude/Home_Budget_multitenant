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
        $startInput = trim((string)($_GET['start_date'] ?? ''));
        $endInput = trim((string)($_GET['end_date'] ?? ''));
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startInput);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $endInput);
        $customRange = $startDate && $endDate
            && $startDate->format('Y-m-d') === $startInput
            && $endDate->format('Y-m-d') === $endInput
            && $startDate <= $endDate;
        if ($customRange) {
            $start = $startInput;
            $end = $endInput;
        }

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
                   c.category_type,
                   COALESCE(c.exclude_from_income, 0) AS exclude_from_income,
                   COALESCE(c.exclude_from_expense, 0) AS exclude_from_expense,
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

        // Keep the summary cards consistent with the Dashboard. Transactions in
        // categories marked for exclusion remain visible in the table, but do not
        // count toward income, expenses, or net.
        $totalIncome = array_sum(array_map(
            fn($t) => $t['type'] === 'income'
                && ($t['category_type'] ?? '') === 'income'
                && (int)($t['exclude_from_income'] ?? 0) === 0
                    ? (float)$t['amount']
                    : 0,
            $transactions
        ));
        $totalExpenses = array_sum(array_map(
            fn($t) => $t['type'] === 'expense'
                && ($t['category_type'] ?? '') === 'expense'
                && (int)($t['exclude_from_expense'] ?? 0) === 0
                    ? (float)$t['amount']
                    : 0,
            $transactions
        ));

        $allAccounts   = $this->allActiveAccounts();
        $allCategories = $this->allActiveCategories();
        $allUsers      = $this->allActiveUsers();

        $pageTitle = 'Transactions';
        require APP_ROOT . '/app/views/transactions/index.php';
    }

    public function duplicates(): void
    {
        require_login();

        $sql = "
            SELECT t.transaction_id,
                   t.transaction_date,
                   t.description,
                   t.amount,
                   t.type,
                   t.account_id,
                   a.account_name,
                   c.category_name,
                   c.color AS category_color,
                   u.full_name AS paid_by_name
              FROM transactions t
              JOIN (
                    SELECT account_id, type, transaction_date, description, amount
                      FROM transactions
                  GROUP BY account_id, type, transaction_date, description, amount
                    HAVING COUNT(*) > 1
              ) d
                ON d.account_id = t.account_id
               AND d.type = t.type
               AND d.transaction_date = t.transaction_date
               AND d.description = t.description
               AND d.amount = t.amount
              JOIN accounts a ON a.account_id = t.account_id
         LEFT JOIN categories c ON c.category_id = t.category_id
         LEFT JOIN users u ON u.user_id = t.paid_by_user_id
          ORDER BY t.transaction_date DESC,
                   t.description ASC,
                   t.amount ASC,
                   t.account_id ASC,
                   t.type ASC,
                   t.transaction_id ASC
        ";

        $rows = $this->pdo->query($sql)->fetchAll();
        $groups = [];
        foreach ($rows as $r) {
            $key = implode('|', [
                (int)$r['account_id'],
                (string)$r['type'],
                (string)$r['transaction_date'],
                (string)$r['description'],
                (string)$r['amount'],
            ]);

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'account_name'      => (string)$r['account_name'],
                    'transaction_date'  => (string)$r['transaction_date'],
                    'description'       => (string)$r['description'],
                    'amount'            => (float)$r['amount'],
                    'type'              => (string)$r['type'],
                    'rows'              => [],
                    'keep_transaction_id' => (int)$r['transaction_id'],
                ];
            }

            $groups[$key]['rows'][] = $r;
        }

        $groups = array_values($groups);
        $totalDuplicateRows = array_sum(array_map(fn($g) => max(0, count($g['rows']) - 1), $groups));

        $pageTitle = 'Duplicate Transactions';
        require APP_ROOT . '/app/views/transactions/duplicates.php';
    }

    public function duplicatesDelete(): void
    {
        require_login();
        require_csrf();

        $ids = array_values(array_unique(array_filter(array_map(
            fn($v) => (int)$v,
            (array)($_POST['transaction_ids'] ?? [])
        ), fn($v) => $v > 0)));

        if (!$ids) {
            redirect('/index.php?page=transactions_duplicates&error=No+transactions+selected');
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("DELETE FROM transactions WHERE transaction_id IN ($placeholders)");
        $stmt->execute($ids);
        $deleted = $stmt->rowCount();

        redirect('/index.php?page=transactions_duplicates&deleted=' . $deleted);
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

    public function importForm(): void
    {
        require_login();
        $allAccounts   = $this->allActiveAccounts();
        $allUsers      = $this->allActiveUsers();
        $bankPresets   = $this->importMappingPresets();
        $selectedPresetKey = trim((string)($_GET['preset'] ?? ''));
        $pageTitle     = 'Import Transactions';
        require APP_ROOT . '/app/views/transactions/import.php';
    }

    public function importPreview(): void
    {
        require_login();
        require_csrf();

        if ((string)($_POST['mapping_step'] ?? '') === '1') {
            $this->importPreviewFromMappedColumns();
            return;
        }

        $accountId   = (int)($_POST['account_id'] ?? 0);
        $paidById    = (int)($_POST['paid_by_user_id'] ?? 0);
        $dateSource  = trim((string)($_POST['date_source'] ?? 'transaction'));
        $skipPayment = isset($_POST['skip_payment']) ? 1 : 0;
        $presetKey   = trim((string)($_POST['bank_preset_key'] ?? ''));
        $bankName    = trim((string)($_POST['bank_name'] ?? ''));

        if ($accountId <= 0) {
            redirect('/index.php?page=transactions_import&error=Select+an+account');
        }
        if (!in_array($dateSource, ['transaction', 'post'], true)) {
            $dateSource = 'transaction';
        }
        if (!isset($_FILES['import_file']) || !is_array($_FILES['import_file'])) {
            redirect('/index.php?page=transactions_import&error=Please+upload+an+Excel+or+CSV+file');
        }

        $upload = $_FILES['import_file'];
        if ((int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            redirect('/index.php?page=transactions_import&error=Upload+failed');
        }

        $name = (string)($upload['name'] ?? '');
        $tmp  = (string)($upload['tmp_name'] ?? '');
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            redirect('/index.php?page=transactions_import&error=Only+.xlsx+or+.csv+files+are+supported');
        }

        try {
            $rows = $this->parseImportRows($tmp, $ext);
        } catch (Throwable $e) {
            redirect('/index.php?page=transactions_import&error=' . urlencode('Could not read file: ' . $e->getMessage()));
        }

        if (!$rows) {
            redirect('/index.php?page=transactions_import&error=No+rows+found+in+file');
        }

        $headers = $this->extractImportHeaders($rows);
        if (!$headers) {
            redirect('/index.php?page=transactions_import&error=Could+not+detect+column+headers');
        }

        $bankPresets = $this->importMappingPresets();
        $presetMapping = [];
        if ($presetKey !== '' && isset($bankPresets[$presetKey])) {
            $presetMapping = is_array($bankPresets[$presetKey]['mapping'] ?? null)
                ? $bankPresets[$presetKey]['mapping']
                : [];
            if ($bankName === '') {
                $bankName = (string)($bankPresets[$presetKey]['bank_name'] ?? '');
            }
        }

        $tmpPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'hh_budget_import_' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $tmpPath)) {
            redirect('/index.php?page=transactions_import&error=Unable+to+store+uploaded+file+for+mapping');
        }

        $_SESSION['transactions_import_upload'] = [
            'created_at'      => time(),
            'account_id'      => $accountId,
            'paid_by_user_id' => $paidById,
            'date_source'     => $dateSource,
            'skip_payment'    => $skipPayment,
            'original_file'   => $name,
            'temp_path'       => $tmpPath,
            'ext'             => $ext,
            'headers'         => $headers,
            'sample_rows'     => array_slice($rows, 0, 8),
            'bank_preset_key' => $presetKey,
            'bank_name'       => $bankName,
        ];

        $allAccounts = $this->allActiveAccounts();
        $allUsers    = $this->allActiveUsers();
        $accountName = '';
        foreach ($allAccounts as $a) {
            if ((int)$a['account_id'] === $accountId) {
                $accountName = (string)$a['account_name'];
                break;
            }
        }
        $personName = '';
        foreach ($allUsers as $u) {
            if ((int)$u['user_id'] === $paidById) {
                $personName = (string)$u['full_name'];
                break;
            }
        }

        $uploadMeta = $_SESSION['transactions_import_upload'];
        $mapping = array_merge($this->defaultImportMapping($headers), $presetMapping);
        $saveBankPreset = false;
        $bankPresets = $this->importMappingPresets();
        $mappingErrors = [];
        $pageTitle = 'Map Import Fields';
        require APP_ROOT . '/app/views/transactions/import_map.php';
    }

    private function importPreviewFromMappedColumns(): void
    {
        $uploadMeta = $_SESSION['transactions_import_upload'] ?? null;
        if (!is_array($uploadMeta) || empty($uploadMeta['temp_path']) || !is_file((string)$uploadMeta['temp_path'])) {
            redirect('/index.php?page=transactions_import&error=Import+session+expired.+Please+upload+your+file+again');
        }

        $headers = is_array($uploadMeta['headers'] ?? null) ? $uploadMeta['headers'] : [];
        $mapping = $this->normalizeImportMapping($_POST);
        $bankName = trim((string)($_POST['bank_name'] ?? (string)($uploadMeta['bank_name'] ?? '')));
        $saveBankPreset = isset($_POST['save_bank_preset']) && $bankName !== '';
        $bankPresets = $this->importMappingPresets();
        $mappingErrors = $this->validateImportMapping($mapping, $headers, (string)($uploadMeta['date_source'] ?? 'transaction'));

        if ($mappingErrors) {
            $allAccounts = $this->allActiveAccounts();
            $allUsers    = $this->allActiveUsers();
            $accountName = '';
            foreach ($allAccounts as $a) {
                if ((int)$a['account_id'] === (int)($uploadMeta['account_id'] ?? 0)) {
                    $accountName = (string)$a['account_name'];
                    break;
                }
            }
            $personName = '';
            foreach ($allUsers as $u) {
                if ((int)$u['user_id'] === (int)($uploadMeta['paid_by_user_id'] ?? 0)) {
                    $personName = (string)$u['full_name'];
                    break;
                }
            }

            $pageTitle = 'Map Import Fields';
            require APP_ROOT . '/app/views/transactions/import_map.php';
            return;
        }

        try {
            $rows = $this->parseImportRows((string)$uploadMeta['temp_path'], (string)$uploadMeta['ext']);
        } catch (Throwable $e) {
            redirect('/index.php?page=transactions_import&error=' . urlencode('Could not read file: ' . $e->getMessage()));
        }

        if (!$rows) {
            redirect('/index.php?page=transactions_import&error=No+rows+found+in+file');
        }

        $categoryMap = $this->categoryLookupMap();
        $learningMaps = $this->importLearningMaps();
        $prepared = $this->prepareImportRows(
            $rows,
            (string)($uploadMeta['date_source'] ?? 'transaction'),
            (bool)($uploadMeta['skip_payment'] ?? 1),
            $categoryMap,
            $learningMaps,
            $mapping
        );

        $_SESSION['transactions_import_preview'] = [
            'created_at'    => time(),
            'account_id'    => (int)($uploadMeta['account_id'] ?? 0),
            'paid_by_user_id' => (int)($uploadMeta['paid_by_user_id'] ?? 0),
            'date_source'   => (string)($uploadMeta['date_source'] ?? 'transaction'),
            'skip_payment'  => (int)($uploadMeta['skip_payment'] ?? 1),
            'original_file' => (string)($uploadMeta['original_file'] ?? ''),
            'rows_to_import' => $prepared['rows_to_import'],
            'stats'         => $prepared['stats'],
            'preview_rows'  => $prepared['preview_rows'],
            'mapping'       => $mapping,
            'bank_name'     => $bankName,
        ];

        if ($saveBankPreset) {
            $bankPresets = $this->saveImportMappingPreset($bankName, $mapping, (string)($uploadMeta['bank_preset_key'] ?? ''));
        }

        @unlink((string)$uploadMeta['temp_path']);
        unset($_SESSION['transactions_import_upload']);

        $allAccounts = $this->allActiveAccounts();
        $allUsers    = $this->allActiveUsers();
        $accountName = '';
        foreach ($allAccounts as $a) {
            if ((int)$a['account_id'] === (int)($_SESSION['transactions_import_preview']['account_id'] ?? 0)) {
                $accountName = (string)$a['account_name'];
                break;
            }
        }
        $personName = '';
        foreach ($allUsers as $u) {
            if ((int)$u['user_id'] === (int)($_SESSION['transactions_import_preview']['paid_by_user_id'] ?? 0)) {
                $personName = (string)$u['full_name'];
                break;
            }
        }

        $preview = $_SESSION['transactions_import_preview'];
        $allCategories = $this->allActiveCategories();
        $pageTitle = 'Preview Import';
        require APP_ROOT . '/app/views/transactions/import_preview.php';
    }

    public function importCommit(): void
    {
        require_login();
        require_csrf();

        $preview = $_SESSION['transactions_import_preview'] ?? null;
        if (!is_array($preview) || empty($preview['rows_to_import'])) {
            redirect('/index.php?page=transactions_import&error=No+preview+data+found.+Please+upload+again');
        }

        $accountId = (int)($preview['account_id'] ?? 0);
        $paidById  = (int)($preview['paid_by_user_id'] ?? 0);
        $rowsToImport = is_array($preview['rows_to_import']) ? $preview['rows_to_import'] : [];
        $overrides = (array)($_POST['category_override'] ?? []);
        $selectedImportIds = array_fill_keys(array_map(
            'intval',
            (array)($_POST['import_record'] ?? [])
        ), true);
        $rememberLearning = isset($_POST['remember_category_learning']) ? 1 : 0;

        if ($accountId <= 0 || !$rowsToImport) {
            unset($_SESSION['transactions_import_preview']);
            redirect('/index.php?page=transactions_import&error=Preview+data+was+invalid.+Please+retry');
        }

        $validCategoriesById = [];
        foreach ($this->allActiveCategories() as $c) {
            $validCategoriesById[(int)$c['category_id']] = (string)$c['category_type'];
        }

        $learning = $this->importLearningMaps();

        $insert = $this->pdo->prepare("\n            INSERT INTO transactions\n              (transaction_date, description, amount, type, account_id, category_id, paid_by_user_id, notes, is_recurring, created_by)\n            VALUES (?,?,?,?,?,?,?,?,?,?)\n        ");

        $imported = 0;
        $this->pdo->beginTransaction();
        try {
            foreach ($rowsToImport as $r) {
                $importId = (int)($r['import_id'] ?? 0);
                if ($importId <= 0 || !isset($selectedImportIds[$importId])) {
                    continue;
                }
                $categoryId = (int)($r['category_id'] ?? 0);

                if ($importId > 0 && isset($overrides[$importId])) {
                    $overrideId = (int)$overrides[$importId];
                    if ($overrideId > 0 && isset($validCategoriesById[$overrideId]) && $validCategoriesById[$overrideId] === (string)$r['type']) {
                        $categoryId = $overrideId;
                    }
                    if ($overrideId <= 0) {
                        $categoryId = 0;
                    }
                }

                $insert->execute([
                    $r['transaction_date'],
                    $r['description'],
                    $r['amount'],
                    $r['type'],
                    $accountId,
                    $categoryId ?: null,
                    $paidById > 0 ? $paidById : null,
                    $r['notes'] !== '' ? $r['notes'] : null,
                    0,
                    current_user_id() ?: null,
                ]);

                if ($rememberLearning && $categoryId > 0) {
                    $type = (string)($r['type'] ?? 'expense');
                    $importCategoryKey = $this->normalizeKey((string)($r['import_category'] ?? ''));
                    if ($importCategoryKey !== '') {
                        $learning['import_category'][$type . '|' . $importCategoryKey] = $categoryId;
                    }

                    $merchantKey = $this->merchantRuleKey((string)($r['description'] ?? ''));
                    if ($merchantKey !== '') {
                        $learning['merchant'][$type . '|' . $merchantKey] = $categoryId;
                    }
                }

                $imported++;
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            redirect('/index.php?page=transactions_import&error=' . urlencode('Import failed: ' . $e->getMessage()));
        }

        if ($rememberLearning) {
            $this->saveImportLearningMaps($learning);
        }

        $skipped = max(0, (int)($preview['stats']['total'] ?? 0) - $imported);
        unset($_SESSION['transactions_import_preview']);
        redirect('/index.php?page=transactions&imported=' . $imported . '&skipped=' . $skipped);
    }

    public function importStore(): void
    {
        require_login();
        require_csrf();

        $accountId   = (int)($_POST['account_id'] ?? 0);
        $paidById    = (int)($_POST['paid_by_user_id'] ?? 0);
        $dateSource  = trim((string)($_POST['date_source'] ?? 'transaction'));
        $skipPayment = isset($_POST['skip_payment']) ? 1 : 0;

        if ($accountId <= 0) {
            redirect('/index.php?page=transactions_import&error=Select+an+account');
        }
        if (!in_array($dateSource, ['transaction', 'post'], true)) {
            $dateSource = 'transaction';
        }
        if (!isset($_FILES['import_file']) || !is_array($_FILES['import_file'])) {
            redirect('/index.php?page=transactions_import&error=Please+upload+an+Excel+or+CSV+file');
        }

        $upload = $_FILES['import_file'];
        if ((int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            redirect('/index.php?page=transactions_import&error=Upload+failed');
        }

        $name = (string)($upload['name'] ?? '');
        $tmp  = (string)($upload['tmp_name'] ?? '');
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            redirect('/index.php?page=transactions_import&error=Only+.xlsx+or+.csv+files+are+supported');
        }

        try {
            $rows = $this->parseImportRows($tmp, $ext);
        } catch (Throwable $e) {
            redirect('/index.php?page=transactions_import&error=' . urlencode('Could not read file: ' . $e->getMessage()));
        }

        if (!$rows) {
            redirect('/index.php?page=transactions_import&error=No+rows+found+in+file');
        }

        $byNorm = $this->categoryLookupMap();
        $learningMaps = $this->importLearningMaps();

        $insert = $this->pdo->prepare("\n            INSERT INTO transactions\n              (transaction_date, description, amount, type, account_id, category_id, paid_by_user_id, notes, is_recurring, created_by)\n            VALUES (?,?,?,?,?,?,?,?,?,?)\n        ");

        $imported = 0;
        $skipped  = 0;

        $this->pdo->beginTransaction();
        try {
            $prepared = $this->prepareImportRows(
                $rows,
                $dateSource,
                (bool)$skipPayment,
                $byNorm,
                $learningMaps,
                $this->defaultImportMapping($this->extractImportHeaders($rows))
            );
            $importedRows = $prepared['rows_to_import'];
            $skipped = (int)($prepared['stats']['skipped'] ?? 0);

            foreach ($importedRows as $r) {
                if (empty($r['default_import'])) {
                    continue;
                }
                $insert->execute([
                    $r['transaction_date'],
                    $r['description'],
                    $r['amount'],
                    $r['type'],
                    $accountId,
                    $r['category_id'] ?: null,
                    $paidById > 0 ? $paidById : null,
                    $r['notes'] !== '' ? $r['notes'] : null,
                    0,
                    current_user_id() ?: null,
                ]);
                $imported++;
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            redirect('/index.php?page=transactions_import&error=' . urlencode('Import failed: ' . $e->getMessage()));
        }

        redirect('/index.php?page=transactions&imported=' . $imported . '&skipped=' . $skipped);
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

    public function updateCategoryInline(): void
    {
        require_login();
        require_csrf();

        header('Content-Type: application/json');

        $id = (int)($_POST['transaction_id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);

        if ($id <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid transaction id']);
            return;
        }

        $transaction = $this->findById($id);
        if (!$transaction) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Transaction not found']);
            return;
        }

        $type = (string)($transaction['type'] ?? 'expense');

        if ($type === 'transfer') {
            $categoryId = 0;
        }

        if ($categoryId > 0) {
            $catStmt = $this->pdo->prepare("SELECT category_id, category_type FROM categories WHERE category_id = ? AND is_active = 1 LIMIT 1");
            $catStmt->execute([$categoryId]);
            $cat = $catStmt->fetch();

            if (!$cat) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Category not found']);
                return;
            }

            if (in_array($type, ['income', 'expense'], true) && (string)$cat['category_type'] !== $type) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => 'Category type does not match transaction type']);
                return;
            }
        }

        $this->pdo->prepare("UPDATE transactions SET category_id = ? WHERE transaction_id = ?")
            ->execute([$categoryId > 0 ? $categoryId : null, $id]);

        echo json_encode(['ok' => true]);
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

    private function parseImportRows(string $filePath, string $ext): array
    {
        if ($ext === 'csv') {
            return $this->parseCsvRows($filePath);
        }
        return $this->parseXlsxRows($filePath);
    }

    private function parseCsvRows(string $filePath): array
    {
        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Unable to open CSV file');
        }

        $headers = null;
        $rows = [];
        while (($line = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            if ($headers === null) {
                $headers = array_map(fn($v) => $this->normalizeHeader((string)$v), $line);
                continue;
            }
            if (!$line) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $h) {
                $assoc[$h] = trim((string)($line[$i] ?? ''));
            }
            $rows[] = $assoc;
        }
        fclose($fh);
        return $rows;
    }

    private function parseXlsxRows(string $filePath): array
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('ZipArchive extension is required for .xlsx import');
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open .xlsx file');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx !== false && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $parts = [];
                        foreach ($si->r as $run) {
                            $parts[] = (string)$run->t;
                        }
                        $sharedStrings[] = implode('', $parts);
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            $zip->close();
            throw new RuntimeException('sheet1.xml not found in workbook');
        }
        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || !isset($sheet->sheetData->row)) {
            $zip->close();
            throw new RuntimeException('Invalid worksheet format');
        }

        $headers = null;
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string)($c['r'] ?? '');
                $col = preg_replace('/\d+/', '', $ref);
                $idx = $this->columnIndex($col);
                $type = (string)($c['t'] ?? '');
                $raw = isset($c->v) ? (string)$c->v : '';
                $value = $raw;
                if ($type === 's') {
                    $sIdx = (int)$raw;
                    $value = $sharedStrings[$sIdx] ?? '';
                }
                $cells[$idx] = trim((string)$value);
            }

            if (!$cells) {
                continue;
            }
            ksort($cells);
            $maxIdx = max(array_keys($cells));
            $values = array_fill(0, $maxIdx + 1, '');
            foreach ($cells as $idx => $val) {
                $values[$idx] = $val;
            }

            if ($headers === null) {
                $candidate = array_map(fn($v) => $this->normalizeHeader((string)$v), $values);

                // Some bank exports include a blank styled row before the real headers.
                $nonEmpty = array_values(array_filter($candidate, fn($h) => $h !== ''));
                if (count($nonEmpty) < 2) {
                    continue;
                }

                $headers = $candidate;
                continue;
            }

            $assoc = [];
            foreach ($headers as $i => $h) {
                $assoc[$h] = trim((string)($values[$i] ?? ''));
            }
            $rows[] = $assoc;
        }

        $zip->close();
        return $rows;
    }

    private function columnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $num - 1);
    }

    private function normalizeHeader(string $header): string
    {
        return trim(strtolower($header));
    }

    private function normalizeKey(string $value): string
    {
        $v = strtolower(trim($value));
        $v = preg_replace('/[^a-z0-9]+/', ' ', $v) ?? $v;
        return trim($v);
    }

    private function resolveCategory(string $importName, array $byNorm): ?array
    {
        $key = $this->normalizeKey($importName);
        if ($key === '') {
            return null;
        }
        if (isset($byNorm[$key])) {
            return $byNorm[$key];
        }

        $aliases = [
            'dining drinks'   => 'dining out',
            'bills utilities' => 'utilities',
            'home'            => 'home maintenance',
            'medical'         => 'medical dental',
            'business'        => 'other',
            'payment'         => 'other income',
        ];

        if (isset($aliases[$key]) && isset($byNorm[$aliases[$key]])) {
            return $byNorm[$aliases[$key]];
        }
        return null;
    }

    private function categoryLookupMap(): array
    {
        $categories = $this->allActiveCategories();
        $byNorm = [];
        foreach ($categories as $c) {
            $byNorm[$this->normalizeKey((string)$c['category_name'])] = $c;
        }
        return $byNorm;
    }

    private function prepareImportRows(
        array $rows,
        string $dateSource,
        bool $skipPayment,
        array $categoryMap,
        array $learningMaps = [],
        array $mapping = []
    ): array
    {
        $mapping = array_merge($this->defaultImportMapping($this->extractImportHeaders($rows)), $mapping);

        $previewRows = [];
        $rowsToImport = [];
        $skipped = 0;
        $importId = 0;

        $categoriesById = [];
        foreach ($categoryMap as $cat) {
            $catId = (int)($cat['category_id'] ?? 0);
            if ($catId > 0) {
                $categoriesById[$catId] = $cat;
            }
        }

        foreach ($rows as $r) {
            $importId++;
            $transactionDate = $this->coerceDate($this->mappedRowValue($r, (string)($mapping['transaction_date'] ?? '')));
            $postDate        = $this->coerceDate($this->mappedRowValue($r, (string)($mapping['post_date'] ?? '')));
            $date            = $dateSource === 'post'
                ? ($postDate ?? $transactionDate)
                : ($transactionDate ?? $postDate);
            $description     = $this->mappedRowValue($r, (string)($mapping['description'] ?? ''));
            $statementType   = $this->mappedRowValue($r, (string)($mapping['type'] ?? ''));
            $catName         = $this->mappedRowValue($r, (string)($mapping['category'] ?? ''));

            $skipReason = '';
            if ($date === null) {
                $skipReason = 'Missing/invalid date';
            } elseif ($description === '') {
                $skipReason = 'Missing description';
            }

            $stNorm = $this->normalizeKey($statementType);
            if ($skipReason === '' && $skipPayment && ($stNorm === 'payment' || str_contains($stNorm, 'payment'))) {
                $skipReason = 'Skipped Payment row';
            }

            $appType = 'expense';
            $amount = 0.0;

            if ((string)($mapping['amount_mode'] ?? 'single') === 'debit_credit') {
                $debit = $this->parseAmountValue($this->mappedRowValue($r, (string)($mapping['amount_debit'] ?? '')));
                $credit = $this->parseAmountValue($this->mappedRowValue($r, (string)($mapping['amount_credit'] ?? '')));

                $debitAmount = $debit !== null ? abs($debit) : 0.0;
                $creditAmount = $credit !== null ? abs($credit) : 0.0;

                if ($skipReason === '' && $debitAmount > 0 && $creditAmount > 0) {
                    $skipReason = 'Both debit and credit have values';
                } elseif ($debitAmount > 0) {
                    $amount = $debitAmount;
                    $appType = 'expense';
                } elseif ($creditAmount > 0) {
                    $amount = $creditAmount;
                    $appType = 'income';
                } elseif ($skipReason === '') {
                    $skipReason = 'Missing/invalid amount';
                }
            } else {
                $signedAmount = $this->parseAmountValue($this->mappedRowValue($r, (string)($mapping['amount_single'] ?? '')));
                if ($skipReason === '' && $signedAmount === null) {
                    $skipReason = 'Missing/invalid amount';
                }

                if ($signedAmount !== null) {
                    if ($signedAmount < 0 || str_contains($stNorm, 'return') || str_contains($stNorm, 'credit')) {
                        $appType = 'income';
                    }
                    $amount = abs($signedAmount);
                }
            }

            if ($skipReason === '' && $amount <= 0) {
                $skipReason = 'Zero amount';
            }

            if ((int)($mapping['reverse_type'] ?? 0) === 1) {
                $appType = $appType === 'income' ? 'expense' : 'income';
            }

            $categoryId = 0;
            $mappedCategoryName = '';

            $learnedCategoryId = 0;
            $importCategoryKey = $this->normalizeKey($catName);
            $merchantKey = $this->merchantRuleKey($description);

            if ($merchantKey !== '' && isset($learningMaps['merchant'][$appType . '|' . $merchantKey])) {
                $candidate = (int)$learningMaps['merchant'][$appType . '|' . $merchantKey];
                if (isset($categoriesById[$candidate]) && (string)($categoriesById[$candidate]['category_type'] ?? '') === $appType) {
                    $learnedCategoryId = $candidate;
                }
            }

            if ($learnedCategoryId <= 0 && $importCategoryKey !== '' && isset($learningMaps['import_category'][$appType . '|' . $importCategoryKey])) {
                $candidate = (int)$learningMaps['import_category'][$appType . '|' . $importCategoryKey];
                if (isset($categoriesById[$candidate]) && (string)($categoriesById[$candidate]['category_type'] ?? '') === $appType) {
                    $learnedCategoryId = $candidate;
                }
            }

            if ($learnedCategoryId > 0) {
                $categoryId = $learnedCategoryId;
                $mappedCategoryName = (string)($categoriesById[$learnedCategoryId]['category_name'] ?? '');
            }

            $cat = $this->resolveCategory($catName, $categoryMap);
            if ($categoryId <= 0 && $cat && ($cat['category_type'] ?? '') === $appType) {
                $categoryId = (int)$cat['category_id'];
                $mappedCategoryName = (string)($cat['category_name'] ?? '');
            }

            $noteParts = [];
            if ($catName !== '') {
                $noteParts[] = 'Imported category: ' . $catName;
            }
            if ($statementType !== '') {
                $noteParts[] = 'Imported type: ' . $statementType;
            }
            $notes = implode(' | ', $noteParts);

            $isAutomaticSkip = $skipReason === 'Skipped Payment row';
            $canImport = $skipReason === '' || $isAutomaticSkip;
            $previewRow = [
                'import_id'        => $importId,
                'transaction_date' => $date,
                'description'      => $description,
                'amount'           => $amount,
                'type'             => $appType,
                'mapped_category_id' => $categoryId,
                'import_category'  => $catName,
                'mapped_category'  => $mappedCategoryName,
                'skip_reason'      => $skipReason,
                'can_import'       => $canImport,
                'default_import'   => $skipReason === '',
            ];
            $previewRows[] = $previewRow;

            if (!$canImport) {
                $skipped++;
                continue;
            }

            $rowsToImport[] = [
                'import_id'        => $importId,
                'transaction_date' => $date,
                'description'      => $description,
                'amount'           => $amount,
                'type'             => $appType,
                'category_id'      => $categoryId,
                'import_category'  => $catName,
                'notes'            => $notes,
                'default_import'   => $skipReason === '',
            ];

            if ($isAutomaticSkip) {
                $skipped++;
            }
        }

        return [
            'rows_to_import' => $rowsToImport,
            'preview_rows'   => $previewRows,
            'stats'          => [
                'total'    => count($rows),
                'imported' => count(array_filter(
                    $rowsToImport,
                    fn(array $row): bool => !empty($row['default_import'])
                )),
                'skipped'  => $skipped,
            ],
        ];
    }

    private function extractImportHeaders(array $rows): array
    {
        $headers = [];
        foreach (array_slice($rows, 0, 50) as $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach (array_keys($row) as $k) {
                $key = $this->normalizeHeader((string)$k);
                if ($key !== '') {
                    $headers[$key] = $key;
                }
            }
        }
        return array_values($headers);
    }

    private function defaultImportMapping(array $headers): array
    {
        $headerSet = array_fill_keys($headers, true);
        $pick = static function (array $candidates, array $set): string {
            foreach ($candidates as $candidate) {
                if (isset($set[$candidate])) {
                    return $candidate;
                }
            }
            return '';
        };

        return [
            'transaction_date' => $pick(['transaction date', 'date', 'trans date'], $headerSet),
            'post_date'        => $pick(['post date', 'posted date', 'posting date'], $headerSet),
            'description'      => $pick(['description', 'memo', 'details'], $headerSet),
            'category'         => $pick(['category', 'type category'], $headerSet),
            'type'             => $pick(['type', 'transaction type'], $headerSet),
            'amount_mode'      => 'single',
            'reverse_type'     => 0,
            'amount_single'    => $pick(['amount', 'transaction amount', 'value'], $headerSet),
            'amount_debit'     => $pick(['debit', 'debits', 'withdrawal'], $headerSet),
            'amount_credit'    => $pick(['credit', 'credits', 'deposit'], $headerSet),
        ];
    }

    private function normalizeImportMapping(array $input): array
    {
        $mapping = [
            'transaction_date' => $this->normalizeHeader((string)($input['map_transaction_date'] ?? '')),
            'post_date'        => $this->normalizeHeader((string)($input['map_post_date'] ?? '')),
            'description'      => $this->normalizeHeader((string)($input['map_description'] ?? '')),
            'category'         => $this->normalizeHeader((string)($input['map_category'] ?? '')),
            'type'             => $this->normalizeHeader((string)($input['map_type'] ?? '')),
            'amount_mode'      => (string)($input['map_amount_mode'] ?? 'single') === 'debit_credit' ? 'debit_credit' : 'single',
            'reverse_type'     => isset($input['map_reverse_type']) ? 1 : 0,
            'amount_single'    => $this->normalizeHeader((string)($input['map_amount_single'] ?? '')),
            'amount_debit'     => $this->normalizeHeader((string)($input['map_amount_debit'] ?? '')),
            'amount_credit'    => $this->normalizeHeader((string)($input['map_amount_credit'] ?? '')),
        ];

        return $mapping;
    }

    private function validateImportMapping(array $mapping, array $headers, string $dateSource): array
    {
        $errors = [];
        $headerSet = array_fill_keys($headers, true);

        $mustExist = ['transaction_date', 'post_date', 'description', 'category', 'type', 'amount_single', 'amount_debit', 'amount_credit'];
        foreach ($mustExist as $k) {
            $value = (string)($mapping[$k] ?? '');
            if ($value !== '' && !isset($headerSet[$value])) {
                $errors[] = 'One or more mapped columns are not in the uploaded file.';
                break;
            }
        }

        if ((string)($mapping['description'] ?? '') === '') {
            $errors[] = 'Map a description column.';
        }

        $mappedDate = $dateSource === 'post'
            ? (string)($mapping['post_date'] ?? '')
            : (string)($mapping['transaction_date'] ?? '');
        if ($mappedDate === '' && (string)($mapping['transaction_date'] ?? '') === '' && (string)($mapping['post_date'] ?? '') === '') {
            $errors[] = 'Map at least one date column.';
        }

        if ((string)($mapping['amount_mode'] ?? 'single') === 'debit_credit') {
            $debit = (string)($mapping['amount_debit'] ?? '');
            $credit = (string)($mapping['amount_credit'] ?? '');
            if ($debit === '' && $credit === '') {
                $errors[] = 'Map a debit and/or credit column.';
            }
        } elseif ((string)($mapping['amount_single'] ?? '') === '') {
            $errors[] = 'Map an amount column.';
        }

        return $errors;
    }

    private function mappedRowValue(array $row, string $column): string
    {
        if ($column === '') {
            return '';
        }
        return trim((string)($row[$column] ?? ''));
    }

    private function parseAmountValue(string $raw): ?float
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\((.*)\)$/', $value, $matches)) {
            $value = '-' . $matches[1];
        }

        $value = str_replace([',', '$', ' '], '', $value);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }

        return (float)$value;
    }

    private function coerceDate(string $value): ?string
    {
        $v = trim($value);
        if ($v === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }

        if (is_numeric($v)) {
            $serial = (int)$v;
            if ($serial > 0) {
                $base = new DateTimeImmutable('1899-12-30');
                return $base->modify('+' . $serial . ' days')->format('Y-m-d');
            }
        }

        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function merchantRuleKey(string $description): string
    {
        $key = $this->normalizeKey($description);
        if ($key === '') {
            return '';
        }

        // Remove trailing store/location numbers to improve merchant matching.
        $key = preg_replace('/\s+\d+[a-z0-9\-\#]*$/', '', $key) ?? $key;
        return trim($key);
    }

    private function importLearningMaps(): array
    {
        $out = ['import_category' => [], 'merchant' => []];

        $catJson = (string)(get_system_setting('import_learning_category_map', '{}') ?? '{}');
        $merJson = (string)(get_system_setting('import_learning_merchant_map', '{}') ?? '{}');

        $catMap = json_decode($catJson, true);
        $merMap = json_decode($merJson, true);

        if (is_array($catMap)) {
            foreach ($catMap as $k => $v) {
                $out['import_category'][(string)$k] = (int)$v;
            }
        }
        if (is_array($merMap)) {
            foreach ($merMap as $k => $v) {
                $out['merchant'][(string)$k] = (int)$v;
            }
        }

        return $out;
    }

    private function importMappingPresets(): array
    {
        $json = (string)(get_system_setting('import_mapping_presets', '{}') ?? '{}');
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $key => $preset) {
            if (!is_array($preset)) {
                continue;
            }
            $k = trim((string)$key);
            if ($k === '') {
                continue;
            }
            $out[$k] = [
                'bank_name' => trim((string)($preset['bank_name'] ?? '')),
                'mapping'   => is_array($preset['mapping'] ?? null) ? $preset['mapping'] : [],
            ];
        }

        uasort($out, static fn(array $a, array $b) => strcasecmp((string)$a['bank_name'], (string)$b['bank_name']));
        return $out;
    }

    private function saveImportMappingPreset(string $bankName, array $mapping, string $existingKey = ''): array
    {
        $presets = $this->importMappingPresets();
        $name = trim($bankName);
        if ($name === '') {
            return $presets;
        }

        $key = $this->presetKey($name);
        if ($existingKey !== '' && isset($presets[$existingKey])) {
            $key = $existingKey;
        }

        $presets[$key] = [
            'bank_name' => $name,
            'mapping'   => [
                'transaction_date' => (string)($mapping['transaction_date'] ?? ''),
                'post_date'        => (string)($mapping['post_date'] ?? ''),
                'description'      => (string)($mapping['description'] ?? ''),
                'category'         => (string)($mapping['category'] ?? ''),
                'type'             => (string)($mapping['type'] ?? ''),
                'amount_mode'      => (string)($mapping['amount_mode'] ?? 'single'),
                'reverse_type'     => (int)($mapping['reverse_type'] ?? 0),
                'amount_single'    => (string)($mapping['amount_single'] ?? ''),
                'amount_debit'     => (string)($mapping['amount_debit'] ?? ''),
                'amount_credit'    => (string)($mapping['amount_credit'] ?? ''),
            ],
        ];

        set_system_setting('import_mapping_presets', json_encode($presets, JSON_UNESCAPED_SLASHES) ?: '{}');
        return $presets;
    }

    private function presetKey(string $bankName): string
    {
        $key = strtolower(trim($bankName));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? $key;
        $key = trim($key, '_');
        return $key !== '' ? $key : 'bank_preset';
    }

    private function saveImportLearningMaps(array $maps): void
    {
        $cat = is_array($maps['import_category'] ?? null) ? $maps['import_category'] : [];
        $mer = is_array($maps['merchant'] ?? null) ? $maps['merchant'] : [];

        set_system_setting('import_learning_category_map', json_encode($cat, JSON_UNESCAPED_SLASHES) ?: '{}');
        set_system_setting('import_learning_merchant_map', json_encode($mer, JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
