ALTER TABLE users
    ADD COLUMN IF NOT EXISTS maintenance_push_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER telegram_chat_id,
    ADD COLUMN IF NOT EXISTS maintenance_push_days_before SMALLINT UNSIGNED NOT NULL DEFAULT 7 AFTER maintenance_push_enabled;

UPDATE users
SET maintenance_push_enabled = 0
WHERE maintenance_push_enabled NOT IN (0, 1) OR maintenance_push_enabled IS NULL;

UPDATE users
SET maintenance_push_days_before = 7
WHERE maintenance_push_days_before IS NULL OR maintenance_push_days_before > 365;

CREATE TABLE IF NOT EXISTS web_push_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    endpoint_hash CHAR(64) NOT NULL,
    endpoint TEXT NOT NULL,
    public_key VARCHAR(255) NOT NULL,
    auth_token VARCHAR(255) NOT NULL,
    content_encoding VARCHAR(40) NOT NULL DEFAULT 'aes128gcm',
    user_agent VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    failure_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_seen_at DATETIME NULL,
    last_success_at DATETIME NULL,
    last_failure_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY web_push_subscriptions_endpoint_hash_unique (endpoint_hash),
    KEY web_push_subscriptions_user_id_index (user_id),
    KEY web_push_subscriptions_active_index (is_active),
    CONSTRAINT web_push_subscriptions_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
