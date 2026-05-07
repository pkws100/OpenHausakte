ALTER TABLE maintenance_events
    ADD COLUMN IF NOT EXISTS title VARCHAR(190) NULL AFTER done_at;
