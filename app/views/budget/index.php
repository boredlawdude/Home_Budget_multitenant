<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<?php
  $prevYear  = $month === 1 ? $year - 1 : $year;
  $prevMonth = $month === 1 ? 12 : $month - 1;
  $nextYear  = $month === 12 ? $year + 1 : $year;
  $nextMonth = $month === 12 ? 1 : $month + 1;
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">
    Budget &mdash;
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= $prevYear ?>&month=<?= $prevMonth ?>" class="text-decoration-none text-muted">‹</a>
    <?= h(month_name($month)) ?> <?= $year ?>
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= $nextYear ?>&month=<?= $nextMonth ?>" class="text-decoration-none text-muted">›</a>
  </h1>
  <form method="post" action="<?= BASE_PATH ?>/index.php?page=budget_copy_previous"
        onsubmit="return confirm('Copy previous month\'s budget? Existing values will not be overwritten.')">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="year"  value="<?= $year ?>">
    <input type="hidden" name="month" value="<?= $month ?>">
    <button type="submit" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-clipboard-plus"></i> Copy from <?= h(month_name($prevMonth)) ?>
    </button>
  </form>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Budget saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['copied'])): ?>
  <div class="alert alert-success alert-dismissible">Previous month copied. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- ── Summary cards ──────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Budgeted Income</div>
      <div class="h5 mb-0 text-success"><?= h(money($totalIncomeBudgeted)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Budgeted Expenses</div>
      <div class="h5 mb-0 text-danger"><?= h(money($totalExpenseBudgeted)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Net Budget</div>
      <div class="h5 mb-0 <?= $netBudgeted >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= h(money(abs($netBudgeted))) ?>
        <span class="fs-6"><?= $netBudgeted >= 0 ? '▲' : '▼' ?></span>
      </div>
    </div>
  </div>
  <div class="col-sm-6">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Actual Income</div>
      <div class="h5 mb-0 text-success"><?= h(money($totalIncomeActual)) ?></div>
    </div>
  </div>
  <div class="col-sm-6">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Actual Expenses</div>
      <div class="h5 mb-0 text-danger"><?= h(money($totalExpenseSpent)) ?></div>
    </div>
  </div>
</div>

<form method="post" action="<?= BASE_PATH ?>/index.php?page=budget_save">
  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
  <input type="hidden" name="year"  value="<?= $year ?>">
  <input type="hidden" name="month" value="<?= $month ?>">

  <!-- ── Income categories ─────────────────────────────────────────── -->
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Income Budgets</div>
    <div class="card-body p-0">
      <table class="table table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Category</th>
            <th class="text-end" style="width:160px">Monthly Budget</th>
            <th class="text-end" style="width:130px">Actual</th>
            <th style="width:200px">Progress</th>
            <th class="text-end" style="width:130px">Remaining</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($budgetRows as $row):
                if ($row['category_type'] !== 'income') continue;
                $pct  = $row['budgeted'] > 0 ? min(100, round($row['spent'] / $row['budgeted'] * 100)) : 0;
                $rem  = (float)$row['budgeted'] - (float)$row['spent'];
                $overBudget = $row['budgeted'] > 0 && $rem < 0;
          ?>
          <tr>
            <td>
              <span class="me-1" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($row['color']) ?>"></span>
              <?= h($row['category_name']) ?>
            </td>
            <td class="text-end">
              <div class="input-group input-group-sm justify-content-end" style="max-width:150px;float:right">
                <span class="input-group-text">$</span>
                <input type="number" name="budgeted[<?= (int)$row['category_id'] ?>]"
                       class="form-control text-end" step="0.01" min="0"
                       value="<?= h($row['budgeted'] > 0 ? $row['budgeted'] : '') ?>"
                       placeholder="0">
              </div>
            </td>
            <td class="text-end <?= $row['spent'] > 0 ? 'text-success' : 'text-muted' ?>">
              <?= h(money($row['spent'])) ?>
            </td>
            <td>
              <?php if ($row['budgeted'] > 0): ?>
              <div class="progress" style="height:10px">
                <div class="progress-bar <?= $overBudget ? 'bg-danger' : 'bg-success' ?>"
                     style="width:<?= $pct ?>%"></div>
              </div>
              <div class="text-muted" style="font-size:.7rem"><?= $pct ?>%</div>
              <?php endif; ?>
            </td>
            <td class="text-end fw-semibold <?= $overBudget ? 'text-danger' : ($row['budgeted'] > 0 ? 'text-success' : 'text-muted') ?>">
              <?= $row['budgeted'] > 0 ? h(money(abs($rem))) . ($rem < 0 ? ' over' : ' left') : '—' ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── Expense categories ────────────────────────────────────────── -->
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Expense Budgets</div>
    <div class="card-body p-0">
      <table class="table table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Category</th>
            <th class="text-end" style="width:160px">Monthly Budget</th>
            <th class="text-end" style="width:130px">Actual</th>
            <th style="width:200px">Progress</th>
            <th class="text-end" style="width:130px">Remaining</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($budgetRows as $row):
                if ($row['category_type'] !== 'expense') continue;
                $pct  = $row['budgeted'] > 0 ? min(100, round($row['spent'] / $row['budgeted'] * 100)) : 0;
                $rem  = (float)$row['budgeted'] - (float)$row['spent'];
                $overBudget = $row['budgeted'] > 0 && $rem < 0;
          ?>
          <tr>
            <td>
              <span class="me-1" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($row['color']) ?>"></span>
              <?= h($row['category_name']) ?>
            </td>
            <td class="text-end">
              <div class="input-group input-group-sm justify-content-end" style="max-width:150px;float:right">
                <span class="input-group-text">$</span>
                <input type="number" name="budgeted[<?= (int)$row['category_id'] ?>]"
                       class="form-control text-end" step="0.01" min="0"
                       value="<?= h($row['budgeted'] > 0 ? $row['budgeted'] : '') ?>"
                       placeholder="0">
              </div>
            </td>
            <td class="text-end <?= $row['spent'] > 0 ? 'text-danger' : 'text-muted' ?>">
              <?= h(money($row['spent'])) ?>
            </td>
            <td>
              <?php if ($row['budgeted'] > 0): ?>
              <div class="progress" style="height:10px">
                <div class="progress-bar <?= $overBudget ? 'bg-danger' : 'bg-success' ?>"
                     style="width:<?= $pct ?>%"></div>
              </div>
              <div class="text-muted" style="font-size:.7rem"><?= $pct ?>%</div>
              <?php endif; ?>
            </td>
            <td class="text-end fw-semibold <?= $overBudget ? 'text-danger' : ($row['budgeted'] > 0 ? 'text-success' : 'text-muted') ?>">
              <?= $row['budgeted'] > 0 ? h(money(abs($rem))) . ($rem < 0 ? ' over' : ' left') : '—' ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mb-4">
    <button type="submit" class="btn btn-success px-4">Save Budget</button>
  </div>
</form>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
