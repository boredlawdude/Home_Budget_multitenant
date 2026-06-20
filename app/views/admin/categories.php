<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<style>
  .category-flag-group {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .65rem 1rem;
  }
  .category-flag {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    margin: 0;
    white-space: nowrap;
    line-height: 1.1;
  }
  .category-flag .form-check-input {
    margin-top: 0;
    flex: 0 0 auto;
  }
  .category-flag .form-check-label {
    margin-bottom: 0;
    line-height: 1.1;
  }
  .category-row-form {
    display: grid;
    grid-template-columns: 200px 50px 70px 70px 82px 82px 82px 140px 72px 78px;
    gap: .45rem .6rem;
    align-items: center;
  }
  .category-row-form .category-color {
    width: 50px !important;
  }
  .category-row-form .category-sort {
    width: 70px !important;
  }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Budget Categories</h1>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger"><?= h($_GET['error']) ?></div>
<?php endif; ?>

<!-- ── Add new category ────────────────────────────────────────────── -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Add Category</div>
  <div class="card-body">
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_categories_store" class="row g-2 align-items-end">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <div class="col-sm-4">
        <label class="form-label small">Category Name <span class="text-danger">*</span></label>
        <input type="text" name="category_name" class="form-control form-control-sm" required maxlength="100">
      </div>
      <div class="col-sm-2">
        <label class="form-label small">Type</label>
        <select name="category_type" class="form-select form-select-sm">
          <option value="expense">Expense</option>
          <option value="income">Income</option>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label small">Color</label>
        <input type="color" name="color" class="form-control form-control-sm form-control-color" value="#6c757d">
      </div>
      <div class="col-sm-2">
        <label class="form-label small">Sort Order</label>
        <input type="number" name="sort_order" class="form-control form-control-sm" value="50" min="0">
      </div>
      <div class="col-sm-2">
        <div class="form-check mt-4 pt-2">
          <input class="form-check-input" type="checkbox" name="annual_budget_fixed" id="add_annual_budget_fixed" value="1">
          <label class="form-check-label small" for="add_annual_budget_fixed">Fixed annual item</label>
        </div>
      </div>
      <div class="col-12">
        <div class="category-flag-group mt-1 small">
          <div class="form-check category-flag">
            <input class="form-check-input" type="checkbox" name="exclude_from_budget" id="add_exclude_from_budget" value="1">
            <label class="form-check-label" for="add_exclude_from_budget">Exclude from budget</label>
          </div>
          <div class="form-check category-flag">
            <input class="form-check-input" type="checkbox" name="exclude_from_income" id="add_exclude_from_income" value="1">
            <label class="form-check-label" for="add_exclude_from_income">Exclude from income</label>
          </div>
          <div class="form-check category-flag">
            <input class="form-check-input" type="checkbox" name="exclude_from_expense" id="add_exclude_from_expense" value="1">
            <label class="form-check-label" for="add_exclude_from_expense">Exclude from expense</label>
          </div>
          <div class="form-check category-flag">
            <input class="form-check-input" type="checkbox" name="transfer_preset" id="add_transfer_preset" value="1">
            <label class="form-check-label" for="add_transfer_preset">Internal transfer / exclude from totals</label>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-2 ms-lg-auto">
        <button type="submit" class="btn btn-success btn-sm w-100">Add Category</button>
      </div>
    </form>
  </div>
</div>

<!-- ── Expense categories ─────────────────────────────────────────── -->
<?php foreach (['expense' => 'Expense Categories', 'income' => 'Income Categories'] as $catType => $heading): ?>
<div class="card shadow-sm mb-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted"><?= $heading ?></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th style="width:20px"></th>
          <th>Name</th>
          <th style="width:80px">Color</th>
          <th style="width:80px">Sort</th>
          <th style="width:420px"></th>
          <th style="width:80px"></th>
          <th style="width:120px"></th>
        </tr>
      </thead>
      <tbody>
        <?php $hasRows = false; ?>
        <?php foreach ($categories as $cat):
              if ($cat['category_type'] !== $catType) continue;
              $hasRows = true;
        ?>
        <tr>
          <td><span style="width:14px;height:14px;border-radius:50%;background:<?= h($cat['color']) ?>;display:inline-block;"></span></td>
          <td>
            <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_categories_update" class="category-row-form">
              <input type="hidden" name="csrf_token"     value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="category_id"    value="<?= (int)$cat['category_id'] ?>">
              <input type="hidden" name="category_type"  value="<?= h($cat['category_type']) ?>">
              <input type="hidden" name="is_active"      value="1">
              <input type="text"   name="category_name"  class="form-control form-control-sm" maxlength="100"
                     value="<?= h($cat['category_name']) ?>">
              <input type="color"  name="color"          class="form-control form-control-sm form-control-color category-color"
                     value="<?= h($cat['color']) ?>">
              <input type="number" name="sort_order"     class="form-control form-control-sm category-sort"
                     value="<?= (int)$cat['sort_order'] ?>" min="0">
              <?php if ($catType === 'expense'): ?>
                <div class="form-check category-flag">
                  <input class="form-check-input" type="checkbox" name="annual_budget_fixed" id="fixed_<?= (int)$cat['category_id'] ?>" value="1"
                    <?= !empty($cat['annual_budget_fixed']) ? 'checked' : '' ?>>
                  <label class="form-check-label small" for="fixed_<?= (int)$cat['category_id'] ?>">Fixed</label>
                </div>
              <?php else: ?>
                <div></div>
              <?php endif; ?>
              <div class="form-check category-flag">
                <input class="form-check-input" type="checkbox" name="exclude_from_budget" id="budget_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['exclude_from_budget']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="budget_<?= (int)$cat['category_id'] ?>">Budget</label>
              </div>
              <div class="form-check category-flag">
                <input class="form-check-input" type="checkbox" name="exclude_from_income" id="income_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['exclude_from_income']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="income_<?= (int)$cat['category_id'] ?>">Income</label>
              </div>
              <div class="form-check category-flag">
                <input class="form-check-input" type="checkbox" name="exclude_from_expense" id="expense_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['exclude_from_expense']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="expense_<?= (int)$cat['category_id'] ?>">Expense</label>
              </div>
              <div class="form-check category-flag">
                <input class="form-check-input transfer-preset-toggle" type="checkbox" name="transfer_preset" id="transfer_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['exclude_from_budget']) && !empty($cat['exclude_from_income']) && !empty($cat['exclude_from_expense']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="transfer_<?= (int)$cat['category_id'] ?>">Internal transfer</label>
              </div>
              <div class="form-check category-flag">
                <input class="form-check-input" type="checkbox" name="is_active" id="active_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= $cat['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label small" for="active_<?= (int)$cat['category_id'] ?>">Active</label>
              </div>
              <button type="submit" class="btn btn-outline-primary btn-sm align-self-center">Save</button>
            </form>
          </td>
          <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
          <td>
            <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_categories_delete"
                  onsubmit="return confirm('Delete this category permanently? Existing transactions will keep amounts but lose this category label.')">
              <input type="hidden" name="csrf_token"    value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="category_id"   value="<?= (int)$cat['category_id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$hasRows): ?>
          <tr><td colspan="10" class="text-center text-muted py-2">None yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>

<script>
(function () {
  function wireTransferPreset(prefix) {
    var transfer = document.getElementById(prefix + 'transfer_preset');
    var budget = document.getElementById(prefix + 'exclude_from_budget');
    var income = document.getElementById(prefix + 'exclude_from_income');
    var expense = document.getElementById(prefix + 'exclude_from_expense');
    if (!transfer || !budget || !income || !expense) return;

    transfer.addEventListener('change', function () {
      if (!transfer.checked) return;
      budget.checked = true;
      income.checked = true;
      expense.checked = true;
    });
  }

  wireTransferPreset('add_');
  document.querySelectorAll('.transfer-preset-toggle').forEach(function (box) {
    var row = box.closest('form');
    if (!row) return;
    var budget = row.querySelector('[name="exclude_from_budget"]');
    var income = row.querySelector('[name="exclude_from_income"]');
    var expense = row.querySelector('[name="exclude_from_expense"]');
    if (!budget || !income || !expense) return;

    box.addEventListener('change', function () {
      if (!box.checked) return;
      budget.checked = true;
      income.checked = true;
      expense.checked = true;
    });
  });
})();
</script>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
