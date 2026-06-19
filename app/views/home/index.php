<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>
<?php
  $prevYear  = $month === 1 ? $year - 1 : $year;
  $prevMonth = $month === 1 ? 12 : $month - 1;
  $nextYear  = $month === 12 ? $year + 1 : $year;
  $nextMonth = $month === 12 ? 1 : $month + 1;

  $chartRows = array_slice($categorySpending ?? [], 0, 12);
  $chartMax = 0.0;
  foreach ($chartRows as $row) {
    $chartMax = max($chartMax, (float)($row['spent'] ?? 0), (float)($row['budgeted'] ?? 0));
  }
  $chartMax = $chartMax > 0 ? $chartMax : 1.0;
?>

<style>
  .budget-chart-grid {
    display: grid;
    gap: 0.85rem;
  }
  .budget-chart-row {
    display: grid;
    grid-template-columns: 170px 1fr auto;
    align-items: center;
    gap: 0.65rem;
  }
  .budget-chart-name {
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .budget-chart-bars {
    display: grid;
    gap: 0.25rem;
  }
  .budget-track {
    height: 10px;
    border-radius: 999px;
    background: #eceff3;
    overflow: hidden;
    position: relative;
  }
  .budget-bar {
    height: 100%;
    border-radius: 999px;
  }
  .budget-bar-spent-over {
    background: #dc3545 !important;
  }
  .budget-bar-label {
    font-size: 0.68rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-top: 0.05rem;
  }
  .budget-chart-amount {
    font-size: 0.74rem;
    white-space: nowrap;
    color: #6c757d;
  }
  @media (max-width: 991px) {
    .budget-chart-row {
      grid-template-columns: 1fr;
      gap: 0.35rem;
    }
    .budget-chart-amount {
      justify-self: start;
    }
  }
</style>

<!-- Month selector -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">
    <a href="<?= BASE_PATH ?>/index.php?page=home&year=<?= $prevYear ?>&month=<?= $prevMonth ?>"
       class="text-decoration-none text-muted fs-5">‹</a>
    &nbsp;Dashboard &mdash; <?= h(month_name($month)) ?> <?= $year ?>&nbsp;
    <a href="<?= BASE_PATH ?>/index.php?page=home&year=<?= $nextYear ?>&month=<?= $nextMonth ?>"
       class="text-decoration-none text-muted fs-5">›</a>
  </h1>
  <a href="<?= BASE_PATH ?>/index.php?page=transactions_create" class="btn btn-success btn-sm">
    <i class="bi bi-plus-circle"></i> Add Transaction
  </a>
</div>

<!-- ── Top summary cards ───────────────────────────────────────────── -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center py-3 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Income</div>
      <div class="h4 mb-0 text-success"><?= h(money($totalIncome)) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center py-3 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Expenses</div>
      <div class="h4 mb-0 text-danger"><?= h(money($totalExpenses)) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm text-center py-3 h-100">
      <div class="small text-muted text-uppercase fw-semibold">Net</div>
      <div class="h4 mb-0 <?= $net >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= h(money(abs($net))) ?>
        <span class="fs-6"><?= $net >= 0 ? '▲' : '▼' ?></span>
      </div>
    </div>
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
        <div class="d-flex gap-3 align-items-center small text-muted mb-3">
          <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:50%;background:#6c757d;display:inline-block;"></span> Budget</span>
          <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:50%;background:#198754;display:inline-block;"></span> Spent</span>
          <span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:50%;background:#dc3545;display:inline-block;"></span> Over Budget</span>
        </div>

        <?php if ($chartRows): ?>
          <div class="budget-chart-grid mb-4">
            <?php foreach ($chartRows as $cat):
                $budgeted = (float)$cat['budgeted'];
                $spent    = (float)$cat['spent'];
              $budgetWidth = $budgeted > 0 ? round(($budgeted / $chartMax) * 100, 2) : 0;
              $spentWidth  = $spent > 0 ? round(($spent / $chartMax) * 100, 2) : 0;
                $isOver = $budgeted > 0 && $spent > $budgeted;
            ?>
            <div class="budget-chart-row">
              <div class="budget-chart-name d-flex align-items-center gap-1">
                <span style="width:10px;height:10px;border-radius:50%;background:<?= h($cat['color']) ?>;flex-shrink:0;"></span>
                <span title="<?= h($cat['category_name']) ?>"><?= h($cat['category_name']) ?></span>
              </div>
              <div class="budget-chart-bars">
                <div>
                  <div class="budget-track">
                    <div class="budget-bar" style="width:<?= $budgetWidth ?>%;background:#6c757d;"></div>
                  </div>
                  <div class="budget-bar-label">Budget</div>
                </div>
                <div>
                  <div class="budget-track">
                    <div class="budget-bar <?= $isOver ? 'budget-bar-spent-over' : '' ?>" style="width:<?= $spentWidth ?>%;background:<?= h($cat['color'] ?: '#198754') ?>;"></div>
                  </div>
                  <div class="budget-bar-label">Spent</div>
                </div>
              </div>
              <div class="budget-chart-amount text-end">
                <?= h(money($spent)) ?> / <?= h(money($budgeted)) ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!$categorySpending): ?>
          <p class="text-muted small mb-0">No expenses recorded yet.</p>
        <?php endif; ?>
        <?php foreach ($categorySpending as $cat):
              $budgeted = (float)$cat['budgeted'];
              $spent    = (float)$cat['spent'];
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
              <?php if ($budgeted > 0): ?>
                / <?= h(money($budgeted)) ?>
                <?php if ($over): ?> <span class="badge bg-danger" style="font-size:.6rem">OVER</span><?php endif; ?>
              <?php endif; ?>
            </span>
          </div>
          <?php if ($budgeted > 0): ?>
          <div class="progress" style="height:8px">
            <div class="progress-bar <?= $over ? 'bg-danger' : 'bg-success' ?>"
                 style="width:<?= $pct ?>%;background-color:<?= h($cat['color']) ?> !important;opacity:<?= $over ? '1' : '.8' ?>"></div>
          </div>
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
        Account Balances
        <a href="<?= BASE_PATH ?>/index.php?page=accounts" class="text-muted small fw-normal">Manage →</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$accountBalances): ?>
          <div class="list-group-item text-muted small">No accounts. <a href="<?= BASE_PATH ?>/index.php?page=accounts_create">Add one →</a></div>
        <?php endif; ?>
        <?php foreach ($accountBalances as $acc): ?>
          <a href="<?= BASE_PATH ?>/index.php?page=transactions&account=<?= (int)$acc['account_id'] ?>"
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
        Spending by Person &mdash; <?= h(month_name($month)) ?>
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
    <a href="<?= BASE_PATH ?>/index.php?page=transactions&year=<?= $year ?>&month=<?= $month ?>"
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

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
