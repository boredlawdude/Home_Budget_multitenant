<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<?php
  $headers = is_array($uploadMeta['headers'] ?? null) ? $uploadMeta['headers'] : [];
  $sampleRows = is_array($uploadMeta['sample_rows'] ?? null) ? $uploadMeta['sample_rows'] : [];
  $mapping = is_array($mapping ?? null) ? $mapping : [];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Map Import Fields</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions_import" class="btn btn-outline-secondary btn-sm">Start Over</a>
</div>

<?php if (!empty($mappingErrors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0 ps-3">
      <?php foreach ($mappingErrors as $err): ?>
        <li><?= h((string)$err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
  <div class="card-body py-2 small text-muted">
    File: <strong><?= h((string)($uploadMeta['original_file'] ?? '')) ?></strong>
    &nbsp;|&nbsp; Account: <strong><?= h($accountName ?: 'Unknown') ?></strong>
    &nbsp;|&nbsp; Date source: <strong><?= h(((string)($uploadMeta['date_source'] ?? 'transaction')) === 'post' ? 'Post Date' : 'Transaction Date') ?></strong>
    <?php if (($personName ?? '') !== ''): ?>
      &nbsp;|&nbsp; Person: <strong><?= h((string)$personName) ?></strong>
    <?php endif; ?>
  </div>
</div>

<form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_import_preview" class="card shadow-sm mb-4">
  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="mapping_step" value="1">

  <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Choose Columns</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Bank Name</label>
        <input type="text" name="bank_name" class="form-control" maxlength="80"
               value="<?= h((string)($bankName ?? ($uploadMeta['bank_name'] ?? ''))) ?>"
               placeholder="Example: Chase Credit Card">
      </div>

      <div class="col-md-6">
        <label class="form-label d-block">Preset Options</label>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="save_bank_preset" id="save_bank_preset" value="1" <?= !empty($saveBankPreset) ? 'checked' : '' ?>>
          <label class="form-check-label" for="save_bank_preset">Save/update mapping preset for this bank</label>
        </div>
        <div class="small text-muted mt-1">
          Saved presets available: <?= (int)count($bankPresets ?? []) ?>
        </div>
      </div>

      <div class="col-md-6">
        <label class="form-label">Transaction Date Column</label>
        <select name="map_transaction_date" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['transaction_date'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Post Date Column</label>
        <select name="map_post_date" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['post_date'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Description Column <span class="text-danger">*</span></label>
        <select name="map_description" class="form-select" required>
          <option value="">Select...</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['description'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Category Column (optional)</label>
        <select name="map_category" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['category'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Type Column (optional)</label>
        <select name="map_type" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['type'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12">
        <label class="form-label d-block mb-2">Amount Format <span class="text-danger">*</span></label>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="map_amount_mode" id="amount_mode_single" value="single" <?= ((string)($mapping['amount_mode'] ?? 'single') !== 'debit_credit') ? 'checked' : '' ?>>
          <label class="form-check-label" for="amount_mode_single">Single Amount Column</label>
        </div>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="map_amount_mode" id="amount_mode_dual" value="debit_credit" <?= ((string)($mapping['amount_mode'] ?? '') === 'debit_credit') ? 'checked' : '' ?>>
          <label class="form-check-label" for="amount_mode_dual">Separate Debit/Credit Columns</label>
        </div>
        <div class="form-check mt-2">
          <input class="form-check-input" type="checkbox" name="map_reverse_type" id="map_reverse_type" value="1" <?= !empty($mapping['reverse_type']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="map_reverse_type">Flip income and expense (use if preview looks backwards)</label>
        </div>
      </div>

      <div class="col-md-6 amount-single-group">
        <label class="form-label">Amount Column</label>
        <select name="map_amount_single" class="form-select">
          <option value="">Select...</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['amount_single'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6 amount-dual-group">
        <label class="form-label">Debit Column</label>
        <select name="map_amount_debit" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['amount_debit'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6 amount-dual-group">
        <label class="form-label">Credit Column</label>
        <select name="map_amount_credit" class="form-select">
          <option value="">Not mapped</option>
          <?php foreach ($headers as $h): ?>
            <option value="<?= h($h) ?>" <?= ((string)($mapping['amount_credit'] ?? '') === (string)$h) ? 'selected' : '' ?>><?= h(ucwords($h)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="card-footer d-flex gap-2">
    <button type="submit" class="btn btn-success"><i class="bi bi-search"></i> Preview Import</button>
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_import" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Sample Rows</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <?php foreach ($headers as $h): ?>
              <th><?= h(ucwords($h)) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sampleRows as $row): ?>
            <tr>
              <?php foreach ($headers as $h): ?>
                <td><?= h((string)($row[$h] ?? '')) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          <?php if (!$sampleRows): ?>
            <tr>
              <td colspan="<?= max(1, count($headers)) ?>" class="text-center text-muted py-3">No sample rows available.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  var singleRadio = document.getElementById('amount_mode_single');
  var dualRadio = document.getElementById('amount_mode_dual');

  function toggleAmountFields() {
    var dual = dualRadio && dualRadio.checked;
    document.querySelectorAll('.amount-single-group').forEach(function (el) {
      el.style.display = dual ? 'none' : '';
    });
    document.querySelectorAll('.amount-dual-group').forEach(function (el) {
      el.style.display = dual ? '' : 'none';
    });
  }

  if (singleRadio) singleRadio.addEventListener('change', toggleAmountFields);
  if (dualRadio) dualRadio.addEventListener('change', toggleAmountFields);
  toggleAmountFields();
})();
</script>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
