<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<?php
  $prevYear = $year - 1;
  $nextYear = $year + 1;
  $expenseRows = array_values(array_filter($annualRows, fn($r) => ($r['category_type'] ?? '') === 'expense' && (int)($r['exclude_from_expense'] ?? 0) === 0));
  $annualBudgetTotal = array_sum(array_map(fn($r) => (float)($r['annual_budget'] ?? 0), $expenseRows));
  $annualMonthlyBaseTotal = $annualBudgetTotal / 12;
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">
    Annual Budget &mdash;
    <a href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= $prevYear ?>" class="text-decoration-none text-muted">‹</a>
    <?= (int)$year ?>
    <a href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= $nextYear ?>" class="text-decoration-none text-muted">›</a>
  </h1>
  <div class="d-flex gap-2">
    <a href="<?= BASE_PATH ?>/index.php?page=instructions" class="btn btn-outline-info btn-sm">
      <i class="bi bi-question-circle"></i> Help
    </a>
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= (int)$year ?>&month=<?= (int)date('n') ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-calendar3"></i> Monthly Budget
    </a>
  </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Annual budget saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="alert alert-info small py-2">
  Enter each category's total budget for the full year. The monthly budget page will automatically assign one-twelfth each month and track carryover and projected year-end over/under.
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card border-0 shadow-sm text-center py-2 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Annual Expense Budget</div>
      <div class="h5 mb-0 text-danger"><?= h(money($totalAnnualBudget ?? 0)) ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card border-0 shadow-sm text-center py-2 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Monthly Base</div>
      <div class="h5 mb-0 text-muted"><?= h(money(($totalAnnualBudget ?? 0) / 12)) ?></div>
    </div>
  </div>
</div>

<form method="post" action="<?= BASE_PATH ?>/index.php?page=budget_annual_save">
  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="year" value="<?= (int)$year ?>">

  <div class="card shadow-sm mb-4">
    <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Expense Category Annual Budgets</div>
    <div class="card-body p-0">
      <table class="table table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Category</th>
            <th class="text-end" style="width:180px">Annual Budget</th>
            <th class="text-end" style="width:150px">Monthly Base</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($expenseRows as $row): ?>
            <?php
              $annualValue = $row['annual_budget'] !== null ? $row['annual_budget'] : '';
              $annual = $annualValue !== '' ? (float)$annualValue : 0.0;
            ?>
            <tr>
              <td>
                <span class="me-1" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($row['color']) ?>"></span>
                <?= h($row['category_name']) ?>
              </td>
              <td class="text-end">
                <div class="input-group input-group-sm justify-content-end" style="max-width:170px;float:right">
                  <span class="input-group-text">$</span>
                  <input type="number" name="annual_budget[<?= (int)$row['category_id'] ?>]"
                         class="form-control text-end" step="0.01" min="0"
                         value="<?= h($annualValue) ?>"
                         placeholder="0">
                </div>
              </td>
              <td class="text-end text-muted">
                <?= $annualValue !== '' ? h(money($annual / 12)) : '—' ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr class="table-light fw-semibold">
            <td>Total</td>
            <td class="text-end"><?= h(money($annualBudgetTotal)) ?></td>
            <td class="text-end"><?= h(money($annualMonthlyBaseTotal)) ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mb-4 d-flex gap-2">
    <button type="submit" class="btn btn-success px-4">Save Annual Budget</button>
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= (int)$year ?>&month=<?= (int)date('n') ?>" class="btn btn-outline-secondary">Back to Monthly Budget</a>
  </div>
</form>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
