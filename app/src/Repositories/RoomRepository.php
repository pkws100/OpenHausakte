<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class RoomRepository
{
    public function allForObject(int $objectId, string $sortDirection = 'asc'): array
    {
        $direction = strtolower($sortDirection) === 'desc' ? 'DESC' : 'ASC';
        $statement = Database::connection()->prepare(
            'SELECT r.*,
                (SELECT COUNT(*) FROM assets a WHERE a.room_id = r.id AND a.is_active = 1) AS asset_count
            FROM rooms r
            WHERE r.object_id = :object_id AND r.is_active = 1
            ORDER BY sort_order ' . $direction . ', name ASC'
        );
        $statement->execute(['object_id' => $objectId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allForUser(array $user): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT r.*,
                o.name AS object_name,
                o.owner_user_id,
                ' . $selectPermission . ',
                (SELECT COUNT(*) FROM assets a WHERE a.room_id = r.id AND a.is_active = 1) AS asset_count
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE r.is_active = 1 AND o.is_active = 1
            ORDER BY o.name ASC, r.sort_order ASC, r.name ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForUser(array $user): int
    {
        $sql = 'SELECT COUNT(*)
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id
            ';
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE r.is_active = 1 AND o.is_active = 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT r.*, o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE r.id = :id AND r.is_active = 1 AND o.is_active = 1 LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $room = $statement->fetch(PDO::FETCH_ASSOC);

        return $room ?: null;
    }

    public function findByQrTokenForUser(string $token, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT r.*, o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM rooms r
            INNER JOIN objects o ON o.id = r.object_id';
        $params = ['qr_token' => $token];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' WHERE r.qr_token = :qr_token AND r.is_active = 1 AND o.is_active = 1 LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $room = $statement->fetch(PDO::FETCH_ASSOC);

        return $room ?: null;
    }

    public function create(int $objectId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO rooms (object_id, name, description, sort_order, qr_token)
            VALUES (:object_id, :name, :description, :sort_order, :qr_token)'
        );
        $statement->execute([
            'object_id' => $objectId,
            'name' => $data['name'],
            'description' => $data['description'],
            'sort_order' => $data['sort_order'],
            'qr_token' => $this->qrToken(),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE rooms
            SET name = :name,
                description = :description,
                sort_order = :sort_order,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => $data['description'],
            'sort_order' => $data['sort_order'],
        ]);
    }

    public function updatePhotoPath(int $id, string $storagePath): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE rooms
            SET photo_path = :photo_path,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'photo_path' => $storagePath,
        ]);
    }

    public function deactivate(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE rooms SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
    }

    private function qrToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
