<?php
// Shared form partial for create and edit transaction views.
// Requires: $transaction, $allAccounts, $allCategories, $allUsers, $errors
?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-3">

  <!-- Date -->
  <div class="col-sm-4">
    <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
    <input type="date" name="transaction_date" class="form-control"
           value="<?= h($transaction['transaction_date'] ?? date('Y-m-d')) ?>" required>
  </div>

  <!-- Type -->
  <div class="col-sm-4">
    <label class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
    <select name="type" id="tx-type" class="form-select" required onchange="toggleTransferField()">
      <option value="expense"  <?= ($transaction['type'] ?? 'expense') === 'expense'  ? 'selected' : '' ?>>Expense</option>
      <option value="income"   <?= ($transaction['type'] ?? '') === 'income'   ? 'selected' : '' ?>>Income</option>
      <option value="transfer" <?= ($transaction['type'] ?? '') === 'transfer' ? 'selected' : '' ?>>Transfer</option>
    </select>
  </div>

  <!-- Amount -->
  <div class="col-sm-4">
    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
    <div class="input-group">
      <span class="input-group-text">$</span>
      <input type="number" name="amount" class="form-control text-end" step="0.01" min="0.01"
             placeholder="0.00" value="<?= h($transaction['amount'] ?? '') ?>" required>
    </div>
  </div>

  <!-- Description -->
  <div class="col-12">
    <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
    <input type="text" name="description" class="form-control" maxlength="255"
           placeholder="e.g. Whole Foods grocery run" required
           value="<?= h($transaction['description'] ?? '') ?>">
  </div>

  <!-- From Account -->
  <div class="col-sm-6" id="from-account-wrap">
    <label class="form-label fw-semibold" id="account-label">Account <span class="text-danger">*</span></label>
    <select name="account_id" class="form-select" required>
      <option value="">— Select Account —</option>
      <?php foreach ($allAccounts as $ac): ?>
        <option value="<?= (int)$ac['account_id'] ?>"
                <?= (int)($transaction['account_id'] ?? 0) === (int)$ac['account_id'] ? 'selected' : '' ?>>
          <?= h($ac['account_name']) ?>
          <?php if ($ac['owner_name']): ?> (<?= h($ac['owner_name']) ?>)<?php endif; ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- To Account (transfers only) -->
  <div class="col-sm-6" id="to-account-wrap" style="display:none">
    <label class="form-label fw-semibold">To Account <span class="text-danger">*</span></label>
    <select name="to_account_id" class="form-select">
      <option value="">— Select Destination —</option>
      <?php foreach ($allAccounts as $ac): ?>
        <option value="<?= (int)$ac['account_id'] ?>"
                <?= (int)($transaction['to_account_id'] ?? 0) === (int)$ac['account_id'] ? 'selected' : '' ?>>
          <?= h($ac['account_name']) ?>
          <?php if ($ac['owner_name']): ?> (<?= h($ac['owner_name']) ?>)<?php endif; ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- Category -->
  <div class="col-sm-6" id="category-wrap">
    <label class="form-label fw-semibold">Category</label>
    <select name="category_id" class="form-select">
      <option value="">— Uncategorized —</option>
      <?php
        $lastType = '';
        foreach ($allCategories as $cat):
          if ($cat['category_type'] !== $lastType):
            if ($lastType !== '') echo '</optgroup>';
            echo '<optgroup label="' . h(ucfirst($cat['category_type'])) . '">';
            $lastType = $cat['category_type'];
          endif;
      ?>
        <option value="<?= (int)$cat['category_id'] ?>"
                <?= (int)($transaction['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>
          <?= h($cat['category_name']) ?>
        </option>
      <?php endforeach; if ($lastType !== '') echo '</optgroup>'; ?>
    </select>
  </div>

  <!-- Paid by -->
  <div class="col-sm-6">
    <label class="form-label fw-semibold">Paid by / Received by</label>
    <select name="paid_by_user_id" class="form-select">
      <option value="">— Not specified —</option>
      <?php foreach ($allUsers as $u): ?>
        <option value="<?= (int)$u['user_id'] ?>"
                <?= (int)($transaction['paid_by_user_id'] ?? 0) === (int)$u['user_id'] ? 'selected' : '' ?>>
          <?= h($u['full_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <!-- Notes -->
  <div class="col-12">
    <label class="form-label fw-semibold">Notes</label>
    <textarea name="notes" class="form-control" rows="2" maxlength="1000"
              placeholder="Optional notes"><?= h($transaction['notes'] ?? '') ?></textarea>
  </div>

  <!-- Recurring -->
  <div class="col-12">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" name="is_recurring" id="is_recurring" value="1"
             <?= !empty($transaction['is_recurring']) ? 'checked' : '' ?>>
      <label class="form-check-label" for="is_recurring">Recurring transaction</label>
    </div>
  </div>
</div>

<script>
function toggleTransferField() {
    const type  = document.getElementById('tx-type').value;
    const toWrap = document.getElementById('to-account-wrap');
    const catWrap = document.getElementById('category-wrap');
    const acctLabel = document.getElementById('account-label');

    if (type === 'transfer') {
        toWrap.style.display  = '';
        catWrap.style.display = 'none';
        acctLabel.innerHTML   = 'From Account <span class="text-danger">*</span>';
    } else {
        toWrap.style.display  = 'none';
        catWrap.style.display = '';
        acctLabel.innerHTML   = 'Account <span class="text-danger">*</span>';
    }
}
document.addEventListener('DOMContentLoaded', toggleTransferField);
</script>
