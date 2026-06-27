<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/init.php';

if (!multitenant_enabled()) {
    http_response_code(404);
    exit('Super admin is available when MULTITENANT_ENABLED=1.');
}

$next = (string)($_GET['next'] ?? $_POST['next'] ?? '/super/index.php');
$email = '';
$errors = [];

if (current_super_admin()) {
    redirect('/super/index.php');
}

if (is_post()) {
    $email = trim(strtolower((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif ($password === '') {
        $errors[] = 'Enter your password.';
    } elseif (login_super_admin($email, $password)) {
        redirect(safe_next($next, '/super/index.php'));
    } else {
        $errors[] = 'Invalid email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super Admin Sign In - HomeBalance</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width:440px">
    <h1 class="h4 fw-bold mb-1">HomeBalance Super Admin</h1>
    <p class="text-muted small mb-4">Manage tenants and provisioning.</p>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-body p-4">
        <form method="post" autocomplete="on">
          <input type="hidden" name="next" value="<?= h($next) ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input class="form-control" type="email" name="email" required value="<?= h($email) ?>" autocomplete="username">
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Password</label>
            <input class="form-control" type="password" name="password" required autocomplete="current-password">
          </div>
          <button class="btn btn-dark w-100 fw-semibold" type="submit">Sign in</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
