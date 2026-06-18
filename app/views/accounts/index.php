<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Accounts</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=accounts_create" class="btn btn-success btn-sm">
    <i class="bi bi-plus-circle"></i> Add Account
  </a>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php
  $typeLabel = [
      'checking'   => 'Checking',
      'savings'    => 'Savings',
      'credit'     => 'Credit Card',
      'cash'       => 'Cash',
      'investment' => 'Investment',
      'other'      => 'Other',
  ];
  $typeIcon  = [
      'checking'   => 'bi-bank',
      'savings'    => 'bi-piggy-bank',
      'credit'     => 'bi-credit-card',
      'cash'       => 'bi-cash',
      'investment' => 'bi-graph-up',
      'other'      => 'bi-wallet2',
  ];
?>

<div class="row g-3">
  <?php foreach ($accounts as $acc): ?>
  <div class="col-md-4">
    <div class="card shadow-sm h-100 <?= $acc['is_active'] ? '' : 'opacity-50' ?>">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <h5 class="card-title mb-0"><?= h($acc['account_name']) ?></h5>
            <div class="small text-muted">
              <i class="bi <?= h($typeIcon[$acc['account_type']] ?? 'bi-wallet2') ?>"></i>
              <?= h($typeLabel[$acc['account_type']] ?? ucfirst($acc['account_type'])) ?>
              <?php if ($acc['institution']): ?> · <?= h($acc['institution']) ?><?php endif; ?>
            </div>
          </div>
          <?php if ($acc['owner_type'] === 'personal' && $acc['owner_name']): ?>
            <span class="badge rounded-pill"
                  style="background:<?= h($acc['owner_color'] ?? '#6c757d') ?>33;color:<?= h($acc['owner_color'] ?? '#6c757d') ?>;border:1px solid <?= h($acc['owner_color'] ?? '#6c757d') ?>66">
              <?= h($acc['owner_name']) ?>
            </span>
          <?php else: ?>
            <span class="badge bg-secondary bg-opacity-15 text-secondary">Shared</span>
          <?php endif; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
          <div>
            <div class="small text-muted">Balance</div>
            <div class="h5 mb-0 <?= $acc['balance'] >= 0 ? 'text-success' : 'text-danger' ?>">
              <?= h(money($acc['balance'])) ?>
            </div>
          </div>
          <div class="text-end small text-muted">
            <div><?= (int)$acc['tx_count'] ?> transactions</div>
          </div>
        </div>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <a href="<?= BASE_PATH ?>/index.php?page=transactions&account=<?= (int)$acc['account_id'] ?>"
           class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> View</a>
        <a href="<?= BASE_PATH ?>/index.php?page=accounts_edit&id=<?= (int)$acc['account_id'] ?>"
           class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (!$accounts): ?>
    <div class="col-12">
      <div class="alert alert-info">No accounts yet. <a href="<?= BASE_PATH ?>/index.php?page=accounts_create">Add your first account →</a></div>
    </div>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
