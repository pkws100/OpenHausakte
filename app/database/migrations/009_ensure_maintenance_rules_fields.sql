ALTER TABLE maintenance_rules
    ADD COLUMN IF NOT EXISTS asset_id BIGINT UNSIGNED NOT NULL AFTER id,
    ADD COLUMN IF NOT EXISTS title VARCHAR(190) NOT NULL AFTER asset_id,
    ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER title,
    ADD COLUMN IF NOT EXISTS interval_value INT UNSIGNED NOT NULL AFTER description,
    ADD COLUMN IF NOT EXISTS interval_unit VARCHAR(20) NOT NULL AFTER interval_value,
    ADD COLUMN IF NOT EXISTS last_done_at DATE NULL AFTER interval_unit,
    ADD COLUMN IF NOT EXISTS next_due_at DATE NULL AFTER last_done_at,
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER next_due_at,
    ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER is_active,
    ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

CREATE INDEX IF NOT EXISTS maintenance_rules_asset_active_index ON maintenance_rules (asset_id, is_active);
CREATE INDEX IF NOT EXISTS maintenance_rules_active_due_index ON maintenance_rules (is_active, next_due_at);
