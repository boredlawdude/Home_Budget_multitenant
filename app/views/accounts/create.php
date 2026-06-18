<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">Add Account</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="btn btn-outline-secondary btn-sm">← Back</a>
</div>
<div class="card shadow-sm" style="max-width:720px">
  <div class="card-body">
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=accounts_store" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <?php require APP_ROOT . '/app/views/accounts/_form.php'; ?>
      <div class="mt-4">
        <button type="submit" class="btn btn-success px-4">Save Account</button>
        <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="btn btn-outline-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
