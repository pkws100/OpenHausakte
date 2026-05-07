ALTER TABLE documents
    ADD COLUMN IF NOT EXISTS asset_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER uploaded_by_user_id;

CREATE INDEX IF NOT EXISTS documents_asset_id_index ON documents (asset_id);

SET @constraint_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
        AND TABLE_NAME = 'documents'
        AND CONSTRAINT_NAME = 'documents_asset_id_foreign'
);

SET @constraint_sql := IF(
    @constraint_exists = 0,
    'ALTER TABLE documents ADD CONSTRAINT documents_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES assets (id)',
    'SELECT 1'
);

PREPARE constraint_statement FROM @constraint_sql;
EXECUTE constraint_statement;
DEALLOCATE PREPARE constraint_statement;
