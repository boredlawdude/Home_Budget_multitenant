<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? h($pageTitle) . ' — ' : '' ?>HomeBalance</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body          { background: #f0fdf4; }
    .app-navbar   { background: linear-gradient(90deg, #14532d, #16a34a); }
    .app-navbar .navbar-brand,
    .app-navbar .nav-link { color: #fff !important; }
    .app-navbar .nav-link:hover { color: #bbf7d0 !important; }
    .app-navbar .navbar-brand { font-weight: 700; letter-spacing: .03em; }
    .income-badge  { background: #d1fae5; color: #065f46; }
    .expense-badge { background: #fee2e2; color: #991b1b; }
    .transfer-badge { background: #dbeafe; color: #1e40af; }
  </style>
</head>
<body>

<?php $_householdName = get_system_setting('household_name', 'HomeBalance'); ?>
<nav class="app-navbar navbar navbar-expand-lg mb-4">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= BASE_PATH ?>/index.php">🏠 <?= h($_householdName) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link<?= (($_GET['page'] ?? 'home') === 'home') ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=home">
            <i class="bi bi-speedometer2"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= (($_GET['page'] ?? '') === 'transactions') ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=transactions">
            <i class="bi bi-arrow-left-right"></i> Transactions
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= (($_GET['page'] ?? '') === 'transactions_create') ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=transactions_create">
            <i class="bi bi-plus-circle"></i> Add Transaction
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= (($_GET['page'] ?? '') === 'accounts') ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=accounts">
            <i class="bi bi-bank"></i> Accounts
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= in_array(($_GET['page'] ?? ''), ['budget', 'budget_annual'], true) ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=budget">
            <i class="bi bi-calendar3"></i> Budget
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= (($_GET['page'] ?? '') === 'instructions') ? ' fw-semibold' : '' ?>"
             href="<?= BASE_PATH ?>/index.php?page=instructions">
            <i class="bi bi-journal-text"></i> Instructions
          </a>
        </li>
        <?php if (is_admin()): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-shield-lock"></i> Admin
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/index.php?page=admin_categories">
              <i class="bi bi-tags me-1"></i> Categories</a></li>
            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/index.php?page=admin_users">
              <i class="bi bi-people me-1"></i> Users</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/index.php?page=admin_settings">
              <i class="bi bi-gear me-1"></i> Settings</a></li>
            <li><a class="dropdown-item" href="<?= BASE_PATH ?>/index.php?page=admin_import_rules">
              <i class="bi bi-brain me-1"></i> Import Rules</a></li>
          </ul>
        </li>
        <?php endif; ?>
        <?php if (multitenant_enabled() && current_super_admin()): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_PATH ?>/super/index.php">
            <i class="bi bi-buildings"></i> Super Admin
          </a>
        </li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php $_u = current_user(); ?>
        <li class="nav-item">
          <span class="nav-link text-white opacity-75 small">
            <span class="me-1" style="width:10px;height:10px;border-radius:50%;background:<?= h($_u['color'] ?? '#fff') ?>;display:inline-block;vertical-align:middle;"></span>
            <?= h($_u['full_name'] ?? '') ?>
            <?php if (($_u['role'] ?? '') === 'admin'): ?>
              <span class="badge bg-light bg-opacity-25 text-light ms-1 fw-normal" style="font-size:.7em">Admin</span>
            <?php endif; ?>
          </span>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_PATH ?>/logout.php">
            <i class="bi bi-box-arrow-right"></i> Sign out
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container-fluid px-4">
