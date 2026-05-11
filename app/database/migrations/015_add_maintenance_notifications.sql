ALTER TABLE users
    ADD COLUMN IF NOT EXISTS maintenance_email_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER theme_preference,
    ADD COLUMN IF NOT EXISTS maintenance_email_days_before SMALLINT UNSIGNED NOT NULL DEFAULT 7 AFTER maintenance_email_enabled;

UPDATE users
SET maintenance_email_enabled = 0
WHERE maintenance_email_enabled NOT IN (0, 1) OR maintenance_email_enabled IS NULL;

UPDATE users
SET maintenance_email_days_before = 7
WHERE maintenance_email_days_before IS NULL OR maintenance_email_days_before > 365;

CREATE TABLE IF NOT EXISTS notification_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    maintenance_rule_id BIGINT UNSIGNED NOT NULL,
    notification_type VARCHAR(40) NOT NULL,
    due_date DATE NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    channel VARCHAR(40) NOT NULL,
    status VARCHAR(40) NOT NULL,
    error_message TEXT NULL,
    dedupe_key VARCHAR(190) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY notification_log_dedupe_unique (dedupe_key),
    KEY notification_log_user_id_index (user_id),
    KEY notification_log_maintenance_rule_id_index (maintenance_rule_id),
    KEY notification_log_due_date_index (due_date),
    KEY notification_log_status_index (status),
    CONSTRAINT notification_log_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT notification_log_maintenance_rule_id_foreign FOREIGN KEY (maintenance_rule_id) REFERENCES maintenance_rules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
