<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>
<?php
  $prevYear  = $month === 1 ? $year - 1 : $year;
  $prevMonth = $month === 1 ? 12 : $month - 1;
  $nextYear  = $month === 12 ? $year + 1 : $year;
  $nextMonth = $month === 12 ? 1 : $month + 1;
  $transactionRangeQuery = '&start_date=' . urlencode($start) . '&end_date=' . urlencode($end);
  $incomeTransactionsUrl = BASE_PATH . '/index.php?page=transactions&type=income' . $transactionRangeQuery;
  $expenseTransactionsUrl = BASE_PATH . '/index.php?page=transactions&type=expense' . $transactionRangeQuery;
  $allTransactionsUrl = BASE_PATH . '/index.php?page=transactions' . $transactionRangeQuery;

  $actualPieRows = array_values(array_filter($categorySpending ?? [], fn($r) => (float)($r['spent'] ?? 0) > 0));
  usort($actualPieRows, fn($a, $b) => (float)$b['spent'] <=> (float)$a['spent']);
  $actualPieRows = array_slice($actualPieRows, 0, 10);

  $budgetPieRows = array_values(array_filter($categorySpending ?? [], fn($r) => (float)($r['budgeted'] ?? 0) > 0));
  usort($budgetPieRows, fn($a, $b) => (float)$b['budgeted'] <=> (float)$a['budgeted']);
  $budgetPieRows = array_slice($budgetPieRows, 0, 10);

  $projectedPieRows = array_values(array_filter($categorySpending ?? [], fn($r) => (float)($r['projected_year_end'] ?? 0) > 0));
  usort($projectedPieRows, fn($a, $b) => (float)$b['projected_year_end'] <=> (float)$a['projected_year_end']);
  $projectedPieRows = array_slice($projectedPieRows, 0, 10);

  $rowUrl = fn($r) => BASE_PATH . '/index.php?page=transactions&category=' . (int)$r['category_id'] . $transactionRangeQuery;

  $actualPieData = [
    'labels' => array_map(fn($r) => (string)$r['category_name'], $actualPieRows),
    'values' => array_map(fn($r) => (float)$r['spent'], $actualPieRows),
    'colors' => array_map(fn($r) => (string)($r['color'] ?: '#6c757d'), $actualPieRows),
    'urls'   => array_map($rowUrl, $actualPieRows),
  ];
  $actualPieData['total'] = array_sum($actualPieData['values']);

  $budgetPieData = [
    'labels' => array_map(fn($r) => (string)$r['category_name'], $budgetPieRows),
    'values' => array_map(fn($r) => (float)$r['budgeted'], $budgetPieRows),
    'colors' => array_map(fn($r) => (string)($r['color'] ?: '#6c757d'), $budgetPieRows),
    'urls'   => array_map($rowUrl, $budgetPieRows),
  ];
  $budgetPieData['total'] = array_sum($budgetPieData['values']);

  $projectedPieData = [
    'labels' => array_map(fn($r) => (string)$r['category_name'], $projectedPieRows),
    'values' => array_map(fn($r) => (float)$r['projected_year_end'], $projectedPieRows),
    'colors' => array_map(fn($r) => (string)($r['color'] ?: '#6c757d'), $projectedPieRows),
    'urls'   => array_map($rowUrl, $projectedPieRows),
  ];
  $projectedPieData['total'] = array_sum($projectedPieData['values']);
?>

<style>
  .pie-wrap {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 1rem;
    align-items: start;
  }
  .pie-chart {
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: #e9ecef;
    position: relative;
  }
  .pie-chart::after {
    content: '';
    position: absolute;
    inset: 24%;
    background: #fff;
    border-radius: 50%;
    box-shadow: inset 0 0 0 1px #f0f1f3;
  }
  .pie-center-text {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1;
    flex-direction: column;
    font-size: 0.75rem;
    color: #6c757d;
  }
  .pie-total {
    font-weight: 700;
    font-size: 0.9rem;
    color: #212529;
  }
  .pie-legend {
    max-height: 230px;
    overflow: auto;
  }
  .pie-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: 0.78rem;
    margin-bottom: 0.35rem;
    text-decoration: none;
    color: inherit;
    padding: 0.2rem 0.3rem;
    border-radius: 0.35rem;
  }
  .pie-item:hover {
    background: #f8f9fa;
  }
  .pie-item-name {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    min-width: 0;
  }
  .pie-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    flex-shrink: 0;
  }
  .pie-label {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 180px;
  }
  .pie-item-value {
    white-space: nowrap;
    color: #6c757d;
  }
  @media (max-width: 991px) {
    .pie-wrap {
      grid-template-columns: 1fr;
    }
    .pie-chart {
      width: 180px;
      height: 180px;
      margin: 0 auto;
    }
  }
</style>

<!-- Dashboard range selector -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <h1 class="h4 mb-0">
    <?php if ($isMonthlyView): ?>
    <a href="<?= BASE_PATH ?>/index.php?page=home&year=<?= $prevYear ?>&month=<?= $prevMonth ?>"
       class="text-decoration-none text-muted fs-5">‹</a>
    <?php endif; ?>
    &nbsp;Dashboard &mdash; <?= h($rangeLabel) ?>&nbsp;
    <?php if ($isMonthlyView): ?>
    <a href="<?= BASE_PATH ?>/index.php?page=home&year=<?= $nextYear ?>&month=<?= $nextMonth ?>"
       class="text-decoration-none text-muted fs-5">›</a>
    <?php endif; ?>
  </h1>
  <div class="d-flex flex-wrap align-items-end gap-2">
    <form method="get" action="<?= BASE_PATH ?>/index.php" class="d-flex flex-wrap align-items-end gap-2" id="dashboardRangeForm">
      <input type="hidden" name="page" value="home">
      <input type="hidden" name="year" value="<?= (int)$year ?>">
      <input type="hidden" name="month" value="<?= (int)$month ?>">
      <div>
        <label for="dashboardRange" class="form-label small mb-1">Period</label>
        <select class="form-select form-select-sm" name="range" id="dashboardRange">
          <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>Month</option>
          <option value="quarter" <?= $range === 'quarter' ? 'selected' : '' ?>>Current quarter</option>
          <option value="6months" <?= $range === '6months' ? 'selected' : '' ?>>Last 6 months</option>
          <option value="ytd" <?= $range === 'ytd' ? 'selected' : '' ?>>Year to date</option>
          <option value="1year" <?= $range === '1year' ? 'selected' : '' ?>>Last 1 year</option>
          <option value="2years" <?= $range === '2years' ? 'selected' : '' ?>>Last 2 years</option>
          <option value="3years" <?= $range === '3years' ? 'selected' : '' ?>>Last 3 years</option>
          <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>>Custom dates</option>
        </select>
      </div>
      <div class="dashboard-custom-date <?= $range === 'custom' ? '' : 'd-none' ?>">
        <label for="dashboardStartDate" class="form-label small mb-1">From</label>
        <input type="date" class="form-control form-control-sm" id="dashboardStartDate" name="start_date" value="<?= h($start) ?>">
      </div>
      <div class="dashboard-custom-date <?= $range === 'custom' ? '' : 'd-none' ?>">
        <label for="dashboardEndDate" class="form-label small mb-1">To</label>
        <input type="date" class="form-control form-control-sm" id="dashboardEndDate" name="end_date" value="<?= h($end) ?>">
      </div>
      <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
    </form>
    <a href="<?= BASE_PATH ?>/index.php?page=transactions_create" class="btn btn-success btn-sm">
      <i class="bi bi-plus-circle"></i> Add Transaction
    </a>
  </div>
</div>

<!-- ── Top summary cards ───────────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <a href="<?= h($incomeTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-3 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Income</div>
        <div class="h4 mb-0 text-success"><?= h(money($totalIncome)) ?></div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-3">
    <a href="<?= h($expenseTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-3 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Expenses</div>
        <div class="h4 mb-0 text-danger"><?= h(money($totalExpenses)) ?></div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-3">
    <a href="<?= h($allTransactionsUrl) ?>" class="text-decoration-none d-block h-100">
      <div class="card border-0 shadow-sm text-center py-3 h-100">
        <div class="small text-muted text-uppercase fw-semibold">Net</div>
        <div class="h4 mb-0 <?= $net >= 0 ? 'text-success' : 'text-danger' ?>">
          <?= h(money(abs($net))) ?>
          <span class="fs-6"><?= $net >= 0 ? '▲' : '▼' ?></span>
        </div>
      </div>
    </a>
  </div>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center py-3 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Savings Rate</div>
      <div class="h4 mb-0 <?= $totalIncome > 0 && $net >= 0 ? 'text-success' : 'text-muted' ?>">
        <?= $totalIncome > 0 ? round($net / $totalIncome * 100, 1) . '%' : '—' ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">

  <!-- ── Left col: Category spending vs budget ────────────────────── -->
  <div class="col-lg-8">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between">
        Spending by Category
        <a href="<?= BASE_PATH ?>/index.php?page=budget&year=<?= $year ?>&month=<?= $month ?>"
           class="btn btn-outline-secondary btn-sm py-0 px-2">Edit Budget</a>
      </div>
      <div class="card-body pb-2">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <?php if ($isMonthlyView): ?>
          <div class="btn-group btn-group-sm" role="group" aria-label="Pie mode switch">
            <button type="button" class="btn btn-outline-secondary active" data-pie-mode="actual">Actual (Top 10)</button>
            <button type="button" class="btn btn-outline-secondary" data-pie-mode="budget">Assigned (Top 10)</button>
            <button type="button" class="btn btn-outline-secondary" data-pie-mode="projected">Projected (Top 10)</button>
          </div>
          <?php else: ?>
          <span class="small text-muted">Actual (Top 10)</span>
          <?php endif; ?>
          <span id="pieChartTitle" class="small text-muted">Actual Expense Distribution</span>
        </div>

        <div class="pie-wrap mb-4" id="dashboardPieWrap">
          <div class="pie-chart" id="dashboardPieChart">
            <div class="pie-center-text">
              <div id="pieCenterLabel">Actual</div>
              <div id="pieCenterTotal" class="pie-total">$0.00</div>
            </div>
          </div>

          <div class="pie-legend" id="dashboardPieLegend"></div>
        </div>

        <?php if (!$categorySpending): ?>
          <p class="text-muted small mb-0">No expenses recorded yet.</p>
        <?php endif; ?>
        <?php foreach ($categorySpending as $cat):
              $budgeted = (float)$cat['budgeted'];
              $spent    = (float)$cat['spent'];
            $annual   = (float)($cat['annual_budget'] ?? 0);
            $projectedYearEnd = (float)($cat['projected_year_end'] ?? 0);
            $projectedVariance = (float)($cat['projected_variance'] ?? 0);
              $pct      = $budgeted > 0 ? min(100, round($spent / $budgeted * 100)) : 0;
              $over     = $budgeted > 0 && $spent > $budgeted;
        ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small fw-semibold d-flex align-items-center gap-1">
              <span style="width:10px;height:10px;border-radius:50%;background:<?= h($cat['color']) ?>;flex-shrink:0;"></span>
              <?= h($cat['category_name']) ?>
            </span>
            <span class="small <?= $over ? 'text-danger fw-semibold' : 'text-muted' ?>">
              <?= h(money($spent)) ?>
              <?php if ($isMonthlyView && $budgeted > 0): ?>
                / <?= h(money($budgeted)) ?> assigned
                <?php if ($over): ?> <span class="badge bg-danger" style="font-size:.6rem">OVER</span><?php endif; ?>
              <?php endif; ?>
            </span>
          </div>
          <?php if ($isMonthlyView && $budgeted > 0): ?>
          <div class="progress" style="height:8px">
            <div class="progress-bar <?= $over ? 'bg-danger' : 'bg-success' ?>"
                 style="width:<?= $pct ?>%;background-color:<?= h($cat['color']) ?> !important;opacity:<?= $over ? '1' : '.8' ?>"></div>
          </div>
          <?php if ($annual > 0): ?>
          <div class="d-flex justify-content-between mt-1">
            <div class="text-muted" style="font-size:.7rem">Projected year-end: <?= h(money($projectedYearEnd)) ?> / <?= h(money($annual)) ?></div>
            <div class="<?= $projectedVariance < 0 ? 'text-danger' : 'text-muted' ?>" style="font-size:.7rem">
              <?= h(money(abs($projectedVariance))) ?> <?= $projectedVariance < 0 ? 'over' : 'left' ?>
            </div>
          </div>
          <?php endif; ?>
          <?php else: ?>
          <div class="progress" style="height:8px">
            <div class="progress-bar bg-secondary opacity-25" style="width:100%"></div>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── Right col: accounts + per-person ────────────────────────── -->
  <div class="col-lg-4">

    <!-- Account balances -->
    <div class="card shadow-sm mb-3">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between">
        Account Balances <span class="fw-normal">as of <?= h(date('M j, Y', strtotime($end))) ?></span>
        <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="text-muted small fw-normal">Manage →</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$accountBalances): ?>
          <div class="list-group-item text-muted small">No accounts. <a href="<?= BASE_PATH ?>/index.php?page=accounts_create">Add one →</a></div>
        <?php endif; ?>
        <?php foreach ($accountBalances as $acc): ?>
          <a href="<?= BASE_PATH ?>/index.php?page=transactions&account=<?= (int)$acc['account_id'] ?><?= h($transactionRangeQuery) ?>"
             class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">
            <div>
              <div class="fw-semibold small"><?= h($acc['account_name']) ?></div>
              <?php if ($acc['owner_name']): ?>
                <div class="small" style="color:<?= h($acc['owner_color'] ?? '#6c757d') ?>">
                  <?= h($acc['owner_name']) ?>
                </div>
              <?php else: ?>
                <div class="small text-muted">Shared</div>
              <?php endif; ?>
            </div>
            <span class="fw-semibold <?= $acc['balance'] >= 0 ? 'text-success' : 'text-danger' ?>">
              <?= h(money($acc['balance'])) ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Per-person spending -->
    <?php if ($personSpending): ?>
    <div class="card shadow-sm">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted">
        Spending by Person &mdash; <?= h($rangeLabel) ?>
      </div>
      <div class="card-body pb-2">
        <?php
          $maxPerson = max(array_column($personSpending, 'total')) ?: 1;
          foreach ($personSpending as $p):
            if ((float)$p['total'] <= 0) continue;
            $pPct = round((float)$p['total'] / $maxPerson * 100);
        ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between mb-1">
            <span class="small fw-semibold" style="color:<?= h($p['color']) ?>"><?= h($p['full_name']) ?></span>
            <span class="small text-muted"><?= h(money($p['total'])) ?></span>
          </div>
          <div class="progress" style="height:8px">
            <div class="progress-bar" style="width:<?= $pPct ?>%;background-color:<?= h($p['color']) ?>"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /right col -->

</div><!-- /row -->

<!-- ── Recent transactions ────────────────────────────────────────── -->
<div class="card shadow-sm mt-4">
  <div class="card-header bg-light fw-semibold small text-uppercase text-muted d-flex justify-content-between align-items-center">
    Recent Transactions
    <a href="<?= h($allTransactionsUrl) ?>"
       class="text-muted small fw-normal">View all →</a>
  </div>
  <div class="card-body p-0">
    <table class="table table-sm table-hover mb-0 align-middle">
      <tbody>
        <?php if (!$recentTransactions): ?>
          <tr><td class="text-center text-muted py-3">No transactions yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentTransactions as $t): ?>
        <tr>
          <td class="text-muted small text-nowrap" style="width:90px"><?= h(format_date($t['transaction_date'])) ?></td>
          <td>
            <?= h($t['description']) ?>
            <div class="small text-muted"><?= h($t['account_name']) ?></div>
          </td>
          <td>
            <?php if ($t['category_name']): ?>
              <span class="badge rounded-pill small"
                    style="background:<?= h($t['category_color'] ?? '#6c757d') ?>22;color:<?= h($t['category_color'] ?? '#6c757d') ?>;border:1px solid <?= h($t['category_color'] ?? '#6c757d') ?>44;font-size:.65rem">
                <?= h($t['category_name']) ?>
              </span>
            <?php endif; ?>
          </td>
          <td class="text-end fw-semibold <?= $t['type'] === 'income' ? 'text-success' : ($t['type'] === 'expense' ? 'text-danger' : 'text-muted') ?>">
            <?= $t['type'] === 'income' ? '+' : ($t['type'] === 'expense' ? '-' : '') ?><?= h(money($t['amount'])) ?>
          </td>
          <td style="width:40px">
            <a href="<?= BASE_PATH ?>/index.php?page=transactions_edit&id=<?= (int)$t['transaction_id'] ?>"
               class="btn btn-link btn-sm text-muted p-0"><i class="bi bi-pencil"></i></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var rangeSelect = document.getElementById('dashboardRange');
  var customFields = document.querySelectorAll('.dashboard-custom-date');
  if (!rangeSelect) return;

  rangeSelect.addEventListener('change', function () {
    var isCustom = rangeSelect.value === 'custom';
    customFields.forEach(function (field) {
      field.classList.toggle('d-none', !isCustom);
    });
    if (!isCustom) {
      document.getElementById('dashboardRangeForm').submit();
    }
  });
})();

(function () {
  var pieDatasets = {
    actual: <?= json_encode($actualPieData, JSON_UNESCAPED_SLASHES) ?>,
    budget: <?= json_encode($budgetPieData, JSON_UNESCAPED_SLASHES) ?>,
    projected: <?= json_encode($projectedPieData, JSON_UNESCAPED_SLASHES) ?>
  };

  var pieChart = document.getElementById('dashboardPieChart');
  var pieLegend = document.getElementById('dashboardPieLegend');
  var pieTitle = document.getElementById('pieChartTitle');
  var pieCenterLabel = document.getElementById('pieCenterLabel');
  var pieCenterTotal = document.getElementById('pieCenterTotal');
  var modeButtons = document.querySelectorAll('[data-pie-mode]');

  function money(value) {
    return '$' + Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function renderPie(mode) {
    var ds = pieDatasets[mode] || { labels: [], values: [], colors: [], total: 0 };
    var labels = ds.labels || [];
    var values = ds.values || [];
    var colors = ds.colors || [];
    var urls = ds.urls || [];
    var total = Number(ds.total || 0);

    if (!labels.length || total <= 0) {
      pieChart.style.background = '#e9ecef';
      pieLegend.innerHTML = '<div class="small text-muted">No data available for this view.</div>';
      pieCenterLabel.textContent = mode === 'budget' ? 'Assigned' : (mode === 'projected' ? 'Projected' : 'Actual');
      pieCenterTotal.textContent = '$0.00';
      return;
    }

    var current = 0;
    var slices = [];
    var legendHtml = '';

    for (var i = 0; i < values.length; i++) {
      var value = Number(values[i] || 0);
      var pct = total > 0 ? (value / total) * 100 : 0;
      var start = current;
      var end = current + pct;
      var color = colors[i] || '#6c757d';
      var url = urls[i] || '#';
      slices.push(color + ' ' + start.toFixed(2) + '% ' + end.toFixed(2) + '%');
      current = end;

      legendHtml += '<a class="pie-item" href="' + url + '">'
        + '<div class="pie-item-name"><span class="pie-dot" style="background:' + color + ';"></span>'
        + '<span class="pie-label" title="' + labels[i] + '">' + labels[i] + '</span></div>'
        + '<span class="pie-item-value">' + money(value) + ' (' + pct.toFixed(1) + '%)</span>'
        + '</a>';
    }

    pieChart.style.background = 'conic-gradient(' + slices.join(', ') + ')';
    pieLegend.innerHTML = legendHtml;
    pieCenterLabel.textContent = mode === 'budget' ? 'Assigned' : (mode === 'projected' ? 'Projected' : 'Actual');
    pieCenterTotal.textContent = money(total);
    pieTitle.textContent = mode === 'budget'
      ? 'Assigned Monthly Budget Distribution'
      : (mode === 'projected' ? 'Projected Year-End Distribution' : 'Actual Expense Distribution');
  }

  modeButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      modeButtons.forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      renderPie(btn.getAttribute('data-pie-mode'));
    });
  });

  renderPie('actual');
})();
</script>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
