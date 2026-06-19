<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Import Transactions</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions" class="btn btn-outline-secondary btn-sm">Back to Transactions</a>
</div>

<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger"><?= h($_GET['error']) ?></div>
<?php endif; ?>

<div class="card shadow-sm" style="max-width:900px">
  <div class="card-body">
    <p class="text-muted small mb-3">
      Upload a bank export (.xlsx or .csv). On the next step, you can map your file columns to date,
      description, category/type, and either a single amount column or separate debit/credit columns.
    </p>

    <form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_import_preview" enctype="multipart/form-data" class="row g-3">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

      <div class="col-md-6">
        <label class="form-label">Import Into Account <span class="text-danger">*</span></label>
        <select name="account_id" class="form-select" required>
          <option value="">Select account...</option>
          <?php foreach ($allAccounts as $ac): ?>
            <option value="<?= (int)$ac['account_id'] ?>"><?= h($ac['account_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Assign Person (optional)</label>
        <select name="paid_by_user_id" class="form-select">
          <option value="">No person</option>
          <?php foreach ($allUsers as $u): ?>
            <option value="<?= (int)$u['user_id'] ?>"><?= h($u['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Bank Preset (optional)</label>
        <select name="bank_preset_key" class="form-select">
          <option value="">No preset</option>
          <?php foreach (($bankPresets ?? []) as $presetKey => $preset): ?>
            <option value="<?= h((string)$presetKey) ?>" <?= ((string)($selectedPresetKey ?? '') === (string)$presetKey) ? 'selected' : '' ?>>
              <?= h((string)($preset['bank_name'] ?? $presetKey)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="small text-muted mt-1">Choose a saved mapping profile for this bank/export format.</div>
      </div>

      <div class="col-md-6">
        <label class="form-label">Bank Name (for saving preset)</label>
        <input type="text" name="bank_name" class="form-control" maxlength="80" placeholder="Example: Chase Credit Card">
      </div>

      <div class="col-md-6">
        <label class="form-label d-block">Date Source</label>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="date_source" id="date_transaction" value="transaction" checked>
          <label class="form-check-label" for="date_transaction">Use Transaction Date</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="date_source" id="date_post" value="post">
          <label class="form-check-label" for="date_post">Use Post Date</label>
        </div>
      </div>

      <div class="col-md-6">
        <label class="form-label d-block">Import Rules</label>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="skip_payment" id="skip_payment" value="1" checked>
          <label class="form-check-label" for="skip_payment">Skip rows where Type is Payment</label>
        </div>
        <div class="small text-muted mt-1">
          Negative amounts and "Return Credit" rows are imported as income.
        </div>
      </div>

      <div class="col-12">
        <label class="form-label">Excel or CSV File <span class="text-danger">*</span></label>
        <input type="file" name="import_file" class="form-control" accept=".xlsx,.csv" required>
      </div>

      <div class="col-12 mt-2">
        <button type="submit" class="btn btn-success">
          <i class="bi bi-search"></i> Preview Import
        </button>
      </div>
    </form>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
