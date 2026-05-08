ALTER TABLE objects
    ADD COLUMN IF NOT EXISTS thumbnail_original_filename VARCHAR(255) NULL AFTER photo_path,
    ADD COLUMN IF NOT EXISTS thumbnail_stored_filename VARCHAR(255) NULL AFTER thumbnail_original_filename,
    ADD COLUMN IF NOT EXISTS thumbnail_mime_type VARCHAR(120) NULL AFTER thumbnail_stored_filename,
    ADD COLUMN IF NOT EXISTS thumbnail_file_size BIGINT UNSIGNED NULL AFTER thumbnail_mime_type,
    ADD COLUMN IF NOT EXISTS thumbnail_storage_path VARCHAR(255) NULL AFTER thumbnail_file_size;
