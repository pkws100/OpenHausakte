ALTER TABLE users
    ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;

UPDATE users
SET role = 'editor'
WHERE role = 'user';

CREATE TABLE IF NOT EXISTS user_object_permissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    object_id BIGINT UNSIGNED NOT NULL,
    permission_role VARCHAR(40) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY user_object_permissions_user_object_unique (user_id, object_id),
    KEY user_object_permissions_user_id_index (user_id),
    KEY user_object_permissions_object_id_index (object_id),
    CONSTRAINT user_object_permissions_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT user_object_permissions_object_id_foreign FOREIGN KEY (object_id) REFERENCES objects (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
SELECT o.owner_user_id, o.id, 'manager', NOW(), NOW()
FROM objects o
INNER JOIN users u ON u.id = o.owner_user_id
WHERE o.owner_user_id IS NOT NULL
ON DUPLICATE KEY UPDATE updated_at = user_object_permissions.updated_at;
