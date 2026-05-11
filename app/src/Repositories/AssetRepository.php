<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class AssetRepository
{
    public function allForRoom(int $roomId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, c.name AS category_name
            FROM assets a
            LEFT JOIN asset_categories c ON c.id = a.category_id
            WHERE a.room_id = :room_id AND a.is_active = 1
            ORDER BY a.updated_at DESC, a.name ASC'
        );
        $statement->execute(['room_id' => $roomId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allForRoomWithNextMaintenance(int $roomId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, c.name AS category_name,
                (
                    SELECT m.title
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_title,
                (
                    SELECT m.next_due_at
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_due_at
            FROM assets a
            LEFT JOIN asset_categories c ON c.id = a.category_id
            WHERE a.room_id = :room_id AND a.is_active = 1
            ORDER BY a.name ASC'
        );
        $statement->execute(['room_id' => $roomId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allForUserWithNextMaintenance(array $user): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.*, c.name AS category_name,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . ',
                (
                    SELECT m.title
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_title,
                (
                    SELECT m.next_due_at
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_due_at
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1
            ORDER BY o.name ASC, r.sort_order ASC, r.name ASC, a.name ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allForObjectWithNextMaintenance(int $objectId, array $user): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.*, c.name AS category_name,
                r.name AS room_name, r.object_id, r.sort_order AS room_sort_order,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . ',
                (
                    SELECT m.title
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_title,
                (
                    SELECT m.next_due_at
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                        AND m.next_due_at IS NOT NULL
                    ORDER BY m.next_due_at ASC, m.title ASC
                    LIMIT 1
                ) AS next_maintenance_due_at
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id';
        $params = ['object_id' => $objectId];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE o.id = :object_id
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
            ORDER BY r.sort_order ASC, r.name ASC, a.name ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForUser(array $user): int
    {
        $sql = 'SELECT COUNT(*)
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function recentlyUpdatedForUser(array $user, int $limit = 5): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.*, c.name AS category_name, r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1
            ORDER BY a.updated_at DESC, a.name ASC
            LIMIT ' . max(1, min(20, $limit));

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.*, c.name AS category_name, r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id
            ';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE a.id = :id AND a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1 LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $asset = $statement->fetch(PDO::FETCH_ASSOC);

        return $asset ?: null;
    }

    public function findByQrTokenForUser(string $token, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.*, c.name AS category_name, r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN asset_categories c ON c.id = a.category_id
            ';
        $params = ['qr_token' => $token];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE a.qr_token = :qr_token AND a.is_active = 1 AND r.is_active = 1 AND o.is_active = 1 LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $asset = $statement->fetch(PDO::FETCH_ASSOC);

        return $asset ?: null;
    }

    public function categories(): array
    {
        $statement = Database::connection()->query(
            'SELECT id, name FROM asset_categories ORDER BY sort_order ASC, name ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $roomId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO assets (
                room_id, category_id, name, manufacturer, model, serial_number,
                inventory_number, purchase_date, install_date, warranty_until,
                status, condition_note, notes, qr_token
            ) VALUES (
                :room_id, :category_id, :name, :manufacturer, :model, :serial_number,
                :inventory_number, :purchase_date, :install_date, :warranty_until,
                :status, :condition_note, :notes, :qr_token
            )'
        );
        $statement->execute([
            'room_id' => $roomId,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'manufacturer' => $data['manufacturer'],
            'model' => $data['model'],
            'serial_number' => $data['serial_number'],
            'inventory_number' => $data['inventory_number'],
            'purchase_date' => $data['purchase_date'],
            'install_date' => $data['install_date'],
            'warranty_until' => $data['warranty_until'],
            'status' => $data['status'],
            'condition_note' => $data['condition_note'],
            'notes' => $data['notes'],
            'qr_token' => $this->qrToken(),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE assets
            SET category_id = :category_id,
                name = :name,
                manufacturer = :manufacturer,
                model = :model,
                serial_number = :serial_number,
                inventory_number = :inventory_number,
                purchase_date = :purchase_date,
                install_date = :install_date,
                warranty_until = :warranty_until,
                status = :status,
                condition_note = :condition_note,
                notes = :notes,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'manufacturer' => $data['manufacturer'],
            'model' => $data['model'],
            'serial_number' => $data['serial_number'],
            'inventory_number' => $data['inventory_number'],
            'purchase_date' => $data['purchase_date'],
            'install_date' => $data['install_date'],
            'warranty_until' => $data['warranty_until'],
            'status' => $data['status'],
            'condition_note' => $data['condition_note'],
            'notes' => $data['notes'],
        ]);
    }

    public function updatePhotoPath(int $id, string $column, string $storagePath): void
    {
        if (!in_array($column, ['main_photo_path', 'nameplate_photo_path'], true)) {
            throw new \InvalidArgumentException('Ungueltige Fotospalte.');
        }

        $statement = Database::connection()->prepare(
            'UPDATE assets
            SET ' . $column . ' = :storage_path,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'storage_path' => $storagePath,
        ]);
    }

    public function deactivate(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE assets
            SET is_active = 0, status = :status, updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'status' => 'archived',
        ]);
    }

    private function qrToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
