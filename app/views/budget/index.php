<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<?php
  $prevYear  = $month === 1 ? $year - 1 : $year;
  $prevMonth = $month === 1 ? 12 : $month - 1;
  $nextYear  = $month === 12 ? $year + 1 : $year;
  $nextMonth = $month === 12 ? 1 : $month + 1;
  $incomeTransactionsUrl = BASE_PATH . '/index.php?page=transactions&year=' . (int)$year . '&month=' . (int)$month . '&type=income';
  $expenseTransactionsUrl = BASE_PATH . '/index.php?page=transactions&year=' . (int)$year . '&month=' . (int)$month . '&type=expense';

  $incomeBudgetTotal = 0.0;
  $incomeActualTotal = 0.0;
  $incomeRemainingTotal = 0.0;
  $incomeProjectedYearEndTotal = 0.0;
  $expenseMonthlyBaseTotal = 0.0;
  $expenseActualTotal = 0.0;
  $expenseProjectedYearEndTotal = 0.0;
  foreach ($budgetRows as $budgetRowTotals) {
    if (($budgetRowTotals['category_type'] ?? '') === 'income') {
      if ((int)($budgetRowTotals['exclude_from_income'] ?? 0) === 1) {
        continue;
      }
      $incomeBudgeted = (float)($budgetRowTotals['budgeted'] ?? 0);
      $incomeSpent = (float)($budgetRowTotals['spent'] ?? 0);
      $incomeProjectedYearEnd = (float)($budgetRowTotals['projected_year_end'] ?? 0);

      $incomeBudgetTotal += $incomeBudgeted;
      $incomeActualTotal += $incomeSpent;
      $incomeRemainingTotal += $incomeBudgeted - $incomeSpent;
      $incomeProjectedYearEndTotal += $incomeProjectedYearEnd;
      continue;
    }

    if (($budgetRowTotals['category_type'] ?? '') !== 'expense' || (int)($budgetRowTotals['exclude_from_expense'] ?? 0) === 1) {
      continue;
    }
    $expenseMonthlyBaseTotal += (float)($budgetRowTotals['monthly_base'] ?? 0);
    $expenseActualTotal += (float)($budgetRowTotals['spent'] ?? 0);
    $expenseProjectedYearEndTotal += (float)($budgetRowTotals['projected_year_end'] ?? 0);
  }
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">
    Budget &mdash;
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= $prevYear ?>&month=<?= $prevMonth ?>" class="text-decoration-none text-muted">‹</a>
    <?= h(month_name($month)) ?> <?= $year ?>
    <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= $nextYear ?>&month=<?= $nextMonth ?>" class="text-decoration-none text-muted">›</a>
  </h1>
  <div class="d-flex gap-2">
    <a href="<?= BASE_PATH ?>/index.php?page=instructions" class="btn btn-outline-info btn-sm">
      <i class="bi bi-question-circle"></i> Help
    </a>
    <a href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= (int)$year ?>" class="btn btn-outline-success btn-sm">
      <i class="bi bi-calendar-range"></i> Annual Budget
    </a>
    <form method="post" action="<?= BASE_PATH ?>/index.php?page=budget_copy_previous"
          onsubmit="return confirm('Copy previous month\'s income budget? Existing values will not be overwritten.')">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="year"  value="<?= $year ?>">
      <input type="hidden" name="month" value="<?= $month ?>">
      <button type="submit" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-clipboard-plus"></i> Copy Income from <?= h(month_name($prevMonth)) ?>
      </button>
    </form>
  </div>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Budget saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['copied'])): ?>
  <div class="alert alert-success alert-dismissible">Previous month copied. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="alert alert-info small py-2">
  Monthly view shows each expense category's <strong>assigned amount for this month</strong> as annual budget divided by 12 plus carryover from prior months. Use <strong>Annual Budget</strong> to set yearly category targets.
</div>

<!-- ── Summary cards ──────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <a href="<?= h($incomeTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-2 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Budgeted Income</div>
        <div class="h5 mb-0 text-success"><?= h(money($totalIncomeBudgeted)) ?></div>
      </div>
    </a>
  </div>
  <div class="col-sm-4">
    <a href="<?= h($expenseTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-2 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Budgeted Expenses</div>
        <div class="h5 mb-0 text-danger"><?= h(money($totalExpenseBudgeted)) ?></div>
      </div>
    </a>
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
    <a href="<?= h($incomeTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-2 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Actual Income</div>
        <div class="h5 mb-0 text-success"><?= h(money($totalIncomeActual)) ?></div>
      </div>
    </a>
  </div>
  <div class="col-sm-6">
    <a href="<?= h($expenseTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-2 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Actual Expenses</div>
        <div class="h5 mb-0 text-danger"><?= h(money($totalExpenseSpent)) ?></div>
      </div>
    </a>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Projected Income EOY</div>
      <div class="h5 mb-0 text-success"><?= h(money($projectedIncomeYearEnd ?? 0)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Projected Expenses EOY</div>
      <div class="h5 mb-0 text-danger"><?= h(money($projectedExpenseYearEnd ?? 0)) ?></div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 shadow-sm text-center py-2">
      <div class="small text-muted text-uppercase fw-semibold">Projected Net EOY</div>
      <div class="h5 mb-0 <?= ($projectedNetYearEnd ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= h(money(abs((float)($projectedNetYearEnd ?? 0)))) ?>
        <span class="fs-6"><?= ($projectedNetYearEnd ?? 0) >= 0 ? '▲' : '▼' ?></span>
      </div>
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
            <th style="width:220px">Progress (MTD / YTD)</th>
            <th class="text-end" style="width:130px">Remaining</th>
            <th class="text-end" style="width:150px">Proj. Year-End</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($budgetRows as $row):
                if ($row['category_type'] !== 'income' || (int)($row['exclude_from_income'] ?? 0) === 1) continue;
                    $mtdPct  = $row['budgeted'] > 0 ? min(100, round($row['spent'] / $row['budgeted'] * 100)) : 0;
                    $rem  = (float)$row['budgeted'] - (float)$row['spent'];
                    $ytdSpent = (float)($row['ytd_spent'] ?? 0);
                    $ytdTarget = max(0, (float)$row['budgeted'] * (int)$month);
                    $ytdPct = $ytdTarget > 0 ? min(100, round($ytdSpent / $ytdTarget * 100)) : 0;
                $projectedYearEnd = (float)($row['projected_year_end'] ?? 0);
                $overBudget = $row['budgeted'] > 0 && $rem < 0;
                    $overYtdBudget = $ytdTarget > 0 && $ytdSpent > $ytdTarget;
          ?>
          <tr>
            <td>
              <span class="me-1" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($row['color']) ?>"></span>
              <a href="<?= BASE_PATH ?>/index.php?page=transactions&year=<?= (int)$year ?>&month=<?= (int)$month ?>&category=<?= (int)$row['category_id'] ?>"
                 class="text-decoration-none">
                <?= h($row['category_name']) ?>
              </a>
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
                       style="width:<?= $mtdPct ?>%"></div>
              </div>
                <div class="text-muted" style="font-size:.7rem">MTD <?= $mtdPct ?>%</div>
                <div class="progress mt-1" style="height:10px">
                  <div class="progress-bar <?= $overYtdBudget ? 'bg-danger' : 'bg-info' ?>"
                       style="width:<?= $ytdPct ?>%"></div>
                </div>
                <div class="text-muted" style="font-size:.7rem">YTD <?= $ytdPct ?>%</div>
                <div class="text-muted" style="font-size:.7rem"><?= h(money($ytdSpent)) ?> / <?= h(money($ytdTarget)) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end fw-semibold <?= $overBudget ? 'text-danger' : ($row['budgeted'] > 0 ? 'text-success' : 'text-muted') ?>">
              <?= $row['budgeted'] > 0 ? h(money(abs($rem))) . ($rem < 0 ? ' over' : ' left') : '—' ?>
            </td>
            <td class="text-end text-muted"><?= h(money($projectedYearEnd)) ?></td>
          </tr>
          <?php endforeach; ?>
          <tr class="table-light fw-semibold">
            <td>Total</td>
            <td class="text-end"><?= h(money($incomeBudgetTotal)) ?></td>
            <td class="text-end"><?= h(money($incomeActualTotal)) ?></td>
            <td></td>
            <td class="text-end <?= $incomeRemainingTotal < 0 ? 'text-danger' : 'text-success' ?>">
              <?= h(money(abs($incomeRemainingTotal))) ?><?= $incomeRemainingTotal < 0 ? ' over' : ' left' ?>
            </td>
            <td class="text-end"><?= h(money($incomeProjectedYearEndTotal)) ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── Expense categories ────────────────────────────────────────── -->
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between align-items-center">
      <span>Expense Status</span>
      <a href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= (int)$year ?>" class="text-muted small fw-normal">Edit annual budgets →</a>
    </div>
    <div class="card-body p-0">
      <table class="table table-sm mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Category</th>
            <th class="text-end" style="width:140px">Monthly Base</th>
            <th class="text-end" style="width:140px">Carry In</th>
            <th class="text-end" style="width:140px">Assigned</th>
            <th class="text-end" style="width:130px">Actual</th>
            <th style="width:220px">Progress (MTD / YTD)</th>
            <th class="text-end" style="width:130px">Carry Out</th>
            <th class="text-end" style="width:150px">Proj. Year-End</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($budgetRows as $row):
                if ($row['category_type'] !== 'expense') continue;
                if ((int)($row['exclude_from_expense'] ?? 0) === 1) continue;
                $assigned = (float)($row['assigned_budget'] ?? 0);
                $carryOut = (float)($row['carry_out'] ?? 0);
                $annual = (float)($row['annual_budget'] ?? 0);
                $monthlyBase = (float)($row['monthly_base'] ?? 0);
                $carryIn = (float)($row['carry_in'] ?? 0);
                $spent = (float)($row['spent'] ?? 0);
                $projectedYearEnd = (float)($row['projected_year_end'] ?? 0);
                $projectedVariance = (float)($row['projected_variance'] ?? 0);
                    $mtdPct  = $assigned > 0 ? min(100, round($spent / $assigned * 100)) : 0;
                $overBudget = $assigned > 0 && $carryOut < 0;
                    $ytdSpent = (float)($row['ytd_spent'] ?? 0);
                    $ytdTarget = max(0, $monthlyBase * (int)$month);
                    $ytdPct = $ytdTarget > 0 ? min(100, round($ytdSpent / $ytdTarget * 100)) : 0;
                    $overYtdBudget = $ytdTarget > 0 && $ytdSpent > $ytdTarget;
          ?>
          <tr>
            <td>
              <span class="me-1" style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($row['color']) ?>"></span>
              <a href="<?= BASE_PATH ?>/index.php?page=transactions&year=<?= (int)$year ?>&month=<?= (int)$month ?>&category=<?= (int)$row['category_id'] ?>"
                 class="text-decoration-none">
                <?= h($row['category_name']) ?>
              </a>
              <?php if ($annual > 0): ?>
                <div class="small text-muted">Annual: <?= h(money($annual)) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end text-muted"><?= h(money($monthlyBase)) ?></td>
            <td class="text-end <?= $carryIn < 0 ? 'text-danger' : 'text-success' ?>"><?= h(money($carryIn)) ?></td>
            <td class="text-end fw-semibold <?= $assigned < 0 ? 'text-danger' : 'text-muted' ?>"><?= h(money($assigned)) ?></td>
            <td class="text-end <?= $row['spent'] > 0 ? 'text-danger' : 'text-muted' ?>">
              <?= h(money($spent)) ?>
            </td>
            <td>
              <?php if ($assigned > 0): ?>
              <div class="progress" style="height:10px">
                <div class="progress-bar <?= $overBudget ? 'bg-danger' : 'bg-success' ?>"
                       style="width:<?= $mtdPct ?>%"></div>
              </div>
                <div class="text-muted" style="font-size:.7rem">MTD <?= $mtdPct ?>%</div>
                <div class="progress mt-1" style="height:10px">
                  <div class="progress-bar <?= $overYtdBudget ? 'bg-danger' : 'bg-info' ?>"
                       style="width:<?= $ytdPct ?>%"></div>
                </div>
                <div class="text-muted" style="font-size:.7rem">YTD <?= $ytdPct ?>%</div>
                <div class="text-muted" style="font-size:.7rem"><?= h(money($ytdSpent)) ?> / <?= h(money($ytdTarget)) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end fw-semibold <?= $carryOut < 0 ? 'text-danger' : 'text-success' ?>">
              <?= h(money($carryOut)) ?>
            </td>
            <td class="text-end fw-semibold <?= $projectedVariance < 0 ? 'text-danger' : 'text-success' ?>">
              <?= h(money($projectedYearEnd)) ?>
              <?php if ($annual > 0): ?>
                <div class="small <?= $projectedVariance < 0 ? 'text-danger' : 'text-muted' ?>">
                  <?= h(money(abs($projectedVariance))) ?> <?= $projectedVariance < 0 ? 'over' : 'left' ?>
                </div>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <tr class="table-light fw-semibold">
            <td>Total</td>
            <td class="text-end"><?= h(money($expenseMonthlyBaseTotal)) ?></td>
            <td></td>
            <td></td>
            <td class="text-end"><?= h(money($expenseActualTotal)) ?></td>
            <td></td>
            <td></td>
            <td class="text-end"><?= h(money($expenseProjectedYearEndTotal)) ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mb-4">
    <button type="submit" class="btn btn-success px-4">Save Budget</button>
  </div>
</form>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
