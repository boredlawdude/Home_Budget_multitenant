-- HomeBalance landlord schema
-- Run inside the central platform database. This file intentionally does not
-- create or select a database; scripts/install_landlord.php chooses it.

CREATE TABLE IF NOT EXISTS super_admin_users (
    super_admin_id INT AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(255) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at  TIMESTAMP NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tenants (
    tenant_id       INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    slug            VARCHAR(80) NOT NULL UNIQUE,
    db_name         VARCHAR(120) NOT NULL UNIQUE,
    primary_email   VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    provisioned_at  TIMESTAMP NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tenant_users (
    tenant_user_id       INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id            INT NOT NULL,
    tenant_local_user_id INT NULL,
    email                VARCHAR(255) NOT NULL UNIQUE,
    full_name            VARCHAR(100) NULL,
    role                 VARCHAR(20) NULL,
    is_active            TINYINT(1) NOT NULL DEFAULT 1,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id) ON DELETE CASCADE,
    KEY idx_tenant_users_tenant (tenant_id),
    KEY idx_tenant_users_active_email (is_active, email)
);

CREATE TABLE IF NOT EXISTS landlord_schema_migrations (
    migration       VARCHAR(190) PRIMARY KEY,
    applied_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
