<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Household Members</h1>
  <a href="<?= BASE_PATH ?>/index.php?page=admin_users_create" class="btn btn-success btn-sm">
    <i class="bi bi-person-plus"></i> Add Member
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
          <th>Email</th>
          <th>Role</th>
          <th class="text-center">Active</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td>
            <span class="d-inline-flex align-items-center gap-2">
              <span style="width:12px;height:12px;border-radius:50%;background:<?= h($u['color']) ?>;flex-shrink:0"></span>
              <strong><?= h($u['full_name']) ?></strong>
              <?= $u['user_id'] === current_user_id() ? ' <span class="badge bg-secondary bg-opacity-25 text-secondary">You</span>' : '' ?>
            </span>
          </td>
          <td><?= h($u['email']) ?></td>
          <td><?= $u['role'] === 'admin' ? '<span class="badge bg-danger">Admin</span>' : '<span class="badge bg-secondary">Member</span>' ?></td>
          <td class="text-center">
            <?= $u['is_active'] ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?>
          </td>
          <td class="text-end">
            <a href="<?= BASE_PATH ?>/index.php?page=admin_users_edit&id=<?= (int)$u['user_id'] ?>"
               class="btn btn-outline-secondary btn-sm">Edit</a>
            <?php if ($u['user_id'] !== current_user_id()): ?>
            <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_users_delete"
                  class="d-inline" onsubmit="return confirm('Deactivate this user?')">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="user_id"    value="<?= (int)$u['user_id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
