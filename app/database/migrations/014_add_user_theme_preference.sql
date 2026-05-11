ALTER TABLE users
    ADD COLUMN IF NOT EXISTS theme_preference VARCHAR(20) NOT NULL DEFAULT 'light' AFTER must_change_password;

UPDATE users
SET theme_preference = 'light'
WHERE theme_preference NOT IN ('light', 'dark') OR theme_preference IS NULL OR theme_preference = '';
