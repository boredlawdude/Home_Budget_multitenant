<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/init.php';
require_tenant_context();

// ── Controller autoload ────────────────────────────────────────────
require_once APP_ROOT . '/app/controllers/HomeController.php';
require_once APP_ROOT . '/app/controllers/TransactionsController.php';
require_once APP_ROOT . '/app/controllers/AccountsController.php';
require_once APP_ROOT . '/app/controllers/BudgetController.php';
require_once APP_ROOT . '/app/controllers/CategoriesController.php';
require_once APP_ROOT . '/app/controllers/UsersController.php';

$page = (string)($_GET['page'] ?? 'home');

// ── Instantiate ────────────────────────────────────────────────────
$home         = new HomeController();
$transactions = new TransactionsController();
$accounts     = new AccountsController();
$budget       = new BudgetController();
$categories   = new CategoriesController();
$users        = new UsersController();

// ── Route ──────────────────────────────────────────────────────────
switch ($page) {

    case 'home':
    default:
        $home->index();
        break;

    case 'instructions':
        $home->instructions();
        break;

    // ── Transactions ───────────────────────────────────────────────
    case 'transactions':
        $transactions->index();
        break;

    case 'transactions_create':
        $transactions->create();
        break;

    case 'transactions_import':
        $transactions->importForm();
        break;

    case 'transactions_import_preview':
        $transactions->importPreview();
        break;

    case 'transactions_import_commit':
        $transactions->importCommit();
        break;

    case 'transactions_import_store':
        $transactions->importStore();
        break;

    case 'transactions_duplicates':
        $transactions->duplicates();
        break;

    case 'transactions_duplicates_delete':
        $transactions->duplicatesDelete();
        break;

    case 'transactions_store':
        $transactions->store();
        break;

    case 'transactions_edit':
        $transactions->edit();
        break;

    case 'transactions_update':
        $transactions->update();
        break;

    case 'transactions_update_category':
        $transactions->updateCategoryInline();
        break;

    case 'transactions_delete':
        $transactions->delete();
        break;

    // ── Accounts ───────────────────────────────────────────────────
    case 'accounts':
        $accounts->index();
        break;

    case 'accounts_create':
        $accounts->create();
        break;

    case 'accounts_store':
        $accounts->store();
        break;

    case 'accounts_edit':
        $accounts->edit();
        break;

    case 'accounts_update':
        $accounts->update();
        break;

    case 'accounts_delete':
        $accounts->delete();
        break;

    // ── Budget ─────────────────────────────────────────────────────
    case 'budget':
        $budget->index();
        break;

    case 'budget_annual':
        $budget->annual();
        break;

    case 'budget_save':
        $budget->save();
        break;

    case 'budget_annual_save':
        $budget->annualSave();
        break;

    case 'budget_copy_previous':
        $budget->copyPrevious();
        break;

    // ── Admin: Categories ──────────────────────────────────────────
    case 'admin_categories':
        $categories->index();
        break;

    case 'admin_categories_store':
        $categories->store();
        break;

    case 'admin_categories_update':
        $categories->update();
        break;

    case 'admin_categories_delete':
        $categories->delete();
        break;

    // ── Admin: Users ───────────────────────────────────────────────
    case 'admin_users':
        $users->index();
        break;

    case 'admin_users_create':
        $users->create();
        break;

    case 'admin_users_store':
        $users->store();
        break;

    case 'admin_users_edit':
        $users->edit();
        break;

    case 'admin_users_update':
        $users->update();
        break;

    case 'admin_users_delete':
        $users->delete();
        break;

    // ── Admin: Settings ────────────────────────────────────────────
    case 'admin_settings':
        $users->settings();
        break;

    case 'admin_settings_save':
        $users->saveSettings();
        break;

    // ── Admin: Import Rules ────────────────────────────────────────
    case 'admin_import_rules':
        $users->importRules();
        break;

    case 'admin_import_rules_delete':
        $users->importRulesDelete();
        break;

    case 'admin_import_rules_clear':
        $users->importRulesClear();
        break;
}
