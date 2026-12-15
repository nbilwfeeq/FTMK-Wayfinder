-- =============================================
-- FCNFLS ADMIN MODULE
-- Database Migration 001
-- =============================================

USE fcnfls_db;

-- =============================================
-- 1. EXTEND USERS TABLE
-- =============================================

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS status
        ENUM('active', 'inactive', 'suspended')
        NOT NULL DEFAULT 'active',

    ADD COLUMN IF NOT EXISTS created_at
        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    ADD COLUMN IF NOT EXISTS updated_at
        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    ADD COLUMN IF NOT EXISTS last_login_at
        DATETIME DEFAULT NULL;


-- =============================================
-- 2. ADMIN PROFILES
-- =============================================

CREATE TABLE IF NOT EXISTS admin_profiles (
    admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED NOT NULL UNIQUE,

    fullname VARCHAR(150) NOT NULL,

    email VARCHAR(191) NOT NULL UNIQUE,

    profile_image VARCHAR(255) DEFAULT NULL,

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_admin_profile_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- 3. ADMIN ACTIVITY LOGS
-- =============================================

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT UNSIGNED DEFAULT NULL,

    action VARCHAR(100) NOT NULL,

    module VARCHAR(100) NOT NULL,

    entity_id INT UNSIGNED DEFAULT NULL,

    description TEXT DEFAULT NULL,

    old_data LONGTEXT DEFAULT NULL,

    new_data LONGTEXT DEFAULT NULL,

    created_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_admin_log_user (user_id),
    INDEX idx_admin_log_module (module),
    INDEX idx_admin_log_action (action),
    INDEX idx_admin_log_date (created_at),

    CONSTRAINT fk_admin_log_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- 4. SYSTEM SETTINGS
-- =============================================

CREATE TABLE IF NOT EXISTS system_settings (
    setting_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    setting_key VARCHAR(100) NOT NULL UNIQUE,

    setting_value TEXT DEFAULT NULL,

    description VARCHAR(255) DEFAULT NULL,

    updated_by INT UNSIGNED DEFAULT NULL,

    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_setting_user
        FOREIGN KEY (updated_by)
        REFERENCES users(user_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- =============================================
-- 5. DEFAULT SYSTEM SETTINGS
-- =============================================

INSERT IGNORE INTO system_settings
    (setting_key, setting_value, description)
VALUES
(
    'system_name',
    'FTMK Campus Navigation and Facility Locator System',
    'Official system name'
),
(
    'system_acronym',
    'FCNFLS',
    'System acronym'
),
(
    'default_language',
    'en',
    'Default system language'
),
(
    'default_theme',
    'light',
    'Default system theme'
),
(
    'analytics_mode',
    'demo',
    'Analytics activity data source: demo or live'
),
(
    'timezone',
    'Asia/Kuala_Lumpur',
    'System timezone'
),
(
    'maintenance_mode',
    '0',
    'System maintenance mode'
),
(
    'allow_registration',
    '1',
    'Allow new student registrations'
);