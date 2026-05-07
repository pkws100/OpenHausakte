CREATE TABLE IF NOT EXISTS documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    related_type VARCHAR(60) NOT NULL,
    related_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(80) NOT NULL DEFAULT 'other',
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    storage_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    checksum_sha256 CHAR(64) NOT NULL,
    title VARCHAR(190) NULL,
    description TEXT NULL,
    uploaded_by_user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY documents_related_index (related_type, related_id),
    KEY documents_uploaded_by_user_id_index (uploaded_by_user_id),
    CONSTRAINT documents_uploaded_by_user_id_foreign FOREIGN KEY (uploaded_by_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maintenance_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    description TEXT NULL,
    interval_value INT UNSIGNED NOT NULL,
    interval_unit VARCHAR(20) NOT NULL,
    last_done_at DATE NULL,
    next_due_at DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY maintenance_rules_asset_id_index (asset_id),
    KEY maintenance_rules_next_due_at_index (next_due_at),
    CONSTRAINT maintenance_rules_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES assets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maintenance_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    maintenance_rule_id BIGINT UNSIGNED NULL,
    asset_id BIGINT UNSIGNED NOT NULL,
    done_at DATE NOT NULL,
    done_by VARCHAR(190) NULL,
    cost_amount DECIMAL(10, 2) NULL,
    cost_currency CHAR(3) NULL,
    note TEXT NULL,
    created_by_user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY maintenance_events_asset_id_index (asset_id),
    KEY maintenance_events_rule_id_index (maintenance_rule_id),
    CONSTRAINT maintenance_events_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT maintenance_events_rule_id_foreign FOREIGN KEY (maintenance_rule_id) REFERENCES maintenance_rules (id),
    CONSTRAINT maintenance_events_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asset_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id BIGINT UNSIGNED NOT NULL,
    event_type VARCHAR(60) NOT NULL,
    event_date DATE NOT NULL,
    title VARCHAR(190) NOT NULL,
    description TEXT NULL,
    cost_amount DECIMAL(10, 2) NULL,
    cost_currency CHAR(3) NULL,
    created_by_user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY asset_events_asset_id_index (asset_id),
    KEY asset_events_event_date_index (event_date),
    CONSTRAINT asset_events_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES assets (id),
    CONSTRAINT asset_events_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
