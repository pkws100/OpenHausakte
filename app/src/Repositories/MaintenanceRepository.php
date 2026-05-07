<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class MaintenanceRepository
{
    public function allForAsset(int $assetId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT *
            FROM maintenance_rules
            WHERE asset_id = :asset_id AND is_active = 1
            ORDER BY next_due_at ASC, title ASC'
        );
        $statement->execute(['asset_id' => $assetId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForUser(int $id, array $user): ?array
    {
        $sql = 'SELECT m.*, a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            WHERE m.id = :id
                AND m.is_active = 1
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1';
        $params = ['id' => $id];

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' AND o.owner_user_id = :owner_user_id';
            $params['owner_user_id'] = (int) $user['id'];
        }

        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $rule = $statement->fetch(PDO::FETCH_ASSOC);

        return $rule ?: null;
    }

    public function dueForUser(array $user, string $today): array
    {
        return $this->dashboardRules($user, 'm.next_due_at <= :today', ['today' => $today]);
    }

    public function upcomingForUser(array $user, string $today, string $until): array
    {
        return $this->dashboardRules(
            $user,
            'm.next_due_at > :today AND m.next_due_at <= :until',
            ['today' => $today, 'until' => $until]
        );
    }

    public function create(int $assetId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO maintenance_rules (
                asset_id, title, description, interval_value, interval_unit,
                last_done_at, next_due_at
            ) VALUES (
                :asset_id, :title, :description, :interval_value, :interval_unit,
                :last_done_at, :next_due_at
            )'
        );
        $statement->execute([
            'asset_id' => $assetId,
            'title' => $data['title'],
            'description' => $data['description'],
            'interval_value' => $data['interval_value'],
            'interval_unit' => $data['interval_unit'],
            'last_done_at' => $data['last_done_at'],
            'next_due_at' => $data['next_due_at'],
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE maintenance_rules
            SET title = :title,
                description = :description,
                interval_value = :interval_value,
                interval_unit = :interval_unit,
                last_done_at = :last_done_at,
                next_due_at = :next_due_at,
                updated_at = NOW()
            WHERE id = :id AND is_active = 1'
        );
        $statement->execute([
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'],
            'interval_value' => $data['interval_value'],
            'interval_unit' => $data['interval_unit'],
            'last_done_at' => $data['last_done_at'],
            'next_due_at' => $data['next_due_at'],
        ]);
    }

    public function deactivate(int $id): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE maintenance_rules SET is_active = 0, updated_at = NOW() WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $id]);
    }

    private function dashboardRules(array $user, string $dateCondition, array $dateParams): array
    {
        $sql = 'SELECT m.*, a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            WHERE m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND ' . $dateCondition;
        $params = $dateParams;

        if (($user['role'] ?? 'user') !== 'admin') {
            $sql .= ' AND o.owner_user_id = :owner_user_id';
            $params['owner_user_id'] = (int) $user['id'];
        }

        $sql .= ' ORDER BY m.next_due_at ASC, m.title ASC LIMIT 20';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
