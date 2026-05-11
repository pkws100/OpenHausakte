ALTER TABLE users
    ADD COLUMN IF NOT EXISTS maintenance_telegram_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER maintenance_email_days_before,
    ADD COLUMN IF NOT EXISTS maintenance_telegram_days_before SMALLINT UNSIGNED NOT NULL DEFAULT 7 AFTER maintenance_telegram_enabled,
    ADD COLUMN IF NOT EXISTS telegram_chat_id VARCHAR(80) NULL AFTER maintenance_telegram_days_before;

UPDATE users
SET maintenance_telegram_enabled = 0
WHERE maintenance_telegram_enabled NOT IN (0, 1) OR maintenance_telegram_enabled IS NULL;

UPDATE users
SET maintenance_telegram_days_before = 7
WHERE maintenance_telegram_days_before IS NULL OR maintenance_telegram_days_before > 365;

UPDATE users
SET telegram_chat_id = NULL
WHERE telegram_chat_id IS NOT NULL AND TRIM(telegram_chat_id) = '';
