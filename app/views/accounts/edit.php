<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">Edit Account: <?= h($account['account_name']) ?></h1>
  <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="btn btn-outline-secondary btn-sm">← Back</a>
</div>
<div class="card shadow-sm" style="max-width:720px">
  <div class="card-body">
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=accounts_update" autocomplete="off">
      <input type="hidden" name="csrf_token"  value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="account_id"  value="<?= (int)$account['account_id'] ?>">
      <?php require APP_ROOT . '/app/views/accounts/_form.php'; ?>
      <div class="mt-3">
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                 <?= $account['is_active'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="is_active">Account is active</label>
        </div>
        <button type="submit" class="btn btn-success px-4">Update Account</button>
        <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="btn btn-outline-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php if (is_admin()): ?>
<div class="mt-3" style="max-width:720px">
  <form method="post" action="<?= BASE_PATH ?>/index.php?page=accounts_delete"
        onsubmit="return confirm('Archive this account?')">
    <input type="hidden" name="csrf_token"  value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="account_id"  value="<?= (int)$account['account_id'] ?>">
    <button type="submit" class="btn btn-outline-danger btn-sm">Archive Account</button>
  </form>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
