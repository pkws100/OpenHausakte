<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;
use Throwable;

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

    public function eventsForAsset(int $assetId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT e.*, m.title AS rule_title
            FROM maintenance_events e
            LEFT JOIN maintenance_rules m ON m.id = e.maintenance_rule_id
            WHERE e.asset_id = :asset_id
            ORDER BY e.done_at DESC, e.created_at DESC
            LIMIT 20'
        );
        $statement->execute(['asset_id' => $assetId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function allEventsForAssetChronological(int $assetId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT e.*, m.title AS rule_title
            FROM maintenance_events e
            LEFT JOIN maintenance_rules m ON m.id = e.maintenance_rule_id
            WHERE e.asset_id = :asset_id
            ORDER BY e.done_at ASC, e.created_at ASC'
        );
        $statement->execute(['asset_id' => $assetId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForUser(int $id, array $user): ?array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT m.*, a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE m.id = :id
                AND m.is_active = 1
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
        $rule = $statement->fetch(PDO::FETCH_ASSOC);

        return $rule ?: null;
    }

    public function dueForUser(array $user, string $today, ?int $limit = 20): array
    {
        return $this->dashboardRules($user, 'm.next_due_at <= :today', ['today' => $today], $limit);
    }

    public function upcomingForUser(array $user, string $today, string $until, ?int $limit = 20): array
    {
        return $this->dashboardRules(
            $user,
            'm.next_due_at > :today AND m.next_due_at <= :until',
            ['today' => $today, 'until' => $until],
            $limit
        );
    }

    public function laterForUser(array $user, string $until, ?int $limit = 200): array
    {
        return $this->dashboardRules(
            $user,
            'm.next_due_at > :until',
            ['until' => $until],
            $limit
        );
    }

    public function countDueForUser(array $user, string $today): int
    {
        return $this->countDashboardRules($user, 'm.next_due_at <= :today', ['today' => $today]);
    }

    public function countUpcomingForUser(array $user, string $today, string $until): int
    {
        return $this->countDashboardRules(
            $user,
            'm.next_due_at > :today AND m.next_due_at <= :until',
            ['today' => $today, 'until' => $until]
        );
    }

    public function recentEventsForUser(array $user, int $limit = 20): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT e.*, m.title AS rule_title,
                a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM maintenance_events e
            INNER JOIN assets a ON a.id = e.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            LEFT JOIN maintenance_rules m ON m.id = e.maintenance_rule_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
            ORDER BY e.done_at DESC, e.created_at DESC
            LIMIT ' . max(1, min(100, $limit));
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function assetsWithoutActiveRuleForUser(array $user, int $limit = 200): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT a.id AS asset_id, a.name AS asset_name, a.manufacturer, a.model, a.status,
                r.id AS room_id, r.name AS room_name,
                o.id AS object_id, o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM assets a
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND NOT EXISTS (
                    SELECT 1
                    FROM maintenance_rules m
                    WHERE m.asset_id = a.id
                        AND m.is_active = 1
                )
            ORDER BY o.name ASC, r.sort_order ASC, r.name ASC, a.name ASC
            LIMIT ' . max(1, min(500, $limit));
        $params = [];

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function dueForRoom(int $roomId, string $today): array
    {
        return $this->roomRules(
            $roomId,
            'm.next_due_at <= :today',
            ['today' => $today]
        );
    }

    public function upcomingForRoom(int $roomId, string $today, string $until): array
    {
        return $this->roomRules(
            $roomId,
            'm.next_due_at > :today AND m.next_due_at <= :until',
            ['today' => $today, 'until' => $until]
        );
    }

    public function dueForObject(int $objectId, string $today): array
    {
        return $this->objectRules(
            $objectId,
            'm.next_due_at <= :today',
            ['today' => $today]
        );
    }

    public function upcomingForObject(int $objectId, string $today, string $until): array
    {
        return $this->objectRules(
            $objectId,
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

    public function completeRule(int $id, array $rule, int $userId, array $data, string $nextDueAt): int
    {
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $eventStatement = $pdo->prepare(
                'INSERT INTO maintenance_events (
                    maintenance_rule_id, asset_id, done_at, title, done_by,
                    cost_amount, cost_currency, note, created_by_user_id
                ) VALUES (
                    :maintenance_rule_id, :asset_id, :done_at, :title, NULL,
                    :cost_amount, NULL, :note, :created_by_user_id
                )'
            );
            $eventStatement->execute([
                'maintenance_rule_id' => $id,
                'asset_id' => (int) $rule['asset_id'],
                'done_at' => $data['done_at'],
                'title' => $data['title'],
                'cost_amount' => $data['cost_amount'],
                'note' => $data['note'],
                'created_by_user_id' => $userId,
            ]);
            $maintenanceEventId = (int) $pdo->lastInsertId();

            $ruleStatement = $pdo->prepare(
                'UPDATE maintenance_rules
                SET last_done_at = :last_done_at,
                    next_due_at = :next_due_at,
                    updated_at = NOW()
                WHERE id = :id AND is_active = 1'
            );
            $ruleStatement->execute([
                'id' => $id,
                'last_done_at' => $data['done_at'],
                'next_due_at' => $nextDueAt,
            ]);

            $timelineStatement = $pdo->prepare(
                'INSERT INTO asset_events (
                    asset_id, event_type, event_date, title, description,
                    cost_amount, cost_currency, created_by_user_id
                ) VALUES (
                    :asset_id, :event_type, :event_date, :title, :description,
                    :cost_amount, NULL, :created_by_user_id
                )'
            );
            $timelineStatement->execute([
                'asset_id' => (int) $rule['asset_id'],
                'event_type' => 'maintenance',
                'event_date' => $data['done_at'],
                'title' => $data['title'],
                'description' => $data['note'],
                'cost_amount' => $data['cost_amount'],
                'created_by_user_id' => $userId,
            ]);

            $pdo->commit();

            return $maintenanceEventId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function dashboardRules(array $user, string $dateCondition, array $dateParams, ?int $limit): array
    {
        $selectPermission = ($user['role'] ?? 'readonly') === 'admin' ? 'NULL AS permission_role' : 'uop.permission_role AS permission_role';
        $sql = 'SELECT m.*, a.name AS asset_name, a.room_id,
                r.name AS room_name, r.object_id,
                o.name AS object_name, o.owner_user_id, ' . $selectPermission . '
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND ' . $dateCondition;
        $params = $dateParams;

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql .= ' ORDER BY m.next_due_at ASC, m.title ASC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, min(500, $limit));
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function countDashboardRules(array $user, string $dateCondition, array $dateParams): int
    {
        $sql = 'SELECT COUNT(*)
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . (($user['role'] ?? 'user') !== 'admin' ? 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id' : '') . '
            WHERE m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND ' . $dateCondition;
        $params = $dateParams;

        if (($user['role'] ?? 'user') !== 'admin') {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private function roomRules(int $roomId, string $dateCondition, array $dateParams): array
    {
        $sql = 'SELECT m.*, a.name AS asset_name, a.id AS asset_id
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            WHERE r.id = :room_id
                AND m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND ' . $dateCondition;
        $params = $dateParams;
        $params['room_id'] = $roomId;

        $sql .= ' ORDER BY m.next_due_at ASC, a.name ASC, m.title ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function objectRules(int $objectId, string $dateCondition, array $dateParams): array
    {
        $sql = 'SELECT m.*, a.name AS asset_name, a.id AS asset_id,
                r.name AS room_name, r.id AS room_id
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            WHERE o.id = :object_id
                AND m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND ' . $dateCondition;
        $params = $dateParams;
        $params['object_id'] = $objectId;

        $sql .= ' ORDER BY m.next_due_at ASC, r.name ASC, a.name ASC, m.title ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
