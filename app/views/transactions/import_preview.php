<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Preview Transaction Import</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions_import" class="btn btn-outline-secondary btn-sm">Upload Different File</a>
</div>

<?php $stats = $preview['stats'] ?? ['total' => 0, 'imported' => 0, 'skipped' => 0]; ?>
<?php
  $incomeCategories = array_values(array_filter($allCategories ?? [], fn($c) => ($c['category_type'] ?? '') === 'income'));
  $expenseCategories = array_values(array_filter($allCategories ?? [], fn($c) => ($c['category_type'] ?? '') === 'expense'));
?>

<div class="row g-3 mb-3">
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Rows In File</div>
      <div class="h5 mb-0"><?= (int)$stats['total'] ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Will Import</div>
      <div class="h5 mb-0 text-success" id="will-import-count"><?= (int)$stats['imported'] ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Will Skip</div>
      <div class="h5 mb-0 text-danger" id="will-skip-count"><?= (int)$stats['skipped'] ?></div>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body py-2 small text-muted">
    File: <strong><?= h($preview['original_file'] ?? '') ?></strong>
    &nbsp;|&nbsp; Account: <strong><?= h($accountName ?: 'Unknown') ?></strong>
    &nbsp;|&nbsp; Date source: <strong><?= h(($preview['date_source'] ?? 'transaction') === 'post' ? 'Post Date' : 'Transaction Date') ?></strong>
    <?php if ($personName !== ''): ?>
      &nbsp;|&nbsp; Person: <strong><?= h($personName) ?></strong>
    <?php endif; ?>
  </div>
</div>

<form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_import_commit"
      id="transaction-import-form">
  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
  <div class="card shadow-sm">
    <div class="card-header bg-light fw-semibold small text-uppercase text-muted">
      Preview (<?= count($preview['preview_rows'] ?? []) ?> rows)
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
          <thead class="table-light">
            <tr>
              <th class="text-center">Import?</th>
              <th>Date</th>
              <th>Description</th>
              <th>Type</th>
              <th class="text-end">Amount</th>
              <th>Imported Category</th>
              <th style="min-width:220px">Mapped Category</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($preview['preview_rows'] ?? []) as $r): ?>
              <?php
                $isSkip = !empty($r['skip_reason']);
                $rowType = (string)($r['type'] ?? 'expense');
                $rowCategories = $rowType === 'income' ? $incomeCategories : $expenseCategories;
                $selectedCatId = (int)($r['mapped_category_id'] ?? 0);
                $importId = (int)($r['import_id'] ?? 0);
                $canImport = !empty($r['can_import']);
                $defaultImport = !empty($r['default_import']);
              ?>
              <tr>
                <td class="text-center">
                  <input class="form-check-input import-record-checkbox" type="checkbox"
                         name="import_record[]" value="<?= $importId ?>"
                         aria-label="Import <?= h((string)($r['description'] ?: 'transaction')) ?>"
                         <?= $defaultImport ? 'checked' : '' ?>
                         <?= !$canImport ? 'disabled' : '' ?>>
                </td>
                <td class="text-nowrap"><?= h((string)($r['transaction_date'] ?: '—')) ?></td>
                <td><?= h((string)($r['description'] ?: '—')) ?></td>
                <td>
                  <?php if ($rowType === 'income'): ?>
                    <span class="badge income-badge">Income</span>
                  <?php else: ?>
                    <span class="badge expense-badge">Expense</span>
                  <?php endif; ?>
                </td>
                <td class="text-end"><?= h(money((float)($r['amount'] ?? 0))) ?></td>
                <td><?= h((string)($r['import_category'] ?: '—')) ?></td>
                <td>
                  <?php if ($canImport && $importId > 0): ?>
                    <select name="category_override[<?= $importId ?>]" class="form-select form-select-sm">
                      <option value="">Uncategorized</option>
                      <?php foreach ($rowCategories as $c): ?>
                        <option value="<?= (int)$c['category_id'] ?>" <?= $selectedCatId === (int)$c['category_id'] ? 'selected' : '' ?>>
                          <?= h($c['category_name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($isSkip): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= h((string)$r['skip_reason']) ?></span>
                  <?php else: ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Ready</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($preview['preview_rows'])): ?>
              <tr><td colspan="8" class="text-center text-muted py-3">No preview rows available.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="d-flex gap-2 mt-3 mb-4">
    <div class="form-check d-flex align-items-center me-auto">
      <input class="form-check-input me-2" type="checkbox" id="remember_category_learning" name="remember_category_learning" value="1" checked>
      <label class="form-check-label small text-muted" for="remember_category_learning">
        Remember my category selections for future imports
      </label>
    </div>
    <button type="submit" class="btn btn-success" id="confirm-import-button" <?= (int)$stats['imported'] <= 0 ? 'disabled' : '' ?>>
      <i class="bi bi-check2-circle"></i> Confirm Import
    </button>
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_import" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>

<script>
(function () {
  var form = document.getElementById('transaction-import-form');
  var button = document.getElementById('confirm-import-button');
  var importCount = document.getElementById('will-import-count');
  var skipCount = document.getElementById('will-skip-count');
  var totalRows = <?= (int)$stats['total'] ?>;
  var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.import-record-checkbox:not(:disabled)'));

  function selectedCount() {
    return checkboxes.filter(function (checkbox) { return checkbox.checked; }).length;
  }

  function updateButton() {
    var count = selectedCount();
    if (button) button.disabled = count === 0;
    if (importCount) importCount.textContent = count;
    if (skipCount) skipCount.textContent = Math.max(0, totalRows - count);
  }

  checkboxes.forEach(function (checkbox) {
    checkbox.addEventListener('change', updateButton);
  });

  if (form) {
    form.addEventListener('submit', function (event) {
      var count = selectedCount();
      if (count === 0 || !confirm('Import ' + count + ' transaction(s)?')) {
        event.preventDefault();
      }
    });
  }

  updateButton();
})();
</script>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
