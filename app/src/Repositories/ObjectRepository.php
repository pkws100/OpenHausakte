<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class ObjectRepository
{
    public function allForUser(array $user, string $sort = 'updated'): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $roomCountSql = '(SELECT COUNT(*) FROM rooms r WHERE r.object_id = o.id AND r.is_active = 1)';
        $sql = 'SELECT o.*,
                ' . $selectPermission . ',
                ' . $roomCountSql . ' AS room_count
            FROM objects o';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE o.is_active = 1';

        $orderBy = match ($sort) {
            'name' => 'o.name ASC, o.updated_at DESC',
            'rooms' => 'room_count DESC, o.name ASC',
            default => 'o.updated_at DESC, o.name ASC',
        };

        $sql .= ' ORDER BY ' . $orderBy;

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForUser(array $user): int
    {
        $sql = 'SELECT COUNT(*) FROM objects o';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE o.is_active = 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT o.*,
                ' . $selectPermission . ',
                (SELECT COUNT(*) FROM rooms r WHERE r.object_id = o.id AND r.is_active = 1) AS room_count
            FROM objects o';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE o.id = :id AND o.is_active = 1 LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $object = $statement->fetch(PDO::FETCH_ASSOC);

        return $object ?: null;
    }

    public function allActiveForAdmin(): array
    {
        $statement = Database::connection()->query(
            'SELECT id, name, postal_code, city
            FROM objects
            WHERE is_active = 1
            ORDER BY name ASC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allManageableForUser(array $user): array
    {
        if (($user['role'] ?? '') === 'admin') {
            return $this->allActiveForAdmin();
        }

        if (($user['role'] ?? '') !== 'manager') {
            return [];
        }

        $statement = Database::connection()->prepare(
            "SELECT o.id, o.name, o.postal_code, o.city, uop.permission_role
            FROM objects o
            INNER JOIN user_object_permissions uop ON uop.object_id = o.id
            WHERE o.is_active = 1
                AND uop.user_id = :user_id
                AND uop.permission_role = 'manager'
            ORDER BY o.name ASC"
        );
        $statement->execute(['user_id' => (int) $user['id']]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data, int $ownerUserId): int
    {
        $pdo = Database::connection();
        $statement = Database::connection()->prepare(
            'INSERT INTO objects (
                owner_user_id, name, address_line1, address_line2, postal_code, city, country, description
            ) VALUES (
                :owner_user_id, :name, :address_line1, :address_line2, :postal_code, :city, :country, :description
            )'
        );
        $statement->execute([
            'owner_user_id' => $ownerUserId,
            'name' => $data['name'],
            'address_line1' => $data['address_line1'],
            'address_line2' => $data['address_line2'],
            'postal_code' => $data['postal_code'],
            'city' => $data['city'],
            'country' => $data['country'],
            'description' => $data['description'],
        ]);

        $objectId = (int) $pdo->lastInsertId();
        $permission = $pdo->prepare(
            'INSERT INTO user_object_permissions (user_id, object_id, permission_role, created_at, updated_at)
            VALUES (:user_id, :object_id, :permission_role, NOW(), NOW())
            ON DUPLICATE KEY UPDATE permission_role = VALUES(permission_role), updated_at = NOW()'
        );
        $permission->execute([
            'user_id' => $ownerUserId,
            'object_id' => $objectId,
            'permission_role' => 'manager',
        ]);

        return $objectId;
    }

    public function updateThumbnail(int $id, array $thumbnail): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE objects
            SET thumbnail_original_filename = :thumbnail_original_filename,
                thumbnail_stored_filename = :thumbnail_stored_filename,
                thumbnail_mime_type = :thumbnail_mime_type,
                thumbnail_file_size = :thumbnail_file_size,
                thumbnail_storage_path = :thumbnail_storage_path,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'thumbnail_original_filename' => $thumbnail['original_filename'],
            'thumbnail_stored_filename' => $thumbnail['stored_filename'],
            'thumbnail_mime_type' => $thumbnail['mime_type'],
            'thumbnail_file_size' => $thumbnail['file_size'],
            'thumbnail_storage_path' => $thumbnail['storage_path'],
        ]);
    }

    public function updateWithThumbnail(int $id, array $data, array $thumbnail): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $this->update($id, $data);
            $this->updateThumbnail($id, $thumbnail);
            $pdo->commit();
        } catch (\Throwable $throwable) {
            $pdo->rollBack();
            throw $throwable;
        }
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE objects
            SET name = :name,
                address_line1 = :address_line1,
                address_line2 = :address_line2,
                postal_code = :postal_code,
                city = :city,
                country = :country,
                description = :description,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'name' => $data['name'],
            'address_line1' => $data['address_line1'],
            'address_line2' => $data['address_line2'],
            'postal_code' => $data['postal_code'],
            'city' => $data['city'],
            'country' => $data['country'],
            'description' => $data['description'],
        ]);
    }

    public function deactivate(int $id): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $object = $pdo->prepare('UPDATE objects SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1');
            $object->execute(['id' => $id]);

            $rooms = $pdo->prepare('UPDATE rooms SET is_active = 0, updated_at = NOW() WHERE object_id = :id AND is_active = 1');
            $rooms->execute(['id' => $id]);

            $pdo->commit();
        } catch (\Throwable $throwable) {
            $pdo->rollBack();
            throw $throwable;
        }
    }
}
