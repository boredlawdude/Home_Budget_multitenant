<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';
require_tenant_context();

// Only run once — block if any admin already exists
$existing = db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ((int)$existing > 0) {
    exit('An admin account already exists. Delete this file from the server.');
}

$created = false;
$errors  = [];

if (is_post()) {
    $name  = trim((string)($_POST['full_name']  ?? ''));
    $email = trim(strtolower((string)($_POST['email'] ?? '')));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password_confirm'] ?? '');

    if ($name === '')  $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (strlen($pw) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pw !== $pw2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        db()->prepare("INSERT INTO users (email, password_hash, full_name, role, color, is_active) VALUES (?,?,?,?,?,1)")
            ->execute([$email, password_hash($pw, PASSWORD_DEFAULT), $name, 'admin', '#16a34a']);
        $created = true;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Admin – HomeBalance</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:480px">
  <h1 class="h4 mb-4">🏠 HomeBalance – Create Admin Account</h1>

  <?php if ($created): ?>
    <div class="alert alert-success">
      Admin account created! <a href="<?= BASE_PATH ?>/login.php" class="fw-semibold">Sign in now</a>.
      <br><small class="text-muted mt-1 d-block">Delete this file from the server: <code>public/seed_admin.php</code></small>
    </div>
  <?php else: ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input class="form-control" type="text" name="full_name" required value="<?= h($_POST['full_name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" required minlength="8">
          </div>
          <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input class="form-control" type="password" name="password_confirm" required minlength="8">
          </div>
          <button type="submit" class="btn btn-success w-100">Create Admin Account</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
