<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

$resolutionMode = tenant_resolution_mode();
$tenantSlug = trim(strtolower((string)($_GET['tenant'] ?? $_POST['tenant'] ?? '')));
$requestedTenant = [];
if (multitenant_enabled() && $resolutionMode !== 'email' && $tenantSlug !== '') {
    $requestedTenant = find_tenant_by_slug($tenantSlug);
    if ($requestedTenant) {
        $existingTenantSlug = (string)(tenant_from_session()['slug'] ?? '');
        if ($existingTenantSlug !== '' && $existingTenantSlug !== (string)$requestedTenant['slug']) {
            unset($_SESSION['user'], $_SESSION['csrf_token']);
        }
        set_current_tenant($requestedTenant);
    }
}
$tenant = current_tenant();
$householdName = $tenant ? (string)$tenant['name'] : 'HomeBalance';
$next  = (string)($_GET['next'] ?? $_POST['next'] ?? '/index.php');
$email = '';
$errors = [];

if ((!multitenant_enabled() || current_tenant()) && current_user()) {
    redirect('/index.php');
}

if (is_post()) {
    $email = trim(strtolower((string)($_POST['email'] ?? '')));
    $pw    = (string)($_POST['password'] ?? '');

    if (multitenant_enabled() && $resolutionMode === 'email') {
        $tenant = find_tenant_by_email($email);
        if (!$tenant) {
            $tenant = single_active_tenant();
        }

        if (!$tenant) {
            $errors[] = 'Invalid email or password.';
        } else {
            $existingTenantSlug = (string)(tenant_from_session()['slug'] ?? '');
            if ($existingTenantSlug !== '' && $existingTenantSlug !== (string)$tenant['slug']) {
                unset($_SESSION['user'], $_SESSION['csrf_token']);
            }
            set_current_tenant($tenant);
            $householdName = (string)$tenant['name'];
        }
    } elseif (multitenant_enabled()) {
        $tenant = find_tenant_by_slug($tenantSlug);
        if (!$tenant) {
            $errors[] = 'Select a valid active tenant.';
        } else {
            set_current_tenant($tenant);
            $householdName = (string)$tenant['name'];
        }
    }

    if (!$errors && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $errors[] = 'Enter a valid email address.';
    } elseif (!$errors && $pw === '') {
        $errors[] = 'Enter your password.';
    } elseif (!$errors) {
        if (login_user($email, $pw)) {
            $u = current_user();
            if (multitenant_enabled() && $resolutionMode === 'email' && $u) {
                register_tenant_user_email(
                    (int)(current_tenant()['tenant_id'] ?? 0),
                    (int)$u['user_id'],
                    (string)$u['email'],
                    (string)$u['full_name'],
                    (string)$u['role'],
                    (int)($u['is_active'] ?? 1) === 1
                );
            }
            session_write_close();
            redirect(safe_next($next, '/index.php'));
        }
        $errors[] = 'Invalid email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in – <?= h($householdName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f0fdf4; }
    .login-header { background: linear-gradient(90deg, #14532d, #16a34a); }
  </style>
</head>
<body>
  <div class="login-header d-flex align-items-center justify-content-center px-4 py-4 mb-5">
    <div class="text-center">
      <div class="text-white fw-bold fs-4">🏠 HomeBalance</div>
      <div class="text-white opacity-75 small"><?= h($householdName) ?></div>
    </div>
  </div>

  <div class="container">
    <div class="card shadow-sm mx-auto" style="max-width:440px;">
      <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-1">Sign in</h1>
        <p class="text-muted small mb-4">Shared household budget tracker</p>

        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_PATH ?>/login.php" autocomplete="on">
          <input type="hidden" name="next" value="<?= h($next) ?>">
          <?php if (multitenant_enabled() && $resolutionMode !== 'email'): ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Tenant</label>
            <input class="form-control" type="text" name="tenant" required
                   value="<?= h($tenantSlug ?: (string)($tenant['slug'] ?? '')) ?>" autocomplete="organization"
                   placeholder="smith-family">
          </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input class="form-control" type="email" name="email" required
                   value="<?= h($email) ?>" autocomplete="username">
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Password</label>
            <input class="form-control" type="password" name="password" required autocomplete="current-password">
          </div>

          <button type="submit" class="btn btn-success w-100 fw-semibold">Sign in</button>
        </form>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
