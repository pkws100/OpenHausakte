CREATE TABLE IF NOT EXISTS objects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    address_line1 VARCHAR(190) NULL,
    address_line2 VARCHAR(190) NULL,
    postal_code VARCHAR(40) NULL,
    city VARCHAR(120) NULL,
    country VARCHAR(120) NULL,
    description TEXT NULL,
    photo_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY objects_owner_user_id_index (owner_user_id),
    CONSTRAINT objects_owner_user_id_foreign FOREIGN KEY (owner_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rooms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    object_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    description TEXT NULL,
    photo_path VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    qr_token VARCHAR(80) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY rooms_qr_token_unique (qr_token),
    KEY rooms_object_id_index (object_id),
    CONSTRAINT rooms_object_id_foreign FOREIGN KEY (object_id) REFERENCES objects (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asset_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    icon VARCHAR(80) NULL,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY asset_categories_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(190) NOT NULL,
    manufacturer VARCHAR(190) NULL,
    model VARCHAR(190) NULL,
    serial_number VARCHAR(190) NULL,
    inventory_number VARCHAR(190) NULL,
    purchase_date DATE NULL,
    install_date DATE NULL,
    warranty_until DATE NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'active',
    condition_note TEXT NULL,
    notes TEXT NULL,
    main_photo_path VARCHAR(255) NULL,
    nameplate_photo_path VARCHAR(255) NULL,
    qr_token VARCHAR(80) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY assets_qr_token_unique (qr_token),
    KEY assets_room_id_index (room_id),
    KEY assets_category_id_index (category_id),
    KEY assets_serial_number_index (serial_number),
    CONSTRAINT assets_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms (id),
    CONSTRAINT assets_category_id_foreign FOREIGN KEY (category_id) REFERENCES asset_categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
