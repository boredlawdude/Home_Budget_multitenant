<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? h($pageTitle) . ' - ' : '' ?>HomeBalance Super Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background: #f6f8fb; }
    .super-navbar { background: #111827; }
    .super-navbar .navbar-brand,
    .super-navbar .nav-link { color: #fff !important; }
  </style>
</head>
<body>
<nav class="super-navbar navbar navbar-expand-lg mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= BASE_PATH ?>/super/index.php">HomeBalance Super Admin</a>
    <div class="navbar-nav ms-auto">
      <?php $_admin = current_super_admin(); ?>
      <span class="nav-link text-white-50"><?= h($_admin['full_name'] ?? '') ?></span>
      <a class="nav-link" href="<?= BASE_PATH ?>/super/logout.php">
        <i class="bi bi-box-arrow-right"></i> Sign out
      </a>
    </div>
  </div>
</nav>
<main class="container-fluid px-4">
