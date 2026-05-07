ALTER TABLE asset_events
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER created_by_user_id;
