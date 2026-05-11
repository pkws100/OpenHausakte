<?php

declare(strict_types=1);

namespace OpenHausakte\Repositories;

use OpenHausakte\Core\Database;
use PDO;

final class NotificationRepository
{
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_TELEGRAM = 'telegram';
    public const CHANNEL_PUSH = 'push';

    public function maintenanceEmailUsers(?int $userId = null): array
    {
        return $this->maintenanceUsersForChannel(self::CHANNEL_EMAIL, $userId);
    }

    public function maintenanceTelegramUsers(?int $userId = null): array
    {
        return $this->maintenanceUsersForChannel(self::CHANNEL_TELEGRAM, $userId);
    }

    public function maintenancePushUsers(?int $userId = null): array
    {
        return $this->maintenanceUsersForChannel(self::CHANNEL_PUSH, $userId);
    }

    public function maintenanceUsersForChannel(string $channel, ?int $userId = null): array
    {
        $sql = 'SELECT id, email, display_name, role, maintenance_email_days_before
            FROM users
            WHERE is_active = 1
                AND maintenance_email_enabled = 1';
        $this->assertChannel($channel);

        if ($channel === self::CHANNEL_TELEGRAM) {
            $sql = 'SELECT id, email, display_name, role, maintenance_telegram_days_before, telegram_chat_id
                FROM users
                WHERE is_active = 1
                    AND maintenance_telegram_enabled = 1
                    AND telegram_chat_id IS NOT NULL
                    AND telegram_chat_id <> ""';
        }

        if ($channel === self::CHANNEL_PUSH) {
            $sql = 'SELECT id, email, display_name, role, maintenance_push_days_before
                FROM users
                WHERE is_active = 1
                    AND maintenance_push_enabled = 1
                    AND EXISTS (
                        SELECT 1
                        FROM web_push_subscriptions wps
                        WHERE wps.user_id = users.id
                            AND wps.is_active = 1
                    )';
        }

        $params = [];

        if ($userId !== null) {
            $sql .= ' AND id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql .= ' ORDER BY display_name ASC, email ASC';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reminderCandidatesForUser(array $user, string $today, ?int $limit = null, string $channel = self::CHANNEL_EMAIL): array
    {
        $this->assertChannel($channel);
        $until = $this->untilDate($today, $this->daysBeforeForChannel($user, $channel));
        $isAdmin = ($user['role'] ?? '') === 'admin';
        $permissionJoin = $isAdmin
            ? ''
            : 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
        $params = [
            'until' => $until,
            'dedupe_prefix' => (int) $user['id'] . ':',
            'channel' => $channel,
        ];

        if (!$isAdmin) {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $sql = 'SELECT
                m.id AS maintenance_rule_id,
                m.asset_id,
                m.title,
                m.description,
                m.next_due_at,
                a.name AS asset_name,
                r.name AS room_name,
                o.id AS object_id,
                o.name AS object_name
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin . '
            WHERE m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND m.next_due_at <= :until
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND NOT EXISTS (
                    SELECT 1
                    FROM notification_log nl
                    WHERE nl.dedupe_key = CONCAT(:dedupe_prefix, m.id, ":", DATE_FORMAT(m.next_due_at, "%Y-%m-%d"), ":", :channel)
                        AND nl.status = "sent"
                )
            ORDER BY m.next_due_at ASC, o.name ASC, r.name ASC, a.name ASC, m.title ASC';

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['notification_type'] = ((string) $row['next_due_at']) <= $today ? 'due' : 'upcoming';
            $row['channel'] = $channel;
            $row['dedupe_key'] = self::dedupeKey(
                (int) $user['id'],
                (int) $row['maintenance_rule_id'],
                (string) $row['next_due_at'],
                $channel
            );
        }

        return $rows;
    }

    public function sentCountForUserWindow(array $user, string $today, string $channel = self::CHANNEL_EMAIL): int
    {
        $this->assertChannel($channel);
        $until = $this->untilDate($today, $this->daysBeforeForChannel($user, $channel));
        $isAdmin = ($user['role'] ?? '') === 'admin';
        $permissionJoin = $isAdmin
            ? ''
            : 'INNER JOIN user_object_permissions uop ON uop.object_id = o.id AND uop.user_id = :permission_user_id';
        $params = [
            'until' => $until,
            'dedupe_prefix' => (int) $user['id'] . ':',
            'channel' => $channel,
        ];

        if (!$isAdmin) {
            $params['permission_user_id'] = (int) $user['id'];
        }

        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
            FROM maintenance_rules m
            INNER JOIN assets a ON a.id = m.asset_id
            INNER JOIN rooms r ON r.id = a.room_id
            INNER JOIN objects o ON o.id = r.object_id
            ' . $permissionJoin . '
            WHERE m.is_active = 1
                AND m.next_due_at IS NOT NULL
                AND m.next_due_at <= :until
                AND a.is_active = 1
                AND r.is_active = 1
                AND o.is_active = 1
                AND EXISTS (
                    SELECT 1
                    FROM notification_log nl
                    WHERE nl.dedupe_key = CONCAT(:dedupe_prefix, m.id, ":", DATE_FORMAT(m.next_due_at, "%Y-%m-%d"), ":", :channel)
                        AND nl.status = "sent"
                )'
        );
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function logSent(int $userId, array $candidates): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO notification_log (
                user_id, maintenance_rule_id, notification_type, due_date,
                sent_at, channel, status, error_message, dedupe_key, created_at, updated_at
            ) VALUES (
                :user_id, :maintenance_rule_id, :notification_type, :due_date,
                NOW(), :channel, "sent", NULL, :dedupe_key, NOW(), NOW()
            )
            ON DUPLICATE KEY UPDATE updated_at = updated_at'
        );

        $inserted = 0;
        foreach ($candidates as $candidate) {
            $statement->execute([
                'user_id' => $userId,
                'maintenance_rule_id' => (int) $candidate['maintenance_rule_id'],
                'notification_type' => (string) $candidate['notification_type'],
                'due_date' => (string) $candidate['next_due_at'],
                'channel' => (string) $candidate['channel'],
                'dedupe_key' => (string) $candidate['dedupe_key'],
            ]);
            $inserted += $statement->rowCount() > 0 ? 1 : 0;
        }

        return $inserted;
    }

    public function logFailed(int $userId, array $candidates, string $errorMessage): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO notification_log (
                user_id, maintenance_rule_id, notification_type, due_date,
                sent_at, channel, status, error_message, dedupe_key, created_at, updated_at
            ) VALUES (
                :user_id, :maintenance_rule_id, :notification_type, :due_date,
                NOW(), :channel, "failed", :error_message, NULL, NOW(), NOW()
            )'
        );

        $errorMessage = mb_substr($errorMessage, 0, 2000);
        foreach ($candidates as $candidate) {
            $statement->execute([
                'user_id' => $userId,
                'maintenance_rule_id' => (int) $candidate['maintenance_rule_id'],
                'notification_type' => (string) $candidate['notification_type'],
                'due_date' => (string) $candidate['next_due_at'],
                'channel' => (string) $candidate['channel'],
                'error_message' => $errorMessage,
            ]);
        }
    }

    public static function dedupeKey(int $userId, int $maintenanceRuleId, string $dueDate, string $channel): string
    {
        return $userId . ':' . $maintenanceRuleId . ':' . $dueDate . ':' . $channel;
    }

    private function untilDate(string $today, int $daysBefore): string
    {
        $daysBefore = max(0, min(365, $daysBefore));

        return (new \DateTimeImmutable($today))->modify('+' . $daysBefore . ' days')->format('Y-m-d');
    }

    private function daysBeforeForChannel(array $user, string $channel): int
    {
        $value = match ($channel) {
            self::CHANNEL_TELEGRAM => $user['maintenance_telegram_days_before'] ?? 7,
            self::CHANNEL_PUSH => $user['maintenance_push_days_before'] ?? 7,
            default => $user['maintenance_email_days_before'] ?? 7,
        };

        return max(0, min(365, (int) $value));
    }

    private function assertChannel(string $channel): void
    {
        if (!in_array($channel, [self::CHANNEL_EMAIL, self::CHANNEL_TELEGRAM, self::CHANNEL_PUSH], true)) {
            throw new \InvalidArgumentException('Ungueltiger Benachrichtigungskanal.');
        }
    }
}
