<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">App Settings</h1>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Settings saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card shadow-sm" style="max-width:560px">
  <div class="card-body">
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_settings_save">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

      <div class="mb-4 p-3 border rounded">
        <label class="form-label fw-semibold">Household Name</label>
        <input type="text" name="household_name" class="form-control" maxlength="100"
               value="<?= h($settings['household_name'] ?? 'Our Household') ?>">
        <div class="form-text">Appears in the header and footer.</div>
      </div>

      <div class="mb-4 p-3 border rounded">
        <div class="form-check form-switch mb-1">
          <input class="form-check-input" type="checkbox" role="switch"
                 id="currency_show_cents" name="currency_show_cents" value="1"
                 <?= ($settings['currency_show_cents'] ?? '1') === '1' ? 'checked' : '' ?>>
          <label class="form-check-label fw-semibold" for="currency_show_cents">
            Show cents in currency values
          </label>
        </div>
        <p class="text-muted small mb-0 ms-5">
          When on: <strong>$1,250.00</strong> &nbsp;|&nbsp; When off: <strong>$1,250</strong>
        </p>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success">Save Settings</button>
        <a href="<?= BASE_PATH ?>/index.php?page=home" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
