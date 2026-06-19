<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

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
      <div class="col-sm-2">
        <div class="form-check mt-4 pt-2">
          <input class="form-check-input" type="checkbox" name="exclude_from_budget" id="add_exclude_from_budget" value="1">
          <label class="form-check-label small" for="add_exclude_from_budget">Exclude from budget</label>
        </div>
      </div>
      <div class="col-sm-2">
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
          <th style="width:120px">Fixed EOY</th>
          <th style="width:140px">Exclude Budget</th>
          <th style="width:80px">Active</th>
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
            <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_categories_update" class="d-flex gap-2 align-items-center">
              <input type="hidden" name="csrf_token"     value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="category_id"    value="<?= (int)$cat['category_id'] ?>">
              <input type="hidden" name="category_type"  value="<?= h($cat['category_type']) ?>">
              <input type="hidden" name="is_active"      value="1">
              <input type="text"   name="category_name"  class="form-control form-control-sm" maxlength="100"
                     value="<?= h($cat['category_name']) ?>" style="width:200px">
              <input type="color"  name="color"          class="form-control form-control-sm form-control-color"
                     value="<?= h($cat['color']) ?>" style="width:50px">
              <input type="number" name="sort_order"     class="form-control form-control-sm"
                     value="<?= (int)$cat['sort_order'] ?>" style="width:70px">
              <?php if ($catType === 'expense'): ?>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="annual_budget_fixed" id="fixed_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['annual_budget_fixed']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="fixed_<?= (int)$cat['category_id'] ?>">Fixed</label>
              </div>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="exclude_from_budget" id="exclude_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= !empty($cat['exclude_from_budget']) ? 'checked' : '' ?>>
                <label class="form-check-label small" for="exclude_<?= (int)$cat['category_id'] ?>">Exclude</label>
              </div>
              <?php else: ?>
              <div style="width:52px"></div>
              <div style="width:62px"></div>
              <?php endif; ?>
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="is_active" id="active_<?= (int)$cat['category_id'] ?>" value="1"
                       <?= $cat['is_active'] ? 'checked' : '' ?>>
              </div>
              <button type="submit" class="btn btn-outline-primary btn-sm">Save</button>
            </form>
          </td>
          <td></td><td></td><td></td><td></td><td></td>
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
          <tr><td colspan="8" class="text-center text-muted py-2">None yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endforeach; ?>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
