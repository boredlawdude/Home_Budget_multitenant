<?php require APP_ROOT . '/app/views/super/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h4 mb-1">Tenants</h1>
    <div class="text-muted small">Each tenant has its own MySQL schema.</div>
  </div>
  <a href="<?= BASE_PATH ?>/super/index.php?page=tenants_create" class="btn btn-success btn-sm">
    <i class="bi bi-building-add"></i> Add Tenant
  </a>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Saved. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Name</th>
          <th>Slug</th>
          <th>Schema</th>
          <th>Primary Email</th>
          <th class="text-center">Active</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tenants as $tenant): ?>
          <tr>
            <td><strong><?= h($tenant['name']) ?></strong></td>
            <td><code><?= h($tenant['slug']) ?></code></td>
            <td><code><?= h($tenant['db_name']) ?></code></td>
            <td><?= h($tenant['primary_email'] ?? '') ?></td>
            <td class="text-center">
              <?= (int)$tenant['is_active'] === 1 ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?>
            </td>
            <td class="text-end">
              <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_PATH ?>/super/index.php?page=tenants_edit&id=<?= (int)$tenant['tenant_id'] ?>">Edit</a>
              <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_PATH ?>/super/index.php?page=tenants_users&id=<?= (int)$tenant['tenant_id'] ?>">
                <i class="bi bi-people"></i> Users
              </a>
              <?php if (tenant_resolution_mode() === 'email'): ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_PATH ?>/login.php">Tenant Login</a>
              <?php else: ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= BASE_PATH ?>/login.php?tenant=<?= urlencode((string)$tenant['slug']) ?>">Tenant Login</a>
              <?php endif; ?>
              <form method="post" action="<?= BASE_PATH ?>/super/index.php?page=tenants_activate" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="tenant_id" value="<?= (int)$tenant['tenant_id'] ?>">
                <?php if ((int)$tenant['is_active'] === 1): ?>
                  <button class="btn btn-outline-warning btn-sm" type="submit">Deactivate</button>
                <?php else: ?>
                  <input type="hidden" name="active" value="1">
                  <button class="btn btn-outline-success btn-sm" type="submit">Activate</button>
                <?php endif; ?>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tenants): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No tenants yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/app/views/super/layouts/footer.php'; ?>
