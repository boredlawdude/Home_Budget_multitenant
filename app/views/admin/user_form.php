<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0"><?= h($pageTitle) ?></h1>
  <a href="<?= BASE_PATH ?>/index.php?page=admin_users" class="btn btn-outline-secondary btn-sm">← Back</a>
</div>

<div class="card shadow-sm" style="max-width:600px">
  <div class="card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post"
          action="<?= BASE_PATH ?>/index.php?page=<?= isset($user['user_id']) ? 'admin_users_update' : 'admin_users_store' ?>"
          autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <?php if (isset($user['user_id'])): ?>
        <input type="hidden" name="user_id" value="<?= (int)$user['user_id'] ?>">
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-sm-7">
          <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
          <input type="text" name="full_name" class="form-control" required maxlength="100"
                 value="<?= h($user['full_name'] ?? '') ?>">
        </div>
        <div class="col-sm-5">
          <label class="form-label fw-semibold">Display Color</label>
          <input type="color" name="color" class="form-control form-control-color w-100"
                 value="<?= h($user['color'] ?? '#2e6da4') ?>">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control" required
                 value="<?= h($user['email'] ?? '') ?>">
        </div>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">
            Password <?= isset($user['user_id']) ? '<span class="text-muted fw-normal">(leave blank to keep)</span>' : '<span class="text-danger">*</span>' ?>
          </label>
          <input type="password" name="password" class="form-control" minlength="8"
                 <?= !isset($user['user_id']) ? 'required' : '' ?> autocomplete="new-password">
        </div>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Role</label>
          <select name="role" class="form-select">
            <option value="member" <?= ($user['role'] ?? 'member') === 'member' ? 'selected' : '' ?>>Member</option>
            <option value="admin"  <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
        </div>
        <?php if (isset($user['user_id'])): ?>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                   <?= ($user['is_active'] ?? 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Account is active</label>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-success px-4">
          <?= isset($user['user_id']) ? 'Update Member' : 'Add Member' ?>
        </button>
        <a href="<?= BASE_PATH ?>/index.php?page=admin_users" class="btn btn-outline-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
