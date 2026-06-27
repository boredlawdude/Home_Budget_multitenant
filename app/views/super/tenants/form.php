<?php require APP_ROOT . '/app/views/super/layouts/header.php'; ?>

<?php $isEdit = isset($tenant['tenant_id']); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h4 mb-0"><?= h($pageTitle) ?></h1>
  <a href="<?= BASE_PATH ?>/super/index.php" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="card shadow-sm" style="max-width:760px">
  <div class="card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_PATH ?>/super/index.php?page=<?= $isEdit ? 'tenants_update' : 'tenants_store' ?>" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <?php if ($isEdit): ?>
        <input type="hidden" name="tenant_id" value="<?= (int)$tenant['tenant_id'] ?>">
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-sm-7">
          <label class="form-label fw-semibold">Tenant Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" required maxlength="150" value="<?= h($tenant['name'] ?? '') ?>">
        </div>
        <div class="col-sm-5">
          <label class="form-label fw-semibold">Slug<?= $isEdit ? '' : ' (optional)' ?></label>
          <input type="text" name="slug" class="form-control" maxlength="80" <?= $isEdit ? 'readonly' : '' ?>
                 value="<?= h($tenant['slug'] ?? '') ?>" placeholder="smith-family">
        </div>

        <?php if ($isEdit): ?>
          <div class="col-sm-6">
            <label class="form-label fw-semibold">Schema</label>
            <input type="text" class="form-control" readonly value="<?= h($tenant['db_name'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label fw-semibold">Primary Email</label>
            <input type="email" name="primary_email" class="form-control" value="<?= h($tenant['primary_email'] ?? '') ?>">
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= ((int)($tenant['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
              <label class="form-check-label" for="is_active">Tenant is active</label>
            </div>
          </div>
        <?php else: ?>
          <div class="col-sm-6">
            <label class="form-label fw-semibold">Initial Admin Name <span class="text-danger">*</span></label>
            <input type="text" name="admin_name" class="form-control" required maxlength="100" value="<?= h($tenant['admin_name'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label fw-semibold">Initial Admin Email <span class="text-danger">*</span></label>
            <input type="email" name="admin_email" class="form-control" required value="<?= h($tenant['admin_email'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label fw-semibold">Initial Admin Password <span class="text-danger">*</span></label>
            <input type="password" name="admin_password" class="form-control" required minlength="8" autocomplete="new-password">
          </div>
        <?php endif; ?>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-success px-4"><?= $isEdit ? 'Update Tenant' : 'Create Tenant' ?></button>
        <a href="<?= BASE_PATH ?>/super/index.php" class="btn btn-outline-secondary ms-2">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php require APP_ROOT . '/app/views/super/layouts/footer.php'; ?>
