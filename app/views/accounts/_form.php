<?php
// Shared form partial for account create/edit.
// Requires: $account, $allUsers, $errors
?>
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-sm-8">
    <label class="form-label fw-semibold">Account Name <span class="text-danger">*</span></label>
    <input type="text" name="account_name" class="form-control" required maxlength="100"
           value="<?= h($account['account_name'] ?? '') ?>" placeholder="e.g. Joint Checking">
  </div>
  <div class="col-sm-4">
    <label class="form-label fw-semibold">Account Type</label>
    <select name="account_type" class="form-select">
      <?php foreach (['checking'=>'Checking','savings'=>'Savings','credit'=>'Credit Card','cash'=>'Cash','investment'=>'Investment','other'=>'Other'] as $v => $l): ?>
        <option value="<?= $v ?>" <?= ($account['account_type'] ?? 'checking') === $v ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="col-sm-6">
    <label class="form-label fw-semibold">Financial Institution</label>
    <input type="text" name="institution" class="form-control" maxlength="100"
           value="<?= h($account['institution'] ?? '') ?>" placeholder="e.g. Chase, Bank of America">
  </div>

  <div class="col-sm-3">
    <label class="form-label fw-semibold">Starting Balance</label>
    <div class="input-group">
      <span class="input-group-text">$</span>
      <input type="number" name="starting_balance" class="form-control text-end" step="0.01"
             value="<?= h($account['starting_balance'] ?? '0') ?>">
    </div>
    <div class="form-text">Balance on the day you start tracking</div>
  </div>

  <div class="col-sm-3">
    <label class="form-label fw-semibold">Sort Order</label>
    <input type="number" name="sort_order" class="form-control" min="0"
           value="<?= h($account['sort_order'] ?? '0') ?>">
  </div>

  <div class="col-sm-6">
    <label class="form-label fw-semibold">Owner</label>
    <select name="owner_type" class="form-select" id="owner-type-sel" onchange="toggleOwnerUser()">
      <option value="shared"   <?= ($account['owner_type'] ?? 'shared') === 'shared'   ? 'selected' : '' ?>>Shared (household)</option>
      <option value="personal" <?= ($account['owner_type'] ?? '') === 'personal' ? 'selected' : '' ?>>Personal</option>
    </select>
  </div>

  <div class="col-sm-6" id="owner-user-wrap" style="<?= ($account['owner_type'] ?? 'shared') === 'personal' ? '' : 'display:none' ?>">
    <label class="form-label fw-semibold">Belongs to</label>
    <select name="owner_user_id" class="form-select">
      <option value="">— Select member —</option>
      <?php foreach ($allUsers as $u): ?>
        <option value="<?= (int)$u['user_id'] ?>" <?= (int)($account['owner_user_id'] ?? 0) === (int)$u['user_id'] ? 'selected' : '' ?>>
          <?= h($u['full_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<script>
function toggleOwnerUser() {
    const v = document.getElementById('owner-type-sel').value;
    document.getElementById('owner-user-wrap').style.display = v === 'personal' ? '' : 'none';
}
</script>
