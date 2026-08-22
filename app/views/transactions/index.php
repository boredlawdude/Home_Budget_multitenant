<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>
<?php
  $categoriesByType = ['income' => [], 'expense' => []];
  foreach ($allCategories as $cat) {
    $t = (string)($cat['category_type'] ?? '');
    if (isset($categoriesByType[$t])) {
      $categoriesByType[$t][] = $cat;
    }
  }
  foreach ($categoriesByType as $t => $list) {
    usort($list, fn($a, $b) => strcasecmp((string)$a['category_name'], (string)$b['category_name']));
    $categoriesByType[$t] = $list;
  }
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Transactions</h1>
  <div class="d-flex gap-2">
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_import" class="btn btn-outline-primary btn-sm">
      <i class="bi bi-upload"></i> Import
    </a>
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_duplicates" class="btn btn-outline-warning btn-sm">
      <i class="bi bi-copy"></i> Duplicates
    </a>
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_create" class="btn btn-success btn-sm">
      <i class="bi bi-plus-circle"></i> Add Transaction
    </a>
  </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_GET['imported'])): ?>
  <div class="alert alert-success alert-dismissible">
    Import complete. Imported <?= (int)($_GET['imported'] ?? 0) ?> row(s), skipped <?= (int)($_GET['skipped'] ?? 0) ?>.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success alert-dismissible">
    Deleted <?= (int)($_GET['deleted'] ?? 0) ?> duplicate transaction(s).
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<!-- ── Filters ──────────────────────────────────────────────────────── -->
<form method="get" action="<?= BASE_PATH ?>/index.php" class="card shadow-sm mb-3">
  <div class="card-body py-2">
    <input type="hidden" name="page" value="transactions">
    <div class="row g-2 align-items-end">
    <?php if (!empty($customRange)): ?>
      <input type="hidden" name="start_date" value="<?= h($start) ?>">
      <input type="hidden" name="end_date" value="<?= h($end) ?>">
      <div class="col-sm-4">
        <label class="form-label small mb-1">Date range</label>
        <div class="form-control form-control-sm d-flex justify-content-between align-items-center">
          <span><?= h(date('M j, Y', strtotime($start))) ?> – <?= h(date('M j, Y', strtotime($end))) ?></span>
          <a href="<?= BASE_PATH ?>/index.php?page=transactions" class="small text-decoration-none">Clear</a>
        </div>
      </div>
    <?php else: ?>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Year</label>
        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 5; $y--): ?>
            <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Month</label>
        <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= month_name($m) ?></option>
          <?php endfor; ?>
        </select>
      </div>
    <?php endif; ?>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Type</label>
        <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Types</option>
          <option value="income"   <?= ($type ?? '') === 'income'   ? 'selected' : '' ?>>Income</option>
          <option value="expense"  <?= ($type ?? '') === 'expense'  ? 'selected' : '' ?>>Expense</option>
          <option value="transfer" <?= ($type ?? '') === 'transfer' ? 'selected' : '' ?>>Transfer</option>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Account</label>
        <select name="account" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Accounts</option>
          <?php foreach ($allAccounts as $ac): ?>
            <option value="<?= (int)$ac['account_id'] ?>" <?= $acctId === (int)$ac['account_id'] ? 'selected' : '' ?>>
              <?= h($ac['account_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Category</label>
        <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All Categories</option>
          <?php foreach ($allCategories as $cat): ?>
            <option value="<?= (int)$cat['category_id'] ?>" <?= $catId === (int)$cat['category_id'] ? 'selected' : '' ?>>
              <?= h($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label small mb-1">Person</label>
        <select name="person" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">All People</option>
          <?php foreach ($allUsers as $u): ?>
            <option value="<?= (int)$u['user_id'] ?>" <?= $userId === (int)$u['user_id'] ? 'selected' : '' ?>>
              <?= h($u['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
</form>

<!-- ── Summary bar ────────────────────────────────────────────────── -->
<div class="row g-3 mb-3">
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Income</div>
      <div class="h5 mb-0 text-success"><?= h(money($totalIncome)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Expenses</div>
      <div class="h5 mb-0 text-danger"><?= h(money($totalExpenses)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Net</div>
      <div class="h5 mb-0 <?= ($totalIncome - $totalExpenses) >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= h(money($totalIncome - $totalExpenses)) ?>
      </div>
    </div>
  </div>
</div>

<!-- ── Table ──────────────────────────────────────────────────────── -->
<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Date</th>
          <th>Description</th>
          <th>Account</th>
          <th>Category</th>
          <th>Person</th>
          <th class="text-center">Type</th>
          <th class="text-end">Amount</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$transactions): ?>
          <tr><td colspan="8" class="text-center text-muted py-3">No transactions found for this period.</td></tr>
        <?php endif; ?>
        <?php foreach ($transactions as $t): ?>
        <tr>
          <td class="text-nowrap"><?= h(format_date($t['transaction_date'])) ?></td>
          <td>
            <?= h($t['description']) ?>
            <?php if (!empty($t['is_recurring'])): ?>
              <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1" style="font-size:.65rem">Recurring</span>
            <?php endif; ?>
            <?php if (!empty($t['notes'])): ?>
              <div class="small text-muted"><?= h(mb_strimwidth($t['notes'], 0, 80, '…')) ?></div>
            <?php endif; ?>
          </td>
          <td class="small"><?= h($t['account_name']) ?></td>
          <td>
            <?php if ($t['type'] === 'transfer'): ?>
              <span class="text-muted">—</span>
            <?php else: ?>
              <div class="d-flex align-items-center gap-2">
                <select class="form-select form-select-sm tx-category-select"
                        style="min-width:170px"
                        data-tid="<?= (int)$t['transaction_id'] ?>"
                        data-prev="<?= (int)($t['category_id'] ?? 0) ?>">
                  <option value="">Uncategorized</option>
                  <?php foreach ($categoriesByType[$t['type']] ?? [] as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>" <?= (int)($t['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>
                      <?= h($cat['category_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <span class="tx-cat-status small text-muted" data-tid="<?= (int)$t['transaction_id'] ?>"></span>
              </div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($t['paid_by_name']): ?>
              <span class="d-inline-flex align-items-center gap-1">
                <span style="width:8px;height:8px;border-radius:50%;background:<?= h($t['paid_by_color'] ?? '#6c757d') ?>;display:inline-block;"></span>
                <?= h($t['paid_by_name']) ?>
              </span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="text-center">
            <?php if ($t['type'] === 'income'): ?>
              <span class="badge income-badge">Income</span>
            <?php elseif ($t['type'] === 'expense'): ?>
              <span class="badge expense-badge">Expense</span>
            <?php else: ?>
              <span class="badge transfer-badge">Transfer</span>
            <?php endif; ?>
          </td>
          <td class="text-end fw-semibold <?= $t['type'] === 'income' ? 'text-success' : ($t['type'] === 'expense' ? 'text-danger' : '') ?>">
            <?= h(money($t['amount'])) ?>
          </td>
          <td class="text-end">
            <a href="<?= BASE_PATH ?>/index.php?page=transactions_edit&id=<?= (int)$t['transaction_id'] ?>"
               class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil"></i></a>
            <form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_delete"
                  class="d-inline" onsubmit="return confirm('Delete this transaction?')">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="transaction_id" value="<?= (int)$t['transaction_id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const TX_CATEGORY_ENDPOINT = '<?= BASE_PATH ?>/index.php?page=transactions_update_category';
const TX_CSRF_TOKEN = '<?= h(csrf_token()) ?>';

document.querySelectorAll('.tx-category-select').forEach((selectEl) => {
  selectEl.addEventListener('change', async () => {
    const tid = selectEl.dataset.tid;
    const prev = selectEl.dataset.prev || '';
    const statusEl = document.querySelector('.tx-cat-status[data-tid="' + tid + '"]');

    if (statusEl) {
      statusEl.textContent = 'Saving...';
      statusEl.className = 'tx-cat-status small text-muted';
    }

    selectEl.disabled = true;
    try {
      const params = new URLSearchParams();
      params.set('transaction_id', tid);
      params.set('category_id', selectEl.value);
      params.set('csrf_token', TX_CSRF_TOKEN);

      const res = await fetch(TX_CATEGORY_ENDPOINT, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'Accept': 'application/json'
        },
        body: params.toString()
      });

      let data = {};
      try {
        data = await res.json();
      } catch (e) {
        data = {};
      }

      if (!res.ok || !data.ok) {
        throw new Error(data.error || 'Failed to update category');
      }

      selectEl.dataset.prev = selectEl.value;
      if (statusEl) {
        statusEl.textContent = 'Saved';
        statusEl.className = 'tx-cat-status small text-success';
        setTimeout(() => { statusEl.textContent = ''; }, 1200);
      }
    } catch (err) {
      selectEl.value = prev;
      if (statusEl) {
        statusEl.textContent = (err && err.message) ? err.message : 'Save failed';
        statusEl.className = 'tx-cat-status small text-danger';
      }
    } finally {
      selectEl.disabled = false;
    }
  });
});
</script>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
