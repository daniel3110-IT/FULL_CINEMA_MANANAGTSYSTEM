-- =============================================================================
-- 0001_init.sql - core schema (target: database/migrations/0001_init.sql)
-- Derived from the AI_CINEHAUS_Cinemasystem core tables (Benutzer, LoginVersuch, AenderungsLog,
-- Konfiguration, PersonalRolle, RolleRecht, MitarbeiterRolle) - English identifiers.
-- Applied by dev_and_test/tes_seed/migrate.php (privileged user); re-runnable by design.
-- =============================================================================

CREATE TABLE IF NOT EXISTS users (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(254)    NULL,
  username      VARCHAR(80)     NOT NULL,
  display_name  VARCHAR(150)    NULL,
  password_hash VARCHAR(255)    NOT NULL,
  is_admin      TINYINT(1)      NOT NULL DEFAULT 0,
  is_active     TINYINT(1)      NOT NULL DEFAULT 1,
  created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier   VARCHAR(254)    NOT NULL,
  ip           VARCHAR(45)     NOT NULL,
  success      TINYINT(1)      NOT NULL DEFAULT 0,
  attempted_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempts_identifier_time (identifier, attempted_at),
  KEY idx_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NULL,
  action     VARCHAR(100)    NOT NULL,
  object     VARCHAR(150)    NULL,
  detail     TEXT            NULL,
  created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_log_time (created_at),
  CONSTRAINT fk_audit_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(64)  NOT NULL,
  setting_value TEXT         NOT NULL,
  description   VARCHAR(255) NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RBAC: global admin flag on users + n roles per user, permissions per role.
CREATE TABLE IF NOT EXISTS roles (
  id         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_key   VARCHAR(40)       NOT NULL,
  label      VARCHAR(80)       NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_key (role_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id    SMALLINT UNSIGNED NOT NULL,
  permission VARCHAR(60)       NOT NULL,
  PRIMARY KEY (role_id, permission),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id    BIGINT UNSIGNED   NOT NULL,
  role_id    SMALLINT UNSIGNED NOT NULL,
  source     ENUM('local','ldap','oidc') NOT NULL DEFAULT 'local',
  granted_at DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Outbox for asynchronous mail delivery (pattern: AI_CINEHAUS_Cinemasystem MailOutbox, Rev. 39).
CREATE TABLE IF NOT EXISTS mail_outbox (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  recipient   VARCHAR(254)    NOT NULL,
  subject     VARCHAR(200)    NOT NULL,
  body        MEDIUMTEXT      NOT NULL,
  status      ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  attempts    INT UNSIGNED    NOT NULL DEFAULT 0,
  last_error  VARCHAR(255)    NULL,
  created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at     DATETIME        NULL,
  PRIMARY KEY (id),
  KEY idx_mail_outbox_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
  ('site_tagline',         'Built from the CINEHAUS blueprint', 'Shown on the home page'),
  ('login_max_failures',   '5',  'Failed logins per identifier before lockout'),
  ('login_window_minutes', '15', 'Lockout window in minutes'),
  ('ai_enabled',           '0',  'Kill switch for AI features (integration flag llm must be on as well)');

INSERT IGNORE INTO roles (id, role_key, label, sort_order) VALUES
  (1, 'staff',  'Staff',  10),
  (2, 'editor', 'Editor', 20);

INSERT IGNORE INTO role_permissions (role_id, permission) VALUES
  (1, 'dashboard.view'),
  (2, 'dashboard.view'),
  (2, 'content.manage');
