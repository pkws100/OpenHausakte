<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class EventRepository
{
    public function allForAsset(int $assetId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
            FROM asset_events
            WHERE asset_id = :asset_id AND is_active = 1
            ORDER BY event_date DESC, created_at DESC'
        );
        $statement->execute(['asset_id' => $assetId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT e.*, a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM asset_events e
            INNER JOIN assets a ON a.id = e.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE e.id = :id
                AND e.is_active = 1
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $event = $statement->fetch(PDO::FETCH_ASSOC);

        return $event ?: null;
    }

    public function create(int $assetId, int $userId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO asset_events (
                asset_id, event_type, event_date, title, description,
                cost_amount, cost_currency, created_by_user_id
            ) VALUES (
                :asset_id, :event_type, :event_date, :title, :description,
                :cost_amount, NULL, :created_by_user_id
            )'
        );
        $statement->execute([
            'asset_id' => $assetId,
            'event_type' => $data['event_type'],
            'event_date' => $data['event_date'],
            'title' => $data['title'],
            'description' => $data['description'],
            'cost_amount' => $data['cost_amount'],
            'created_by_user_id' => $userId,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function createAutomatic(
        int $assetId,
        int $userId,
        string $eventType,
        string $title,
        ?string $description = null
    ): int {
        return $this->create($assetId, $userId, [
            'event_type' => $eventType,
            'event_date' => date('Y-m-d'),
            'title' => $title,
            'description' => $description,
            'cost_amount' => null,
        ]);
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE asset_events
            SET event_type = :event_type,
                event_date = :event_date,
                title = :title,
                description = :description,
                cost_amount = :cost_amount,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'event_type' => $data['event_type'],
            'event_date' => $data['event_date'],
            'title' => $data['title'],
            'description' => $data['description'],
            'cost_amount' => $data['cost_amount'],
        ]);
    }

    public function deactivate(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE asset_events SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
    }
}
