<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Duplicate Transactions</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions" class="btn btn-outline-secondary btn-sm">Back to Transactions</a>
</div>

<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger"><?= h($_GET['error']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="alert alert-success">Deleted <?= (int)($_GET['deleted'] ?? 0) ?> transaction(s).</div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-sm-6">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Duplicate Groups</div>
      <div class="h5 mb-0"><?= count($groups) ?></div>
    </div>
  </div>
  <div class="col-sm-6">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Extra Rows Found</div>
      <div class="h5 mb-0 text-danger"><?= (int)$totalDuplicateRows ?></div>
    </div>
  </div>
</div>

<?php if (!$groups): ?>
  <div class="alert alert-success">No duplicates found.</div>
<?php else: ?>
<form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_duplicates_delete"
      onsubmit="return confirm('Delete selected transactions? This cannot be undone.');">
  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

  <div class="d-flex gap-2 mb-3">
    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleDupSelection(true)">Select All Suggested</button>
    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleDupSelection(false)">Clear Selection</button>
    <button type="submit" class="btn btn-danger btn-sm ms-auto">
      <i class="bi bi-trash"></i> Delete Selected
    </button>
  </div>

  <?php foreach ($groups as $gIndex => $group): ?>
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-light">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <strong><?= h($group['description']) ?></strong>
            <div class="small text-muted">
              <?= h(format_date($group['transaction_date'])) ?> | <?= h($group['account_name']) ?> | <?= h(money($group['amount'])) ?>
            </div>
          </div>
          <span class="badge bg-warning text-dark"><?= count($group['rows']) ?> matching rows</span>
        </div>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0 align-middle">
          <thead class="table-light">
            <tr>
              <th style="width:46px"></th>
              <th>ID</th>
              <th>Date</th>
              <th>Description</th>
              <th>Type</th>
              <th>Category</th>
              <th>Person</th>
              <th class="text-end">Amount</th>
              <th>Recommendation</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($group['rows'] as $i => $row): ?>
              <?php $isKeep = (int)$row['transaction_id'] === (int)$group['keep_transaction_id']; ?>
              <tr>
                <td>
                  <input type="checkbox"
                         class="form-check-input dup-checkbox"
                         name="transaction_ids[]"
                         value="<?= (int)$row['transaction_id'] ?>"
                         <?= $isKeep ? '' : 'checked' ?>
                         <?= $isKeep ? 'data-keep="1"' : '' ?>>
                </td>
                <td><?= (int)$row['transaction_id'] ?></td>
                <td class="text-nowrap"><?= h(format_date((string)$row['transaction_date'])) ?></td>
                <td><?= h((string)$row['description']) ?></td>
                <td>
                  <?php if ($row['type'] === 'income'): ?>
                    <span class="badge income-badge">Income</span>
                  <?php elseif ($row['type'] === 'expense'): ?>
                    <span class="badge expense-badge">Expense</span>
                  <?php else: ?>
                    <span class="badge transfer-badge">Transfer</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($row['category_name'])): ?>
                    <span class="badge rounded-pill"
                          style="background:<?= h($row['category_color'] ?? '#6c757d') ?>22;color:<?= h($row['category_color'] ?? '#6c757d') ?>;border:1px solid <?= h($row['category_color'] ?? '#6c757d') ?>44">
                      <?= h($row['category_name']) ?>
                    </span>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
                <td><?= h((string)($row['paid_by_name'] ?? '—')) ?></td>
                <td class="text-end"><?= h(money((float)$row['amount'])) ?></td>
                <td>
                  <?= $isKeep ? '<span class="badge bg-success">Keep (oldest)</span>' : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Delete</span>' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="d-flex justify-content-end mb-4">
    <button type="submit" class="btn btn-danger">
      <i class="bi bi-trash"></i> Delete Selected
    </button>
  </div>
</form>

<script>
function toggleDupSelection(suggestedOnly) {
  document.querySelectorAll('.dup-checkbox').forEach((cb) => {
    if (cb.dataset.keep === '1') {
      cb.checked = false;
      return;
    }
    cb.checked = suggestedOnly;
  });
}
</script>
<?php endif; ?>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
