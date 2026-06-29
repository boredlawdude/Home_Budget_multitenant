<?php require APP_ROOT . '/app/views/super/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="h4 mb-1"><?= h($tenant['name']) ?> Users</h1>
    <div class="text-muted small"><code><?= h($tenant['db_name']) ?></code></div>
  </div>
  <a href="<?= BASE_PATH ?>/super/index.php" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<?php if (!empty($_GET['saved'])): ?>
  <div class="alert alert-success alert-dismissible">Password updated. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if (!empty($_GET['error'])): ?>
  <div class="alert alert-danger alert-dismissible"><?= h($_GET['error']) ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th class="text-center">Active</th>
          <th style="width:360px">Reset Password</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tenantUsers as $user): ?>
          <tr>
            <td><strong><?= h($user['full_name']) ?></strong></td>
            <td><?= h($user['email']) ?></td>
            <td><?= $user['role'] === 'admin' ? '<span class="badge bg-danger">Admin</span>' : '<span class="badge bg-secondary">Member</span>' ?></td>
            <td class="text-center">
              <?= (int)$user['is_active'] === 1 ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?>
            </td>
            <td>
              <form method="post" action="<?= BASE_PATH ?>/super/index.php?page=tenants_users_reset_password" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="tenant_id" value="<?= (int)$tenant['tenant_id'] ?>">
                <input type="hidden" name="user_id" value="<?= (int)$user['user_id'] ?>">
                <input type="password" name="password" class="form-control form-control-sm" minlength="8" required placeholder="New password" autocomplete="new-password">
                <input type="password" name="password_confirm" class="form-control form-control-sm" minlength="8" required placeholder="Confirm" autocomplete="new-password">
                <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$tenantUsers): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No users found in this tenant.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/app/views/super/layouts/footer.php'; ?>
