<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<?php
  $annualYear = (int)($_SESSION['budget_annual_year'] ?? date('Y'));
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0">Instructions</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=budget" class="btn btn-outline-secondary btn-sm">Back to Budget</a>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Budget Terms</div>
      <div class="card-body">
        <div class="mb-3">
          <div class="fw-semibold">Carry In</div>
          <div class="text-muted small">The amount rolled into this month from prior months for that category.</div>
          <div class="small mt-1">Positive means you were under budget before this month. Negative means you were already overspent before this month started.</div>
        </div>

        <div class="mb-3">
          <div class="fw-semibold">Assigned</div>
          <div class="text-muted small">The amount available to spend this month in that category.</div>
          <div class="small mt-1">Formula: <strong>Assigned = Monthly Base + Carry In</strong></div>
        </div>

        <div class="mb-3">
          <div class="fw-semibold">Actual</div>
          <div class="text-muted small">What you actually spent in that category during the selected month only.</div>
        </div>

        <div class="mb-0">
          <div class="fw-semibold">Carry Out</div>
          <div class="text-muted small">What rolls forward into next month after this month&apos;s spending.</div>
          <div class="small mt-1">Formula: <strong>Carry Out = Assigned - Actual</strong></div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Example</div>
      <div class="card-body">
        <p class="mb-2">If your annual Groceries budget is <strong>$1,200</strong>, then:</p>
        <ul class="mb-3">
          <li>Monthly Base = <strong>$100</strong></li>
          <li>If Carry In for June is <strong>$30</strong>, then Assigned = <strong>$130</strong></li>
          <li>If you spend <strong>$150</strong> in June, then Carry Out = <strong>-$20</strong></li>
        </ul>
        <p class="mb-0 text-muted small">That means July starts $20 behind for that category.</p>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Recommended Workflow</div>
      <div class="card-body">
        <ol class="small mb-0 ps-3">
          <li class="mb-2">Use <a href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= $annualYear ?>">Annual Budget</a> to enter the full-year target for each expense category.</li>
          <li class="mb-2">Use the monthly <a href="<?= BASE_PATH ?>/index.php?page=budget">Budget</a> page to see what is available this month.</li>
          <li class="mb-2">Watch <strong>Carry Out</strong> to see what rolls into next month.</li>
          <li>Watch <strong>Proj. Year-End</strong> to see which categories are trending over annual budget.</li>
        </ol>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-light fw-semibold small text-uppercase text-muted">Quick Links</div>
      <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action" href="<?= BASE_PATH ?>/index.php?page=budget">
          <i class="bi bi-calendar3 me-2"></i>Monthly Budget
        </a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_PATH ?>/index.php?page=budget_annual&year=<?= $annualYear ?>">
          <i class="bi bi-calendar-range me-2"></i>Annual Budget
        </a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_PATH ?>/index.php?page=home">
          <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
      </div>
    </div>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
