-- ──────────────────────────────────────────────────────────────────
-- HomeBalance – Household Budget App
-- Run: mysql -u root -p < schema.sql
-- ──────────────────────────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS household_budget
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE household_budget;

-- ── Users ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    role          ENUM('admin','member') NOT NULL DEFAULT 'member',
    color         VARCHAR(7)   NOT NULL DEFAULT '#2e6da4',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP    NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── Bank / financial accounts ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS accounts (
    account_id       INT AUTO_INCREMENT PRIMARY KEY,
    account_name     VARCHAR(100) NOT NULL,
    account_type     ENUM('checking','savings','credit','cash','investment','other') NOT NULL DEFAULT 'checking',
    owner_type       ENUM('shared','personal') NOT NULL DEFAULT 'shared',
    owner_user_id    INT  NULL,
    institution      VARCHAR(100) NULL,
    starting_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    sort_order       INT  NOT NULL DEFAULT 0,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ── Budget categories ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    category_type ENUM('income','expense') NOT NULL DEFAULT 'expense',
    color         VARCHAR(7)   NOT NULL DEFAULT '#6c757d',
    sort_order    INT  NOT NULL DEFAULT 0,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    annual_budget_fixed TINYINT(1) NOT NULL DEFAULT 0,
    exclude_from_budget TINYINT(1) NOT NULL DEFAULT 0,
    exclude_from_income TINYINT(1) NOT NULL DEFAULT 0,
    exclude_from_expense TINYINT(1) NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── Transactions ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS transactions (
    transaction_id   INT AUTO_INCREMENT PRIMARY KEY,
    transaction_date DATE         NOT NULL,
    description      VARCHAR(255) NOT NULL,
    amount           DECIMAL(12,2) NOT NULL,
    type             ENUM('income','expense','transfer') NOT NULL DEFAULT 'expense',
    account_id       INT  NOT NULL,
    to_account_id    INT  NULL,          -- used for transfers only
    category_id      INT  NULL,
    paid_by_user_id  INT  NULL,          -- who paid / who received
    notes            TEXT NULL,
    is_recurring     TINYINT(1) NOT NULL DEFAULT 0,
    created_by       INT  NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id)      REFERENCES accounts(account_id),
    FOREIGN KEY (to_account_id)   REFERENCES accounts(account_id) ON DELETE SET NULL,
    FOREIGN KEY (category_id)     REFERENCES categories(category_id) ON DELETE SET NULL,
    FOREIGN KEY (paid_by_user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)      REFERENCES users(user_id) ON DELETE SET NULL
);

-- ── Monthly budget targets ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS monthly_budgets (
    budget_id       INT AUTO_INCREMENT PRIMARY KEY,
    year            SMALLINT NOT NULL,
    month           TINYINT  NOT NULL,
    category_id     INT      NOT NULL,
    budgeted_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uk_budget (year, month, category_id),
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
);

-- ── Annual budget targets (with monthly carryover support) ───────
CREATE TABLE IF NOT EXISTS annual_budgets (
    annual_budget_id INT AUTO_INCREMENT PRIMARY KEY,
    year             SMALLINT NOT NULL,
    category_id      INT      NOT NULL,
    annual_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uk_annual_budget (year, category_id),
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
);

-- ── System / app settings ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS system_settings (
    setting_id    INT AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT         NULL
);

-- ── Default settings ───────────────────────────────────────────────
INSERT INTO system_settings (setting_key, setting_value) VALUES
    ('household_name',    'Our Household'),
    ('currency_show_cents', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ── Default income categories ──────────────────────────────────────
INSERT INTO categories (category_name, category_type, color, sort_order) VALUES
    ('Salary / Wages',           'income',  '#198754',  1),
    ('Freelance / Side Income',  'income',  '#20c997',  2),
    ('Investment Income',        'income',  '#0dcaf0',  3),
    ('Bonus',                    'income',  '#6f42c1',  4),
    ('Other Income',             'income',  '#adb5bd',  5)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

-- ── Default expense categories ────────────────────────────────────
INSERT INTO categories (category_name, category_type, color, sort_order) VALUES
    ('Housing / Mortgage',       'expense', '#dc3545',  10),
    ('Rent',                     'expense', '#fd7e14',  11),
    ('Utilities',                'expense', '#ffc107',  12),
    ('Groceries',                'expense', '#198754',  13),
    ('Dining Out',               'expense', '#0d6efd',  14),
    ('Transportation',           'expense', '#6610f2',  15),
    ('Auto / Gas',               'expense', '#6f42c1',  16),
    ('Auto Insurance',           'expense', '#d63384',  17),
    ('Health Insurance',         'expense', '#dc3545',  18),
    ('Medical / Dental',         'expense', '#fd7e14',  19),
    ('Entertainment',            'expense', '#0dcaf0',  20),
    ('Clothing',                 'expense', '#6f42c1',  21),
    ('Personal Care',            'expense', '#20c997',  22),
    ('Subscriptions',            'expense', '#0d6efd',  23),
    ('Education',                'expense', '#ffc107',  24),
    ('Child Care',               'expense', '#20c997',  25),
    ('Savings / Investments',    'expense', '#198754',  26),
    ('Gifts & Donations',        'expense', '#d63384',  27),
    ('Travel',                   'expense', '#0dcaf0',  28),
    ('Pet Care',                 'expense', '#fd7e14',  29),
    ('Home Maintenance',         'expense', '#6c757d',  30),
    ('Other',                    'expense', '#adb5bd',  99)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
