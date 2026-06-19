<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Import Category Rules</h1>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger"><?= h($_GET['error']) ?></div>
<?php endif; ?>

<p class="text-muted small">
  These rules are learned when you select categories on the Import Preview screen and check
  <strong>Remember my category selections for future imports</strong>.
  Merchant rules take priority over imported-category rules.
</p>

<div class="d-flex gap-2 mb-3">
  <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_import_rules_clear"
        onsubmit="return confirm('Clear all learned rules?')">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="which" value="all">
    <button type="submit" class="btn btn-outline-danger btn-sm">
      <i class="bi bi-trash"></i> Clear All Rules
    </button>
  </form>
  <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_import_rules_clear"
        onsubmit="return confirm('Clear all merchant rules?')">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="which" value="merchant">
    <button type="submit" class="btn btn-outline-warning btn-sm">Clear Merchant Rules</button>
  </form>
  <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_import_rules_clear"
        onsubmit="return confirm('Clear all category-label rules?')">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="which" value="import_category">
    <button type="submit" class="btn btn-outline-warning btn-sm">Clear Category-Label Rules</button>
  </form>
</div>

<!-- ── Merchant rules ─────────────────────────────────────────────── -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between align-items-center">
    Merchant Rules
    <span class="badge bg-secondary"><?= count($merRules) ?></span>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Merchant Pattern</th>
          <th>Type</th>
          <th>Maps To Category</th>
          <th style="width:80px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$merRules): ?>
          <tr><td colspan="4" class="text-center text-muted py-3">No merchant rules learned yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($merRules as $rule): ?>
          <tr>
            <td class="font-monospace small"><?= h($rule['merchant']) ?></td>
            <td>
              <?= $rule['type'] === 'income' ? '<span class="badge income-badge">Income</span>' : '<span class="badge expense-badge">Expense</span>' ?>
            </td>
            <td><?= h($rule['category_name']) ?></td>
            <td>
              <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_import_rules_delete"
                    onsubmit="return confirm('Delete this rule?')">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="rule_type" value="merchant">
                <input type="hidden" name="rule_key"  value="<?= h($rule['key']) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                  <i class="bi bi-x"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ── Import-category-label rules ───────────────────────────────── -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between align-items-center">
    Imported Category-Label Rules
    <span class="badge bg-secondary"><?= count($catRules) ?></span>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Bank Category Label</th>
          <th>Type</th>
          <th>Maps To Category</th>
          <th style="width:80px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$catRules): ?>
          <tr><td colspan="4" class="text-center text-muted py-3">No category-label rules learned yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($catRules as $rule): ?>
          <tr>
            <td class="font-monospace small"><?= h($rule['import_label']) ?></td>
            <td>
              <?= $rule['type'] === 'income' ? '<span class="badge income-badge">Income</span>' : '<span class="badge expense-badge">Expense</span>' ?>
            </td>
            <td><?= h($rule['category_name']) ?></td>
            <td>
              <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_import_rules_delete"
                    onsubmit="return confirm('Delete this rule?')">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="rule_type" value="import_category">
                <input type="hidden" name="rule_key"  value="<?= h($rule['key']) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                  <i class="bi bi-x"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
