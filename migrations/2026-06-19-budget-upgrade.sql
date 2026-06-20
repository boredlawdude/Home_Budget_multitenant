-- Budget feature upgrade migration
-- Safe to run on an existing HomeBalance database.

USE household_budget;

CREATE TABLE IF NOT EXISTS annual_budgets (
    annual_budget_id INT AUTO_INCREMENT PRIMARY KEY,
    year             SMALLINT NOT NULL,
    category_id      INT      NOT NULL,
    annual_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uk_annual_budget (year, category_id),
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
);

SET @db_name = DATABASE();

SET @sql = IF(
    EXISTS(
        SELECT 1
          FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = @db_name
           AND TABLE_NAME = 'categories'
           AND COLUMN_NAME = 'annual_budget_fixed'
    ),
    'SELECT ''annual_budget_fixed already exists''',
    'ALTER TABLE categories ADD COLUMN annual_budget_fixed TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS(
        SELECT 1
          FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = @db_name
           AND TABLE_NAME = 'categories'
           AND COLUMN_NAME = 'exclude_from_expense'
    ),
    'SELECT ''exclude_from_expense already exists''',
    'ALTER TABLE categories ADD COLUMN exclude_from_expense TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_income'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS(
        SELECT 1
          FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = @db_name
           AND TABLE_NAME = 'categories'
           AND COLUMN_NAME = 'exclude_from_income'
    ),
    'SELECT ''exclude_from_income already exists''',
    'ALTER TABLE categories ADD COLUMN exclude_from_income TINYINT(1) NOT NULL DEFAULT 0 AFTER exclude_from_budget'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS(
        SELECT 1
          FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = @db_name
           AND TABLE_NAME = 'categories'
           AND COLUMN_NAME = 'exclude_from_budget'
    ),
    'SELECT ''exclude_from_budget already exists''',
    'ALTER TABLE categories ADD COLUMN exclude_from_budget TINYINT(1) NOT NULL DEFAULT 0 AFTER annual_budget_fixed'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
