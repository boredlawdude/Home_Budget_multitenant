<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">Edit Transaction</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions" class="btn btn-outline-secondary btn-sm">← Back</a>
</div>

<div class="card shadow-sm" style="max-width:860px">
  <div class="card-body">
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=transactions_update" autocomplete="off">
      <input type="hidden" name="csrf_token"      value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="transaction_id"  value="<?= (int)$transaction['transaction_id'] ?>">
      <?php require APP_ROOT . '/app/views/transactions/_form.php'; ?>
      <div class="mt-4">
        <button type="submit" class="btn btn-success px-4">Update Transaction</button>
        <a href="<?= BASE_PATH ?>/index.php?page=transactions" class="btn btn-outline-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
