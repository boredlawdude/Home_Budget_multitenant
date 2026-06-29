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
